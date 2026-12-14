/* Thuê xe: tìm xe trống theo thành phố/thời gian, báo giá theo ngày, đặt xe và giữ xe 15 phút. */
(() => {
    'use strict';
    const page = document.querySelector('[data-transport="cars"]');
    if (!page) return;
    const $ = (id) => document.getElementById(id);
    const money = (v) => new Intl.NumberFormat('vi-VN').format(Number(v)) + ' ₫';
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const dmy = (s) => { const [d, t] = String(s).split(' '); const [y, m, day] = d.split('-'); return `${t} · ${day}/${m}/${y}`; };
    const ICONS = {economy: '🚗', sedan: '🚘', suv: '🚙', mpv: '🚐', van: '🚌'};
    const GEARS = {automatic: 'Số tự động', manual: 'Số sàn'}, FUELS = {petrol: 'Xăng', diesel: 'Dầu', hybrid: 'Hybrid', electric: 'Điện'};
    let last = null, results = [];

    async function api(path, options = {}) {
        const token = localStorage.getItem('token');
        const r = await fetch('/api' + path, {...options, headers: {Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? {Authorization: 'Bearer ' + token} : {}), ...options.headers}});
        const data = await r.json().catch(() => ({}));
        if (!r.ok) { const e = new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Chưa thực hiện được. Vui lòng thử lại.'); e.status = r.status; e.errors = data.errors || {}; throw e; }
        return data;
    }

    // Giờ nhận mặc định 09:00 có thể đã qua nếu khách mở trang buổi chiều: đẩy sang giờ tròn kế tiếp (sau ít nhất 1 giờ).
    (() => {
        const form = page.querySelector('form'), val = (n) => form?.elements[n];
        const pickDate = val('pickup_date'), pickTime = val('pickup_time'), backDate = val('return_date'), backTime = val('return_time');
        if (!pickDate || !pickTime) return;
        const p = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {timeZone: 'Asia/Ho_Chi_Minh', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23'}).formatToParts(new Date()).map((x) => [x.type, x.value]));
        const today = `${p.year}-${p.month}-${p.day}`;
        const [h, m] = pickTime.value.split(':').map(Number), nowMin = Number(p.hour) * 60 + Number(p.minute);
        if (pickDate.value !== today || h * 60 + m > nowMin + 30) return;
        const hour = Number(p.hour) + (Number(p.minute) > 0 ? 2 : 1);
        if (hour > 23) return;
        const next = `${String(hour).padStart(2, '0')}:00`;
        pickTime.value = next;
        if (backDate && backTime && backDate.value === (new Date(Date.parse(today + 'T00:00:00Z') + 86400000)).toISOString().slice(0, 10)) backTime.value = next;
        pickTime.dispatchEvent(new Event('input', {bubbles: true})); pickTime.dispatchEvent(new Event('change', {bubbles: true}));
    })();

    // ---- Danh sách thành phố có xe -----------------------------------------------------------------------------------------
    const select = $('car-location');
    api('/cars/meta').then((m) => {
        const wanted = new URLSearchParams(location.search).get('location');
        select.innerHTML = '<option value="">Chọn thành phố</option>' + (m.locations || []).map((l) => `<option value="${l.id}"${String(l.id) === wanted ? ' selected' : ''}>${esc(l.name)} (${l.vehicles} mẫu xe)</option>`).join('');
        if (!(m.locations || []).length) select.innerHTML = '<option value="">Chưa có xe cho thuê</option>';
    }).catch(() => { select.innerHTML = '<option value="">Không tải được danh sách</option>'; });

    // ---- Gợi ý địa điểm nhận/trả xe (Google Places qua server nếu có khóa, nếu không là điểm hẹn phổ biến) ------------------------
    document.querySelectorAll('[data-place-suggest]').forEach((input) => {
        const box = document.createElement('ul');
        box.className = 'place-suggest'; box.setAttribute('role', 'listbox'); box.hidden = true;
        input.parentElement.style.position = 'relative'; input.parentElement.appendChild(box);
        input.setAttribute('role', 'combobox'); input.setAttribute('aria-expanded', 'false');
        let timer = 0, seq = 0;
        const close = () => { box.hidden = true; input.setAttribute('aria-expanded', 'false'); };
        const open = async () => {
            if (!select.value) { close(); return; }
            const mine = ++seq;
            try {
                const r = await api('/cars/places?' + new URLSearchParams({location_id: select.value, q: input.value.trim()}));
                if (mine !== seq || !r.suggestions.length) { if (mine === seq) close(); return; }
                box.innerHTML = r.suggestions.map((s, i) => `<li role="option" tabindex="-1" data-i="${i}"><strong>${esc(s.text)}</strong>${s.detail ? `<small>${esc(s.detail)}</small>` : ''}</li>`).join('')
                    + (r.provider === 'google' ? '<li class="place-suggest-credit" aria-hidden="true">Gợi ý bởi Google</li>' : (r.provider === 'geoapify' ? '<li class="place-suggest-credit" aria-hidden="true">Dữ liệu © OpenStreetMap · Geoapify</li>' : ''));
                box._items = r.suggestions; box.hidden = false; input.setAttribute('aria-expanded', 'true');
            } catch (e) { close(); }
        };
        input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(open, 250); });
        input.addEventListener('focus', open);
        input.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
        box.addEventListener('mousedown', (e) => {
            const li = e.target.closest('[data-i]'); if (!li) return;
            e.preventDefault(); input.value = box._items[Number(li.dataset.i)].text; input.dispatchEvent(new Event('input', {bubbles: false})); clearTimeout(timer); seq++; close();
        });
        input.addEventListener('blur', () => setTimeout(close, 120));
        select.addEventListener('change', () => { close(); });
    });

    // ---- Tìm xe ------------------------------------------------------------------------------------------------------------------
    page.addEventListener('angel:car-search', async (event) => {
        const f = event.detail, sameLocation = f.same_location === 'on';
        const cityName = select.selectedOptions[0]?.textContent.replace(/ \(\d+ mẫu xe\)$/, '') || '';
        f.pickup = (f.pickup || '').trim() || ('Trung tâm ' + cityName);   // bỏ trống = nhận xe ở trung tâm thành phố
        last = {query: {location_id: f.location_id, pickup_at: f.pickup_date + ' ' + f.pickup_time, dropoff_at: f.return_date + ' ' + f.return_time, journey_type: f.journey_type || 'self-drive', ...(f.seats ? {seats: f.seats} : {})},
            pickup: f.pickup, dropoff: sameLocation ? f.pickup : (f.dropoff || f.pickup), locationName: select.selectedOptions[0]?.textContent.replace(/ \(\d+ mẫu xe\)$/, '') || ''};
        const section = $('car-results'); section.hidden = false; $('car-empty').hidden = true; $('car-list').innerHTML = '<p class="car-loading">Đang tìm xe trống…</p>';
        $('car-results-sub').textContent = '';
        section.scrollIntoView({behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start'});
        try {
            const r = await api('/cars/search?' + new URLSearchParams(last.query));
            results = r.data; last.period = r.period;
            $('car-results-sub').textContent = `${last.locationName} · ${dmy(r.period.pickup_at)} → ${dmy(r.period.dropoff_at)} · ${r.period.days} ngày thuê · ${r.journey_type === 'with-driver' ? 'Có tài xế' : 'Tự lái'}`;
            render();
        } catch (e) { $('car-list').innerHTML = ''; $('car-empty').hidden = false; $('car-empty').textContent = e.message; }
    });
    $('car-sort')?.addEventListener('change', render);

    function render() {
        const list = [...results].sort($('car-sort').value === 'seats' ? (a, b) => b.seats - a.seats || a.quote.total_price - b.quote.total_price : (a, b) => a.quote.total_price - b.quote.total_price);
        $('car-empty').hidden = !!list.length;
        if (!list.length) $('car-empty').textContent = 'Chưa có xe phù hợp ở thành phố này với lựa chọn của bạn. Hãy thử bỏ lọc số chỗ hoặc chọn thành phố khác.';
        $('car-list').innerHTML = list.map((v) => `<article class="car-card${v.available < 1 ? ' is-out' : ''}">
            <div class="car-art${v.image_url ? ' has-photo' : ''}">${v.image_url ? `<img src="${esc(v.image_url)}" alt="${esc(v.name)}" loading="lazy">` : `<span aria-hidden="true">${ICONS[v.category] || '🚗'}</span>`}<em>${esc(v.category_label)}</em></div>
            <div class="car-info"><h3>${esc(v.name)}</h3>
                <ul class="car-specs"><li>${v.seats} chỗ</li><li>${v.luggage} vali</li><li>${GEARS[v.transmission] || ''}</li><li>${FUELS[v.fuel] || ''}</li></ul>
                ${v.features.length ? `<p class="car-features">${v.features.map((x) => `<span>${esc(x)}</span>`).join('')}</p>` : ''}
                <p class="car-avail">${v.available < 1 ? 'Đã hết xe trong thời gian này' : (v.available <= 2 ? `Chỉ còn ${v.available} xe` : 'Còn xe')}${v.quote.deposit ? ` · Cọc khi nhận xe ${money(v.quote.deposit)}` : ''}</p></div>
            <div class="car-price"><small>${money(v.price_per_day)}/ngày${v.quote.driver_fee ? ' + tài xế' : ''}</small><strong>${money(v.quote.total_price)}</strong><small>${v.quote.days} ngày thuê</small>
                <button type="button" class="transport-primary" data-book="${v.id}" ${v.available < 1 ? 'disabled' : ''}>${v.available < 1 ? 'Hết xe' : 'Đặt xe'}</button></div></article>`).join('');
    }
    $('car-list').addEventListener('click', (e) => { const b = e.target.closest('[data-book]'); if (b) openBooking(results.find((v) => String(v.id) === b.dataset.book)); });

    // ---- Đặt xe: sang trang thanh toán độc lập (bước 1 Thông tin → bước 2 Thanh toán) ----------------------------------------------
    function openBooking(v) {
        if (!v) return;
        const q = new URLSearchParams({vehicle: v.id, location_id: last.query.location_id, pickup_at: last.query.pickup_at, dropoff_at: last.query.dropoff_at, journey_type: last.query.journey_type, pickup: last.pickup || ''});
        if (last.dropoff && last.dropoff !== last.pickup) q.set('dropoff', last.dropoff);
        const target = '/car-rentals/checkout?' + q;
        if (!localStorage.getItem('token')) { location.assign('/login?next=' + encodeURIComponent(target)); return; }
        location.assign(target);
    }
})();
