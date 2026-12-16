<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Services\GooglePlacesReviews;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/** Tìm Google Place ID cho khách sạn chưa có. Mặc định chỉ liệt kê gợi ý; --apply mới ghi (chỉ khi tên khớp). */
final class FindGooglePlaceIds extends Command
{
    protected $signature = 'hotels:find-google-places {--apply : Ghi Place ID khi tên khớp đủ gần} {--limit=50}';
    protected $description = 'Gợi ý/ghi google_place_id cho khách sạn (cần GOOGLE_PLACES_API_KEY).';

    public function handle(GooglePlacesReviews $google): int
    {
        if (!$google->enabled()) { $this->error('Chưa có GOOGLE_PLACES_API_KEY trong .env.'); return self::FAILURE; }
        $hotels = Hotel::where('status', 'active')->where(fn($q) => $q->whereNull('google_place_id')->orWhere('google_place_id', ''))->limit((int) $this->option('limit'))->get();
        if ($hotels->isEmpty()) { $this->info('Mọi khách sạn đang hoạt động đã có Place ID.'); return self::SUCCESS; }
        foreach ($hotels as $hotel) {
            try {
                $r = Http::timeout(8)->acceptJson()->withHeaders(['X-Goog-Api-Key' => (string) config('services.google_places.api_key'),
                    'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress'])
                    ->post(rtrim((string) config('services.google_places.base_url'), '/').'/places:searchText', ['textQuery' => trim($hotel->name.' '.$hotel->address), 'languageCode' => 'vi', 'maxResultCount' => 1]);
                $place = $r->successful() ? ($r->json('places.0') ?? null) : null;
            } catch (\Throwable $e) { $place = null; }
            if (!$place) { $this->warn("#{$hotel->id} {$hotel->name}: không tìm thấy."); continue; }
            similar_text(mb_strtolower($hotel->name), mb_strtolower((string) ($place['displayName']['text'] ?? '')), $pct);
            $this->line(sprintf('#%d %s → %s (%s) · khớp tên %d%%', $hotel->id, $hotel->name, $place['displayName']['text'] ?? '?', $place['formattedAddress'] ?? '', $pct));
            if ($this->option('apply') && $pct >= 60 && GooglePlacesReviews::validPlaceId($place['id'] ?? null)) {
                $hotel->forceFill(['google_place_id' => $place['id']])->save();
                $this->info('   đã ghi Place ID.');
            }
        }
        if (!$this->option('apply')) $this->comment('Chạy lại với --apply để ghi các kết quả khớp tên từ 60% trở lên.');
        return self::SUCCESS;
    }
}
