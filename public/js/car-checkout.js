/* Angel — thanh toán thuê xe độc lập: Bước 1 "Thông tin" → Bước 2 "Thanh toán" (QR payOS trong chính trang này). Cùng giao diện với đặt phòng. */
(() => {
    const cfg = JSON.parse(document.getElementById('ck-config').textContent);
    const $ = (k) => document.getElementById(k), body = document.body, params = new URLSearchParams(location.search);
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = (v) => new Intl.NumberFormat('vi-VN').format(Number(v)) + ' ₫';
    const dmy = (s) => { const [y, m, d] = String(s).slice(0, 10).split('-'); return d + '/' + m + '/' + y; };
    const hm = (s) => String(s).slice(11, 16);
    const ICONS = {economy: '🚗', sedan: '🚘', suv: '🚙', mpv: '🚐', van: '🚌'};
    const GEARS = {automatic: 'Số tự động', manual: 'Số sàn'}, FUELS = {petrol: 'Xăng', diesel: 'Dầu', hybrid: 'Hybrid', electric: 'Điện'};
    const BANKS = {'970422':'MB Bank','970436':'Vietcombank','970407':'Techcombank','970415':'VietinBank','970418':'BIDV','970405':'Agribank','970416':'ACB','970403':'Sacombank','970432':'VPBank','970423':'TPBank'};
    const returning = params.get('payos') === 'return', returnUntil = Date.now() + 90000;
    let id = cfg.orderId, order = null, draft = null, step = null, saving = false, busy = false, link = null, linkBusy = false, linkFailed = false, payOff = false, expiredLoaded = false, finished = false;

    async function api(path, options = {}) {
        const token = localStorage.getItem('token');
        if (!token) { location.assign('/login?next=' + encodeURIComponent(location.pathname + location.search)); throw new Error('login'); }
        const r = await fetch('/api' + path, {...options, headers: {Accept: 'application/json', 'Content-Type': 'application/json', Authorization: 'Bearer ' + token, ...options.headers}});
        const data = await r.json().catch(() => ({}));
        if (!r.ok) {
            if (r.status === 401) { location.assign('/login?next=' + encodeURIComponent(location.pathname + location.search)); }
            const e = new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Chưa thể xử lý. Vui lòng thử lại.'); e.status = r.status; e.errors = data.errors || {}; throw e;
        }
        return data;
    }
    const alertBox = (text, tone = 'info') => { const n = $('ck-alert'); n.hidden = !text; n.textContent = text || ''; n.dataset.tone = tone; };
    const setState = (s) => { body.dataset.state = s; $('ck-grid').hidden = s !== 'open'; };
    function setStep(next) {
        step = next; body.dataset.step = next;
        $('ck-step-info').hidden = next !== 'info'; $('ck-step-pay').hidden = next !== 'pay'; $('ck-submitbar').hidden = next !== 'info'; $('sum-code').hidden = next !== 'pay';
        document.querySelectorAll('.ck-steps li[data-s]').forEach((li) => { li.classList.toggle('is-on', li.dataset.s === next); li.classList.toggle('is-done', next === 'pay' && li.dataset.s === 'info'); });
        window.scrollTo({top: 0});
        if (next === 'pay') ensureLink();
    }

    // ---------- Tóm tắt (từ báo giá khi chưa có đơn, từ đơn khi đã đặt) ----------
    function summary(s) {
        $('sum-car').textContent = s.name; $('sum-meta').textContent = [s.seats && s.seats + ' chỗ', GEARS[s.transmission], FUELS[s.fuel]].filter(Boolean).join(' · ');
        $('sum-pic').innerHTML = s.image_url ? '<img src="' + esc(s.image_url) + '" alt="' + esc(s.name) + '">' : (ICONS[s.category] || '🚗');
        $('sum-in').textContent = dmy(s.pickup_at); $('sum-in-t').textContent = hm(s.pickup_at); $('sum-out').textContent = dmy(s.dropoff_at); $('sum-out-t').textContent = hm(s.dropoff_at);
        $('sum-days').textContent = s.days + ' ngày';
        $('sum-pick').textContent = s.pickup_location || '—'; $('sum-drop').textContent = s.dropoff_location || s.pickup_location || '—';
        $('sum-type').textContent = s.journey_type === 'with-driver' ? 'Có tài xế' : 'Tự lái';
        $('sum-rent-label').textContent = 'Thuê xe (' + s.days + ' ngày × ' + money(s.unit_price) + ')'; $('sum-rent').textContent = money(s.unit_price * s.days);
        $('sum-driver-row').hidden = !s.driver_fee; $('sum-driver').textContent = money(s.driver_fee);
        $('sum-surcharge-row').hidden = !s.surcharge; $('sum-surcharge').textContent = money(s.surcharge || 0); $('sum-surcharge-label').textContent = s.surcharge_label || 'Phụ thu cuối tuần/lễ';
        $('sum-extras').hidden = !(s.extras || []).length;
        $('sum-extras').innerHTML = (s.extras || []).map((e) => '<div><dt>' + esc(e.name) + (e.quantity > 1 ? ' × ' + e.quantity : '') + '</dt><dd>' + money(e.amount) + '</dd></div>').join('');
        $('sum-total').textContent = money(s.total_price); $('ck-total').textContent = money(s.total_price);
        $('sum-deposit').hidden = !s.deposit; $('sum-deposit').textContent = 'Cọc khi nhận xe: ' + money(s.deposit) + ' (trả trực tiếp, không nằm trong số tiền thanh toán online).';
        const c = s.contact_name ? s.contact_name + ' · ' + s.contact_phone : ''; $('sum-contact-row').hidden = !c; $('sum-contact').textContent = c;
    }
    const fromOrder = (o) => ({name: o.vehicle_name, category: o.category, seats: o.seats, transmission: o.transmission, fuel: o.fuel, image_url: o.image_url, pickup_at: o.pickup_at, dropoff_at: o.dropoff_at,
        days: o.days, pickup_location: o.pickup_location, dropoff_location: o.dropoff_location, journey_type: o.journey_type, unit_price: o.unit_price, driver_fee: o.driver_fee, surcharge: o.surcharge_total || 0, extras: o.extras || [], total_price: o.total_price, deposit: o.deposit,
        contact_name: o.contact_name, contact_phone: o.contact_phone});

    // ---------- Khởi tạo: có đơn → xem đơn; chưa có → dựng từ báo giá ----------
    async function initDraft() {
        const need = ['vehicle', 'location_id', 'pickup_at', 'dropoff_at'];
        if (need.some((k) => !params.get(k))) throw new Error('Thiếu thông tin tìm xe. Hãy quay lại trang Thuê xe và chọn xe lại.');
        const q = new URLSearchParams({location_id: params.get('location_id'), pickup_at: params.get('pickup_at'), dropoff_at: params.get('dropoff_at'), journey_type: params.get('journey_type') || 'self-drive'});
        const r = await api('/cars/search?' + q), v = r.data.find((x) => String(x.id) === params.get('vehicle'));
        if (!v) throw new Error('Không tìm thấy xe này.');
        if (v.available < 1) throw new Error('Xe này đã hết trong thời gian bạn chọn. Hãy chọn xe hoặc thời gian khác.');
        const days = v.quote.days, extras = [];
        (params.get('extras') || '').split(',').forEach((x) => { const [c, n] = x.split(':'); const e = (r.extras || []).find((y) => y.code === c), qty = Math.min(e?.max_qty || 0, Math.max(0, Number(n) || 0)); if (e && qty) extras.push({code: c, name: e.name, quantity: qty, amount: e.price * qty * (e.per === 'day' ? days : 1)}); });
        const extrasTotal = extras.reduce((t, e) => t + e.amount, 0);
        draft = {vehicle: v, journey_type: r.journey_type || q.get('journey_type'), pickup_at: r.period.pickup_at, dropoff_at: r.period.dropoff_at, extras: Object.fromEntries(extras.map((e) => [e.code, e.quantity]))};
        const sum = {name: v.name, category: v.category, seats: v.seats, transmission: v.transmission, fuel: v.fuel, image_url: v.image_url, pickup_at: r.period.pickup_at, dropoff_at: r.period.dropoff_at, days: v.quote.days,
            pickup_location: params.get('pickup') || '', dropoff_location: params.get('dropoff') || '', journey_type: draft.journey_type, unit_price: v.quote.unit_price, driver_fee: v.quote.driver_fee, surcharge: v.quote.surcharge || 0, extras, total_price: v.quote.total_price + extrasTotal, deposit: v.quote.deposit};
        summary(sum);
        let user = {}; try { user = JSON.parse(localStorage.getItem('user') || '{}'); } catch {}
        // Họ tên và số điện thoại do khách tự nhập cho đơn này (không lấy từ tên tài khoản); chỉ gợi ý email của tài khoản.
        $('f-email').value = user.email || ''; $('f-pickup').value = sum.pickup_location; $('f-dropoff').value = sum.dropoff_location && sum.dropoff_location !== sum.pickup_location ? sum.dropoff_location : '';
        $('f-pickup').addEventListener('input', () => { const p = $('f-pickup').value; $('sum-pick').textContent = p || '—'; if (!$('f-dropoff').value) $('sum-drop').textContent = p || '—'; });
        $('f-dropoff').addEventListener('input', () => { $('sum-drop').textContent = $('f-dropoff').value || $('f-pickup').value || '—'; });
        setState('open'); setStep('info');
    }

    function showEnded(o) {
        setState('ended'); $('ck-success').hidden = true; $('ck-ended').hidden = false;
        $('ck-ended-title').textContent = o.status === 'expired' ? 'Đơn thuê xe đã hết hạn giữ xe' : 'Đơn thuê xe đã được hủy';
        $('ck-ended-text').textContent = 'Xe đã được trả lại để người khác đặt. Bạn có thể đặt lại; nếu đã chuyển tiền cho đơn này, hãy liên hệ hỗ trợ để đối soát.' + (o.payment_issue ? ' ' + o.payment_issue : '');
        document.querySelectorAll('.ck-steps li[data-s]').forEach((li) => li.classList.remove('is-on', 'is-done'));
    }
    function showPaid(o) {
        setState('paid'); $('ck-ended').hidden = true; $('ck-success').hidden = false; finished = true;
        $('ps-lead').textContent = 'Đơn thuê xe #' + o.id + ' đã được xác nhận. Cảm ơn bạn đã tin chọn Angel. Thư xác nhận kèm biên lai sẽ được gửi tới email của bạn.';
        $('ps-amount').textContent = money(o.total_price); $('ps-car').textContent = o.vehicle_name; $('ps-period').textContent = dmy(o.pickup_at) + ' → ' + dmy(o.dropoff_at); $('ps-code').textContent = '#' + o.id;
        document.querySelectorAll('.ck-steps li[data-s]').forEach((li) => { li.classList.remove('is-on'); li.classList.add('is-done'); });
        window.scrollTo({top: 0});
    }
    function render() {
        const o = order; $('sum-code').textContent = 'Mã đơn thuê xe #' + o.id; summary(fromOrder(o));
        mountExtras();
        if (['confirmed', 'completed'].includes(o.status)) return showPaid(o);
        if (['cancelled', 'expired'].includes(o.status)) return showEnded(o);
        setState('open'); $('ck-ended').hidden = true; $('ck-success').hidden = true;
        if (o.payment_issue) alertBox(o.payment_issue, 'warning');
        if (step !== 'pay') setStep('pay');
        tick();
    }
    async function load() { order = (await api('/cars/orders/' + id)).data; render(); return order; }


    // ---------- Giấy tờ người thuê + đánh giá (khối được đặt vào đúng chỗ theo trạng thái đơn) ----------
    const DOC_STATE = {pending: 'Chờ duyệt', approved: 'Đã duyệt', rejected: 'Bị từ chối'};
    function mountExtras() {
        const o = order; if (!o) return;
        const paidView = ['confirmed', 'completed'].includes(o.status), slotPaid = $('ck-paid-extra'), slotPay = $('ck-step-pay');
        const wantDocs = o.journey_type === 'self-drive' && ['pending', 'confirmed'].includes(o.status);
        const wantReview = o.status === 'completed';
        let docs = $('ck-docs'), rev = $('ck-review');
        if (wantDocs && !docs) { docs = $('ck-docs-tpl').content.firstElementChild.cloneNode(true); bindDocs(docs); }
        if (wantReview && !rev) { rev = $('ck-review-tpl').content.firstElementChild.cloneNode(true); bindReview(rev); }
        slotPaid.hidden = !(paidView && (wantDocs || wantReview));
        if (docs && !wantDocs) docs.remove(); if (rev && !wantReview) rev.remove();
        if (docs && wantDocs) { const host = paidView ? slotPaid : slotPay; if (docs.parentElement !== host) host.append(docs); drawDocs(docs); }
        if (rev && wantReview) { if (rev.parentElement !== slotPaid) slotPaid.append(rev); drawReview(rev); }
    }
    function drawDocs(root) {
        const list = root.querySelector('#ck-doclist'), docs = order.documents || [];
        list.innerHTML = docs.length ? docs.map((d) => '<li class="ck-doc" data-id="' + d.id + '"><div><b>' + esc(d.kind_label) + '</b><small>' + esc(d.original_name) + (d.note ? ' · ' + esc(d.note) : '') + '</small></div>'
            + '<div class="ck-doc-actions"><span class="ck-badge" data-s="' + esc(d.status) + '">' + esc(DOC_STATE[d.status] || d.status) + '</span><button type="button" data-view>Xem</button>' + (d.status === 'approved' ? '' : '<button type="button" class="is-danger" data-del>Xóa</button>') + '</div></li>').join('')
            : '<li class="ck-sub">Chưa có giấy tờ nào được tải lên.</li>';
    }
    function bindDocs(root) {
        const msg = (t, err) => { const n = root.querySelector('#ck-doc-msg'); n.hidden = !t; n.textContent = t || ''; n.className = 'ck-note' + (err ? ' ck-note--err' : ''); };
        root.querySelector('#ck-doc-upload').addEventListener('click', async () => {
            const f = root.querySelector('#ck-doc-file').files[0]; if (!f) return msg('Chọn một tệp ảnh hoặc PDF.', true);
            const fd = new FormData(); fd.append('kind', root.querySelector('#ck-doc-kind').value); fd.append('file', f);
            const btn = root.querySelector('#ck-doc-upload'); btn.disabled = true; msg('Đang tải lên…');
            try {
                const r = await fetch('/api/cars/orders/' + id + '/documents', {method: 'POST', headers: {Accept: 'application/json', Authorization: 'Bearer ' + localStorage.getItem('token')}, body: fd}), d = await r.json().catch(() => ({}));
                if (!r.ok) throw new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Chưa tải lên được.');
                order.documents = d.data; root.querySelector('#ck-doc-file').value = ''; msg('Đã tải lên. Angel sẽ kiểm tra giấy tờ của bạn.'); drawDocs(root);
            } catch (e) { msg(e.message, true); } finally { btn.disabled = false; }
        });
        root.addEventListener('click', async (e) => {
            const li = e.target.closest('[data-id]'); if (!li) return; const docId = li.dataset.id;
            if (e.target.closest('[data-view]')) {
                try { const r = await fetch('/api/cars/documents/' + docId + '/file', {headers: {Authorization: 'Bearer ' + localStorage.getItem('token')}}); if (!r.ok) throw 0; window.open(URL.createObjectURL(await r.blob()), '_blank', 'noopener'); } catch { msg('Chưa mở được tệp.', true); }
            } else if (e.target.closest('[data-del]')) {
                if (!(await AngelSheet.confirm({tone: 'danger', icon: '📄', title: 'Xóa giấy tờ này?', text: 'Tệp sẽ bị xóa khỏi đơn thuê xe. Bạn có thể tải lên lại.', keepText: 'Giữ lại', goText: 'Xóa tệp'}))) return;
                try { await api('/cars/documents/' + docId, {method: 'DELETE'}); order.documents = order.documents.filter((d) => String(d.id) !== docId); drawDocs(root); } catch (err) { msg(err.message, true); }
            }
        });
    }
    function drawReview(root) {
        const done = !!order.review; root.querySelector('#ck-review-form').hidden = done; const n = root.querySelector('#ck-review-done'); n.hidden = !done;
        if (done) n.textContent = 'Cảm ơn bạn! Bạn đã đánh giá ' + order.review.rating + '/5 sao' + (order.review.comment ? ': "' + order.review.comment + '"' : '.');
    }
    function bindReview(root) {
        let rating = 0; const stars = [...root.querySelectorAll('[data-r]')];
        stars.forEach((b) => b.addEventListener('click', () => { rating = Number(b.dataset.r); stars.forEach((x) => x.classList.toggle('is-on', Number(x.dataset.r) <= rating)); }));
        root.querySelector('#ck-review-send').addEventListener('click', async () => {
            const m = root.querySelector('#ck-review-msg'); m.hidden = true; if (!rating) { m.textContent = 'Chọn số sao.'; m.hidden = false; return; }
            try { order = (await api('/cars/orders/' + id + '/review', {method: 'POST', body: JSON.stringify({rating, comment: root.querySelector('#ck-review-text').value.trim()})})).data; drawReview(root); }
            catch (e) { m.textContent = e.message; m.hidden = false; }
        });
    }

    // ---------- Đồng hồ giữ xe ----------
    function tick() {
        if (!order || order.status !== 'pending') return;
        const sec = Math.max(0, Math.ceil((Date.parse(order.expires_at.replace(' ', 'T') + '+07:00') - Date.now()) / 1000)), text = String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
        document.querySelectorAll('[data-countdown]').forEach((n) => { n.textContent = text; });
        document.querySelectorAll('[data-hold]').forEach((n) => n.classList.toggle('is-low', sec <= 120));
        if (sec === 0 && !expiredLoaded) { expiredLoaded = true; load().catch(() => { expiredLoaded = false; }); }
    }

    // ---------- Bước 1: tạo đơn (bắt đầu giữ xe) ----------
    function fieldErrors(errors) { document.querySelectorAll('[data-err]').forEach((n) => { const m = errors?.[n.dataset.err]; n.textContent = m ? [].concat(m)[0] : ''; n.closest('.ck-field')?.classList.toggle('is-bad', !!m); }); }
    function validate() {
        const e = {}, v = (k) => $(k).value.trim();
        if (v('f-name').length < 2) e.contact_name = 'Vui lòng nhập họ và tên người thuê.';
        if (!/^\+?[0-9][0-9 .\-]{6,20}$/.test(v('f-phone'))) e.contact_phone = v('f-phone') ? 'Số điện thoại chưa hợp lệ.' : 'Vui lòng nhập số điện thoại.';
        if (v('f-email') && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v('f-email'))) e.contact_email = 'Email chưa hợp lệ.';
        if (!v('f-pickup')) e.pickup_location = 'Vui lòng nhập địa điểm nhận xe.';
        return e;
    }
    async function submitInfo() {
        if (saving) return;
        const errors = validate(); fieldErrors(errors); $('ck-form-error').hidden = true;
        if (Object.keys(errors).length) { document.querySelector('.is-bad input')?.focus(); return; }
        saving = true; const btn = $('ck-continue'); btn.disabled = true; btn.textContent = 'Đang giữ xe…';
        try {
            const payload = Object.fromEntries(new FormData($('ck-form'))); Object.keys(payload).forEach((k) => { if (typeof payload[k] === 'string') payload[k] = payload[k].trim(); if (payload[k] === '') delete payload[k]; });
            const r = await api('/cars/orders', {method: 'POST', body: JSON.stringify({...payload, vehicle_id: draft.vehicle.id, journey_type: draft.journey_type, pickup_at: draft.pickup_at, dropoff_at: draft.dropoff_at, extras: draft.extras})});
            order = r.data; id = order.id; history.replaceState(null, '', '/car-rentals/orders/' + id); document.title = 'Thanh toán thuê xe #' + id + ' — Angel';
            render(); setStep('pay');
        } catch (e) {
            if (e.message === 'login') return;
            fieldErrors(e.errors); const m = $('ck-form-error'); m.hidden = false;
            m.textContent = Object.keys(e.errors || {}).length ? 'Vui lòng kiểm tra lại các trường được đánh dấu.' : e.message;
        } finally { saving = false; btn.disabled = false; btn.textContent = 'Tiếp tục'; }
    }

    // ---------- payOS ----------
    const openLink = (l) => !!l && ['PENDING', 'PROCESSING', 'UNDERPAID'].includes(l.status) && Date.parse(l.expires_at_utc) > Date.now();
    const pending = () => order && order.status === 'pending';
    function setBank(name, bin) { $('pi-bank').textContent = name; const w = String(name).replace(/\b(bank|ngân hàng)\b/gi, '').trim().split(/\s+/).filter(Boolean); $('pi-bank-mark').textContent = (w[0] && w[0].length <= 4 ? w[0] : w.map((x) => x[0]).join('').slice(0, 3)).toUpperCase(); }
    function payError(text, tone) { const n = $('ck-pay-error'); n.textContent = text; n.hidden = !text; n.className = 'ck-note' + (tone === 'info' ? '' : ' ck-note--err'); }
    function drawLink(l) {
        link = l; const open = openLink(l), box = $('ck-qr');
        if (open && window.qrcode) {
            const q = window.qrcode(0, 'M'); q.addData(l.qr_code); q.make(); box.innerHTML = q.createSvgTag({cellSize: 4, margin: 2, scalable: true});
            const s = box.querySelector('svg'); if (s) { s.removeAttribute('width'); s.removeAttribute('height'); s.setAttribute('role', 'img'); }
        } else box.innerHTML = '<span class="ck-qr-ph">' + (l?.status === 'PAID' ? 'Đã nhận thanh toán' : 'Chưa có mã QR đang mở') + '</span>';
        $('ck-live').hidden = !open; $('ck-bank').hidden = !(open && l.account_number);
        if (open && l.account_number) { setBank(BANKS[l.bank_bin] || ('Ngân hàng ' + (l.bank_bin || '')), l.bank_bin); $('pi-account').textContent = l.account_number; $('pi-name').textContent = l.account_name || '—';
            $('pi-amount').textContent = money(l.amount); $('pi-amount').dataset.raw = String(l.amount); $('pi-content').textContent = l.description; }
        $('ck-newqr').hidden = !(pending() && !open && l?.status !== 'PAID');
    }
    async function ensureLink(force = false) {
        if (linkBusy || payOff || !pending()) return;
        if (!force && (linkFailed || openLink(link))) return;
        linkBusy = true;
        try { drawLink(await api('/cars/orders/' + id + '/payos', {method: 'POST', body: '{}'})); linkFailed = false; payError(''); }
        catch (e) {
            if (e.status === 503) { payOff = true; $('ck-qr').innerHTML = '<span class="ck-qr-ph">Chưa bật thanh toán QR</span>'; $('ck-manual').hidden = false; $('ck-manual').textContent = 'Thanh toán QR tự động chưa được bật. Angel sẽ xác nhận đơn thủ công sau khi nhận được thanh toán; xe được giữ đến hết thời gian đếm ngược.'; }
            else { linkFailed = true; payError(e.message); }
        } finally { linkBusy = false; }
    }
    async function check(fresh) {
        const r = await api('/cars/orders/' + id + '/payos' + (fresh ? '?fresh=1' : '')); if (r.link) drawLink(r.link);
        if (r.order_status !== 'pending') { await load(); return true; }
        return false;
    }
    async function poll() {
        if (payOff || linkBusy || !pending() || (document.hidden && !returning) || step !== 'pay') return;
        try { await check(returning); } catch {}
    }
    $('ck-newqr').addEventListener('click', () => { linkFailed = false; ensureLink(true); });
    $('ck-paid').addEventListener('click', async () => {
        if (busy) return; busy = true; const btn = $('ck-paid'); btn.disabled = true; btn.textContent = 'Đang xác nhận…';
        try { const ok = payOff ? (await load(), !pending()) : await check(true); if (!ok && pending()) payError(payOff ? 'Đơn sẽ được xác nhận sau khi quản trị viên đối soát khoản chuyển.' : 'Chưa thấy tiền về. Ngân hàng có thể mất vài chục giây; trang sẽ tự cập nhật ngay khi nhận được tiền.', 'info'); }
        catch (e) { payError(e.message); } finally { busy = false; btn.disabled = false; btn.textContent = 'Vâng, tôi đã trả tiền'; }
    });
    $('ck-cancel').addEventListener('click', () => AngelSheet.confirm({
        tone: 'danger', icon: '🚗', title: 'Hủy đơn thuê xe này?', text: 'Xe sẽ được trả lại để người khác đặt và bạn cần đặt lại từ đầu nếu vẫn muốn thuê.',
        items: ['Nếu bạn đã chuyển tiền cho đơn này, hãy liên hệ hỗ trợ để được đối soát.'], keepText: 'Giữ đơn, tiếp tục thanh toán', goText: 'Hủy đơn thuê xe',
        onConfirm: async () => { order = (await api('/cars/orders/' + id + '/cancel', {method: 'POST', body: '{}'})).data; render(); }}));
    // Thoát khi đang giữ xe: nhắc rằng xe vẫn được giữ và đơn nằm trong "Đơn của tôi".
    $('ck-exit').addEventListener('click', async (e) => {
        if (!pending() || step !== 'pay') return;
        e.preventDefault();
        const left = document.querySelector('[data-countdown]')?.textContent || '';
        if (await AngelSheet.confirm({tone: 'warn', title: 'Rời khỏi trang thanh toán?', text: 'Xe vẫn được giữ cho bạn' + (left && left !== '--:--' ? ' trong ' + left : '') + '. Hết thời gian mà chưa thanh toán, đơn sẽ tự hủy.',
            items: ['Bạn có thể quay lại thanh toán từ mục "Đơn của tôi".'], keepText: 'Ở lại và thanh toán', goText: 'Rời khỏi trang'})) location.assign('/my-orders');
    });
    $('ps-invoice').addEventListener('click', async () => {
        try {
            const r = await fetch('/api/cars/orders/' + id + '/invoice', {headers: {Authorization: 'Bearer ' + localStorage.getItem('token')}});
            if (!r.ok) throw new Error((await r.json().catch(() => ({}))).message || 'Chưa tải được biên lai.');
            const url = URL.createObjectURL(await r.blob()), a = document.createElement('a'); a.href = url; a.download = 'ANGEL-bien-lai-thue-xe-' + id + '.pdf'; a.click(); setTimeout(() => URL.revokeObjectURL(url), 10000);
        } catch (e) { alertBox(e.message, 'danger'); }
    });
    document.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
        const node = $(button.dataset.copy), text = node.dataset.raw || node.textContent;
        try { await navigator.clipboard.writeText(text); } catch { const a = document.createElement('textarea'); a.value = text; document.body.append(a); a.select(); document.execCommand('copy'); a.remove(); }
        const old = button.textContent; button.textContent = 'Đã chép'; setTimeout(() => { button.textContent = old; }, 1500);
    }));

    // ---------- Gợi ý địa điểm ----------
    document.querySelectorAll('[data-suggest]').forEach((input) => {
        const box = document.createElement('ul'); box.className = 'place-suggest'; box.hidden = true; input.parentElement.appendChild(box);
        let timer = 0, seq = 0; const close = () => { box.hidden = true; };
        const open = async () => {
            if (!draft) return; const mine = ++seq;
            try {
                const r = await api('/cars/places?' + new URLSearchParams({location_id: params.get('location_id'), q: input.value.trim()}));
                if (mine !== seq || !r.suggestions.length) { if (mine === seq) close(); return; }
                box.innerHTML = r.suggestions.map((s, i) => '<li data-i="' + i + '"><strong>' + esc(s.text) + '</strong>' + (s.detail ? '<small>' + esc(s.detail) + '</small>' : '') + '</li>').join('')
                    + (r.provider === 'google' ? '<li class="place-suggest-credit">Gợi ý bởi Google</li>' : r.provider === 'geoapify' ? '<li class="place-suggest-credit">Dữ liệu © OpenStreetMap · Geoapify</li>' : '');
                box._items = r.suggestions; box.hidden = false;
            } catch { close(); }
        };
        input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(open, 250); });
        input.addEventListener('focus', open); input.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); }); input.addEventListener('blur', () => setTimeout(close, 120));
        box.addEventListener('mousedown', (e) => { const li = e.target.closest('[data-i]'); if (!li) return; e.preventDefault(); input.value = box._items[Number(li.dataset.i)].text; input.dispatchEvent(new Event('input')); clearTimeout(timer); seq++; close(); });
    });

    // ---------- Khởi động ----------
    $('ck-continue').addEventListener('click', submitInfo);
    $('ck-form').addEventListener('submit', (e) => { e.preventDefault(); submitInfo(); });
    document.querySelectorAll('#ck-form input,#ck-form textarea').forEach((n) => n.addEventListener('input', () => n.closest('.ck-field')?.classList.remove('is-bad')));
    if (params.get('payos') === 'cancel') payError('Bạn đã hủy thanh toán. Quét mã QR bên dưới hoặc bấm "Tạo mã QR mới" nếu muốn trả tiếp.', 'info');
    const fail = (e) => { if (e.message === 'login') return; setState('ended'); $('ck-ended').hidden = false; $('ck-ended-title').textContent = 'Không mở được đơn thuê xe'; $('ck-ended-text').textContent = e.status === 404 ? 'Không tìm thấy đơn thuê xe này.' : e.message; };
    (id ? load() : initDraft()).catch(fail);
    setInterval(tick, 1000);
    const loop = () => poll().finally(() => setTimeout(loop, returning && Date.now() < returnUntil ? 1200 : 2500)); setTimeout(loop, 1500);
    setInterval(() => { if (id && !busy && !saving && !finished && !document.hidden) load().catch(() => {}); }, 15000);
})();
