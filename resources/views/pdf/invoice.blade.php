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
    table.kv td.v small, table.kv td.k small { font-weight: normal; color: #64748B; font-size: 9px; }
    .discount td { color: #15803D; }
    .total td { padding-top: 8px; border-top: 1px solid #E2E8F0; font-size: 13px; font-weight: bold; color: #1E3A5F; }
    .ty { text-align: center; color: #6B87B0; font-size: 9.5px; padding: 8px 20px 20px; }
</style>
</head>
<body>
@php
    $bookingConfirmation = str_starts_with($invoice->invoice_no, 'DEMO-');
    try { $guestInfo = app(\App\Services\BookingGuestService::class)->get(\App\Support\LocalBookingDemo::connection(), (int) $booking->id); } catch (\Throwable) { $guestInfo = null; }
    $billName = $guestInfo ? trim($guestInfo['last_name'].' '.$guestInfo['given_name']) : '—'; // không lấy tên tài khoản đăng nhập
    $billEmail = $guestInfo['email'] ?? $booking->customer->email;
    $billPhone = $guestInfo['phone'] ?? ($booking->customer->phone ?? 'N/A');
    $displayNumber = $bookingConfirmation ? 'ANGEL-HD-'.str_pad((string)$booking->id,6,'0',STR_PAD_LEFT) : $invoice->invoice_no;
    $vnd = fn($n) => number_format($n, 0, ',', '.').' ₫';
@endphp
<div class="wrap">
    <div class="hd">
        <img src="{{ public_path(config('brand.logo_white_url')) }}" alt="Angel">
        <p>BIÊN LAI THANH TOÁN · {{ $displayNumber }}</p>
    </div>
    <div class="strip"></div>
    <div class="in">
        <div class="amount">
            <div class="lbl">Số tiền đã thanh toán</div>
            <div class="val">{{ $vnd($invoice->total) }}</div>
            <span class="badge">ĐÃ THANH TOÁN · {{ $invoice->issued_at->format('d/m/Y') }}</span>
        </div>
        <div class="tear"></div>
        <table class="kv">
            <tr><td class="k">Người lưu trú</td><td class="v">{{ $billName }}</td></tr>
            <tr><td class="k">Email</td><td class="v">{{ $billEmail }}</td></tr>
            <tr><td class="k">Điện thoại</td><td class="v">{{ $billPhone }}</td></tr>
            <tr><td class="k">Khách sạn</td><td class="v">{{ $booking->hotel->name }}</td></tr>
            <tr><td class="k">Địa chỉ</td><td class="v">{{ $booking->hotel->address }}</td></tr>
            <tr><td class="k">Nhận → Trả phòng</td><td class="v">{{ \Carbon\Carbon::parse($booking->check_in)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($booking->check_out)->format('d/m/Y') }}</td></tr>
            <tr><td class="k">Mã đặt phòng</td><td class="v">#{{ $booking->id }}</td></tr>
            <tr><td class="k">Ngày xuất</td><td class="v">{{ $invoice->issued_at->format('d/m/Y H:i') }}</td></tr>
        </table>
        <div class="tear" style="margin-top:10px"></div>
        <table class="kv">
            @foreach($booking->bookingRooms as $br)
            @php($savedNights = app(\App\Services\RoomPricingService::class)->snapshot((int)$br->id))
            @if(count($savedNights))
            @foreach($savedNights as $night)
            <tr>
                <td class="k">{{ $br->roomType->name }}<br>{{ \Carbon\Carbon::parse($night['date'])->format('d/m/Y') }} × {{ $br->quantity }} phòng
                    @if($night['base_price'] !== null && $night['surcharge'] !== null)
                    <br><small>Giá cơ bản {{ number_format($night['base_price'], 0, ',', '.') }} ₫<br>Phụ thu +{{ number_format($night['surcharge'], 0, ',', '.') }} ₫</small>
                    @elseif($night['source'] === 'sale' && !empty($night['label']))
                    <br><small style="color:#b91c1c;">{{ $night['label'] }}</small>
                    @endif
                </td>
                <td class="v">{{ $vnd($night['unit_price'] * $br->quantity) }}<br><small>{{ $vnd($night['unit_price']) }} / phòng</small></td>
            </tr>
            @endforeach
            @else
            <tr>
                <td class="k">{{ $br->roomType->name }}@if($br->room) — Phòng {{ $br->room->room_number }}@endif<br>
                    <small>{{ $br->quantity }} phòng × {{ $br->nights }} đêm</small></td>
                <td class="v">{{ number_format($br->price_at_booking * $br->nights * $br->quantity, 0, ',', '.') }} ₫<br><small>{{ number_format($br->price_at_booking, 0, ',', '.') }} ₫ / đêm</small></td>
            </tr>
            @endif
            @endforeach
            @if($invoice->discount > 0)
            <tr class="discount"><td class="k" style="color:#15803D">Giảm giá</td><td class="v" style="color:#15803D">-{{ $vnd($invoice->discount) }}</td></tr>
            @endif
            <tr class="total"><td class="k" style="color:#1E3A5F;font-size:13px">Tổng cộng</td><td class="v" style="color:#1E3A5F;font-size:13px">{{ $vnd($invoice->total) }}</td></tr>
        </table>
    </div>
    <div class="ty">Cảm ơn quý khách đã tin chọn Angel<br>Tài liệu được tạo tự động — {{ now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</div>
</div>
</body>
</html>
