/* Angel — trang thanh toán độc lập: Bước 1 "Thông tin" → Bước 2 "Thanh toán" (QR payOS trong chính trang này). */
(() => {
    const cfg = JSON.parse(document.getElementById('ck-config').textContent);
    const id = cfg.bookingId, base = '/api/demo/bookings/' + id;
    const $ = (k) => document.getElementById(k), body = document.body;
    const labels = {success:'Thành công',failed:'Thất bại',cancelled:'Đã hủy',expired:'Hết hạn',pending:'Chờ thanh toán',confirmed:'Đã xác nhận',completed:'Hoàn tất',reconciliation:'Đã nhận tiền · Cần đối soát',late_reconciliation:'Tiền đến sau khi đơn kết thúc · Đối soát',amount_mismatch_reconciliation:'Số tiền không khớp · Đối soát'};
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = (v) => new Intl.NumberFormat('vi-VN', {style:'currency',currency:'VND',minimumFractionDigits:Number.isInteger(Number(v))?0:2,maximumFractionDigits:2}).format(Number(v));
    const reference = (v) => String(v ?? '').replace(/^DEMO_LOCAL_/, 'ANGEL-PAY-').replace(/^DEMO_/, 'ANGEL-PAY-');
    const dmy = (d) => { const [y, m, day] = String(d).slice(0, 10).split('-'); return day + '/' + m + '/' + y; };
    const params = new URLSearchParams(location.search), returning = params.get('payos') === 'return', returnUntil = Date.now() + 90000;
    let state = null, step = null, busy = false, saving = false, paidHandled = false, payosLink = null, payosBusy = false, payosFailed = false, qrSvg = '';

    async function request(url, options = {}) {
        const token = localStorage.getItem('token');
        if (!token) { location.assign('/login'); throw new Error('Vui lòng đăng nhập.'); }
        const r = await fetch(url, {...options, headers: {Accept:'application/json','Content-Type':'application/json',Authorization:'Bearer ' + token, ...options.headers}});
        const data = await r.json().catch(() => ({}));
        if (!r.ok) {
            const error = new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'Chưa thể xử lý. Vui lòng thử lại.');
            error.detail = data.detail; error.status = r.status; error.errors = data.errors || {};
            if (r.status === 401) location.assign('/login');
            throw error;
        }
        return data;
    }
    function alertBox(text, tone = 'info') { const n = $('ck-alert'); n.hidden = !text; n.textContent = text || ''; n.dataset.tone = tone; }

    // ---------- Bước & trạng thái ----------
    function setStep(next) {
        step = next; body.dataset.step = next;
        $('ck-step-info').hidden = next !== 'info'; $('ck-step-pay').hidden = next !== 'pay'; $('ck-submitbar').hidden = next !== 'info';
        document.querySelectorAll('.ck-steps li[data-s]').forEach((li) => { li.classList.toggle('is-on', li.dataset.s === next); li.classList.toggle('is-done', next === 'pay' && li.dataset.s === 'info'); });
        $('sum-title').textContent = next === 'pay' ? 'Tóm tắt khách sạn' : 'Tóm tắt đặt phòng';
        $('sum-code').hidden = next !== 'pay'; window.scrollTo({top: 0});
        if (next === 'pay') payosEnsure();
    }
    function setState(s) { body.dataset.state = s; $('ck-grid').hidden = s !== 'open'; }

    // ---------- Hiển thị đơn ----------
    const GUEST_CODES = ['+84','+1','+44','+61','+65','+81','+82','+86','+66'];
    function splitPhone(raw) {
        const t = String(raw || '').trim(); if (!t) return ['+84', ''];
        if (t.startsWith('+')) { const code = GUEST_CODES.filter((c) => t.startsWith(c)).sort((a, b) => b.length - a.length)[0]; if (code) return [code, t.slice(code.length).trim()]; }
        return ['+84', t.replace(/^\+?84\s*/, '')];
    }
    function composePhone() {
        const code = $('f-code').value; let n = $('f-phone').value.trim().replace(/[^0-9]/g, '');
        if (code === '+84') n = n.replace(/^0+/, '');
        return n ? code + ' ' + n : '';
    }
    function prefill(c) {
        if (prefill.done) return; prefill.done = true;
        const g = c.guest, acc = c.account || {};
        // Họ/tên là của người lưu trú: không lấy từ tên tài khoản, chỉ điền lại khi khách đã nhập ở đơn này.
        $('f-last').value = g?.last_name ?? ''; $('f-given').value = g?.given_name ?? '';
        $('f-email').value = g?.email ?? acc.email ?? '';
        const [code, num] = splitPhone(g?.phone ?? acc.phone); $('f-code').value = code; $('f-phone').value = num;
        document.querySelectorAll('input[name=requests]').forEach((box) => { box.checked = !!g?.requests?.includes(box.value); });
        $('f-note').value = g?.note ?? '';
    }
    const tone = (v) => ['success','confirmed','completed'].includes(v) ? 'success' : ['failed','expired'].includes(v) ? 'danger' : v === 'pending' || String(v).includes('reconciliation') ? 'warning' : 'neutral';
    function render() {
        const b = state.booking, p = state.payment, s = b.summary, c = state.checkout, h = c.hotel, line = s.lines[0] || {};
        $('sum-code').textContent = 'Mã đặt phòng #' + b.id;
        $('sum-hotel').textContent = h.name || s.hotel || '—'; $('sum-stars').textContent = '★'.repeat(Math.max(0, Math.min(5, h.star_rating || 0)));
        $('sum-addr').textContent = h.address || ''; $('sum-addr').hidden = !h.address;
        $('sum-in').textContent = dmy(b.check_in); $('sum-out').textContent = dmy(b.check_out);
        $('sum-in-t').textContent = 'từ ' + h.check_in_time; $('sum-out-t').textContent = 'trước ' + h.check_out_time;
        const nights = Number(line.nights || Math.round((Date.parse(b.check_out) - Date.parse(b.check_in)) / 864e5));
        $('sum-nights').textContent = nights + ' đêm';
        $('sum-room').textContent = s.lines.map((l) => Number(l.quantity) + ' × ' + l.name).join(', ');
        $('sum-guests').textContent = Number(b.num_guests) + ' khách';
        $('pol-times').textContent = 'Nhận phòng từ ' + h.check_in_time + ', trả phòng trước ' + h.check_out_time + '. Giá hiển thị đã gồm thuế và phí.';
        $('ck-rebook').href = '/hotels/' + h.id;
        const nightly = Array.isArray(b.nightly_rates) ? b.nightly_rates : s.lines.flatMap((l) => l.nightly_rates || []);
        $('sum-nightly').hidden = !nightly.length;
        $('sum-nightly-rows').innerHTML = nightly.map((n) => { const q = Number(n.quantity || line.quantity || 1);
            const sub = n.source === 'sale' && n.label ? '<small>' + esc(n.label) + '</small>' : (n.base_price != null && n.surcharge != null && Number(n.surcharge) !== 0 ? '<small>Giá cơ bản ' + money(n.base_price) + ' · phụ thu +' + money(n.surcharge) + '</small>' : '');
            return '<li><span>' + esc(dmy(n.date || n.night_date)) + sub + '</span><b>' + money(Math.round(Number(n.unit_price) * 100) * q / 100) + '</b></li>'; }).join('');
        $('sum-sub-row').hidden = $('sum-promo-row').hidden = !b.promotion;
        if (b.promotion) { $('sum-sub').textContent = money(b.promotion.subtotal); $('sum-promo-code').textContent = 'Mã giảm giá ' + b.promotion.code; $('sum-promo').textContent = '−' + money(b.promotion.discount_amount); }
        $('sum-total').textContent = money(b.total_price); $('ck-total').textContent = money(b.total_price);
        const g = c.guest; $('sum-contact-row').hidden = !g;
        if (g) $('sum-contact').innerHTML = esc(g.last_name + ' ' + g.given_name) + '<br>' + esc(g.email) + '<br>' + esc(g.phone);
        $('demo-history').innerHTML = state.transactions.length ? state.transactions.map((t) => '<tr><td>' + esc(reference(t.merchant_ref)) + '</td><td><span class="ck-state" data-tone="' + tone(t.outcome) + '">' + esc(labels[t.outcome] || t.outcome) + '</span></td><td>' + money(t.amount) + '</td></tr>').join('') : '<tr><td colspan="3">Chưa có kết quả thanh toán.</td></tr>';
        prefill(c);
        staticFallback(b);
        const paid = ['confirmed', 'completed'].includes(b.status), ended = ['cancelled', 'expired'].includes(b.status);
        if (paid) return showPaid(b);
        if (ended) return showEnded(b, p);
        setState('open'); $('ck-success').hidden = true; $('ck-ended').hidden = true;
        $('ck-returning').hidden = !(returning && !paidHandled && Date.now() < returnUntil);
        if (p.payment_status === 'failed') alertBox('Thanh toán thất bại. Bạn có thể thử lại trong thời hạn giữ phòng.', 'warning');
        if (state.transactions.some((e) => String(e.outcome).includes('reconciliation'))) alertBox('Có giao dịch được ghi nhận để đối soát. Đơn giữ nguyên trạng thái; hãy liên hệ hỗ trợ để kiểm tra kết quả xử lý.', 'warning');
        tick();
    }
    function showEnded(b) {
        setState('ended'); $('ck-success').hidden = true; $('ck-returning').hidden = true; $('ck-ended').hidden = false;
        $('ck-ended-title').textContent = b.status === 'expired' ? 'Đơn đặt phòng đã hết hạn giữ phòng' : 'Đơn đặt phòng đã được hủy';
        $('ck-ended-text').textContent = 'Phòng đã được giải phóng. Bạn có thể đặt lại cho cùng khách sạn; nếu đã chuyển tiền cho đơn này, hãy liên hệ hỗ trợ để đối soát.';
        document.querySelectorAll('.ck-steps li[data-s]').forEach((li) => li.classList.remove('is-on', 'is-done'));
    }
    function showPaid(b) {
        setState('paid'); $('ck-ended').hidden = true; $('ck-returning').hidden = true; $('ck-success').hidden = false;
        const s = state.booking.summary, name = state.checkout.hotel.name || s.hotel;
        $('ps-lead').textContent = 'Đơn đặt phòng #' + b.id + ' đã được xác nhận. Cảm ơn bạn đã tin chọn Angel.';
        $('ps-amount').textContent = money(b.total_price); $('ps-hotel').textContent = name || '—';
        $('ps-stay').textContent = dmy(b.check_in) + ' → ' + dmy(b.check_out); $('ps-code').textContent = '#' + b.id;
        document.querySelectorAll('.ck-steps li[data-s]').forEach((li) => { li.classList.remove('is-on'); li.classList.add('is-done'); });
        $('demo-delivery').hidden = !state.invoice; $('demo-delivery').textContent = state.invoice ? 'Hóa đơn đã sẵn sàng để tải.' : '';
        if (!paidHandled && state.confirmation_email?.status === 'sent') showMail('sent', state.checkout.guest?.email || state.checkout.account.email);
        window.scrollTo({top: 0});
    }

    // ---------- Đồng hồ giữ phòng ----------
    let expiredLoaded = false;
    function tick() {
        if (!state || state.booking.status !== 'pending') return;
        const sec = Math.max(0, Math.ceil((Date.parse(state.expires_at_utc) - Date.now()) / 1000)), text = String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
        document.querySelectorAll('[data-countdown]').forEach((n) => { n.textContent = text; });
        document.querySelectorAll('[data-hold]').forEach((n) => n.classList.toggle('is-low', sec <= 120));
        if (sec === 0 && !expiredLoaded) { expiredLoaded = true; load().catch(() => { expiredLoaded = false; }); }
    }

    // ---------- Bước 1: lưu thông tin ----------
    function showFieldErrors(errors) {
        document.querySelectorAll('[data-err]').forEach((n) => { const m = errors?.[n.dataset.err]; n.textContent = m ? [].concat(m)[0] : ''; n.closest('.ck-field')?.classList.toggle('is-bad', !!m); });
    }
    function validate() {
        const e = {}, v = (k) => $(k).value.trim();
        if (!v('f-last')) e.last_name = 'Vui lòng nhập họ.';
        if (!v('f-given')) e.given_name = 'Vui lòng nhập tên đệm.';
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v('f-email'))) e.email = v('f-email') ? 'Email chưa hợp lệ.' : 'Vui lòng nhập email.';
        const digits = $('f-phone').value.replace(/\D/g, '');
        if (!digits) e.phone = 'Vui lòng nhập số điện thoại.'; else if (digits.length < 7 || digits.length > 12) e.phone = 'Số điện thoại chưa hợp lệ.';
        return e;
    }
    async function submitInfo() {
        if (saving) return;
        const errors = validate(); showFieldErrors(errors); $('ck-form-error').hidden = true;
        if (Object.keys(errors).length) { document.querySelector('.is-bad input')?.focus(); return; }
        saving = true; const btn = $('ck-continue'); btn.disabled = true; btn.textContent = 'Đang lưu…';
        try {
            const r = await request(base + '/guest', {method: 'PUT', body: JSON.stringify({
                last_name: $('f-last').value.trim(), given_name: $('f-given').value.trim(), email: $('f-email').value.trim(), phone: composePhone(),
                requests: [...document.querySelectorAll('input[name=requests]:checked')].map((b) => b.value), note: $('f-note').value.trim()})});
            state.checkout.guest = r.guest; render(); setStep('pay');
        } catch (e) {
            showFieldErrors(e.errors); const m = $('ck-form-error'); m.hidden = false; m.textContent = e.status === 409 ? e.message : (Object.keys(e.errors || {}).length ? 'Vui lòng kiểm tra lại các trường được đánh dấu.' : e.message);
            if (e.status === 409) load().catch(() => {});
        } finally { saving = false; btn.disabled = false; btn.textContent = 'Tiếp tục'; }
    }

    // ---------- payOS (logic giữ nguyên) ----------
    const BANKS = {'970422':'MB Bank','970436':'Vietcombank','970407':'Techcombank','970415':'VietinBank','970418':'BIDV','970405':'Agribank','970416':'ACB','970403':'Sacombank','970432':'VPBank','970423':'TPBank'};
    const openLink = (l) => !!l && ['PENDING', 'PROCESSING', 'UNDERPAID'].includes(l.status) && Date.parse(l.expires_at_utc) > Date.now();
    const pendingOrder = () => state && state.booking.status === 'pending' && state.payment.payment_status === 'pending';
    function drawQr(text, label) {
        const q = window.qrcode(0, 'M'); q.addData(text); q.make(); const box = $('ck-qr');
        box.innerHTML = q.createSvgTag({cellSize: 4, margin: 2, scalable: true, alt: label}); qrSvg = box.innerHTML;
        const svg = box.querySelector('svg'); if (svg) { svg.removeAttribute('width'); svg.removeAttribute('height'); svg.setAttribute('role', 'img'); }
        $('ck-save-qr').hidden = false;
    }
    // Logo ngân hàng: nếu có file /image/banks/{BIN}.png thì dùng, không thì hiện ô chữ viết tắt.
    function setBank(name, bin) {
        $('pi-bank').textContent = name;
        const words = String(name).replace(/\b(bank|ngân hàng)\b/gi, '').trim().split(/\s+/).filter(Boolean);
        $('pi-bank-mark').textContent = (words[0] && words[0].length <= 4 ? words[0] : words.map((w) => w[0]).join('').slice(0, 3)).toUpperCase();
        const img = $('pi-bank-logo'); img.hidden = true; $('pi-bank-mark').hidden = false;
        if (bin) { img.onload = () => { img.hidden = false; $('pi-bank-mark').hidden = true; }; img.onerror = () => { img.hidden = true; }; img.src = '/image/banks/' + bin + '.png'; }
    }
    function payosRender(link) {
        payosLink = link; if (!cfg.payosEnabled) return;
        const open = openLink(link), box = $('ck-qr');
        if (open && window.qrcode) drawQr(link.qr_code, 'Mã QR thanh toán');
        else { qrSvg = ''; $('ck-save-qr').hidden = true; box.innerHTML = '<span class="ck-qr-ph">' + (link?.status === 'PAID' ? 'Đã nhận thanh toán' : 'Chưa có mã QR đang mở') + '</span>'; }
        $('ck-live').hidden = !open;
        const show = open && !!link.account_number; $('ck-bank').hidden = !show;
        if (show) { setBank(BANKS[link.bank_bin] || ('Ngân hàng ' + (link.bank_bin || '')), link.bank_bin); $('pi-account').textContent = link.account_number; $('pi-name').textContent = link.account_name || '—';
            $('pi-amount').textContent = money(link.amount); $('pi-amount').dataset.raw = String(link.amount); $('pi-content').textContent = link.description; }
        $('ck-newqr').hidden = !(pendingOrder() && !open && link?.status !== 'PAID');
    }
    function payError(text, t) { const n = $('ck-pay-error'); n.textContent = text; n.hidden = !text; n.className = 'ck-note' + (t === 'info' ? '' : ' ck-note--err'); if (t === 'info') n.dataset.tone = 'info'; else delete n.dataset.tone; }
    async function payosEnsure(force = false, early = false) {
        if (!cfg.payosEnabled || payosBusy || paidHandled) return;
        if (!early) { if (!state) return; if (!pendingOrder()) { payosRender(payosLink); return; } }
        if (!force && (payosFailed || openLink(payosLink))) return;
        if (!force && payosLink && ['CANCELLED', 'EXPIRED', 'FAILED'].includes(payosLink.status)) { payosRender(payosLink); return; }
        payosBusy = true;
        try { payosRender(await request(base + '/payos', {method: 'POST', body: '{}'})); payosFailed = false; if ($('ck-pay-error').dataset.tone !== 'info') payError(''); }
        catch (e) { if (!(early && e.status === 409)) { payosFailed = true; payError(e.message + (e.detail ? ' (' + e.detail + ')' : '')); } payosRender(payosLink); }
        finally { payosBusy = false; }
    }
    // Không có payOS: QR VietQR theo đơn (đã điền số tiền + nội dung) hoặc ảnh QR tĩnh của quản trị.
    const BANK_BIN = {mb:'970422',mbbank:'970422',vietcombank:'970436',vcb:'970436',techcombank:'970407',tcb:'970407',vietinbank:'970415',ctg:'970415',bidv:'970418',agribank:'970405',acb:'970416',sacombank:'970403',stb:'970403',vpbank:'970432',tpbank:'970423'};
    const tlv = (tag, v) => tag + String(v.length).padStart(2, '0') + v;
    function crc16(t) { let c = 0xFFFF; for (const byte of new TextEncoder().encode(t)) { c ^= byte << 8; for (let i = 0; i < 8; i++) c = (c & 0x8000) ? ((c << 1) ^ 0x1021) & 0xFFFF : (c << 1) & 0xFFFF; } return c.toString(16).toUpperCase().padStart(4, '0'); }
    function vietQrPayload(bin, account, amount, content) {
        const merchant = tlv('00', 'A000000727') + tlv('01', tlv('00', bin) + tlv('01', account)) + tlv('02', 'QRIBFTTA');
        const b = tlv('00', '01') + tlv('01', amount ? '12' : '11') + tlv('38', merchant) + tlv('53', '704') + (amount ? tlv('54', String(amount)) : '') + tlv('58', 'VN') + (content ? tlv('62', tlv('08', content)) : '') + '6304';
        return b + crc16(b);
    }
    function staticFallback(b) {
        if (cfg.payosEnabled || staticFallback.done || b.status !== 'pending') return; staticFallback.done = true;
        const bank = cfg.bank || {}, bin = BANK_BIN[String(bank.name || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]/g, '')], account = String(bank.account || '').replace(/\D/g, '');
        const total = Number(b.total_price), amount = Number.isInteger(total) && total >= 1000 && total < 1e10 ? total : 0, content = ('ANGEL' + id).length <= 9 ? 'ANGEL' + id : 'AG' + id;
        if (bin && account.length >= 6 && account.length <= 19 && window.qrcode) drawQr(vietQrPayload(bin, account, amount, content), 'Mã QR chuyển khoản có sẵn số tiền');
        else if (bank.qr) { $('ck-qr').innerHTML = '<img src="' + esc(bank.qr) + '" alt="QR chuyển khoản ' + esc(bank.name) + '">'; }
        $('ck-bank').hidden = false;
        setBank(bank.name || '—', bin); $('pi-account').textContent = bank.account || '—'; $('pi-name').textContent = bank.holder || '—';
        $('pi-amount').textContent = money(b.total_price); $('pi-amount').dataset.raw = String(b.total_price); $('pi-content').textContent = content;
        const n = $('ck-manual'); n.hidden = false; n.textContent = 'Chuyển khoản đúng số tiền và nội dung ở trên. Đơn sẽ được xác nhận sau khi quản trị viên đối soát khoản chuyển.';
    }
    $('ck-newqr').addEventListener('click', () => { payosFailed = false; payosEnsure(true); });
    $('ck-save-qr').addEventListener('click', () => {
        const svg = $('ck-qr').querySelector('svg'); if (!svg) return;
        const clone = svg.cloneNode(true); clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg'); clone.setAttribute('width', 560); clone.setAttribute('height', 560);
        const img = new Image(), url = URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(clone)], {type: 'image/svg+xml'}));
        img.onload = () => {
            const c = document.createElement('canvas'); c.width = 640; c.height = 720; const x = c.getContext('2d');
            x.fillStyle = '#fff'; x.fillRect(0, 0, 640, 720); x.drawImage(img, 40, 40, 560, 560);
            x.fillStyle = '#142B49'; x.textAlign = 'center'; x.font = '600 26px sans-serif'; x.fillText(money(state.booking.total_price), 320, 650); x.font = '18px sans-serif'; x.fillStyle = '#64748B'; x.fillText('Angel · Đơn #' + id, 320, 686);
            c.toBlob((blob) => { const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'ANGEL-QR-don-' + id + '.png'; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 10000); });
            URL.revokeObjectURL(url);
        };
        img.src = url;
    });
    document.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
        const node = $(button.dataset.copy), text = node.dataset.raw || node.textContent;
        try { await navigator.clipboard.writeText(text); } catch { const a = document.createElement('textarea'); a.value = text; document.body.append(a); a.select(); document.execCommand('copy'); a.remove(); }
        const old = button.textContent; button.textContent = 'Đã chép'; setTimeout(() => { button.textContent = old; }, 1500);
    }));

    // ---------- Email xác nhận + kết quả ----------
    function showMail(status, to) {
        const line = $('ps-mail'); line.dataset.tone = 'ok'; line.hidden = false;
        if (status === 'sent') line.textContent = 'Đã gửi email xác nhận kèm hóa đơn tới ' + to + '.';
        else if (status === 'disabled' || !status) line.hidden = true;
        else if (['sending', 'not_sent'].includes(status)) line.textContent = 'Đang gửi email xác nhận tới ' + to + '…';
        else { line.dataset.tone = 'warn'; line.textContent = 'Chưa gửi được email xác nhận tới ' + to + '. Bạn vẫn tải được hóa đơn ở nút bên dưới; hệ thống sẽ tự thử lại.'; }
    }
    async function mailBeat(info) {
        showMail(info?.status || 'not_sent', info?.to || 'email của bạn');
        if (['sent', 'disabled', 'sending'].includes(info?.status)) return;
        try { const r = await request(base + '/confirmation-email', {method: 'POST', body: '{}'}); showMail(r.status, r.to); } catch { showMail('failed', info?.to || 'email của bạn'); }
    }
    async function checkNow(fresh) {
        const r = await request(base + '/payos' + (fresh ? '?fresh=1' : '')); if (r.link) payosRender(r.link);
        if (['confirmed', 'completed'].includes(r.booking_status)) { paidHandled = true; await load(); mailBeat(r.email); return true; }
        return false;
    }
    async function poll() {
        if (!cfg.payosEnabled || payosBusy || paidHandled || !pendingOrder() || (document.hidden && !returning)) return;
        try {
            const before = payosLink?.status;
            if (await checkNow(returning)) return;
            if (payosLink && payosLink.status !== before) await load();
            if (returning && Date.now() >= returnUntil) { $('ck-returning-title').textContent = 'Chưa thấy tiền về'; $('ck-returning-text').textContent = 'Nếu bạn đã chuyển khoản, hệ thống sẽ tự cập nhật trong ít phút, bạn có thể đóng trang. Nếu chưa, hãy quét lại mã QR.'; }
        } catch {}
    }
    $('ck-paid').addEventListener('click', async () => {
        if (busy) return; busy = true; const btn = $('ck-paid'); btn.disabled = true; btn.textContent = 'Đang xác nhận…';
        try {
            const ok = cfg.payosEnabled ? await checkNow(true) : (await load(), ['confirmed', 'completed'].includes(state.booking.status));
            if (!ok && !paidHandled && pendingOrder()) payError(cfg.payosEnabled ? 'Chưa thấy tiền về. Ngân hàng có thể mất vài chục giây; trang sẽ tự cập nhật ngay khi nhận được tiền.' : 'Đơn đang chờ quản trị viên xác nhận khoản chuyển.', 'info');
        } catch (e) { payError(e.message); } finally { busy = false; btn.disabled = false; btn.textContent = 'Vâng, tôi đã trả tiền'; }
    });
    $('ps-invoice').addEventListener('click', async () => {
        try { const r = await fetch('/api/invoices/' + id + '/pdf', {headers: {Authorization: 'Bearer ' + localStorage.getItem('token')}}); if (!r.ok) throw new Error('Chưa tải được hóa đơn.');
            const url = URL.createObjectURL(await r.blob()), a = document.createElement('a'); a.href = url; a.download = 'ANGEL-hoa-don-' + id + '.pdf'; a.click(); setTimeout(() => URL.revokeObjectURL(url), 10000);
        } catch (e) { alertBox(e.message, 'danger'); }
    });

    // ---------- Khởi động ----------
    async function load() {
        state = await request(base); render();
        if (step === null) setStep(params.get('payos') || state.checkout.guest ? 'pay' : 'info');
        else if (state.booking.status !== 'pending') payosRender(payosLink);
        else payosEnsure();
        return state;
    }
    $('ck-continue').addEventListener('click', submitInfo);
    $('ck-form').addEventListener('submit', (e) => { e.preventDefault(); submitInfo(); });
    $('ck-back').addEventListener('click', () => setStep('info'));
    // Thoát khi đơn còn đang giữ phòng: nhắc rằng phòng vẫn được giữ và cách quay lại.
    $('ck-exit').addEventListener('click', async (e) => {
        if (!state || state.booking.status !== 'pending') return;
        e.preventDefault();
        const left = document.querySelector('[data-countdown]')?.textContent || '';
        if (await AngelSheet.confirm({tone: 'warn', title: 'Rời khỏi trang thanh toán?', text: 'Phòng vẫn được giữ cho bạn' + (left && left !== '--:--' ? ' trong ' + left : '') + '. Hết thời gian mà chưa thanh toán, đơn sẽ tự hủy và phòng được trả lại.',
            items: ['Bạn có thể quay lại thanh toán từ mục "Thanh toán" trong tài khoản.'], keepText: 'Ở lại và thanh toán', goText: 'Rời khỏi trang'})) location.assign('/payments');
    });
    document.querySelectorAll('#ck-form input,#ck-form select').forEach((n) => n.addEventListener('input', () => n.closest('.ck-field')?.classList.remove('is-bad')));
    if (cfg.payosEnabled) {
        if (params.get('payos') === 'cancel') payError('Bạn đã hủy thanh toán. Quét mã QR bên dưới hoặc bấm "Tạo mã QR mới" nếu muốn trả tiếp.', 'info');
        if (returning) $('ck-returning').hidden = false;
        setTimeout(() => payosEnsure(false, true), 0); // tạo mã QR ngay khi vào trang (trong lúc khách nhập thông tin) → bước 2 hiện tức thì
        const loop = () => poll().finally(() => setTimeout(loop, returning && Date.now() < returnUntil ? 1200 : 2000)); setTimeout(loop, returning ? 700 : 1500);
    }
    load().catch((e) => { setState('ended'); $('ck-ended').hidden = false; $('ck-ended-title').textContent = 'Không mở được đơn đặt phòng'; $('ck-ended-text').textContent = e.message; });
    setInterval(tick, 1000); setInterval(() => { if (!busy && !saving && !document.hidden && step) load().catch(() => {}); }, 10000);
})();
