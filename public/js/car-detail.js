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

    async function run() {
        for (const k of ['vehicle', 'location_id', 'pickup_at', 'dropoff_at']) if (!params.get(k)) return fail('Thiếu thông tin tìm xe. Hãy quay lại trang Thuê xe và chọn xe lại.');
        const q = new URLSearchParams({location_id: params.get('location_id'), pickup_at: params.get('pickup_at'), dropoff_at: params.get('dropoff_at'), journey_type: params.get('journey_type') || 'self-drive'});
        const r = await fetch('/api/cars/search?' + q, {headers: {Accept: 'application/json'}}), data = await r.json().catch(() => ({}));
        if (!r.ok) return fail(data.message || Object.values(data.errors || {}).flat()[0] || 'Chưa tải được thông tin xe.');
        const v = (data.data || []).find((x) => String(x.id) === params.get('vehicle'));
        if (!v) return fail('Không tìm thấy xe này trong thời gian bạn chọn. Hãy quay lại và tìm lại.');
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
        $('cd-pick').textContent = pickup || 'Chưa chọn (nhập ở bước sau)'; $('cd-drop').textContent = dropoff || 'Trả tại nơi nhận';
        for (const [id, text] of [['cd-pick-map', pickup], ['cd-drop-map', dropoff]]) { const a = $(id); if (text) a.href = map(text); else a.hidden = true; }
        $('cd-rent-label').textContent = 'Thuê xe (' + v.quote.days + ' ngày × ' + money(v.quote.unit_price) + ')'; $('cd-rent').textContent = money(v.quote.unit_price * v.quote.days);
        $('cd-driver-row').hidden = !v.quote.driver_fee; $('cd-driver').textContent = money(v.quote.driver_fee); $('cd-total').textContent = money(v.quote.total_price);
        $('cd-deposit').hidden = !v.quote.deposit; $('cd-deposit').textContent = 'Cọc khi nhận xe: ' + money(v.quote.deposit) + ' (trả trực tiếp, không nằm trong tổng tiền thanh toán online).';
        if (!v.quote.deposit) $('cd-deposit-li').hidden = true;
        $('cd-avail').textContent = v.available < 1 ? 'Xe đã hết trong thời gian này.' : (v.available <= 2 ? 'Chỉ còn ' + v.available + ' xe.' : 'Xe còn sẵn trong thời gian bạn chọn.');
        const go = $('cd-go'); if (v.available < 1) { go.setAttribute('aria-disabled', 'true'); go.removeAttribute('href'); go.textContent = 'Hết xe'; }
        else go.href = '/car-rentals/checkout?' + params;
        $('cd-grid').hidden = false; $('cd')?.setAttribute('data-state', 'ready');
    }
    run().catch(() => fail('Chưa tải được thông tin xe. Vui lòng thử lại.'));
})();
