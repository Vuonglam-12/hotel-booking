<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Một mã thanh toán payOS (payment link) tạo cho một lượt thanh toán của đơn đặt phòng. */
class PayosPaymentLink extends Model
{
    protected $table = 'payos_payment_link';

    protected $fillable = [
        'booking_id', 'payment_id', 'order_code', 'payment_link_id', 'amount', 'description', 'bank_bin', 'account_number', 'account_name',
        'checkout_url', 'qr_code', 'status', 'amount_paid', 'expires_at_epoch', 'last_synced_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'amount_paid' => 'integer',
        'expires_at_epoch' => 'integer',
        'last_synced_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}
