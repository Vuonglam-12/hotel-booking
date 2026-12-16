<?php

namespace App\Services\Itinerary;

use App\Models\Location;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class DestinationService
{
    public function supported(int $id): bool
    {
        return Location::whereKey($id)->whereExists(fn ($q) => $q->selectRaw('1')->from('itinerary_destination')
            ->whereColumn('itinerary_destination.location_id', 'location.id')->where('enabled', true))->exists();
    }

    public function listing(?string $search): array
    {
        $term = $this->normalize($search ?? '');
        if (in_array(str_replace(' ', '', $term), ['saigon'], true)) {
            $term = 'ho chi minh';
        }

        return Location::whereExists(fn ($q) => $q->selectRaw('1')->from('itinerary_destination')
            ->whereColumn('itinerary_destination.location_id', 'location.id')->where('enabled', true))
            ->orderBy('name')->get(['id', 'name'])->filter(fn ($location) => $term === '' || str_contains($this->normalize($location->name), $term))
            ->map(fn ($location) => ['id' => $location->id, 'name' => $location->name,
                'provider_region_verified' => $this->verifiedRegion($location->id),
                'updating' => Cache::has(self::updatingKey($location->id))])->values()->all();
    }

    /** Điểm đến chưa có đủ dữ liệu để lập lịch AI (không xác minh được ranh giới / quá ít địa điểm): ghi nhớ vài giờ để báo "đang cập nhật". */
    public static function updatingKey(int $id): string { return 'itinerary.destination.updating.'.$id; }
    public static function markUpdating(int $id): void { Cache::put(self::updatingKey($id), true, 21600); }
    public static function clearUpdating(int $id): void { Cache::forget(self::updatingKey($id)); }
    public static function updatingMessage(string $name): string
    {
        return 'Dữ liệu địa điểm của '.$name.' đang được cập nhật nên chưa thể tạo lịch tự động. Bạn vui lòng quay lại sau hoặc chọn điểm đến khác nhé.';
    }

    /** Danh mục địa danh du lịch Việt Nam (resources/content/itinerary/destinations.json). */
    public function catalog(): array
    {
        $path = config('itinerary-destinations.path') ?: resource_path('content/itinerary/destinations.json');
        $data = is_file($path) ? json_decode(file_get_contents($path), true) : null;
        return is_array($data['destinations'] ?? null) ? $data['destinations'] : [];
    }

    /** Tên trong danh mục chưa có trong danh sách điểm đến đang bật, để gợi ý "Điểm đến khác". */
    public function suggestions(): array
    {
        $have = array_map(fn ($l) => $this->key($l['name']), $this->listing(null));
        return array_values(array_map(fn ($e) => $e['name'], array_filter($this->catalog(), fn ($e) => !in_array($this->key($e['name']), $have, true))));
    }

    /**
     * Điểm đến người dùng chọn thêm. Chỉ nhận tên có trong danh mục du lịch (hoặc điểm đến đã có), KHÔNG tạo từ chữ bất kỳ.
     * Điểm đến Admin đã khóa (enabled=false) vẫn bị khóa.
     */
    public function resolve(string $input): array
    {
        $key = $this->key($input);
        $entry = null;
        foreach ($this->catalog() as $candidate) {
            if ($key !== '' && in_array($key, array_map($this->key(...), [$candidate['name'], ...($candidate['aliases'] ?? [])]), true)) { $entry = $candidate; break; }
        }
        $location = Location::all(['id', 'name'])->first(fn ($l) => $this->key($l->name) === $key || ($entry && $this->key($l->name) === $this->key($entry['name'])));
        if (!$location && !$entry) {
            throw new HttpResponseException(response()->json(['message' => 'Chưa nhận ra địa danh này. Hãy chọn một gợi ý trong danh sách hoặc nhập đúng tên tỉnh/thành phố (ví dụ: Nha Trang, Huế, Sa Pa).',
                'errors' => ['destination' => ['Địa danh chưa có trong danh mục.']]], 422));
        }
        $created = false;
        return DB::transaction(function () use (&$location, $entry, &$created) {
            if (!$location) {
                $fields = ['name' => $entry['name'], 'region' => $entry['region'] ?? null, 'country' => 'Việt Nam'];
                if (Schema::hasColumn('location', 'latitude')) { $fields['latitude'] = $entry['latitude'] ?? null; $fields['longitude'] = $entry['longitude'] ?? null; }
                if (Schema::hasColumn('location', 'code')) $fields['code'] = Str::slug($entry['name']);
                $location = Location::create($fields);
                $created = true;
            }
            $row = DB::table('itinerary_destination')->where('location_id', $location->id)->first();
            if ($row && !$row->enabled) {
                throw new HttpResponseException(response()->json(['message' => 'Điểm đến này đang tạm ngưng hỗ trợ lập lịch.', 'errors' => ['destination' => ['Điểm đến đang tạm ngưng.']]], 422));
            }
            if (!$row) DB::table('itinerary_destination')->insert(['location_id' => $location->id, 'enabled' => true]);
            return ['id' => $location->id, 'name' => $location->name, 'provider_region_verified' => $this->verifiedRegion($location->id), 'created' => $created];
        });
    }

    /** So khớp tên không phân biệt dấu/hoa thường và bỏ tiền tố hành chính. */
    private function key(string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', preg_replace('/^(?:thanh pho|tp\.?|tinh|thi xa)\s+/', '', $this->normalize($value)));
    }

    public function verifiedRegion(int $id): bool
    {
        $mapping = DB::table('itinerary_region_mapping')->where('location_id', $id)->where('provider', 'geoapify')
            ->where('verification_status', 'verified')->whereNotNull('verified_at')->whereNotNull('provider_region_id')
            ->whereNotNull('verification_evidence')->first();
        if (! $mapping || trim($mapping->provider_region_id) === '') {
            return false;
        }
        $evidence = json_decode($mapping->verification_evidence, true);

        // A radius/nearby result is never acceptable region evidence.
        return is_array($evidence) && in_array($evidence['method'] ?? null, ['administrative_region', 'administrative_boundary'], true)
            && ! empty($evidence['source_reference']);
    }

    private function normalize(string $value): string
    {
        return Str::lower(Str::ascii(preg_replace('/\s+/u', ' ', trim($value))));
    }
}
