<?php
namespace App\Http\Controllers;

use App\Services\LocalBookingDemoService;
use Illuminate\Http\Request;

final class LocalBookingDemoController extends Controller
{
    public function detail(Request $r,int $id,LocalBookingDemoService $s) { return response()->json($s->detail($id,(int)$r->user('sanctum')->id)); }
    public function guest(Request $r,int $id,\App\Services\BookingGuestService $g) { return response()->json(['guest'=>$g->save($id,(int)$r->user('sanctum')->id,$r->all())]); }
    public function adminDetail(Request $r,int $id,LocalBookingDemoService $s) { return response()->json($s->detail($id,(int)$r->user('admin')->id,true)); }
    public function simulate(Request $r,int $id,LocalBookingDemoService $s) { $v=$r->validate(['action'=>'required|in:success,failed,cancelled,expired','payment_id'=>'required|integer|min:1']);return response()->json($s->simulate($id,(int)$r->user('sanctum')->id,$v['action'],(int)$v['payment_id'])); }
    public function adminSimulate(Request $r,int $id,LocalBookingDemoService $s)
    {
        abort_unless(config('booking-demo.admin_simulate'),403,'Công cụ giả lập thanh toán đang tắt. Tiền thật được payOS tự xác nhận.');
        $v=$r->validate(['action'=>'required|in:success,failed,cancelled,expired','payment_id'=>'required|integer|min:1',
            'received_amount'=>['nullable','regex:/^\d{1,10}(?:\.\d{1,2})?$/D'], 'event_key'=>'nullable|string|min:8|max:100']);
        return response()->json($s->simulate($id,(int)$r->user('admin')->id,$v['action'],(int)$v['payment_id'],true,
            isset($v['received_amount'])?(string)$v['received_amount']:null,$v['event_key']??null));
    }
    public function retry(Request $r,int $id,LocalBookingDemoService $s) { return response()->json($s->retry($id,(int)$r->user('sanctum')->id)); }
    public function adminRetry(Request $r,int $id,LocalBookingDemoService $s) { return response()->json($s->retry($id,(int)$r->user('admin')->id,true)); }
    public function listing(Request $r,LocalBookingDemoService $s) { $v=$r->validate(['page'=>'sometimes|integer|min:1']);return response()->json($s->listing((int)($v['page']??1))); }
    public function page(int $booking) { $bank=\App\Support\SiteSettings::all();
        return view('demo.checkout',['bookingId'=>$booking,'checkout'=>['bookingId'=>$booking,'payosEnabled'=>app(\App\Services\Payments\PayOSClient::class)->enabled(),
            'bank'=>['name'=>$bank['bank_name'],'account'=>$bank['bank_account_number'],'holder'=>$bank['bank_account_name'],'qr'=>asset($bank['bank_qr'])]]]); }
    public function adminPage(int $id) { return view('demo.admin-payment',['bookingId'=>$id,'localPayment'=>true,'adminSimulate'=>(bool)config('booking-demo.admin_simulate')]); }
    public function adminPayos(int $id,\App\Services\Payments\PayOSBookingPaymentService $p) { return response()->json($p->adminInfo($id)); }
    public function adminPayosSync(int $id,\App\Services\Payments\PayOSBookingPaymentService $p) { return response()->json($p->adminSync($id)); }
}
