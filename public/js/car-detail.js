/* Chi tiết xe thuê: đọc lại báo giá từ /api/cars/search cho đúng xe + thời gian, rồi chuyển sang trang thanh toán. */
(() => {
    'use strict';
    const $ = (id) => document.getElementById(id), params = new URLSearchParams(location.search);
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = (v) => new Intl.NumberFormat('vi-VN').format(Number(v)) + ' ₫';
    const dmy = (s) => { const [y, m, d] = String(s).slice(0, 10).split('-'); const wd = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'][new Date(Date.UTC(+y, +m - 1, +d)).getUTCDay()]; return wd + ', ' + d + '/' + m + '/' + y; };
    const ICONS = {economy: '🚗', sedan: '🚘', suv: '🚙', mpv: '🚐', van: '🚌'};
    const GEARS = {automatic: 'Số tự động', manual: 'Số sàn'}, FUELS = {petrol: 'Xăng', diesel: 'Dầu', hybrid: 'Hybrid', electric: 'Điện'};
    const map = (q) => 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(q);
    const fail = (t) => { $('cd-error').textContent = t; $('cd-error').hidden = false; $('cd-sub').textContent = ''; };

    const extraState = {}; let V = null, DATA = null, CATALOG = [];
    const api = async (path) => { const r = await fetch('/api' + path, {headers: {Accept: 'application/json'}}); const d = await r.json().catch(() => ({})); if (!r.ok) throw new Error(d.message || 'Chưa tải được dữ liệu.'); return d; };
    const extraAmount = (e, qty, days) => e.price * qty * (e.per === 'day' ? days : 1);

    function drawPrice() {
        const q = V.quote, days = q.days, lines = [];
        lines.push(['Thuê xe (' + days + ' ngày × ' + money(q.unit_price) + ')', q.unit_price * days]);
        (q.surcharge_lines || []).forEach((l) => lines.push([l.label + ' (+' + l.percent + '% × ' + l.days + ' ngày)', l.amount]));
        if (q.driver_fee) lines.push(['Tài xế', q.driver_fee]);
        let total = q.unit_price * days + q.surcharge + q.driver_fee;
        CATALOG.forEach((e) => { const n = extraState[e.code] || 0; if (n) { const a = extraAmount(e, n, days); total += a; lines.push([e.name + (n > 1 ? ' × ' + n : ''), a]); } });
        $('cd-lines').innerHTML = lines.map((l) => '<div><dt>' + esc(l[0]) + '</dt><dd>' + money(l[1]) + '</dd></div>').join('') + '<div class="cd-total"><dt>Tổng cộng</dt><dd id="cd-total">' + money(total) + '</dd></div>';
        const picked = CATALOG.filter((e) => extraState[e.code]).map((e) => e.code + ':' + extraState[e.code]).join(',');
        const go = $('cd-go'); if (V.available >= 1) { const p = new URLSearchParams(params); if (picked) p.set('extras', picked); else p.delete('extras'); go.href = '/car-rentals/checkout?' + p; }
    }
    function drawExtras() {
        $('cd-extras-card').hidden = !CATALOG.length;
        $('cd-extras').innerHTML = CATALOG.map((e) => '<div class="cd-extra" data-extra="' + esc(e.code) + '"><div><b>' + esc(e.name) + '</b><small>' + esc(e.description || '') + '</small><em>' + money(e.price) + (e.per === 'day' ? '/ngày' : '/đơn') + '</em></div>'
            + '<div class="cd-step" role="group" aria-label="Số lượng ' + esc(e.name) + '"><button type="button" data-d="-1" aria-label="Giảm">−</button><output>' + (extraState[e.code] || 0) + '</output><button type="button" data-d="1" aria-label="Tăng">+</button></div></div>').join('');
    }
    $('cd-extras').addEventListener('click', (ev) => {
        const b = ev.target.closest('[data-d]'); if (!b) return; const row = b.closest('[data-extra]'), e = CATALOG.find((x) => x.code === row.dataset.extra);
        extraState[e.code] = Math.max(0, Math.min(e.max_qty, (extraState[e.code] || 0) + Number(b.dataset.d))); row.querySelector('output').textContent = extraState[e.code]; row.classList.toggle('is-on', extraState[e.code] > 0); drawPrice();
    });

    async function drawMap(pickup, dropoff) {
        const box = $('cd-map'); if (!window.L) { box.hidden = true; $('cd-map-card').hidden = true; return; }
        const loc = params.get('location_id');
        const get = async (q) => (await api('/cars/geocode?' + new URLSearchParams({location_id: loc, q}))).data;
        let a = null, b = null;
        try { a = await get(pickup); b = dropoff && dropoff !== pickup ? await get(dropoff) : a; } catch {}
        if (!a) { $('cd-map-card').hidden = true; return; }
        const map = L.map(box, {scrollWheelZoom: false}).setView([a.lat, a.lon], 13);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '© OpenStreetMap'}).addTo(map);
        const icon = L.icon({iconUrl: '/vendor/leaflet/images/marker-icon.png', iconRetinaUrl: '/vendor/leaflet/images/marker-icon-2x.png', shadowUrl: '/vendor/leaflet/images/marker-shadow.png', iconSize: [25, 41], iconAnchor: [12, 41], shadowSize: [41, 41]});
        L.marker([a.lat, a.lon], {icon}).addTo(map).bindPopup('Nhận xe: ' + esc(pickup || 'Trung tâm thành phố'));
        if (b && (b.lat !== a.lat || b.lon !== a.lon)) { L.marker([b.lat, b.lon], {icon}).addTo(map).bindPopup('Trả xe: ' + esc(dropoff)); map.fitBounds([[a.lat, a.lon], [b.lat, b.lon]], {padding: [40, 40], maxZoom: 14}); }
        $('cd-map-note').textContent = a.approx ? 'Vị trí chỉ mang tính gần đúng (trung tâm thành phố). Địa chỉ chính xác sẽ được xác nhận khi Angel liên hệ giao/nhận xe.' : 'Vị trí tham khảo theo địa chỉ bạn nhập.';
        setTimeout(() => map.invalidateSize(), 300);
    }
    async function drawReviews() {
        try {
            const r = await api('/cars/vehicles/' + V.id + '/reviews'); if (!r.count) return;
            $('cd-reviews-card').hidden = false; $('cd-rate').textContent = '★ ' + r.avg + ' · ' + r.count + ' đánh giá';
            $('cd-reviews').innerHTML = r.reviews.map((x) => '<div class="cd-review"><b>' + '★'.repeat(x.rating) + '<span>' + '★'.repeat(5 - x.rating) + '</span></b> <small>' + esc(x.name) + ' · ' + esc(String(x.created_at).slice(0, 10)) + '</small>' + (x.comment ? '<p>' + esc(x.comment) + '</p>' : '') + '</div>').join('');
        } catch {}
    }

    async function run() {
        for (const k of ['vehicle', 'location_id', 'pickup_at', 'dropoff_at']) if (!params.get(k)) return fail('Thiếu thông tin tìm xe. Hãy quay lại trang Thuê xe và chọn xe lại.');
        const q = new URLSearchParams({location_id: params.get('location_id'), pickup_at: params.get('pickup_at'), dropoff_at: params.get('dropoff_at'), journey_type: params.get('journey_type') || 'self-drive'});
        let data; try { data = await api('/cars/search?' + q); } catch (e) { return fail(e.message); }
        const v = (data.data || []).find((x) => String(x.id) === params.get('vehicle'));
        if (!v) return fail('Không tìm thấy xe này trong thời gian bạn chọn. Hãy quay lại và tìm lại.');
        V = v; DATA = data; CATALOG = data.extras || [];
        (params.get('extras') || '').split(',').forEach((x) => { const [c, n] = x.split(':'); const e = CATALOG.find((y) => y.code === c); if (e) extraState[c] = Math.min(e.max_qty, Math.max(0, Number(n) || 0)); });
        const withDriver = (data.journey_type || q.get('journey_type')) === 'with-driver', pickup = params.get('pickup') || '', dropoff = params.get('dropoff') || pickup;
        document.title = v.name + ' — Chi tiết xe thuê · Angel';
        $('cd-type').textContent = withDriver ? 'Có tài xế' : 'Tự lái'; $('cd-title').textContent = withDriver ? 'Thuê xe có tài xế' : 'Thuê xe tự lái';
        $('cd-sub').textContent = [pickup, dmy(data.period.pickup_at) + ' ' + data.period.pickup_at.slice(11, 16) + ' – ' + dmy(data.period.dropoff_at) + ' ' + data.period.dropoff_at.slice(11, 16)].filter(Boolean).join(' · ');
        $('cd-pic').innerHTML = v.image_url ? '<img src="' + esc(v.image_url) + '" alt="' + esc(v.name) + '">' : '<span aria-hidden="true">' + (ICONS[v.category] || '🚗') + '</span>';
        $('cd-name').textContent = v.name; $('cd-cat').textContent = v.category_label || '';
        $('cd-specs').innerHTML = [['👤', v.seats + ' chỗ ngồi'], ['🧳', v.luggage + ' vali'], ['⚙️', GEARS[v.transmission]], [v.fuel === 'electric' ? '⚡' : '⛽', FUELS[v.fuel]]].filter((x) => x[1]).map((x) => '<li><span aria-hidden="true">' + x[0] + '</span>' + esc(x[1]) + '</li>').join('');
        $('cd-feat').innerHTML = (v.features || []).map((f) => '<span>' + esc(f) + '</span>').join('');
        $('cd-in').textContent = dmy(data.period.pickup_at); $('cd-in-t').textContent = data.period.pickup_at.slice(11, 16); $('cd-out').textContent = dmy(data.period.dropoff_at); $('cd-out-t').textContent = data.period.dropoff_at.slice(11, 16);
        $('cd-days').textContent = v.quote.days + ' ngày';
        $('cd-pick').textContent = pickup || 'Trung tâm thành phố'; $('cd-drop').textContent = dropoff || 'Trả tại nơi nhận';
        for (const [id, text] of [['cd-pick-map', pickup], ['cd-drop-map', dropoff]]) { const a = $(id); if (text) a.href = map(text); else a.hidden = true; }
        $('cd-deposit').hidden = !v.quote.deposit; $('cd-deposit').textContent = 'Cọc khi nhận xe: ' + money(v.quote.deposit) + ' (trả trực tiếp, không nằm trong tổng tiền thanh toán online).';
        if (!v.quote.deposit) $('cd-deposit-li').hidden = true;
        $('cd-avail').textContent = v.available < 1 ? 'Xe đã hết trong thời gian này.' : (v.available <= 2 ? 'Chỉ còn ' + v.available + ' xe.' : 'Xe còn sẵn trong thời gian bạn chọn.');
        const go = $('cd-go'); if (v.available < 1) { go.setAttribute('aria-disabled', 'true'); go.removeAttribute('href'); go.textContent = 'Hết xe'; }
        drawExtras(); drawPrice(); $('cd-grid').hidden = false; $('cd')?.setAttribute('data-state', 'ready');
        CATALOG.forEach((e) => { if (extraState[e.code]) document.querySelector('[data-extra="' + e.code + '"]')?.classList.add('is-on'); });
        drawMap(pickup || '', dropoff || ''); drawReviews();
    }
    run().catch(() => fail('Chưa tải được thông tin xe. Vui lòng thử lại.'));
})();
