@extends('admin.layouts.admin')
@section('title', 'Ưu đãi')

@push('styles')
<style>
    .pm-header { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:20px; }
    .pm-title { font-size:22px; font-weight:700; color:var(--dark); }
    .pm-sub { font-size:13px; color:var(--gray); margin-top:3px; }
    .pm-card { background:#fff; border:1px solid var(--border); border-radius:16px; margin-bottom:16px; }
    .pm-card h2 { font-size:14px; font-weight:600; color:var(--dark); padding:16px 20px; border-bottom:1px solid var(--border); }
    .pm-form { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; padding:18px 20px; }
    .pm-form label { display:flex; flex-direction:column; gap:6px; font-size:12px; font-weight:600; color:var(--gray); }
    .pm-form input, .pm-form select { width:100%; min-height:38px; padding:8px 12px; border:1px solid var(--border); border-radius:10px; font-size:13px; font-weight:400; color:var(--dark); background:#fff; }
    .pm-form input:disabled { background:var(--bg); color:var(--gray); }
    .pm-form .pm-wide { grid-column:span 2; }
    .pm-form .pm-check { flex-direction:row; align-items:center; gap:8px; }
    .pm-form .pm-check input { width:auto; min-height:0; }
    .pm-form-actions { grid-column:1/-1; display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
    .pm-button { padding:8px 16px; border-radius:10px; border:1px solid var(--border); background:#fff; font-size:13px; font-weight:600; color:var(--dark); cursor:pointer; }
    .pm-button.primary { background:var(--admin-primary,#2563EB); border-color:var(--admin-primary,#2563EB); color:#fff; }
    .pm-button:disabled { opacity:.5; cursor:wait; }
    .pm-error { color:#B91C1C; font-size:13px; }
    .pm-scroll { overflow-x:auto; }
    .pm-table { width:100%; border-collapse:collapse; }
    .pm-table th { font-size:11px; font-weight:600; color:var(--gray); text-transform:uppercase; padding:10px 16px; text-align:left; border-bottom:1px solid var(--border); background:var(--bg); white-space:nowrap; }
    .pm-table td { font-size:13px; padding:13px 16px; border-bottom:1px solid var(--border); vertical-align:middle; }
    .pm-table tr:last-child td { border-bottom:none; }
    .pm-code { font-weight:700; letter-spacing:.5px; }
    .pm-muted { color:var(--gray); font-size:12px; }
    .pm-badge { display:inline-flex; padding:3px 9px; border-radius:99px; font-size:11px; font-weight:600; white-space:nowrap; }
    .pm-badge.on { background:#DCFCE7; color:#15803D; }
    .pm-badge.off { background:#F1F5F9; color:#475569; }
    .pm-badge.warn { background:#FEF9C3; color:#A16207; }
    .pm-actions { display:flex; gap:6px; flex-wrap:wrap; }
    .hs-form { grid-template-columns:minmax(0,2fr) repeat(3,minmax(0,1fr)); }
    .pm-form .hs-hotel { grid-column:auto; }
    .hs-old { color:var(--gray); text-decoration:line-through; }
    .pm-card .pm-scroll { border-top:1px solid var(--border); }
    @media(max-width:900px){ .pm-form { grid-template-columns:repeat(2,minmax(0,1fr)); } .pm-form .hs-hotel { grid-column:1/-1; } }
    @media(max-width:560px){ .pm-form, .hs-form { grid-template-columns:minmax(0,1fr); } .pm-form .pm-wide { grid-column:auto; } }
</style>
@endpush

@section('content')
<div class="pm-header">
    <div>
        <h1 class="pm-title">Ưu đãi</h1>
        <p class="pm-sub">Giảm giá theo khách sạn và mã giảm giá. Cả hai đều hiện ở trang Ưu đãi của khách.</p>
    </div>
    <a href="{{ route('offers.index') }}" class="pm-button" target="_blank" rel="noopener">Xem trang Ưu đãi</a>
</div>

<section class="pm-card" aria-labelledby="hs-title">
    <h2 id="hs-title">Khách sạn giảm giá</h2>
    <form class="pm-form hs-form" id="hs-form" novalidate>
        <label class="hs-hotel">Khách sạn<select name="hotel_id" required><option value="">Đang tải…</option></select></label>
        <label>Giảm (%)<input name="percent" type="number" min="1" max="90" step="1" placeholder="VD: 20" required></label>
        <label>Từ ngày<input name="starts_on" type="date" required></label>
        <label>Đến hết ngày<input name="ends_on" type="date" required></label>
        <div class="pm-form-actions">
            <button type="submit" class="pm-button primary" id="hs-save">Lưu giảm giá</button>
            <button type="button" class="pm-button" id="hs-cancel" hidden>Hủy sửa</button>
            <span class="pm-muted">Giảm cho các đêm khách ở trong khoảng ngày này. Khách vẫn nhập thêm được mã giảm giá.</span>
            <span class="pm-error" id="hs-error" role="alert"></span>
        </div>
    </form>
    <div class="pm-scroll">
        <table class="pm-table">
            <thead><tr><th>Khách sạn</th><th>Mức giảm</th><th>Giá từ / đêm</th><th>Các đêm được giảm</th><th>Trạng thái</th><th>Hành động</th></tr></thead>
            <tbody id="hs-rows"><tr><td colspan="6" class="pm-muted">Đang tải...</td></tr></tbody>
        </table>
    </div>
</section>

<section class="pm-card" aria-labelledby="pm-form-title">
    <h2 id="pm-form-title">Tạo mã giảm giá</h2>
    <form class="pm-form" id="pm-form" novalidate>
        <label>Mã (viết liền, không dấu)<input name="code" maxlength="30" autocomplete="off" placeholder="VD: HE2027" required></label>
        <label class="pm-wide">Tên chương trình<input name="name" maxlength="120" placeholder="VD: Ưu đãi hè 2027" required></label>
        <label>Dùng tại<select name="hotel_id"><option value="">Mọi khách sạn</option></select></label>
        <label>Kiểu giảm<select name="discount_type"><option value="percent">Theo phần trăm (%)</option><option value="amount">Số tiền cố định (đ)</option></select></label>
        <label><span id="pm-value-label">Phần trăm giảm (%)</span><input name="discount_value" type="number" min="1" step="1" required></label>
        <label>Giảm tối đa (đ)<input name="max_discount" type="number" min="1000" step="1000" placeholder="Bỏ trống: không giới hạn"></label>
        <label>Đơn tối thiểu (đ)<input name="min_order" type="number" min="0" step="1000" placeholder="0"></label>
        <label>Tổng số lượt dùng<input name="usage_limit" type="number" min="1" step="1" placeholder="Bỏ trống: không giới hạn"></label>
        <label>Ngày bắt đầu<input name="starts_on" type="date"></label>
        <label>Ngày hết hạn<input name="ends_on" type="date"></label>
        <label class="pm-check"><input name="first_booking_only" type="checkbox"> Chỉ cho lần đặt phòng đầu tiên</label>
        <div class="pm-form-actions">
            <button type="submit" class="pm-button primary" id="pm-save">Tạo mã</button>
            <button type="button" class="pm-button" id="pm-cancel" hidden>Hủy sửa</button>
            <span class="pm-error" id="pm-error" role="alert"></span>
        </div>
    </form>
</section>

<section class="pm-card" aria-labelledby="pm-list-title">
    <h2 id="pm-list-title">Danh sách mã</h2>
    <div class="pm-scroll">
        <table class="pm-table">
            <thead><tr><th>Mã</th><th>Mức giảm</th><th>Điều kiện</th><th>Thời gian</th><th>Đã dùng</th><th>Trạng thái</th><th>Hành động</th></tr></thead>
            <tbody id="pm-rows"><tr><td colspan="7" class="pm-muted">Đang tải...</td></tr></tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const $ = id => document.getElementById(id);
    const form = $('pm-form'), field = name => form.elements[name];
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = v => new Intl.NumberFormat('vi-VN').format(Number(v)) + 'đ';
    const date = v => v ? v.split('-').reverse().join('/') : '';
    const today = new Intl.DateTimeFormat('en-CA', {timeZone:'Asia/Ho_Chi_Minh'}).format(new Date());
    let rows = [], editing = null;

    function syncType() {
        const percent = field('discount_type').value === 'percent';
        $('pm-value-label').textContent = percent ? 'Phần trăm giảm (%)' : 'Số tiền giảm (đ)';
        field('max_discount').disabled = !percent;
        if (!percent) field('max_discount').value = '';
    }

    function reset() {
        editing = null;
        form.reset();
        field('code').disabled = false;
        $('pm-form-title').textContent = 'Tạo mã giảm giá';
        $('pm-save').textContent = 'Tạo mã';
        $('pm-cancel').hidden = true;
        $('pm-error').textContent = '';
        syncType();
    }

    function edit(row) {
        reset();
        editing = row.id;
        for (const name of ['code', 'name', 'hotel_id', 'discount_type', 'starts_on', 'ends_on', 'usage_limit']) field(name).value = row[name] ?? '';
        for (const name of ['discount_value', 'max_discount', 'min_order']) field(name).value = row[name] === null ? '' : Number(row[name]);
        field('first_booking_only').checked = Boolean(Number(row.first_booking_only));
        field('code').disabled = true;
        $('pm-form-title').textContent = 'Sửa mã ' + row.code;
        $('pm-save').textContent = 'Lưu thay đổi';
        $('pm-cancel').hidden = false;
        syncType();
        form.scrollIntoView({block:'start', behavior:'smooth'});
    }

    function state(row) {
        if (!Number(row.active)) return ['off', 'Tạm dừng'];
        if (row.ends_on && row.ends_on < today) return ['off', 'Hết hạn'];
        if (row.usage_limit !== null && row.used >= row.usage_limit) return ['off', 'Hết lượt'];
        if (row.starts_on && row.starts_on > today) return ['warn', 'Chưa bắt đầu'];
        return ['on', 'Đang chạy'];
    }

    function paint() {
        $('pm-rows').innerHTML = rows.length ? rows.map(row => {
            const [tone, label] = state(row);
            const conditions = [Number(row.min_order) > 0 ? 'Đơn từ ' + money(row.min_order) : 'Không yêu cầu tối thiểu'];
            if (Number(row.first_booking_only)) conditions.push('Lần đặt đầu tiên');
            if (row.hotel_name) conditions.unshift('Chỉ tại ' + row.hotel_name);
            const period = [row.starts_on ? 'Từ ' + date(row.starts_on) : '', row.ends_on ? 'Đến ' + date(row.ends_on) : 'Không thời hạn'].filter(Boolean).join('<br>');
            return `<tr><td><span class="pm-code">${esc(row.code)}</span><br><span class="pm-muted">${esc(row.name)}</span></td><td>${esc(row.headline)}</td><td>${conditions.map(esc).join('<br>')}</td><td>${period}</td><td>${Number(row.used)} / ${row.usage_limit === null ? '∞' : Number(row.usage_limit)}</td><td><span class="pm-badge ${tone}">${label}</span></td><td><div class="pm-actions"><button type="button" class="pm-button" data-edit="${Number(row.id)}">Sửa</button><button type="button" class="pm-button" data-toggle="${Number(row.id)}">${Number(row.active) ? 'Tạm dừng' : 'Bật lại'}</button></div></td></tr>`;
        }).join('') : '<tr><td colspan="7" class="pm-muted">Chưa có mã giảm giá nào.</td></tr>';
    }

    async function api(url, options) {
        const response = await adminApi(url, options);
        const data = await response.json().catch(() => null);
        if (!response.ok) throw new Error(Object.values(data?.errors || {}).flat().join(' ') || data?.message || 'Chưa thể xử lý. Vui lòng thử lại.');
        return data;
    }

    async function load() {
        try { rows = await api('/promotions'); paint(); }
        catch (error) { $('pm-rows').innerHTML = `<tr><td colspan="7" class="pm-error">${esc(error.message)}</td></tr>`; }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const value = name => field(name).value.trim() === '' ? null : field(name).value.trim();
        const body = {code: field('code').value.trim()};
        for (const name of ['name', 'hotel_id', 'discount_type', 'discount_value', 'max_discount', 'min_order', 'starts_on', 'ends_on', 'usage_limit']) body[name] = value(name);
        body.first_booking_only = field('first_booking_only').checked;
        $('pm-save').disabled = true;
        $('pm-error').textContent = '';
        try {
            const result = await api(editing ? '/promotions/' + editing : '/promotions', {method: editing ? 'PUT' : 'POST', body: JSON.stringify(body)});
            reset();
            adminToast(result.message, 4000, 'success');
            await load();
        } catch (error) { $('pm-error').textContent = error.message; }
        finally { $('pm-save').disabled = false; }
    });

    $('pm-rows').addEventListener('click', async event => {
        const button = event.target.closest('button');
        if (!button) return;
        const row = rows.find(item => Number(item.id) === Number(button.dataset.edit || button.dataset.toggle));
        if (!row) return;
        if (button.dataset.edit) { edit(row); return; }
        button.disabled = true;
        try { adminToast((await api('/promotions/' + row.id + '/toggle', {method:'PUT'})).message, 4000, 'success'); await load(); }
        catch (error) { adminToast(error.message, 4000, 'error'); button.disabled = false; }
    });

    // ── Khách sạn giảm giá ──
    const saleForm = $('hs-form'), saleField = name => saleForm.elements[name];
    let sales = [];

    function resetSale() {
        saleForm.reset();
        saleField('hotel_id').disabled = false;
        saleField('starts_on').value = today;
        $('hs-title').textContent = 'Khách sạn giảm giá';
        $('hs-save').textContent = 'Lưu giảm giá';
        $('hs-cancel').hidden = true;
        $('hs-error').textContent = '';
    }

    function paintSales() {
        $('hs-rows').innerHTML = sales.length ? sales.map(row => {
            const [tone, label] = row.ends_on < today ? ['off', 'Đã hết'] : row.starts_on > today ? ['warn', 'Chưa bắt đầu'] : ['on', 'Đang giảm'];
            const price = row.price ? `<span class="hs-old">${money(row.price)}</span><br><strong>${money(Math.round(row.price * (100 - row.percent) / 100))}</strong>` : '<span class="pm-muted">Chưa có giá phòng</span>';
            return `<tr><td><strong>${esc(row.hotel_name)}</strong></td><td>-${Number(row.percent)}%</td><td>${price}</td><td>${date(row.starts_on)} – ${date(row.ends_on)}</td><td><span class="pm-badge ${tone}">${label}</span></td><td><div class="pm-actions"><button type="button" class="pm-button" data-sale-edit="${Number(row.id)}">Sửa</button><button type="button" class="pm-button" data-sale-remove="${Number(row.id)}">Bỏ giảm</button></div></td></tr>`;
        }).join('') : '<tr><td colspan="6" class="pm-muted">Chưa có khách sạn nào giảm giá.</td></tr>';
    }

    async function loadSales() {
        try {
            const data = await api('/hotel-sales'), select = saleField('hotel_id'), chosen = select.value;
            select.innerHTML = '<option value="">Chọn khách sạn…</option>' + data.hotels.map(hotel => `<option value="${Number(hotel.id)}">${esc(hotel.name)}</option>`).join('');
            select.value = chosen;
            // Ô "Dùng tại" của mã giảm giá dùng chung danh sách khách sạn.
            const scope = field('hotel_id'), scoped = scope.value;
            scope.innerHTML = '<option value="">Mọi khách sạn</option>' + data.hotels.map(hotel => `<option value="${Number(hotel.id)}">${esc(hotel.name)}</option>`).join('');
            scope.value = scoped;
            sales = data.sales;
            paintSales();
        } catch (error) { $('hs-rows').innerHTML = `<tr><td colspan="6" class="pm-error">${esc(error.message)}</td></tr>`; }
    }

    saleForm.addEventListener('submit', async event => {
        event.preventDefault();
        const body = Object.fromEntries(['hotel_id', 'percent', 'starts_on', 'ends_on'].map(name => [name, saleField(name).value.trim()]));
        $('hs-save').disabled = true;
        $('hs-error').textContent = '';
        try {
            const result = await api('/hotel-sales', {method: 'POST', body: JSON.stringify(body)});
            resetSale();
            adminToast(result.message, 4000, 'success');
            await loadSales();
        } catch (error) { $('hs-error').textContent = error.message; }
        finally { $('hs-save').disabled = false; }
    });

    $('hs-rows').addEventListener('click', async event => {
        const button = event.target.closest('button');
        if (!button) return;
        const row = sales.find(item => Number(item.id) === Number(button.dataset.saleEdit || button.dataset.saleRemove));
        if (!row) return;
        if (button.dataset.saleEdit) {
            resetSale();
            for (const name of ['hotel_id', 'percent', 'starts_on', 'ends_on']) saleField(name).value = row[name];
            saleField('hotel_id').disabled = true;
            $('hs-title').textContent = 'Sửa giảm giá: ' + row.hotel_name;
            $('hs-save').textContent = 'Lưu thay đổi';
            $('hs-cancel').hidden = false;
            saleForm.scrollIntoView({block:'center', behavior:'smooth'});
            return;
        }
        if (!await adminConfirm({title:'Bỏ giảm giá?', message:`“${row.hotel_name}” sẽ trở về giá thường. Các đơn đã đặt giữ nguyên giá.`, confirmText:'Bỏ giảm giá'})) return;
        button.disabled = true;
        try { adminToast((await api('/hotel-sales/' + row.id, {method:'DELETE'})).message, 4000, 'success'); resetSale(); await loadSales(); }
        catch (error) { adminToast(error.message, 4000, 'error'); button.disabled = false; }
    });
    $('hs-cancel').addEventListener('click', resetSale);
    resetSale();
    loadSales();

    field('discount_type').addEventListener('change', syncType);
    $('pm-cancel').addEventListener('click', reset);
    syncType();
    load();
})();
</script>
@endpush
