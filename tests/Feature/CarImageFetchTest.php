<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

class CarImageFetchTest extends TestCase
{
    public function test_fetch_images_assigns_photo_to_all_vehicles_of_the_same_model_and_records_credit(): void
    {
        $db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        foreach(['2026_12_13_000007_create_car_rental_tables'] as $m)(require base_path('database/migrations/'.$m.'.php'))->up();
        $loc=$db->table('location')->value('id');
        foreach([$loc,$loc] as $i=>$l)$db->table('car_vehicle')->insert(['location_id'=>$l,'name'=>'VinFast VF 8','brand'=>'VinFast','category'=>'suv','seats'=>5,'luggage'=>3,'transmission'=>'automatic','fuel'=>'electric','features'=>'[]','price_per_day'=>1400000,'driver_price_per_day'=>500000,'deposit'=>0,'quantity'=>1,'status'=>'active']);
        $dir=sys_get_temp_dir().'/car-img-'.uniqid();
        $img=imagecreatetruecolor(640,400);ob_start();imagejpeg($img);$jpg=ob_get_clean();
        Http::fake([
            'vi.wikipedia.org/*'=>Http::response(['query'=>['pages'=>[['title'=>'VinFast VF 8','pageimage'=>'VF8.jpg','extract'=>'Xe điện','thumbnail'=>['source'=>'https://upload.wikimedia.org/vf8.jpg','width'=>720]]]]]),
            'commons.wikimedia.org/*'=>Http::response(['query'=>['pages'=>[]]]),
            'upload.wikimedia.org/*'=>Http::response($jpg,200,['Content-Type'=>'image/jpeg']),
        ]);
        config(['itinerary-photos.dir'=>$dir]);
        $this->artisan('cars:fetch-images')->assertSuccessful();
        $this->assertSame(0,$db->table('car_vehicle')->whereNotNull('image_url')->count());
        $credits=resource_path('content/cars/image-credits.json');$had=is_file($credits)?file_get_contents($credits):null;
        try{
            $this->artisan('cars:fetch-images --apply')->assertSuccessful();
            $this->assertSame(2,$db->table('car_vehicle')->where('image_url','like','/image/cars/%')->count());
            $this->assertArrayHasKey('VinFast VF 8',json_decode(file_get_contents($credits),true));
        }finally{
            foreach(glob(public_path('image/cars/vinfast-vf-8-*'))?:[] as $f)@unlink($f);
            $had===null?@unlink($credits):file_put_contents($credits,$had);
        }
    }
}
