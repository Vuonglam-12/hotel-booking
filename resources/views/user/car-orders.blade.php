@extends('user.layouts.user')
@section('title', 'Đơn thuê xe của tôi')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/car-orders.css') }}?v={{ filemtime(public_path('css/car-orders.css')) }}">
@endsection
@section('content')
<section class="car-orders" id="car-orders" aria-labelledby="car-orders-title">
    <p id="car-orders-state" class="co-state" role="status">Đang tải đơn thuê xe…</p>
    <div class="co-head"><h1 id="car-orders-title">Đơn thuê xe của tôi</h1><div class="co-actions"><a class="co-btn co-btn--primary" href="/car-rentals">Thuê xe</a><a class="co-btn" href="/bookings">Lịch sử đặt phòng</a></div></div>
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
        const rows = (await r.json()).data; document.getElementById('car-orders-state').textContent = rows.length ? '' : 'Bạn chưa có đơn thuê xe nào.'; if (!rows.length) return;
        document.getElementById('car-orders-list').innerHTML = rows.map((o) => `<a class="co-card" href="/car-rentals/orders/${o.id}">
            <span><strong>${esc(o.vehicle_name)}</strong> · ${esc(o.location_name)}<br><small>${esc(o.pickup_at.slice(0, 16))} → ${esc(o.dropoff_at.slice(0, 16))} · ${o.days} ngày</small></span>
            <span style="text-align:right"><strong>${money(o.total_price)}</strong><br><small>${esc(L[o.status] || o.status)}</small></span></a>`).join('');
    } catch {}
})();
</script>
@endsection
