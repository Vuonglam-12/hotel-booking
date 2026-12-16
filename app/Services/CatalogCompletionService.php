<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Completes the hotel catalogue for the project: fills missing base prices, brings the matching
 * managed rooms to a bookable state, fills empty hotel text and switches hotels on.
 *
 * Only NULL / empty values are filled. Existing prices, rooms with bookings, ratings, images,
 * rates and bookings are never rewritten. Re-running changes nothing that was already completed.
 */
final class CatalogCompletionService
{
    public const EVIDENCE_KEY = 'project-price-20261213';
    private const STEP = 50000;
    private const MIN_PRICE = 300000;
    private const FALLBACK_BY_STAR = [1 => 500000, 2 => 700000, 3 => 1000000, 4 => 2000000, 5 => 4000000];

    private Connection $db;

    public function __construct(?Connection $db = null)
    {
        $this->db = $db ?? DB::connection();
    }

    /** Dry run: what would change. Writes nothing. */
    public function plan(): array
    {
        $prices = $this->pricePlan();
        $hotels = $this->hotelPlan($prices);
        return ['prices' => $prices, 'hotels' => $hotels, 'gaps' => $this->gaps(), 'summary' => $this->summary($prices, $hotels)];
    }

    public function apply(): array
    {
        return $this->db->transaction(function () {
            $this->db->table('hotel')->orderBy('id')->lockForUpdate()->get(['id']);
            $plan = $this->plan();
            $hasUpdatedAt = Schema::connection($this->db->getName())->hasColumn('hotel_room_type', 'updated_at');
            $today = now()->toDateString();
            $roomsReady = 0;
            foreach ($plan['prices'] as $row) {
                $record = $this->db->table('hotel_room_type')->where('id', $row['hotel_room_type_id'])->lockForUpdate()->first();
                if (!$record || $record->base_price !== null || $record->status === 'archived') continue; // changed meanwhile
                $values = ['base_price' => $row['price']];
                if ($record->status !== 'active') $values['status'] = 'active';
                if ($hasUpdatedAt) $values['updated_at'] = now();
                $this->db->table('hotel_room_type')->where('id', $record->id)->update($values);
                $roomsReady += $this->readyRooms((int) $record->hotel_id, (int) $record->room_type_id, $row['price']);
                $legacy = $this->db->table('room_type')->where('id', $record->room_type_id)->first();
                if ($legacy && $legacy->base_price === null
                    && $this->db->table('hotel_room_type')->where('room_type_id', $record->room_type_id)->count() === 1) {
                    $this->db->table('room_type')->where('id', $record->room_type_id)->update(['base_price' => $row['price']]);
                }
                $this->db->table('hotel_room_type_evidence')->insertOrIgnore([
                    'hotel_room_type_id' => $record->id, 'source_key' => self::EVIDENCE_KEY,
                    'source_url' => 'project://docs/itinerary-approved-requirements.md#2026-12-13', 'checked_on' => $today,
                    'verified_fields' => json_encode(['source_kind' => 'user_requested_project_base_price', 'project_base_price_vnd' => $row['price'],
                        'basis' => $row['basis'], 'hotel_base_vnd' => $row['hotel_base']], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'image_sources' => '[]',
                    'issues' => json_encode(['Giá cơ bản do người dùng yêu cầu điền cho dự án; không phải báo giá đã xác minh từ nguồn đặt phòng.'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]);
            }
            // Hotel text uses the freshly priced catalogue, so recompute the hotel part after the price step.
            $hotelsChanged = 0;
            foreach ($this->hotelPlan([]) as $row) {
                $values = [];
                if ($row['activate']) $values['status'] = 'active';
                if ($row['description'] !== null) $values['description'] = $row['description'];
                if ($row['address'] !== null) $values['address'] = $row['address'];
                if ($values) { $this->db->table('hotel')->where('id', $row['hotel_id'])->update($values); $hotelsChanged++; }
            }
            $summary = $plan['summary'];
            $summary['rooms_made_bookable'] = $roomsReady;
            $summary['hotels_changed'] = $hotelsChanged;
            return ['summary' => $summary, 'gaps' => $this->gaps(), 'prices' => $plan['prices']];
        }, 3);
    }

    /** Rooms created for a type while it had no price: NULL price, `maintenance`, never booked. */
    private function readyRooms(int $hotelId, int $roomTypeId, string $price): int
    {
        return $this->db->table('room')->where('hotel_id', $hotelId)->where('room_type_id', $roomTypeId)
            ->whereNull('price')->where('status', 'maintenance')->where('catalog_retired', false)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('booking_room')->whereColumn('booking_room.room_id', 'room.id'))
            ->update(['price' => $price, 'status' => 'available']);
    }

    private function pricePlan(): array
    {
        $types = $this->db->table('hotel_room_type as t')->join('hotel as h', 'h.id', '=', 't.hotel_id')
            ->where('t.status', '!=', 'archived')->orderBy('t.hotel_id')->orderBy('t.id')
            ->get(['t.id', 't.hotel_id', 't.room_type_id', 't.name', 't.base_price', 't.capacity', 'h.name as hotel', 'h.star_rating']);
        $byHotel = $types->groupBy('hotel_id');
        $hotelBase = []; $starBases = [];
        foreach ($byHotel as $hotelId => $rows) {
            $implied = $rows->filter(fn ($r) => $r->base_price !== null && (float) $r->base_price > 0)
                ->map(fn ($r) => (float) $r->base_price / $this->tier($r->name))->values()->all();
            if ($implied) {
                $hotelBase[$hotelId] = $this->median($implied);
                $starBases[(int) $rows->first()->star_rating][] = $hotelBase[$hotelId];
            }
        }
        $starMedian = array_map(fn ($v) => $this->median($v), $starBases);
        $allMedian = $starBases ? $this->median(array_merge(...array_values($starBases))) : null;

        $plan = [];
        foreach ($types as $type) {
            if ($type->base_price !== null) continue;
            $star = max(1, min(5, (int) $type->star_rating));
            if (isset($hotelBase[$type->hotel_id])) { $base = $hotelBase[$type->hotel_id]; $basis = 'hotel'; }
            elseif (isset($starMedian[$star])) { $base = $starMedian[$star]; $basis = 'star'; }
            elseif ($allMedian !== null) { $base = $allMedian; $basis = 'catalog'; }
            else { $base = self::FALLBACK_BY_STAR[$star]; $basis = 'default'; }
            $price = max(self::MIN_PRICE, (int) (round($base * $this->tier($type->name) / self::STEP) * self::STEP));
            $plan[] = ['hotel_room_type_id' => (int) $type->id, 'hotel_id' => (int) $type->hotel_id, 'hotel' => $type->hotel, 'name' => $type->name,
                'price' => number_format($price, 2, '.', ''), 'basis' => $basis, 'hotel_base' => number_format($base, 2, '.', '')];
        }
        return $plan;
    }

    private function hotelPlan(array $plannedPrices): array
    {
        $planned = collect($plannedPrices)->groupBy('hotel_id');
        $out = [];
        $hotels = $this->db->table('hotel as h')->leftJoin('location as l', 'l.id', '=', 'h.location_id')->orderBy('h.id')
            ->get(['h.id', 'h.name', 'h.star_rating', 'h.status', 'h.description', 'h.address', 'h.check_in_time', 'h.check_out_time', 'l.name as city']);
        foreach ($hotels as $hotel) {
            $description = null;
            if (trim((string) $hotel->description) === '') {
                $types = $this->db->table('hotel_room_type')->where('hotel_id', $hotel->id)->where('status', '!=', 'archived')->get(['id', 'base_price']);
                $prices = $types->pluck('base_price')->filter(fn ($p) => $p !== null)->map(fn ($p) => (float) $p)
                    ->merge($planned->get($hotel->id, collect())->pluck('price')->map(fn ($p) => (float) $p));
                $description = $this->description($hotel, $types->count(), $prices->isEmpty() ? null : $prices->min());
            }
            $address = trim((string) $hotel->address) === '' && trim((string) $hotel->city) !== '' ? $hotel->city : null;
            $activate = $hotel->status !== 'active';
            if ($activate || $description !== null || $address !== null) {
                $out[] = ['hotel_id' => (int) $hotel->id, 'hotel' => $hotel->name, 'activate' => $activate, 'description' => $description, 'address' => $address];
            }
        }
        return $out;
    }

    private function description(object $hotel, int $types, ?float $from): string
    {
        $text = $hotel->name.' là khách sạn '.(int) $hotel->star_rating.' sao'.(trim((string) $hotel->city) !== '' ? ' tại '.$hotel->city : '').'.';
        if ($types > 0) {
            $text .= ' Khách sạn có '.$types.' hạng phòng'.($from !== null ? ', giá từ '.number_format($from, 0, ',', '.').' ₫ mỗi đêm' : '').'.';
        }
        return $text.' Nhận phòng từ '.substr((string) $hotel->check_in_time, 0, 5).', trả phòng trước '.substr((string) $hotel->check_out_time, 0, 5).'.';
    }

    /** What this tool deliberately does not invent. */
    private function gaps(): array
    {
        return [
            'hotels_without_phone' => $this->db->table('hotel')->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', ''))->count(),
            'hotels_without_email' => $this->db->table('hotel')->where(fn ($q) => $q->whereNull('email')->orWhere('email', ''))->count(),
            'types_without_managed_rooms' => $this->db->table('hotel_room_type as t')->where('t.status', '!=', 'archived')
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('room as r')->whereColumn('r.hotel_id', 't.hotel_id')
                    ->whereColumn('r.room_type_id', 't.room_type_id')->where('r.catalog_retired', false))->count(),
            'rooms_without_price' => $this->db->table('room')->whereNull('price')->where('catalog_retired', false)->count(),
            'types_without_price' => $this->db->table('hotel_room_type')->where('status', '!=', 'archived')->whereNull('base_price')->count(),
        ];
    }

    private function summary(array $prices, array $hotels): array
    {
        return [
            'types_to_price' => count($prices),
            'hotels_to_activate' => count(array_filter($hotels, fn ($h) => $h['activate'])),
            'hotels_to_describe' => count(array_filter($hotels, fn ($h) => $h['description'] !== null)),
            'hotels_to_fill_address' => count(array_filter($hotels, fn ($h) => $h['address'] !== null)),
        ];
    }

    /** Relative price level of a room category; only used to scale prices inside one hotel. */
    public function tier(string $name): float
    {
        $n = ' '.str_replace(['-', ',', '/', '(', ')'], ' ', Str::lower(Str::ascii($name))).' ';
        if (preg_match('/\b(dorm|dormitory|bunk|hostel)\b/', $n)) return 0.45; // shared beds cost far less than a private room
        $class = 1.0;
        foreach ([['/\b(presidential|royal|penthouse|imperial)\b/', 6.0], ['/\b(grand|executive|club|premier)\s+suite\b/', 2.6],
            ['/\bjunior\s+suite\b/', 1.6], ['/\bsuite\b/', 2.0], ['/\b(premium|premier|executive|club|grand)\b/', 1.4], ['/\bdeluxe\b/', 1.15]] as [$re, $factor]) {
            if (preg_match($re, $n)) $class = max($class, $factor);
        }
        $words = ['one' => 1, '1' => 1, 'two' => 2, '2' => 2, 'three' => 3, '3' => 3, 'four' => 4, '4' => 4, 'five' => 5, '5' => 5];
        $bedrooms = preg_match('/\b(one|two|three|four|five|[1-5])\s+bed\s*rooms?\b/', $n, $m) ? $words[$m[1]] : 1;
        $factor = max($class, 1 + 0.8 * ($bedrooms - 1));
        if (preg_match('/\bvillas?\b/', $n)) $factor *= 1.6;
        if (preg_match('/\b(ocean|sea|beach|lagoon|bay|river|pool)\b/', $n)) $factor *= 1.1;
        return $factor;
    }

    private function median(array $values): float
    {
        sort($values);
        $n = count($values);
        return $n % 2 ? $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
    }
}
