@extends('Layout')
@section('title', 'Đơn thuê xe')
@section('header-search', 'hidden')
@section('body-class', 'transport-body')
@push('styles')<link rel="stylesheet" href="{{ asset('css/customer-transport.css') }}?v={{ filemtime(public_path('css/customer-transport.css')) }}">@endpush
@section('content')
<div class="car-order hv-ui" data-order="{{ $orderId }}">
    <div class="car-order-card" id="car-order-card"><p>Đang tải đơn thuê xe…</p></div>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const id = document.querySelector('[data-order]').dataset.order, card = document.getElementById('car-order-card');
    const money = (v) => new Intl.NumberFormat('vi-VN').format(Number(v)) + ' ₫', esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const dmy = (s) => { const [d, t] = String(s).split(' '); const [y, m, day] = d.split('-'); return `${t.slice(0, 5)} · ${day}/${m}/${y}`; };
    const LABELS = {pending: 'Đang giữ xe · chờ thanh toán', confirmed: 'Đã xác nhận', cancelled: 'Đã hủy', expired: 'Đã hết hạn giữ xe', completed: 'Hoàn tất'};
    let order = null, timer = null;
    async function api(path, options = {}) {
        const token = localStorage.getItem('token'); if (!token) { location.assign('/login?next=' + encodeURIComponent(location.pathname)); throw new Error('login'); }
        const r = await fetch('/api' + path, {...options, headers: {Accept: 'application/json', 'Content-Type': 'application/json', Authorization: 'Bearer ' + token}});
        const data = await r.json().catch(() => ({})); if (!r.ok) { const e = new Error(data.message || 'Chưa thực hiện được.'); e.status = r.status; throw e; } return data;
    }
    function paint() {
        const o = order, pending = o.status === 'pending';
        card.innerHTML = `<span class="car-badge" data-s="${esc(o.status)}">${esc(LABELS[o.status] || o.status)}</span>
            <h1>${esc(o.vehicle_name)}</h1><p style="margin:0;color:#64748B">Đơn thuê xe #${o.id} · ${esc(o.location_name)}</p>
            ${pending ? '<div class="car-hold" id="car-hold"></div>' : ''}
            <dl><dt>Hình thức</dt><dd>${o.journey_type === 'with-driver' ? 'Có tài xế' : 'Tự lái'}</dd><dt>Nhận xe</dt><dd>${dmy(o.pickup_at)}<br><small>${esc(o.pickup_location)}</small></dd>
            <dt>Trả xe</dt><dd>${dmy(o.dropoff_at)}<br><small>${esc(o.dropoff_location)}</small></dd><dt>Thời gian thuê</dt><dd>${o.days} ngày × ${money(o.unit_price)}${o.driver_fee ? ' + tài xế ' + money(o.driver_fee) : ''}</dd>
            <dt>Người thuê</dt><dd>${esc(o.contact_name)} · ${esc(o.contact_phone)}</dd><dt>Tổng tiền</dt><dd style="font-size:20px">${money(o.total_price)}</dd>${o.deposit ? `<dt>Cọc khi nhận xe</dt><dd>${money(o.deposit)}</dd>` : ''}</dl>
            ${pending ? '<p style="font-size:13px;color:#64748B">Thanh toán trực tuyến cho thuê xe sẽ được mở ở bước tiếp theo. Xe đang được giữ cho bạn đến hết thời gian đếm ngược; Angel sẽ xác nhận đơn khi nhận được thanh toán.</p>' : ''}
            ${o.status === 'expired' ? '<p style="font-size:13px;color:#64748B">Đơn đã hết thời gian giữ xe, xe đã được trả lại cho người khác đặt. Bạn có thể đặt lại.</p>' : ''}
            <div class="car-order-actions">${['pending', 'confirmed'].includes(o.status) ? '<button type="button" class="transport-secondary" id="car-cancel">Hủy đơn</button>' : ''}<a class="transport-primary" href="/car-rentals" style="display:inline-flex;align-items:center;text-decoration:none">${o.status === 'pending' ? 'Tìm xe khác' : 'Đặt xe mới'}</a><a class="transport-secondary" href="/my-orders" style="display:inline-flex;align-items:center;text-decoration:none">Đơn của tôi</a></div>`;
        document.getElementById('car-cancel')?.addEventListener('click', async () => {
            if (!confirm('Hủy đơn thuê xe này?')) return;
            try { order = (await api('/cars/orders/' + id + '/cancel', {method: 'POST', body: '{}'})).data; paint(); } catch (e) { alert(e.message); }
        });
        tick();
    }
    function tick() {
        const hold = document.getElementById('car-hold'); if (!hold || !order || order.status !== 'pending') return;
        const left = Math.max(0, Math.ceil((Date.parse(order.expires_at.replace(' ', 'T') + '+07:00') - Date.now()) / 1000));
        hold.innerHTML = 'Chúng tôi giữ xe cho bạn! Còn <b>' + String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0') + '</b>';
        if (left === 0) load();
    }
    async function load() { try { order = (await api('/cars/orders/' + id)).data; paint(); } catch (e) { if (e.message !== 'login') card.innerHTML = '<p>' + esc(e.status === 404 ? 'Không tìm thấy đơn thuê xe này.' : e.message) + '</p><a href="/car-rentals">Đặt xe</a>'; } }
    load(); timer = setInterval(tick, 1000); setInterval(() => { if (order?.status === 'pending' && !document.hidden) load(); }, 15000);
})();
</script>
@endpush
