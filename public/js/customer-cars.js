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
    let last = null, chosen = null, results = [];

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

    // ---- Đặt xe ------------------------------------------------------------------------------------------------------------------
    const dialog = $('car-book-dialog'), form = $('car-book-form');
    function openBooking(v) {
        if (!v) return;
        if (!localStorage.getItem('token')) { location.assign('/login?next=' + encodeURIComponent(location.pathname + location.search)); return; }
        chosen = v;
        let user = {}; try { user = JSON.parse(localStorage.getItem('user') || '{}'); } catch {}
        form.reset(); form.elements.contact_name.value = user.name || ''; form.elements.contact_phone.value = user.phone || ''; form.elements.contact_email.value = user.email || '';
        form.elements.pickup_location.value = last.pickup || ''; form.elements.dropoff_location.value = last.dropoff && last.dropoff !== last.pickup ? last.dropoff : '';
        $('car-book-summary').innerHTML = `<strong>${esc(v.name)}</strong> · ${esc(last.locationName)}<br>${dmy(last.period.pickup_at)} → ${dmy(last.period.dropoff_at)} (${v.quote.days} ngày) · ${last.query.journey_type === 'with-driver' ? 'Có tài xế' : 'Tự lái'}<br><b>Tổng ${money(v.quote.total_price)}</b>${v.quote.deposit ? ` · cọc khi nhận xe ${money(v.quote.deposit)}` : ''}`;
        $('car-book-error').hidden = true; clearErrors(); dialog.showModal(); form.elements.contact_name.focus();
    }
    const clearErrors = () => form.querySelectorAll('[data-err]').forEach((n) => { n.hidden = true; n.textContent = ''; });
    $('car-book-close').addEventListener('click', () => dialog.close()); $('car-book-cancel').addEventListener('click', () => dialog.close());
    form.addEventListener('submit', async (e) => {
        e.preventDefault(); clearErrors(); $('car-book-error').hidden = true;
        const btn = $('car-book-submit'); btn.disabled = true; btn.textContent = 'Đang đặt…';
        try {
            const body = Object.fromEntries(new FormData(form)); Object.keys(body).forEach((k) => { if (body[k] === '') delete body[k]; });
            const r = await api('/cars/orders', {method: 'POST', body: JSON.stringify({...body, vehicle_id: chosen.id, journey_type: last.query.journey_type, pickup_at: last.query.pickup_at, dropoff_at: last.query.dropoff_at})});
            location.assign('/car-rentals/orders/' + r.data.id);
        } catch (err) {
            if (err.status === 401) { location.assign('/login?next=' + encodeURIComponent(location.pathname)); return; }
            let shown = false;
            Object.entries(err.errors || {}).forEach(([k, m]) => { const n = form.querySelector(`[data-err="${k}"]`); if (n) { n.textContent = [].concat(m)[0]; n.hidden = false; shown = true; } });
            if (!shown || err.status === 409) { $('car-book-error').textContent = err.message; $('car-book-error').hidden = false; }
            if (err.status === 409) page.dispatchEvent(new CustomEvent('angel:car-search', {detail: lastFormDetail()}));
        } finally { btn.disabled = false; btn.textContent = 'Đặt xe và giữ chỗ'; }
    });
    function lastFormDetail() { return Object.fromEntries(new FormData(document.querySelector('[data-transport-form]'))); }
})();
