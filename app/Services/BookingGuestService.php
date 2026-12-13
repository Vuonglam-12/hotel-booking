<?php

namespace App\Services;

use App\Support\LocalBookingDemo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Guest contact details + special requests collected in the checkout "Thông tin" step. */
class BookingGuestService
{
    public const REQUESTS = ['non_smoking'=>'Phòng không hút thuốc','connecting'=>'Các phòng kết nối','high_floor'=>'Tầng cao'];

    private function ready($db): bool
    {
        return Schema::connection($db->getName())->hasTable('booking_guest');
    }

    /** Saved guest row (or null) as the page needs it. */
    public function get($db,int $bookingId): ?array
    {
        if(!$this->ready($db))return null;
        $row=$db->table('booking_guest')->where('booking_id',$bookingId)->first();
        if(!$row)return null;
        return ['last_name'=>$row->last_name,'given_name'=>$row->given_name,'email'=>$row->email,'phone'=>$row->phone,
            'requests'=>array_values(array_filter((array)json_decode((string)$row->requests,true)?:[],fn($k)=>isset(self::REQUESTS[$k]))),
            'note'=>$this->noteOf((string)$db->table('booking')->where('id',$bookingId)->value('special_request'))];
    }

    /** Recipient of the confirmation email: contact email of the checkout form, else the account email. */
    public function recipient($db,int $bookingId,?string $accountEmail): ?string
    {
        $email=$this->ready($db)?$db->table('booking_guest')->where('booking_id',$bookingId)->value('email'):null;
        foreach([$email,$accountEmail] as $candidate)if($candidate&&filter_var($candidate,FILTER_VALIDATE_EMAIL))return (string)$candidate;
        return null;
    }

    public function save(int $bookingId,int $customer,array $input): array
    {
        $data=validator($input,[
            'last_name'=>['required','string','max:60'],'given_name'=>['required','string','max:80'],
            'email'=>['required','email:rfc','max:100'],'phone'=>['required','regex:/^\+?[0-9][0-9 .\-]{6,20}$/'],
            'requests'=>['nullable','array'],'requests.*'=>['string','in:'.implode(',',array_keys(self::REQUESTS))],'note'=>['nullable','string','max:300'],
        ],[
            'last_name.required'=>'Vui lòng nhập họ.','given_name.required'=>'Vui lòng nhập tên đệm và tên riêng.',
            'email.required'=>'Vui lòng nhập email.','email.email'=>'Email chưa hợp lệ.',
            'phone.required'=>'Vui lòng nhập số điện thoại.','phone.regex'=>'Số điện thoại chưa hợp lệ.','note.max'=>'Yêu cầu đặc biệt tối đa 300 ký tự.',
        ])->validate();
        $db=LocalBookingDemo::connection();
        abort_unless($this->ready($db),503,'Hệ thống chưa cập nhật cơ sở dữ liệu (php artisan migrate).');
        return $db->transaction(function()use($db,$bookingId,$customer,$data){
            $b=$db->table('booking')->where('id',$bookingId)->where('customer_id',$customer)->lockForUpdate()->first();
            abort_unless($b,404);
            abort_unless($b->status==='pending',409,'Đơn không còn chờ thanh toán nên không thể sửa thông tin.');
            $requests=array_values(array_unique($data['requests']??[]));$note=trim((string)($data['note']??''));
            $labels=array_map(fn($k)=>self::REQUESTS[$k],$requests);
            $text=trim(implode('; ',$labels).($note!==''?($labels?' — ':'').$note:''));
            $db->table('booking')->where('id',$bookingId)->update(['special_request'=>$text===''?null:mb_substr($text,0,500)]);
            $row=['last_name'=>trim($data['last_name']),'given_name'=>trim($data['given_name']),'email'=>mb_strtolower(trim($data['email'])),
                'phone'=>trim($data['phone']),'requests'=>json_encode($requests)];
            $db->table('booking_guest')->updateOrInsert(['booking_id'=>$bookingId],$row);
            return $this->get($db,$bookingId);
        });
    }

    /** The free-text note without the ticked-box labels (they are stored separately). */
    private function noteOf(string $text): string
    {
        $text=trim($text);if($text==='')return '';
        $labels=implode('|',array_map(fn($l)=>preg_quote($l,'/'),self::REQUESTS));
        $text=preg_replace('/^(?:(?:'.$labels.')(?:; )?)+/u','',$text);
        return trim(ltrim((string)$text,'— '));
    }
}
