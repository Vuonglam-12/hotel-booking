<?php

namespace Tests\Feature;

use App\Services\Itinerary\PlacePhoto;
use App\Services\Itinerary\PlacePhotoImporter;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Http;

final class PlacePhotoImporterTest extends TestCase
{
    private string $dir;

    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/photo-import-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
        config(['itinerary-photos.path' => $this->dir.'/place-photos.json', 'itinerary-photos.dir' => $this->dir.'/img']);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/{*,img/*}', GLOB_BRACE) ?: [] as $f) is_file($f) && @unlink($f);
        @rmdir($this->dir.'/img'); @rmdir($this->dir); parent::tearDown();
    }

    private function png(): string { ob_start(); $im = imagecreatetruecolor(720, 480); imagepng($im); return ob_get_clean(); }

    private function commons(array $pages, array $wiki = []): void
    {
        Http::fake(['vi.wikipedia.org/*' => Http::response(['query' => ['pages' => $wiki]]), 'commons.wikimedia.org/*' => Http::response(['query' => ['pages' => $pages]]), 'upload.wikimedia.org/*' => Http::response($this->png(), 200, ['Content-Type' => 'image/png'])]);
    }

    private function page(string $title, string $mime = 'image/jpeg', int $w = 720): array
    {
        return ['title' => $title, 'imageinfo' => [['mime' => $mime, 'thumbwidth' => $w, 'thumburl' => 'https://upload.wikimedia.org/thumb/x/720px-x.jpg', 'descriptionurl' => 'https://commons.wikimedia.org/wiki/'.$title,
            'extmetadata' => ['Artist' => ['value' => '<a href="#">Nguyen A</a>'], 'LicenseShortName' => ['value' => 'CC BY-SA 4.0'], 'ImageDescription' => ['value' => 'Hồ Xuân Hương, Đà Lạt']]]]];
    }

    public function test_commons_candidate_needs_a_close_name_match_a_real_photo_and_is_stored_locally_with_credit(): void
    {
        $this->commons([$this->page('File:Ho Xuan Huong Da Lat.jpg'), $this->page('File:Chua lien quan.jpg'), $this->page('File:Ho Xuan Huong.svg', 'image/svg+xml')]);
        $importer = app(PlacePhotoImporter::class);
        $c = $importer->find('Hồ Xuân Hương', 'Đà Lạt', null);
        $this->assertSame('File:Ho Xuan Huong Da Lat.jpg', $c['title']);$this->assertSame('Nguyen A', $c['author']);$this->assertSame('CC BY-SA 4.0', $c['license']);$this->assertGreaterThanOrEqual(0.6, $c['score']);
        $record = $importer->store($c, 'Hồ Xuân Hương – khu A');
        $this->assertSame(['Hồ Xuân Hương – khu A', 'Hồ Xuân Hương'], $record['names']);$this->assertSame(['google_sheet'], $record['providers']);
        $this->assertFileExists($this->dir.'/img/'.basename($record['image']['url']));
        $this->assertSame('Wikimedia Commons', $record['image']['source']);
        // Đưa vào hệ thống: dòng Sheet cùng tên nhận được ảnh này.
        $data = $importer->load();$data['places'][] = $record;$importer->save($data);
        $this->assertTrue($importer->covered($importer->load(), 'Hồ Xuân Hương'));
        $this->assertSame($record['image']['url'], app(PlacePhoto::class)->forPlace(['provider' => 'google_sheet', 'name' => 'Hồ Xuân Hương', 'coordinates' => null])['url']);
    }

    public function test_no_photo_is_taken_when_nothing_matches_the_name(): void
    {
        $this->commons([$this->page('File:Mot cai gi khac.jpg'), $this->page('File:Nho.jpg', 'image/jpeg', 200)]);
        $this->assertNull(app(PlacePhotoImporter::class)->find('Đợi Một Người Cafe', 'Đà Lạt', null));
    }

    public function test_licensed_image_column_wins_but_only_over_https_and_is_downloaded_not_hotlinked(): void
    {
        Http::fake(['https://img.example.test/*' => Http::response($this->png(), 200, ['Content-Type' => 'image/png']), 'commons.wikimedia.org/*' => Http::response(['query' => ['pages' => []]]), 'vi.wikipedia.org/*' => Http::response(['query' => ['pages' => []]])]);
        $importer = app(PlacePhotoImporter::class);
        $this->assertNull($importer->find('Quán A', null, 'http://khong-an-toan.test/a.jpg', 0.99) ?? null, 'http bị bỏ qua, chuyển sang tìm Commons (không có kết quả)');
        $c = $importer->find('Quán A', null, 'https://img.example.test/a.png');
        $this->assertSame('Bảng nguồn địa điểm', $c['source']);
        $record = $importer->store($c, 'Quán A');
        $this->assertStringStartsWith('/image/ai-places/', $record['image']['url']);   // ảnh phục vụ từ chính website
    }

    public function test_sheet_rows_without_a_record_get_an_automatically_found_photo_that_is_remembered(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        config(['services.geoapify.external_photos' => true]);
        $this->commons([$this->page('File:Ho Xuan Huong Da Lat.jpg')]);
        $photos = app(PlacePhoto::class);
        $place = ['provider' => 'google_sheet', 'name' => 'Hồ Xuân Hương', 'area' => 'Đà Lạt', 'coordinates' => null];
        $image = $photos->forPlace($place);
        $this->assertSame('https://upload.wikimedia.org/thumb/x/720px-x.jpg', $image['url']);   // host trang cho phép hiển thị trực tiếp
        $this->assertSame('Nguyen A', $image['author']);$this->assertSame('CC BY-SA 4.0', $image['license']);
        $this->assertSame($image, $photos->forPlace($place));
        Http::assertSentCount(2);                                                                // Wikipedia + Commons một lần; lần hai dùng bộ nhớ
        // Không có ảnh khớp: nhớ kết quả "không có" để không gọi lại liên tục.
        $this->commons([$this->page('File:Khong lien quan.jpg')]);
        $none = ['provider' => 'google_sheet', 'name' => 'Một Quán Nhỏ', 'coordinates' => null];
        $this->assertNull($photos->forPlace($none));$this->assertNull($photos->forPlace($none));
        Http::assertSentCount(2);                                                                // (fake mới đếm lại từ 0) đúng một lượt Wikipedia + Commons, lần hai lấy từ bộ nhớ
        // Tắt cấu hình tìm ảnh ngoài: không gọi mạng.
        config(['services.geoapify.external_photos' => false]);
        Http::fake();
        $this->assertNull($photos->forPlace(['provider' => 'google_sheet', 'name' => 'Địa điểm mới', 'coordinates' => null]));
        Http::assertNothingSent();
    }

    public function test_network_failure_never_breaks_the_page_for_sheet_rows(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        config(['services.geoapify.external_photos' => true]);
        Http::fake(['commons.wikimedia.org/*' => Http::response('err', 500), 'vi.wikipedia.org/*' => Http::response('err', 500)]);
        $this->assertNull(app(PlacePhoto::class)->forPlace(['provider' => 'google_sheet', 'name' => 'Điểm lỗi mạng', 'coordinates' => null]));
    }

    public function test_a_rate_limit_is_an_error_not_a_verdict_of_no_photo(): void
    {
        Http::fake(['commons.wikimedia.org/*' => Http::response('too many', 429, ['Retry-After' => '30'])]);
        $this->expectException(\RuntimeException::class);
        app(PlacePhotoImporter::class)->find('Hồ Xuân Hương', 'Đà Lạt', null);
    }

    public function test_wikipedia_lead_image_is_used_only_for_an_article_with_the_same_name(): void
    {
        $thumb = fn ($w = 720) => ['source' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/ab/Dinh_III.jpg/720px-Dinh_III.jpg', 'width' => $w];
        Http::fake(function ($request) use ($thumb) {
            if (str_contains($request->url(), 'vi.wikipedia.org')) return Http::response(['query' => ['pages' => [
                ['title' => 'Đà Lạt', 'pageimage' => 'Thanh_pho.jpg', 'thumbnail' => $thumb()],                    // bài của thành phố: không được nhận cho "Ga Đà Lạt"
                ['title' => 'Dinh III', 'extract' => 'Dinh III là một dinh thự ở Đà Lạt, Lâm Đồng.', 'pageimage' => 'Dinh_III.jpg', 'thumbnail' => $thumb()],
                ['title' => 'Hồ Xuân Hương', 'extract' => 'Hồ Xuân Hương là nữ sĩ nổi tiếng thế kỷ 18.', 'pageimage' => 'Poet.jpg', 'thumbnail' => $thumb()]]]]);
            if (str_contains($request->url(), 'commons.wikimedia.org')) return Http::response(['query' => ['pages' => [['imageinfo' => [['extmetadata' => ['Artist' => ['value' => 'Ảnh <b>An</b>'], 'LicenseShortName' => ['value' => 'CC BY 3.0']]]]]]]]);
            return Http::response('', 404);
        });
        $importer = app(PlacePhotoImporter::class);
        $c = $importer->find('Dinh III – Dinh Bảo Đại', 'Đà Lạt', null);
        $this->assertSame('Dinh III', $c['title']);$this->assertSame('Ảnh An', $c['author']);$this->assertSame('CC BY 3.0', $c['license']);$this->assertStringContainsString('vi.wikipedia.org/wiki/Dinh_III', $c['source_url']);
        $this->assertNull($importer->find('Ga Đà Lạt', 'Đà Lạt', null));   // chỉ có bài "Đà Lạt": không đủ khớp
        $this->assertNull($importer->find('Hồ Xuân Hương', 'Đà Lạt', null)); // bài nhà thơ trùng tên, không nhắc Đà Lạt: không nhận
    }

    public function test_full_phrase_is_required_so_scattered_words_do_not_match(): void
    {
        $this->commons([['title' => 'File:Chau ban tap 253 Tu Duc.jpg', 'imageinfo' => [['mime' => 'image/jpeg', 'thumbwidth' => 720, 'thumburl' => 'https://upload.wikimedia.org/x.jpg', 'descriptionurl' => 'https://commons.wikimedia.org/wiki/x',
            'extmetadata' => ['ImageDescription' => ['value' => 'Bảo vệ lầu tàng thư, Lâm viên, Đồng hồ']]]]]]);
        $this->assertNull(app(PlacePhotoImporter::class)->find('Bảo tàng Lâm Đồng', 'Đà Lạt', null)); // các chữ rời rạc, không có cụm "bảo tàng lâm đồng"
    }
}
