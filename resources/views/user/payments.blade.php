@extends('user.layouts.user')
@section('title', 'Thanh toán')
@section('styles')
<style>
    .pay-head h1 { margin: 0; font-size: 26px; font-weight: 700; color: #142B49; letter-spacing: -.02em; }
    .pay-head p { margin: 6px 0 0; color: #5B6B80; font-size: 14px; }
    .pay-section { margin-top: 28px; }
    .pay-section > h2 { margin: 0 0 12px; font-size: 16px; font-weight: 650; color: #142B49; }
    .pay-due-list { display: grid; gap: 12px; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); }
    .pay-due { display: flex; flex-direction: column; gap: 10px; padding: 18px; border: 1px solid #FCD34D; border-radius: 14px; background: #FFFBEB; min-width: 0; }
    .pay-due strong { color: #142B49; font-size: 15px; overflow-wrap: anywhere; }
    .pay-due small { color: #92400E; }
    .pay-due-amount { font-size: 22px; font-weight: 750; color: #1D4ED8; }
    .pay-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 10px 16px; border-radius: 10px; background: #2563EB; color: #fff; font-weight: 600; font-size: 14px; text-decoration: none; }
    .pay-btn:hover { background: #1D4ED8; }
    .pay-btn:focus-visible, .pay-link:focus-visible, .pay-page button:focus-visible { outline: 3px solid #93C5FD; outline-offset: 2px; }
    .pay-table-wrap { border: 1px solid #E2E8F0; border-radius: 14px; background: #fff; overflow-x: auto; }
    .pay-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .pay-table th { text-align: left; padding: 12px 14px; color: #5B6B80; font-weight: 600; border-bottom: 1px solid #E2E8F0; white-space: nowrap; }
    .pay-table td { padding: 13px 14px; border-bottom: 1px solid #EEF2F7; vertical-align: top; color: #142B49; }
    .pay-table tr:last-child td { border-bottom: 0; }
    .pay-money { font-weight: 650; white-space: nowrap; }
    .pay-ref { color: #64748B; font-size: 12px; overflow-wrap: anywhere; }
    .pay-state { display: inline-flex; padding: 4px 9px; border-radius: 7px; border: 1px solid #CBD5E1; background: #F1F5F9; color: #475569; font-size: 12px; font-weight: 600; }
    .pay-state[data-tone="success"] { background: #DCFCE7; color: #166534; border-color: #86EFAC; }
    .pay-state[data-tone="pending"], .pay-state[data-tone="reconciliation"] { background: #FFFBEB; color: #92400E; border-color: #FCD34D; }
    .pay-state[data-tone="failed"], .pay-state[data-tone="expired"] { background: #FEF2F2; color: #B91C1C; border-color: #FCA5A5; }
    .pay-link { color: #2563EB; font-weight: 600; text-decoration: none; white-space: nowrap; }
    .pay-link:hover { text-decoration: underline; }
    .pay-empty, .pay-message { padding: 22px; text-align: center; color: #64748B; font-size: 14px; }
    .pay-message[data-error="true"] { color: #B91C1C; }
    .pay-pager { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 12px; font-size: 13px; color: #5B6B80; }
    .pay-pager button { min-height: 38px; padding: 8px 14px; border: 1px solid #CBD5E1; border-radius: 9px; background: #fff; color: #142B49; font: inherit; cursor: pointer; }
    .pay-pager button:disabled { opacity: .5; cursor: not-allowed; }
    @media (max-width: 720px) {
        .pay-table thead { display: none; }
        .pay-table, .pay-table tbody, .pay-table tr, .pay-table td { display: block; width: 100%; }
        .pay-table tr { padding: 10px 4px; border-bottom: 1px solid #E2E8F0; }
        .pay-table tr:last-child { border-bottom: 0; }
        .pay-table td { display: flex; justify-content: space-between; gap: 14px; border: 0; padding: 5px 12px; text-align: right; }
        .pay-table td::before { content: attr(data-label); color: #64748B; text-align: left; flex: 0 0 38%; }
        .pay-money::before { font-weight: 400; }
        .pay-cell { min-width: 0; text-align: right; overflow-wrap: anywhere; }
    }
</style>
@endsection
@section('content')
<section class="pay-page" aria-labelledby="payTitle">
    <header class="pay-head">
        <h1 id="payTitle">Thanh toán</h1>
        <p>Các khoản cần trả và lịch sử giao dịch đặt phòng của riêng bạn.</p>
    </header>
    <div class="pay-section" id="payDueSection" hidden>
        <h2>Cần thanh toán</h2>
        <div class="pay-due-list" id="payDueList"></div>
    </div>
    <div class="pay-section">
        <h2>Lịch sử giao dịch</h2>
        <p class="pay-message" id="payMessage" role="status">Đang tải…</p>
        <div class="pay-table-wrap" id="payTableWrap" hidden>
            <table class="pay-table">
                <thead><tr><th>Đơn đặt phòng</th><th>Số tiền</th><th>Hình thức</th><th>Trạng thái</th><th>Thời gian</th><th><span class="sr-only">Thao tác</span></th></tr></thead>
                <tbody id="payRows"></tbody>
            </table>
        </div>
        <div class="pay-pager" id="payPager" hidden>
            <button type="button" id="payPrev">← Trang trước</button><span id="payPageInfo"></span><button type="button" id="payNext">Trang sau →</button>
        </div>
    </div>
    <div class="pay-section" id="carPaySection" hidden>
        <h2>Thuê xe</h2>
        <div class="pay-due-list" id="carDueList"></div>
        <div id="carPayList" style="margin-top:12px"></div>
    </div>
</section>
@endsection
@section('scripts')
<script>
(async () => {
    const token = localStorage.getItem('token'); if (!token) return;
    const money = (v) => new Intl.NumberFormat('vi-VN').format(Number(v)) + ' ₫', esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const L = {pending: 'Chờ thanh toán', confirmed: 'Đã thanh toán', completed: 'Hoàn tất', cancelled: 'Đã hủy', expired: 'Hết hạn giữ xe'};
    try {
        const r = await fetch('/api/cars/orders', {headers: {Accept: 'application/json', Authorization: 'Bearer ' + token}}); if (!r.ok) return;
        const rows = (await r.json()).data; if (!rows.length) return;
        document.getElementById('carPaySection').hidden = false;
        document.getElementById('carDueList').innerHTML = rows.filter((o) => o.status === 'pending').map((o) => `<div class="pay-due"><strong>${esc(o.vehicle_name)} · ${esc(o.location_name)}</strong><span>${esc(o.pickup_at.slice(0, 16))} → ${esc(o.dropoff_at.slice(0, 16))}</span><span><b>${money(o.total_price)}</b></span><a class="button" href="/car-rentals/orders/${o.id}">Thanh toán</a></div>`).join('');
        document.getElementById('carPayList').innerHTML = rows.filter((o) => o.status !== 'pending').map((o) => `<a href="/car-rentals/orders/${o.id}" style="display:flex;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid #E2E8F0;border-radius:12px;margin-bottom:8px;text-decoration:none;color:inherit;background:#fff"><span>#${o.id} · ${esc(o.vehicle_name)} · ${esc(o.pickup_at.slice(0, 10))}</span><span><b>${money(o.total_price)}</b> · ${esc(L[o.status] || o.status)}</span></a>`).join('');
    } catch {}
})();
</script>
<script>
(() => {
    const $ = id => document.getElementById(id);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = v => new Intl.NumberFormat('vi-VN', {style:'currency', currency:'VND', minimumFractionDigits: Number.isInteger(Number(v)) ? 0 : 2, maximumFractionDigits: 2}).format(Number(v));
    const when = iso => iso ? new Date(iso).toLocaleString('vi-VN', {day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit'}) : '—';
    const hold = iso => iso ? new Date(iso).toLocaleTimeString('vi-VN', {hour:'2-digit', minute:'2-digit'}) : '';
    let page = 1, last = 1, busy = false;
    function message(text, error = false) { const n = $('payMessage'); n.textContent = text; n.dataset.error = String(error); n.hidden = !text; }
    async function load() {
        if (busy) return; busy = true;
        const token = localStorage.getItem('token'); if (!token) { location.assign('/login'); return; }
        try {
            const r = await fetch('/api/payments/my?page=' + page, {headers: {Accept: 'application/json', Authorization: 'Bearer ' + token}});
            if (r.status === 401) { location.assign('/login'); return; }
            const data = await r.json(); if (!r.ok) throw new Error(data.message || 'Chưa tải được danh sách thanh toán.');
            last = data.last_page || 1; render(data.data);
        } catch (e) { message(e.message, true); } finally { busy = false; }
    }
    function render(items) {
        const due = items.filter(p => p.can_pay);
        $('payDueSection').hidden = !due.length;
        $('payDueList').innerHTML = due.map(p => `<div class="pay-due"><strong>${esc(p.hotel || 'Đặt phòng #' + p.booking_id)}</strong><span>${esc(p.check_in)} → ${esc(p.check_out)}</span><span class="pay-due-amount">${money(p.amount)}</span>${p.hold_until_utc ? `<small>Giữ phòng đến ${hold(p.hold_until_utc)}</small>` : ''}<a class="pay-btn" href="${esc(p.pay_url)}">Thanh toán ngay</a></div>`).join('');
        $('payRows').innerHTML = items.map(p => `<tr>
            <td data-label="Đơn đặt phòng"><span class="pay-cell"><strong>#${Number(p.booking_id)}</strong> · ${esc(p.hotel || '—')}<br><span class="pay-ref">${esc(p.check_in)} → ${esc(p.check_out)}</span></span></td>
            <td data-label="Số tiền" class="pay-money">${money(p.amount)}</td>
            <td data-label="Hình thức"><span class="pay-cell">${esc(p.method)}<br><span class="pay-ref">${esc(p.reference)}</span></span></td>
            <td data-label="Trạng thái"><span class="pay-state" data-tone="${esc(p.status_key)}">${esc(p.status)}</span></td>
            <td data-label="Thời gian">${when(p.paid_at || p.created_at)}</td>
            <td>${p.can_pay ? `<a class="pay-link" href="${esc(p.pay_url)}">Thanh toán</a>` : `<a class="pay-link" href="/payments/bookings/${Number(p.booking_id)}">Chi tiết</a>`}</td></tr>`).join('');
        $('payTableWrap').hidden = !items.length;
        message(items.length ? '' : 'Bạn chưa có giao dịch thanh toán nào. Khi đặt phòng, khoản cần thanh toán sẽ hiện ở đây.');
        $('payPager').hidden = last <= 1; $('payPageInfo').textContent = 'Trang ' + page + '/' + last;
        $('payPrev').disabled = page <= 1; $('payNext').disabled = page >= last;
    }
    $('payPrev').addEventListener('click', () => { if (page > 1) { page--; load(); } });
    $('payNext').addEventListener('click', () => { if (page < last) { page++; load(); } });
    load(); setInterval(() => { if (!document.hidden) load(); }, 30000);
})();
</script>
@endsection
