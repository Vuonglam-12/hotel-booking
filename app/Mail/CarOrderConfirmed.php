<?php

namespace App\Mail;

use App\Services\CarRentalService;
use Illuminate\Mail\Mailable;

/** Thư xác nhận thuê xe đã thanh toán, kèm biên lai PDF. */
class CarOrderConfirmed extends Mailable
{
    public function __construct(public object $order) {}

    public function build()
    {
        return $this->subject('Xác nhận thuê xe '.$this->order->vehicle_name.' — Angel')->view('emails.car_order_confirmed')
            ->attachData(app(CarRentalService::class)->receiptPdf($this->order), 'ANGEL-bien-lai-thue-xe-'.$this->order->id.'.pdf', ['mime' => 'application/pdf']);
    }
}
