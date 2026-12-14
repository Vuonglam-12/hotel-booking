@extends('Layout')
@section('title', 'Đơn thuê xe')
@section('header-search', 'hidden')
@section('body-class', 'transport-body')
@push('styles')<link rel="stylesheet" href="{{ asset('css/customer-transport.css') }}?v={{ filemtime(public_path('css/customer-transport.css')) }}">@endpush
@push('scripts')<script src="{{ asset('vendor/qrcode-generator/qrcode.js') }}"></script>@endpush
@section('content')
<div class="car-order hv-ui" data-order="{{ $orderId }}">
    <div class="car-order-card" id="car-order-card"><p>Đang tải đơn thuê xe…</p></div>
    <section class="car-order-card car-pay" id="car-pay" style="margin-top:16px" hidden aria-labelledby="car-pay-title">
        <h2 id="car-pay-title" style="margin:0 0 4px;font-size:20px">Quét mã QR để thanh toán</h2>
        <p id="car-pay-msg" role="status" style="margin:0 0 12px;color:#64748B;font-size:14px"></p>
        <div class="car-pay-body" id="car-pay-body" hidden>
            <div class="car-pay-qr" id="car-pay-qr" role="img" aria-label="Mã QR thanh toán"></div>
            <dl class="car-pay-info">
                <div><dt>Số tiền</dt><dd><span id="cp-amount"></span></dd></div><div><dt>Ngân hàng</dt><dd id="cp-bank"></dd></div>
                <div><dt>Số tài khoản</dt><dd><span id="cp-account"></span> <button type="button" class="car-copy" data-copy="cp-account">Sao chép</button></dd></div>
                <div><dt>Chủ tài khoản</dt><dd id="cp-name"></dd></div><div><dt>Nội dung</dt><dd><span id="cp-desc"></span> <button type="button" class="car-copy" data-copy="cp-desc">Sao chép</button></dd></div>
            </dl>
        </div>
        <button type="button" class="transport-secondary" id="car-pay-new" hidden>Tạo mã QR mới</button>
    </section>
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
            ${o.status === 'confirmed' ? '<p style="font-size:14px;color:#166534">Đã nhận thanh toán. Angel sẽ liên hệ qua số điện thoại bạn để hẹn giờ giao/nhận xe. Hãy mang theo giấy phép lái xe và CCCD/hộ chiếu khi nhận xe.</p>' : ''}${o.payment_issue ? '<p style="font-size:13px;color:#B91C1C">' + esc(o.payment_issue) + '</p>' : ''}
            ${o.status === 'expired' ? '<p style="font-size:13px;color:#64748B">Đơn đã hết thời gian giữ xe, xe đã được trả lại cho người khác đặt. Bạn có thể đặt lại.</p>' : ''}
            <div class="car-order-actions">${['confirmed', 'completed'].includes(o.status) ? '<button type="button" class="transport-secondary" id="car-receipt">Tải biên lai PDF</button>' : ''}${['pending', 'confirmed'].includes(o.status) ? '<button type="button" class="transport-secondary" id="car-cancel">Hủy đơn</button>' : ''}<a class="transport-primary" href="/car-rentals" style="display:inline-flex;align-items:center;text-decoration:none">${o.status === 'pending' ? 'Tìm xe khác' : 'Đặt xe mới'}</a><a class="transport-secondary" href="/my-orders" style="display:inline-flex;align-items:center;text-decoration:none">Đơn của tôi</a></div>`;
        document.getElementById('car-receipt')?.addEventListener('click', async () => {
            try {
                const r = await fetch('/api/cars/orders/' + id + '/invoice', {headers: {Authorization: 'Bearer ' + localStorage.getItem('token')}});
                if (!r.ok) throw new Error((await r.json().catch(() => ({}))).message || 'Chưa tải được biên lai.');
                const link = Object.assign(document.createElement('a'), {href: URL.createObjectURL(await r.blob()), download: 'ANGEL-bien-lai-thue-xe-' + id + '.pdf'});
                link.click(); setTimeout(() => URL.revokeObjectURL(link.href), 5000);
            } catch (e) { alert(e.message); }
        });
        document.getElementById('car-cancel')?.addEventListener('click', async () => {
            if (!confirm('Hủy đơn thuê xe này?')) return;
            try { order = (await api('/cars/orders/' + id + '/cancel', {method: 'POST', body: '{}'})).data; paint(); } catch (e) { alert(e.message); }
        });
        tick(); syncPay();
    }
    function tick() {
        const hold = document.getElementById('car-hold'); if (!hold || !order || order.status !== 'pending') return;
        const left = Math.max(0, Math.ceil((Date.parse(order.expires_at.replace(' ', 'T') + '+07:00') - Date.now()) / 1000));
        hold.innerHTML = 'Chúng tôi giữ xe cho bạn! Còn <b>' + String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0') + '</b>';
        if (left === 0) load();
    }
    async function load() { try { order = (await api('/cars/orders/' + id)).data; paint(); } catch (e) { if (e.message !== 'login') card.innerHTML = '<p>' + esc(e.status === 404 ? 'Không tìm thấy đơn thuê xe này.' : e.message) + '</p><a href="/car-rentals">Đặt xe</a>'; } }
    // ---- Thanh toán QR payOS -----------------------------------------------------------------------------------------------------
    const params = new URLSearchParams(location.search), returning = params.get('payos') === 'return', pay = document.getElementById('car-pay');
    let link = null, payBusy = false, payStarted = false, payOff = false, polling = false;
    const open = (l) => !!l && ['PENDING', 'PROCESSING', 'UNDERPAID'].includes(l.status) && Date.parse(l.expires_at_utc) > Date.now();
    const BANKS = {'970422': 'MB Bank', '970436': 'Vietcombank', '970407': 'Techcombank', '970415': 'VietinBank', '970418': 'BIDV', '970405': 'Agribank', '970416': 'ACB', '970403': 'Sacombank', '970432': 'VPBank', '970423': 'TPBank'};
    function drawPay() {
        const msg = document.getElementById('car-pay-msg'), body = document.getElementById('car-pay-body');
        if (!open(link)) { body.hidden = true; document.getElementById('car-pay-new').hidden = !(order?.status === 'pending'); msg.textContent = 'Mã QR đã hết hạn hoặc bị hủy. Bấm "Tạo mã QR mới" để trả tiếp.'; return; }
        const q = window.qrcode(0, 'M'); q.addData(link.qr_code); q.make(); const box = document.getElementById('car-pay-qr'); box.innerHTML = q.createSvgTag({cellSize: 4, margin: 2, scalable: true}); const s = box.querySelector('svg'); if (s) { s.removeAttribute('width'); s.removeAttribute('height'); }
        document.getElementById('cp-amount').textContent = money(link.amount); document.getElementById('cp-bank').textContent = BANKS[link.bank_bin] || link.bank_bin || '—';
        document.getElementById('cp-account').textContent = link.account_number || '—'; document.getElementById('cp-name').textContent = link.account_name || '—'; document.getElementById('cp-desc').textContent = link.description;
        body.hidden = false; document.getElementById('car-pay-new').hidden = true; msg.textContent = 'Mở app ngân hàng, quét mã QR, kiểm tra số tiền rồi xác nhận. Trang tự cập nhật khi tiền về.';
    }
    async function startPay(force = false) {
        if (payBusy || payOff) return; payBusy = true; const msg = document.getElementById('car-pay-msg');
        try { link = await api('/cars/orders/' + id + '/payos', {method: 'POST', body: '{}'}); drawPay(); }
        catch (e) { if (e.status === 503) { payOff = true; msg.textContent = 'Thanh toán QR tự động chưa được bật. Angel sẽ xác nhận đơn thủ công sau khi nhận được thanh toán; xe được giữ đến hết thời gian đếm ngược.'; } else msg.textContent = e.message; }
        finally { payBusy = false; }
    }
    function syncPay() {
        const pending = order?.status === 'pending'; pay.hidden = !pending && order?.status !== 'confirmed';
        if (order?.status === 'confirmed') { pay.hidden = true; return; }
        if (pending && !payStarted) { payStarted = true; pay.hidden = false; startPay(); if (params.get('payos') === 'cancel') document.getElementById('car-pay-msg').textContent = 'Bạn đã hủy thanh toán. Quét mã QR bên dưới nếu muốn trả tiếp.'; }
        if (pending && !polling && !payOff) { polling = true; const loop = async () => { if (order?.status !== 'pending') { polling = false; return; }
            if (link && !document.hidden) { try { const r = await api('/cars/orders/' + id + '/payos' + (returning ? '?fresh=1' : '')); if (r.link) { link = r.link; } if (r.order_status !== 'pending') { await load(); polling = false; return; } } catch {} }
            setTimeout(loop, returning ? 1500 : 2500); }; setTimeout(loop, 1500); }
    }
    document.getElementById('car-pay-new').addEventListener('click', () => startPay(true));
    document.addEventListener('click', async (e) => { const b = e.target.closest('[data-copy]'); if (!b) return; const t = document.getElementById(b.dataset.copy).textContent; try { await navigator.clipboard.writeText(t); } catch {} const old = b.textContent; b.textContent = 'Đã chép'; setTimeout(() => { b.textContent = old; }, 1500); });
    load(); timer = setInterval(tick, 1000); setInterval(() => { if (order?.status === 'pending' && !document.hidden) load(); }, 15000);
})();
</script>
@endpush
