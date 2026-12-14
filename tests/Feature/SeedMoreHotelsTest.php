<?php

namespace Tests\Feature;

use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

class SeedMoreHotelsTest extends TestCase
{
    public function test_dry_run_writes_nothing_and_apply_is_idempotent_and_bookable(): void
    {
        $db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        $locId=$db->table('location')->insertGetId(['name'=>'Huế']);
        (require base_path('database/migrations/2026_12_11_000003_create_hotel_sale_table.php'))->up();
        $before=$db->table('hotel')->count();
        $this->artisan('hotels:seed-more')->assertSuccessful();
        $this->assertSame($before,$db->table('hotel')->count());
        $this->artisan('hotels:seed-more --apply')->assertSuccessful();
        $this->assertSame($before+3,$db->table('hotel')->count());
        $h=$db->table('hotel')->where('name','Imperial Hotel Hue')->first();
        $this->assertSame($locId,(int)$h->location_id);$this->assertSame('active',$h->status);
        $this->assertGreaterThan(0,$db->table('room')->where('hotel_id',$h->id)->where('status','available')->count());
        $this->assertSame(1,$db->table('hotel_image')->where('hotel_id',$h->id)->where('is_primary',1)->count());
        $this->artisan('hotels:seed-more --apply')->assertSuccessful();
        $this->assertSame($before+3,$db->table('hotel')->count());
        $this->assertSame(1,$db->table('hotel_sale')->count());
    }
}
