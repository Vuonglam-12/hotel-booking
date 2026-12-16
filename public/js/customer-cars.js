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

    // Huy hiệu "N ngày" trên khối ngày: tính theo mỗi 24 giờ (làm tròn lên), giống cách tính giá ở server.
    (() => {
        const form = page.querySelector('form'), badge = $('car-days-badge');
        if (!form || !badge) return;
        const upd = () => {
            const g = (n) => form.elements[n]?.value, a = g('pickup_date') && g('pickup_time') ? Date.parse(g('pickup_date') + 'T' + g('pickup_time')) : NaN, b = g('return_date') && g('return_time') ? Date.parse(g('return_date') + 'T' + g('return_time')) : NaN;
            const ok = Number.isFinite(a) && Number.isFinite(b) && b > a;
            badge.hidden = !ok; if (ok) badge.textContent = Math.max(1, Math.ceil((b - a) / 864e5)) + ' ngày thuê';
        };
        form.addEventListener('input', upd); form.addEventListener('change', upd); setTimeout(upd, 300);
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
    const filters = {transmission: '', fuel: '', price: ''};
    $('car-sort')?.addEventListener('change', render);
    $('car-only-free')?.addEventListener('change', render);
    $('car-filters')?.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-v]'); if (!btn) return;
        const set = btn.closest('[data-filter]'); filters[set.dataset.filter] = btn.dataset.v;
        set.querySelectorAll('button').forEach((x) => x.setAttribute('aria-pressed', String(x === btn)));
        render();
    });
    const stars = (n) => '★'.repeat(Math.round(n)) + '☆'.repeat(5 - Math.round(n));
    const SORTS = {
        price: (a, b) => a.quote.total_price - b.quote.total_price, price_desc: (a, b) => b.quote.total_price - a.quote.total_price,
        seats: (a, b) => b.seats - a.seats || a.quote.total_price - b.quote.total_price, rating: (a, b) => (b.rating_avg || 0) - (a.rating_avg || 0) || a.quote.total_price - b.quote.total_price,
    };

    function render() {
        const only = $('car-only-free')?.checked;
        const list = results.filter((v) => (!filters.transmission || v.transmission === filters.transmission) && (!filters.fuel || v.fuel === filters.fuel)
            && (!filters.price || v.price_per_day <= Number(filters.price)) && (!only || v.available > 0)).sort((a, b) => (b.available > 0) - (a.available > 0) || (SORTS[$('car-sort').value] || SORTS.price)(a, b));   // xe hết chỗ luôn xuống cuối
        $('car-empty').hidden = !!list.length;
        if (!list.length) $('car-empty').textContent = results.length ? 'Không có xe khớp bộ lọc. Hãy bỏ bớt bộ lọc để xem thêm xe.' : 'Chưa có xe phù hợp ở thành phố này với lựa chọn của bạn. Hãy thử bỏ lọc số chỗ hoặc chọn thành phố khác.';
        const free = results.filter((v) => v.available > 0);
        $('car-list').innerHTML = list.map((v) => {
            const q = v.quote, out = v.available < 1;
            const similar = out ? free.filter((x) => x.seats >= v.seats - 1 && x.category === v.category).sort((a, b) => a.quote.total_price - b.quote.total_price)[0] || free.sort((a, b) => a.quote.total_price - b.quote.total_price)[0] : null;
            return `<article class="car-card${out ? ' is-out' : ''}" data-car="${v.id}">
            <div class="car-art${v.image_url ? ' has-photo' : ''}">${v.image_url ? `<img src="${esc(v.image_url)}" alt="${esc(v.name)}" loading="lazy">` : `<span aria-hidden="true">${ICONS[v.category] || '🚗'}</span>`}<em>${esc(v.category_label)}</em>${out ? '<b class="car-flag car-flag--out">Hết xe</b>' : (v.available <= 2 ? `<b class="car-flag">Còn ${v.available} xe</b>` : '')}</div>
            <div class="car-info"><h3>${esc(v.name)}${v.fuel === 'electric' ? ' <span class="car-ev">Xe điện</span>' : ''}</h3>
                ${v.rating_count ? `<p class="car-rate"><span aria-hidden="true">${stars(v.rating_avg)}</span> <b>${v.rating_avg}</b> · ${v.rating_count} đánh giá</p>` : ''}
                <ul class="car-specs"><li>${v.seats} chỗ</li><li>${v.luggage} vali</li><li>${GEARS[v.transmission] || ''}</li><li>${FUELS[v.fuel] || ''}</li></ul>
                ${v.features.length ? `<p class="car-features">${v.features.map((x) => `<span>${esc(x)}</span>`).join('')}</p>` : ''}
                <p class="car-avail">${out ? 'Đã hết xe trong thời gian này' : 'Còn xe trong thời gian bạn chọn'}${q.deposit ? ` · Cọc khi nhận xe ${money(q.deposit)}` : ''}</p>
                ${out ? `<p class="car-alt">${v.next_free_pickup ? `<button type="button" class="car-link" data-shift="${esc(v.next_free_pickup)}">Có xe từ ${esc(dmy(v.next_free_pickup))}</button>` : ''}${similar ? `<button type="button" class="car-link" data-goto="${similar.id}">Xem xe tương tự: ${esc(similar.name)}</button>` : ''}</p>` : ''}
            </div>
            <div class="car-price"><small>${money(v.price_per_day)}/ngày${q.driver_fee ? ' + tài xế' : ''} × ${q.days} ngày</small><strong>${money(q.total_price)}</strong>${q.surcharge ? `<small class="car-surcharge">Gồm phụ thu cuối tuần/lễ ${money(q.surcharge)}</small>` : '<small>Chưa gồm tùy chọn thêm</small>'}
                <button type="button" class="transport-primary" data-book="${v.id}" ${out ? 'disabled' : ''}>${out ? 'Hết xe' : 'Chọn xe'}</button></div></article>`;
        }).join('');
    }
    $('car-list').addEventListener('click', (e) => {
        const b = e.target.closest('[data-book]'); if (b) { openBooking(results.find((v) => String(v.id) === b.dataset.book)); return; }
        const shift = e.target.closest('[data-shift]'); if (shift) { shiftTo(shift.dataset.shift); return; }
        const go = e.target.closest('[data-goto]'); if (go) { const n = document.querySelector(`[data-car="${go.dataset.goto}"]`); n?.scrollIntoView({behavior: 'smooth', block: 'center'}); n?.classList.add('is-pulse'); setTimeout(() => n?.classList.remove('is-pulse'), 1600); }
    });
    // "Có xe từ ngày X": dời cả khoảng thuê theo ngày nhận mới (giữ nguyên độ dài) rồi tìm lại.
    function shiftTo(pickupAt) {
        const form = document.querySelector('[data-transport-form]');
        const [newPick] = pickupAt.split(' '), oldPick = last.query.pickup_at.split(' ')[0], diff = Math.round((Date.parse(newPick) - Date.parse(oldPick)) / 864e5);
        const add = (d) => new Date(Date.parse(d) + diff * 864e5).toISOString().slice(0, 10);
        const set = (n, v) => { const el = form.elements[n]; if (el) { el.value = v; el.dispatchEvent(new Event('input', {bubbles: true})); } };
        set('pickup_date', newPick); set('return_date', add(last.query.dropoff_at.split(' ')[0]));
        page.dispatchEvent(new CustomEvent('angel:car-search', {detail: Object.fromEntries(new FormData(form))}));
    }

    // ---- Chọn xe: sang trang chi tiết xe, rồi trang thanh toán độc lập (bước 1 Thông tin → bước 2 Thanh toán) ----------------------------------------------
    function openBooking(v) {
        if (!v) return;
        const q = new URLSearchParams({vehicle: v.id, location_id: last.query.location_id, pickup_at: last.query.pickup_at, dropoff_at: last.query.dropoff_at, journey_type: last.query.journey_type, pickup: last.pickup || ''});
        if (last.dropoff && last.dropoff !== last.pickup) q.set('dropoff', last.dropoff);
        location.assign('/car-rentals/vehicle?' + q);   // trang chi tiết xe → "Tiếp tục" mới sang thanh toán
    }
})();
