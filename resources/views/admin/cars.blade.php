@extends('admin.layouts.admin')
@section('title', 'Quản lý thuê xe')

@push('styles')
<style>
    .car-admin-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px}
    .car-admin-title{font-size:22px;font-weight:700;color:var(--dark)}.car-admin-sub{font-size:13px;color:var(--gray);margin-top:3px}
    .car-tabs{display:flex;gap:8px;margin-bottom:16px}.car-tabs button{padding:8px 16px;border:1px solid var(--border);border-radius:10px;background:#fff;font:inherit;font-size:13px;font-weight:600;cursor:pointer}
    .car-tabs button[aria-selected="true"]{background:var(--blue);border-color:var(--blue);color:#fff}
    .car-card{background:#fff;border:1px solid var(--border);border-radius:16px;overflow:hidden}.car-table{width:100%;border-collapse:collapse}
    .car-table th{font-size:11px;font-weight:600;color:var(--gray);text-transform:uppercase;letter-spacing:.4px;padding:10px 14px;text-align:left;border-bottom:1px solid var(--border)}
    .car-table td{font-size:13px;padding:12px 14px;border-bottom:1px solid rgba(226,232,240,.6);vertical-align:middle}.car-table tr:last-child td{border-bottom:0}
    .car-pill{display:inline-flex;padding:2px 10px;border-radius:99px;font-size:12px;font-weight:600;background:#F1F5F9;color:#475569}
    .car-pill[data-s="confirmed"],.car-pill[data-s="active"],.car-pill[data-s="completed"]{background:#DCFCE7;color:#166534}.car-pill[data-s="pending"]{background:#FEF3C7;color:#92400E}
    .car-pill[data-s="cancelled"],.car-pill[data-s="expired"],.car-pill[data-s="inactive"]{background:#FEE2E2;color:#B91C1C}
    .car-actions{display:flex;gap:6px;flex-wrap:wrap}.car-dlg{width:min(680px,calc(100vw - 24px));border:0;border-radius:16px;padding:0}.car-dlg::backdrop{background:rgb(15 23 42/55%)}
    .car-dlg form{padding:20px}.car-dlg h2{margin:0 0 12px;font-size:18px}.car-dlg-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px 12px}
    .car-dlg label{display:block;font-size:12px;font-weight:600;color:var(--gray);margin-bottom:3px}.car-dlg input,.car-dlg select{width:100%;padding:8px 10px;border:1px solid var(--border);border-radius:9px;font:inherit;font-size:13px}
    .car-dlg-err{margin:10px 0 0;color:#B91C1C;font-size:13px}.car-dlg-foot{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}
</style>
@endpush

@section('content')
<div class="car-admin-head">
    <div><h1 class="car-admin-title">Quản lý thuê xe</h1><div class="car-admin-sub">Đội xe cho thuê theo thành phố và các đơn thuê xe của khách.</div></div>
    <button type="button" class="btn-action btn-approve" id="addCar">+ Thêm xe</button>
</div>
<div class="car-tabs" role="tablist"><button type="button" role="tab" id="tabFleet" aria-selected="true">Đội xe</button><button type="button" role="tab" id="tabOrders" aria-selected="false">Đơn thuê xe</button><button type="button" role="tab" id="tabPricing" aria-selected="false">Giá &amp; tùy chọn</button></div>

<div class="car-card" id="fleetPane"><table class="car-table"><thead><tr><th>Xe</th><th>Thành phố</th><th>Loại</th><th>Giá/ngày</th><th>Tài xế/ngày</th><th>Số xe</th><th>Trạng thái</th><th></th></tr></thead><tbody id="fleetBody"><tr><td colspan="8">Đang tải…</td></tr></tbody></table></div>
<div class="car-card" id="ordersPane" hidden>
    <div style="padding:12px 14px;border-bottom:1px solid var(--border)"><select id="orderStatus" aria-label="Lọc trạng thái"><option value="">Tất cả trạng thái</option><option value="pending">Đang giữ xe</option><option value="confirmed">Đã xác nhận</option><option value="completed">Hoàn tất</option><option value="cancelled">Đã hủy</option><option value="expired">Hết hạn</option></select></div>
    <table class="car-table"><thead><tr><th>#</th><th>Khách</th><th>Xe</th><th>Nhận → Trả</th><th>Tổng</th><th>Trạng thái</th><th></th></tr></thead><tbody id="orderBody"><tr><td colspan="7">Đang tải…</td></tr></tbody></table>
</div>


<div id="pricingPane" hidden>
    <div class="car-card" style="margin-bottom:16px"><div style="padding:12px 14px;font-weight:700">Tùy chọn thêm khi đặt xe</div>
        <table class="car-table"><thead><tr><th>Tùy chọn</th><th>Giá (₫)</th><th>Tính theo</th><th>Tối đa</th><th>Đang bán</th><th></th></tr></thead><tbody id="extraBody"><tr><td colspan="6">Đang tải…</td></tr></tbody></table></div>
    <div class="car-card"><div style="padding:12px 14px;display:flex;justify-content:space-between;align-items:center;gap:10px"><b>Phụ thu theo thời điểm (cuối tuần, lễ, Tết)</b><button type="button" class="btn-action btn-approve" id="addRule">+ Thêm quy tắc</button></div>
        <table class="car-table"><thead><tr><th>Tên</th><th>Loại</th><th>Phụ thu</th><th>Khoảng ngày</th><th>Đang áp dụng</th><th></th></tr></thead><tbody id="ruleBody"></tbody></table>
        <p style="padding:10px 14px;margin:0;font-size:12px;color:var(--gray)">Mỗi ngày thuê chỉ áp quy tắc có % cao nhất (không cộng dồn). Phụ thu tính trên giá thuê một ngày của xe.</p></div>
</div>

<dialog class="car-dlg" id="docDlg"><form method="dialog" style="padding:20px"><h2 id="docTitle">Giấy tờ người thuê</h2><div id="docBody"></div><div class="car-dlg-foot"><button type="button" class="btn-action" id="docClose">Đóng</button></div></form></dialog>
<dialog class="car-dlg" id="ruleDlg"><form id="ruleForm" method="dialog"><h2>Quy tắc phụ thu</h2><div class="car-dlg-grid"><div><label for="r-name">Tên</label><input id="r-name" name="name" required maxlength="80"></div><div><label for="r-kind">Loại</label><select id="r-kind" name="kind"><option value="range">Theo khoảng ngày</option><option value="weekend">Cuối tuần (T7, CN)</option></select></div><div><label for="r-pct">Phụ thu (%)</label><input id="r-pct" name="percent" type="number" min="1" max="200" required></div><div></div><div><label for="r-from">Từ ngày</label><input id="r-from" name="starts_on" type="date"></div><div><label for="r-to">Đến ngày</label><input id="r-to" name="ends_on" type="date"></div></div><p class="car-dlg-err" id="ruleErr" role="alert" hidden></p><div class="car-dlg-foot"><button type="button" class="btn-action" id="ruleCancel">Hủy</button><button type="submit" class="btn-action btn-approve">Lưu</button></div></form></dialog>
<dialog class="car-dlg" id="carDlg"><form id="carForm" method="dialog">
    <h2 id="carDlgTitle">Thêm xe</h2>
    <div class="car-dlg-grid">
        <div><label for="f-name">Tên xe</label><input id="f-name" name="name" required maxlength="120"></div>
        <div><label for="f-loc">Thành phố</label><select id="f-loc" name="location_id" required></select></div>
        <div><label for="f-cat">Loại xe</label><select id="f-cat" name="category"></select></div>
        <div><label for="f-brand">Hãng</label><input id="f-brand" name="brand" maxlength="60"></div>
        <div><label for="f-seats">Số chỗ</label><input id="f-seats" name="seats" type="number" min="2" max="60" required></div>
        <div><label for="f-lug">Số vali</label><input id="f-lug" name="luggage" type="number" min="0" max="30" value="2"></div>
        <div><label for="f-gear">Hộp số</label><select id="f-gear" name="transmission"><option value="automatic">Số tự động</option><option value="manual">Số sàn</option></select></div>
        <div><label for="f-fuel">Nhiên liệu</label><select id="f-fuel" name="fuel"><option value="petrol">Xăng</option><option value="diesel">Dầu</option><option value="hybrid">Hybrid</option><option value="electric">Điện</option></select></div>
        <div><label for="f-price">Giá thuê tự lái / ngày (₫)</label><input id="f-price" name="price_per_day" type="number" min="1" required></div>
        <div><label for="f-driver">Phụ phí tài xế / ngày (₫, để trống = không có)</label><input id="f-driver" name="driver_price_per_day" type="number" min="0"></div>
        <div><label for="f-dep">Tiền cọc khi nhận xe (₫)</label><input id="f-dep" name="deposit" type="number" min="0" value="0"></div>
        <div><label for="f-qty">Số xe cùng loại</label><input id="f-qty" name="quantity" type="number" min="1" max="500" value="1"></div>
        <div><label for="f-status">Trạng thái</label><select id="f-status" name="status"><option value="active">Đang cho thuê</option><option value="inactive">Ngừng cho thuê</option></select></div>
        <div><label for="f-feat">Tiện ích (cách nhau bằng dấu phẩy)</label><input id="f-feat" name="features" placeholder="Điều hòa, Camera lùi"></div>
    </div>
    <p class="car-dlg-err" id="carErr" role="alert" hidden></p>
    <div class="car-dlg-foot"><button type="button" class="btn-action" id="carCancel">Hủy</button><button type="submit" class="btn-action btn-approve">Lưu</button></div>
</form></dialog>
@endsection

@push('scripts')
<script>
(() => {
    const $ = (id) => document.getElementById(id), money = (v) => new Intl.NumberFormat('vi-VN').format(Number(v)) + ' ₫';
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const SL = {pending: 'Đang giữ xe', confirmed: 'Đã xác nhận', completed: 'Hoàn tất', cancelled: 'Đã hủy', expired: 'Hết hạn', active: 'Đang cho thuê', inactive: 'Ngừng cho thuê'};
    let fleet = [], cats = {}, editing = null, locations = [];
    async function call(path, options) { const r = await adminApi(path, options); const d = await r.json().catch(() => ({})); if (!r.ok) throw new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Chưa thực hiện được.'); return d; }
    const pill = (s) => `<span class="car-pill" data-s="${esc(s)}">${esc(SL[s] || s)}</span>`;
    async function loadFleet() {
        try {
            const d = await call('/cars'); fleet = d.data; cats = d.categories;
            $('fleetBody').innerHTML = fleet.map((v) => `<tr><td><strong>${esc(v.name)}</strong><br><small>${v.seats} chỗ · ${esc(v.transmission === 'manual' ? 'số sàn' : 'số tự động')}</small></td><td>${esc(v.location_name)}</td><td>${esc(v.category_label)}</td>
                <td>${money(v.price_per_day)}</td><td>${v.driver_price_per_day === null ? '—' : money(v.driver_price_per_day)}</td><td>${v.quantity}</td><td>${pill(v.status)}</td>
                <td><div class="car-actions"><button class="btn-action" data-edit="${v.id}">Sửa</button><button class="btn-action btn-delete" data-del="${v.id}">Xóa</button></div></td></tr>`).join('') || '<tr><td colspan="8">Chưa có xe. Bấm "Thêm xe" hoặc chạy <code>php artisan cars:seed-fleet --apply</code>.</td></tr>';
            $('f-cat').innerHTML = Object.entries(cats).map(([k, l]) => `<option value="${k}">${esc(l)}</option>`).join('');
        } catch (e) { $('fleetBody').innerHTML = `<tr><td colspan="8">${esc(e.message)}</td></tr>`; }
    }
    async function loadOrders() {
        try {
            const d = await call('/car-orders' + ($('orderStatus').value ? '?status=' + $('orderStatus').value : '')); orderRows = d.data;
            $('orderBody').innerHTML = d.data.map((o) => `<tr><td>#${o.id}</td><td>${esc(o.contact_name)}<br><small>${esc(o.contact_phone)} · ${esc(o.customer_email)}</small></td><td>${esc(o.vehicle_name)}<br><small>${o.journey_type === 'with-driver' ? 'Có tài xế' : 'Tự lái'}</small></td>
                <td>${esc(o.pickup_at.slice(0, 16))}<br>→ ${esc(o.dropoff_at.slice(0, 16))}<br><small>${esc(o.pickup_location)}</small></td><td>${money(o.total_price)}<br><small>${o.days} ngày</small></td><td>${pill(o.status)}${o.payment_issue ? `<br><small style="color:#B91C1C">${esc(o.payment_issue)}</small>` : ''}</td>
                <td><div class="car-actions">${o.journey_type === 'self-drive' ? `<button class="btn-action" data-docs="${o.id}">Giấy tờ (${(o.documents || []).length})</button>` : ''}${o.status === 'pending' ? `<button class="btn-action btn-approve" data-act="confirm" data-id="${o.id}">Đã nhận tiền</button>` : ''}${o.status === 'confirmed' ? `<button class="btn-action btn-approve" data-act="complete" data-id="${o.id}">Hoàn tất</button>` : ''}${['pending', 'confirmed'].includes(o.status) ? `<button class="btn-action btn-delete" data-act="cancel" data-id="${o.id}">Hủy</button>` : ''}</div></td></tr>`).join('') || '<tr><td colspan="7">Không có đơn nào.</td></tr>';
        } catch (e) { $('orderBody').innerHTML = `<tr><td colspan="7">${esc(e.message)}</td></tr>`; }
    }
    function tab(name) { const f = name === 'fleet', o = name === 'orders', pr = name === 'pricing'; $('fleetPane').hidden = !f; $('ordersPane').hidden = !o; $('pricingPane').hidden = !pr; $('addCar').hidden = !f;
        $('tabFleet').setAttribute('aria-selected', f); $('tabOrders').setAttribute('aria-selected', o); $('tabPricing').setAttribute('aria-selected', pr); if (o) loadOrders(); if (pr) loadPricing(); }
    $('tabPricing').onclick = () => tab('pricing'); $('tabFleet').onclick = () => tab('fleet'); $('tabOrders').onclick = () => tab('orders'); $('orderStatus').onchange = loadOrders;
    async function openForm(v) {
        if (!locations.length) { const r = await adminApi('/locations'); locations = await r.json(); }
        $('f-loc').innerHTML = locations.map((l) => `<option value="${l.id}">${esc(l.name)}</option>`).join('');
        editing = v?.id || null; $('carDlgTitle').textContent = v ? 'Sửa xe' : 'Thêm xe'; $('carErr').hidden = true;
        const f = $('carForm').elements; const set = (k, val) => { f[k].value = val ?? ''; };
        set('name', v?.name); set('location_id', v?.location_id); set('category', v?.category || 'sedan'); set('brand', v?.brand); set('seats', v?.seats ?? 5); set('luggage', v?.luggage ?? 2);
        set('transmission', v?.transmission || 'automatic'); set('fuel', v?.fuel || 'petrol'); set('price_per_day', v?.price_per_day); set('driver_price_per_day', v?.driver_price_per_day);
        set('deposit', v?.deposit ?? 0); set('quantity', v?.quantity ?? 1); set('status', v?.status || 'active'); set('features', (v?.features || []).join(', '));
        $('carDlg').showModal();
    }
    $('addCar').onclick = () => openForm(null); $('carCancel').onclick = () => $('carDlg').close();
    $('fleetBody').addEventListener('click', async (e) => {
        const ed = e.target.closest('[data-edit]'), del = e.target.closest('[data-del]');
        if (ed) openForm(fleet.find((v) => String(v.id) === ed.dataset.edit));
        if (del && await adminConfirm({title: 'Xóa xe?', message: 'Xe đã có đơn sẽ được chuyển sang "Ngừng cho thuê" để giữ lịch sử.', confirmText: 'Xóa'})) {
            try { const r = await call('/cars/' + del.dataset.del, {method: 'DELETE'}); adminToast(r.result === 'inactive' ? 'Xe đã có đơn nên được chuyển sang ngừng cho thuê.' : 'Đã xóa xe.'); loadFleet(); } catch (err) { adminToast(err.message); }
        }
    });
    $('carForm').addEventListener('submit', async (e) => {
        e.preventDefault(); const f = Object.fromEntries(new FormData($('carForm')));
        const body = {...f, location_id: Number(f.location_id), seats: Number(f.seats), luggage: Number(f.luggage), price_per_day: Number(f.price_per_day), deposit: Number(f.deposit || 0), quantity: Number(f.quantity || 1),
            driver_price_per_day: f.driver_price_per_day === '' ? null : Number(f.driver_price_per_day), features: f.features.split(',').map((x) => x.trim()).filter(Boolean)};
        try { await call(editing ? '/cars/' + editing : '/cars', {method: editing ? 'PUT' : 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)}); $('carDlg').close(); adminToast('Đã lưu xe.'); loadFleet(); }
        catch (err) { $('carErr').textContent = err.message; $('carErr').hidden = false; }
    });
    $('orderBody').addEventListener('click', async (e) => {
        const dd = e.target.closest('[data-docs]'); if (dd) { const o = orderRows.find((x) => String(x.id) === dd.dataset.docs); if (o) { drawDocs(o); $('docDlg').showModal(); } return; }
        const b = e.target.closest('[data-act]'); if (!b) return;
        const msg = {confirm: 'Xác nhận đơn này là đã nhận đủ tiền?', cancel: 'Hủy đơn này?', complete: 'Đánh dấu đơn đã hoàn tất (khách đã trả xe)?'}[b.dataset.act];
        if (!await adminConfirm({title: 'Xác nhận thao tác', message: msg, confirmText: 'Đồng ý'})) return;
        try { await call('/car-orders/' + b.dataset.id + '/status', {method: 'PATCH', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({action: b.dataset.act})}); adminToast('Đã cập nhật đơn.'); loadOrders(); }
        catch (err) { adminToast(err.message); }
    });

    // ---- Giá & tùy chọn ----
    let pricing = {extras: [], rules: []};
    async function loadPricing() {
        try {
            pricing = (await call('/car-pricing')).data;
            $('extraBody').innerHTML = pricing.extras.map((e) => `<tr data-extra="${e.id}"><td><strong>${esc(e.name)}</strong><br><small>${esc(e.description || '')}</small></td><td><input type="number" min="0" value="${e.price}" data-f="price" style="width:110px;padding:6px 8px;border:1px solid var(--border);border-radius:8px"></td>
                <td>${e.per === 'day' ? 'Mỗi ngày' : 'Mỗi đơn'}</td><td>${e.max_qty}</td><td><input type="checkbox" data-f="active" ${e.active ? 'checked' : ''} aria-label="Đang bán"></td><td><button class="btn-action btn-approve" data-save-extra="${e.id}">Lưu</button></td></tr>`).join('');
            $('ruleBody').innerHTML = pricing.rules.map((r) => `<tr><td><strong>${esc(r.name)}</strong></td><td>${r.kind === 'weekend' ? 'Cuối tuần' : 'Theo ngày'}</td><td>+${r.percent}%</td><td>${r.kind === 'weekend' ? '—' : esc(r.starts_on) + ' → ' + esc(r.ends_on)}</td>
                <td><input type="checkbox" data-rule-active="${r.id}" ${Number(r.active) ? 'checked' : ''} aria-label="Đang áp dụng"></td><td><button class="btn-action btn-delete" data-del-rule="${r.id}">Xóa</button></td></tr>`).join('') || '<tr><td colspan="6">Chưa có quy tắc nào.</td></tr>';
        } catch (e) { $('extraBody').innerHTML = `<tr><td colspan="6">${esc(e.message)}</td></tr>`; }
    }
    $('extraBody').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-save-extra]'); if (!b) return; const row = b.closest('tr');
        try { await call('/car-extras/' + b.dataset.saveExtra, {method: 'PUT', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({price: Number(row.querySelector('[data-f=price]').value), active: row.querySelector('[data-f=active]').checked})}); adminToast('Đã lưu tùy chọn.'); loadPricing(); }
        catch (err) { adminToast(err.message); }
    });
    $('ruleBody').addEventListener('click', async (e) => {
        const d = e.target.closest('[data-del-rule]'); if (d && await adminConfirm({title: 'Xóa quy tắc phụ thu?', message: 'Các đơn đã đặt giữ nguyên giá; chỉ ảnh hưởng báo giá mới.', confirmText: 'Xóa'})) { try { await call('/car-rules/' + d.dataset.delRule, {method: 'DELETE'}); loadPricing(); } catch (err) { adminToast(err.message); } }
    });
    $('ruleBody').addEventListener('change', async (e) => {
        const c = e.target.closest('[data-rule-active]'); if (!c) return;
        try { await call('/car-rules/' + c.dataset.ruleActive, {method: 'PUT', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({active: c.checked})}); adminToast('Đã cập nhật.'); } catch (err) { adminToast(err.message); c.checked = !c.checked; }
    });
    $('addRule').onclick = () => { $('ruleForm').reset(); $('ruleErr').hidden = true; $('ruleDlg').showModal(); }; $('ruleCancel').onclick = () => $('ruleDlg').close();
    $('ruleForm').addEventListener('submit', async (e) => {
        e.preventDefault(); const f = Object.fromEntries(new FormData($('ruleForm'))); const body = {name: f.name, kind: f.kind, percent: Number(f.percent), starts_on: f.starts_on || null, ends_on: f.ends_on || null};
        try { await call('/car-rules', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)}); $('ruleDlg').close(); adminToast('Đã thêm quy tắc.'); loadPricing(); } catch (err) { $('ruleErr').textContent = err.message; $('ruleErr').hidden = false; }
    });

    // ---- Giấy tờ người thuê ----
    let orderRows = [];
    const DS = {pending: 'Chờ duyệt', approved: 'Đã duyệt', rejected: 'Bị từ chối'};
    function drawDocs(o) {
        $('docTitle').textContent = 'Giấy tờ đơn #' + o.id + ' · ' + o.contact_name;
        $('docBody').innerHTML = (o.documents || []).length ? o.documents.map((d) => `<div class="car-doc" data-doc="${d.id}" style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center;padding:10px 0;border-bottom:1px solid var(--border)"><div><strong>${esc(d.kind_label)}</strong> <span class="car-pill" data-s="${d.status === 'approved' ? 'confirmed' : d.status === 'rejected' ? 'cancelled' : 'pending'}">${esc(DS[d.status])}</span><br><small>${esc(d.original_name)}${d.note ? ' · ' + esc(d.note) : ''}</small></div>
            <div class="car-actions"><button type="button" class="btn-action" data-view-doc>Xem</button><button type="button" class="btn-action btn-approve" data-doc-act="approve">Duyệt</button><button type="button" class="btn-action btn-delete" data-doc-act="reject">Từ chối</button></div></div>`).join('') : '<p>Khách chưa tải giấy tờ nào.</p>';
        window.__docOrder = o;
    }
    $('docBody').addEventListener('click', async (e) => {
        const row = e.target.closest('[data-doc]'); if (!row) return; const id = row.dataset.doc;
        if (e.target.closest('[data-view-doc]')) { try { const r = await adminApi('/car-documents/' + id + '/file'); if (!r.ok) throw new Error('Không mở được tệp.'); window.open(URL.createObjectURL(await r.blob()), '_blank', 'noopener'); } catch (err) { adminToast(err.message); } return; }
        const act = e.target.closest('[data-doc-act]')?.dataset.docAct; if (!act) return;
        const note = act === 'reject' ? prompt('Lý do từ chối (khách sẽ thấy):', 'Ảnh mờ hoặc thiếu thông tin') : null; if (act === 'reject' && note === null) return;
        try { const d = await call('/car-documents/' + id, {method: 'PATCH', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({action: act, note})}); window.__docOrder.documents = d.data; drawDocs(window.__docOrder); adminToast('Đã cập nhật giấy tờ.'); } catch (err) { adminToast(err.message); }
    });
    $('docClose').onclick = () => $('docDlg').close();
    loadFleet();
})();
</script>
@endpush
