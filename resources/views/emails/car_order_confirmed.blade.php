<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: 'Nunito Sans', Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
    .container { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
    .header { background: #1E3A5F; padding: 24px; text-align: center; }
    .body { padding: 28px 32px; color: #374151; font-size: 14px; line-height: 1.7; }
    .body h2 { color: #1E3A5F; font-size: 19px; margin: 0 0 10px; }
    table { width: 100%; border-collapse: collapse; margin: 14px 0; }
    td { padding: 7px 0; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
    td.k { color: #6b7280; width: 36%; }
    td.v { text-align: right; font-weight: bold; color: #1f2937; }
    .footer { background: #f8fafc; padding: 16px 24px; text-align: center; font-size: 12px; color: #9ca3af; }
  </style>
</head>
<body>
  @php $dt = fn($s) => \Carbon\Carbon::parse($s)->format('H:i d/m/Y'); $vnd = fn($n) => number_format((int) $n, 0, ',', '.').' ₫'; @endphp
  <div class="container">
    <div class="header"><img src="{{ isset($message) ? $message->embed(public_path(config('brand.logo_white_url'))) : asset(config('brand.logo_white_url')) }}" alt="Angel" width="120" style="display:block;margin:0 auto;height:auto"></div>
    <div class="body">
      <h2>Đã nhận thanh toán thuê xe</h2>
      <p>Xin chào {{ $order->contact_name }}, Angel đã xác nhận đơn thuê xe của bạn. Biên lai PDF được đính kèm thư này.</p>
      <table>
        <tr><td class="k">Mã đơn</td><td class="v">ANGEL-XE-{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</td></tr>
        <tr><td class="k">Xe</td><td class="v">{{ $order->vehicle_name }} · {{ $order->journey_type === 'with-driver' ? 'có tài xế' : 'tự lái' }}</td></tr>
        <tr><td class="k">Nhận xe</td><td class="v">{{ $dt($order->pickup_at) }}<br>{{ $order->pickup_location }}</td></tr>
        <tr><td class="k">Trả xe</td><td class="v">{{ $dt($order->dropoff_at) }}<br>{{ $order->dropoff_location }}</td></tr>
        <tr><td class="k">Tổng tiền</td><td class="v">{{ $vnd($order->total_price) }}</td></tr>
        @if($order->deposit)<tr><td class="k">Cọc khi nhận xe</td><td class="v">{{ $vnd($order->deposit) }}</td></tr>@endif
      </table>
      <p>Angel sẽ liên hệ qua số điện thoại của bạn để hẹn giờ giao/nhận xe. Hãy mang theo giấy phép lái xe và CCCD/hộ chiếu.</p>
    </div>
    <div class="footer">Angel · <a href="{{ url('/car-rentals/orders/'.$order->id) }}" style="color:#2563EB">Xem đơn thuê xe</a></div>
  </div>
</body>
</html>
