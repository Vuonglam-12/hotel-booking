<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 0; }
    * { margin: 0; padding: 0; }
    html, body { background: #DCE8F8; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11.5px; color: #334155; padding: 36px 0; }
    .wrap { width: 440px; margin: 0 auto; background: #ffffff; border: 1px solid #C6D5EA; border-radius: 16px; }
    .hd { background: #3F74B4; border-radius: 15px 15px 0 0; text-align: center; padding: 22px 20px 18px; }
    .hd img { width: 128px; height: auto; }
    .hd p { color: #E6F0FC; font-size: 9.5px; letter-spacing: 1.6px; margin-top: 10px; }
    .strip { height: 10px; background: #EAF1FB; }
    .in { padding: 18px 26px 6px; }
    .amount { text-align: center; padding-bottom: 14px; }
    .amount .lbl { font-size: 10px; color: #64748B; }
    .amount .val { font-size: 28px; font-weight: bold; color: #1E3A5F; margin-top: 3px; }
    .amount .badge { display: inline-block; margin-top: 8px; background: #DCFCE7; color: #166534; border-radius: 12px; padding: 3px 12px; font-size: 9.5px; font-weight: bold; }
    .tear { border-top: 2px dashed #C6D5EA; margin: 4px 0 10px; height: 0; }
    table.kv { width: 100%; border-collapse: collapse; }
    table.kv td { padding: 5px 0; font-size: 11px; vertical-align: top; }
    table.kv td.k { color: #64748B; width: 38%; }
    table.kv td.v { text-align: right; font-weight: bold; color: #1F2937; }
    .total td { padding-top: 8px; border-top: 1px solid #E2E8F0; font-size: 13px; font-weight: bold; color: #1E3A5F; }
    .ty { text-align: center; color: #6B87B0; font-size: 9.5px; padding: 8px 20px 20px; }
</style>
</head>
<body>
@php
    $vnd = fn($n) => number_format((int) $n, 0, ',', '.').' ₫';
    $dt = fn($s) => \Carbon\Carbon::parse($s)->format('H:i d/m/Y');
@endphp
<div class="wrap">
    <div class="hd">
        <img src="{{ public_path(config('brand.logo_white_url')) }}" alt="Angel">
        <p>BIÊN LAI THUÊ XE · ANGEL-XE-{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</p>
    </div>
    <div class="strip"></div>
    <div class="in">
        <div class="amount">
            <div class="lbl">Số tiền đã thanh toán</div>
            <div class="val">{{ $vnd($order->total_price) }}</div>
            <span class="badge">ĐÃ THANH TOÁN{{ $order->paid_at ? ' · '.\Carbon\Carbon::parse($order->paid_at)->format('d/m/Y') : '' }}</span>
        </div>
        <div class="tear"></div>
        <table class="kv">
            <tr><td class="k">Người thuê</td><td class="v">{{ $order->contact_name }}</td></tr>
            <tr><td class="k">Điện thoại</td><td class="v">{{ $order->contact_phone }}</td></tr>
            @if($order->contact_email)<tr><td class="k">Email</td><td class="v">{{ $order->contact_email }}</td></tr>@endif
            <tr><td class="k">Xe</td><td class="v">{{ $order->vehicle_name }}</td></tr>
            <tr><td class="k">Hình thức</td><td class="v">{{ $order->journey_type === 'with-driver' ? 'Có tài xế' : 'Tự lái' }}</td></tr>
            <tr><td class="k">Nhận xe</td><td class="v">{{ $dt($order->pickup_at) }}<br>{{ $order->pickup_location }}</td></tr>
            <tr><td class="k">Trả xe</td><td class="v">{{ $dt($order->dropoff_at) }}<br>{{ $order->dropoff_location }}</td></tr>
        </table>
        <div class="tear" style="margin-top:10px"></div>
        <table class="kv">
            <tr><td class="k">Thuê xe ({{ $order->days }} ngày × {{ $vnd($order->unit_price) }})</td><td class="v">{{ $vnd($order->days * $order->unit_price) }}</td></tr>
            @if($order->driver_fee)<tr><td class="k">Tài xế</td><td class="v">{{ $vnd($order->driver_fee) }}</td></tr>@endif
            <tr class="total"><td class="k" style="color:#1E3A5F">Tổng cộng</td><td class="v">{{ $vnd($order->total_price) }}</td></tr>
            @if($order->deposit)<tr><td class="k">Cọc khi nhận xe</td><td class="v">{{ $vnd($order->deposit) }}</td></tr>@endif
        </table>
    </div>
    <div class="ty">Cảm ơn bạn đã chọn Angel. Mang theo giấy phép lái xe và CCCD/hộ chiếu khi nhận xe.<br>Tiền cọc (nếu có) thanh toán trực tiếp khi nhận xe.</div>
</div>
</body>
</html>
