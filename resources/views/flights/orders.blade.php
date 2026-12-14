@extends('user.layouts.user')
@section('title', 'Vé máy bay của tôi')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/flight-airline-brand.css') }}?v={{ filemtime(public_path('css/flight-airline-brand.css')) }}">
<link rel="stylesheet" href="{{ asset('css/flights.css') }}?v={{ filemtime(public_path('css/flights.css')) }}">
@endsection
@section('content')
<div class="flight-orders" data-flight-orders>
    <div class="fl-page-head">
        <h1>Vé máy bay của tôi</h1>
        <div class="fl-actions"><a class="fl-btn fl-btn--primary" href="{{ route('flights.index') }}">Tìm chuyến bay</a><a class="fl-btn" href="/bookings">Lịch sử đặt phòng</a></div>
    </div>
    <p id="flight-orders-state" class="fl-state" role="status"></p>
    <div id="flight-orders-list"></div>
    <div id="flight-orders-pages" class="fl-actions"></div>
</div>
<section class="flight-orders" id="car-orders" style="margin-top:34px" aria-labelledby="car-orders-title" hidden>
    <div class="fl-page-head"><h2 id="car-orders-title" style="margin:0;font-size:22px">Đơn thuê xe của tôi</h2><div class="fl-actions"><a class="fl-btn fl-btn--primary" href="/car-rentals">Thuê xe</a></div></div>
    <div id="car-orders-list"></div>
</section>
@endsection
@section('scripts')
<script>
(async () => {
    const token = localStorage.getItem('token'); if (!token) return;
    const money = (v) => new Intl.NumberFormat('vi-VN').format(Number(v)) + ' ₫', esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const L = {pending: 'Đang giữ xe', confirmed: 'Đã xác nhận', completed: 'Hoàn tất', cancelled: 'Đã hủy', expired: 'Hết hạn giữ xe'};
    try {
        const r = await fetch('/api/cars/orders', {headers: {Accept: 'application/json', Authorization: 'Bearer ' + token}}); if (!r.ok) return;
        const rows = (await r.json()).data; if (!rows.length) return;
        document.getElementById('car-orders').hidden = false;
        document.getElementById('car-orders-list').innerHTML = rows.map((o) => `<a class="fl-card" href="/car-rentals/orders/${o.id}" style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:14px 16px;margin-bottom:10px;border:1px solid #E2E8F0;border-radius:14px;text-decoration:none;color:inherit;background:#fff">
            <span><strong>${esc(o.vehicle_name)}</strong> · ${esc(o.location_name)}<br><small>${esc(o.pickup_at.slice(0, 16))} → ${esc(o.dropoff_at.slice(0, 16))} · ${o.days} ngày</small></span>
            <span style="text-align:right"><strong>${money(o.total_price)}</strong><br><small>${esc(L[o.status] || o.status)}</small></span></a>`).join('');
    } catch {}
})();
</script>
<script src="{{ asset('js/flight-airline-brand.js') }}?v={{ filemtime(public_path('js/flight-airline-brand.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/angel-sheet.css') }}?v={{ filemtime(public_path('css/angel-sheet.css')) }}">
<script src="{{ asset('js/angel-sheet.js') }}?v={{ filemtime(public_path('js/angel-sheet.js')) }}" defer></script>
<script src="{{ asset('js/flight-orders.js') }}?v={{ filemtime(public_path('js/flight-orders.js')) }}" defer></script>
@endsection
