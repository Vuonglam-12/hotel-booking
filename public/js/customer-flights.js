(() => {
    'use strict';
    const page = document.querySelector('[data-transport="flights"]');
    if (!page) return;
    const $ = selector => page.querySelector(selector);
    const form = $('[data-transport-form]');
    const checkout = $('#flight-checkout');
    const passengerForm = $('#flight-passenger-form');
    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[char]));
    const airlineBrand = airline => window.AngelFlightAirline?.html(airline) || escape(airline?.name || airline?.code || 'Hãng bay');
    const money = value => new Intl.NumberFormat('vi-VN').format(value) + ' ₫';
    const duration = minutes => `${Math.floor(minutes / 60)} giờ ${minutes % 60} phút`;
    const time = value => value.slice(11, 16);
    const date = value => value.slice(0, 10).split('-').reverse().join('/');
    const shortDate = value => value.slice(8, 10) + '/' + value.slice(5, 7);
    const weekdays = ['CN', 'Th 2', 'Th 3', 'Th 4', 'Th 5', 'Th 6', 'Th 7'];
    const weekday = value => weekdays[new Date(value.slice(0, 10) + 'T00:00:00Z').getUTCDay()];
    const dayShift = (from, to) => Math.round((Date.parse(to.slice(0, 10)) - Date.parse(from.slice(0, 10))) / 86400000);
    // crypto.randomUUID chỉ có trên HTTPS/localhost; điện thoại mở bằng địa chỉ IP phải tự tạo mã.
    const uuid = () => crypto.randomUUID ? crypto.randomUUID() : '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, digit => (digit ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> digit / 4).toString(16));
    let criteria = null, searchSerial = 0, quoteSerial = 0, pendingSearch = null, quote = null, selected = {}, offers = new Map(), requestId = null, holdPending = false;
    let appliedFilters = { airline_id: '', stops: '', sort: 'departure' };
    let airlines = [];
    const guestTotal = () => Number(criteria.adults) + Number(criteria.children) + Number(criteria.infants);

    async function request(path, options = {}, authenticated = false) {
        const response = await fetch('/api/flights' + path, { ...options, headers: { Accept:'application/json', 'Content-Type':'application/json', ...(authenticated ? { Authorization:'Bearer ' + localStorage.getItem('token') } : {}), ...options.headers } });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const error = new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Chưa thể xử lý chuyến bay. Vui lòng thử lại.');
            error.status = response.status; error.data = data; throw error;
        }
        return data;
    }

    function legHtml(leg) {
        const point = (when, airport, terminal) => `<li><strong>${time(when)}</strong><div><span>${escape(airport.city)} (${escape(airport.code)})</span><small>${date(when)} · ${escape(airport.name)}${terminal ? ' · Nhà ga ' + escape(terminal) : ''}</small></div></li>`;
        return `${leg.layover_before_minutes ? `<p class="fl-layover">Đổi chuyến tại ${escape(leg.origin.city)} · chờ ${duration(leg.layover_before_minutes)}</p>` : ''}<div class="fl-leg"><div class="fl-leg-head">${airlineBrand(leg.airline)}<span>${escape(leg.flight_number)} · bay ${duration(leg.duration_minutes)}</span></div><ol class="fl-timeline">${point(leg.departure_local, leg.origin, leg.departure_terminal)}${point(leg.arrival_local, leg.destination, leg.arrival_terminal)}</ol><p class="fl-source">Giờ địa phương tại từng sân bay. <a href="${escape(leg.source_url)}" target="_blank" rel="noopener noreferrer">Lịch từ hãng</a>${leg.checked_at ? ', kiểm tra ngày ' + date(String(leg.checked_at)) : ''}.</p></div>`;
    }

    function cardHtml(offer, direction) {
        const first = offer.legs[0], last = offer.legs.at(-1);
        const tooEarly = direction === 'inbound' && selected.outbound && new Date(offer.departure_utc) <= new Date(selected.outbound.arrival_utc);
        const isSelected = selected[direction]?.key === offer.key;
        const shift = dayShift(first.departure_local, last.arrival_local);
        const brands = [...new Map(offer.legs.map(leg => [leg.airline.code, leg.airline])).values()].map(airlineBrand).join('');
        const action = offer.mode === 'demo'
            ? `<button type="button" class="fl-btn ${isSelected ? 'fl-btn--chosen' : 'fl-btn--primary'}" data-select-flight="${escape(offer.key)}" data-direction="${direction}" ${!offer.bookable || tooEarly ? 'disabled' : ''}>${tooEarly ? 'Sớm hơn chiều đi' : !offer.bookable ? 'Hết ghế' : isSelected ? '✓ Đã chọn' : 'Chọn'}</button>`
            : `<a class="fl-btn" href="${escape(offer.booking_url)}" target="_blank" rel="noopener noreferrer">Đặt tại hãng</a>`;
        return `<article class="fl-ticket ${isSelected ? 'is-selected' : ''}" data-flight-card="${direction}:${escape(offer.key)}">
            <div class="fl-ticket-airline">${brands}<small>${offer.legs.map(leg => escape(leg.flight_number)).join(' · ')} · ${escape(offer.cabin)}</small></div>
            <div class="fl-ticket-route">
                <div class="fl-point"><strong>${time(first.departure_local)}</strong><span>${escape(first.origin.code)}</span></div>
                <div class="fl-line"><span>${duration(offer.duration_minutes)}</span><i></i><span>${offer.stops ? offer.stops + ' điểm dừng' : 'Bay thẳng'}</span></div>
                <div class="fl-point"><strong>${time(last.arrival_local)}${shift ? `<sup>${shift > 0 ? '+' : ''}${shift}</sup>` : ''}</strong><span>${escape(last.destination.code)}</span></div>
            </div>
            <div class="fl-ticket-buy">
                ${offer.price === null ? '<span class="fl-muted">Giá xem tại hãng</span>' : `<strong class="fl-price">${money(offer.price)}</strong><span class="fl-muted">cho ${guestTotal()} khách</span>`}
                ${action}
                ${offer.mode === 'demo' && offer.bookable && offer.demo_remaining <= 5 ? `<span class="fl-seats">Chỉ còn ${offer.demo_remaining} ghế</span>` : ''}
            </div>
            ${offer.key.startsWith('i_') ? '<p class="fl-combo">Chuyến nối do Angel ghép từ các chặng riêng, không phải một vé liền của hãng.</p>' : ''}
            <div class="flight-details"><button type="button" aria-expanded="false" data-flight-detail-toggle>Chi tiết chuyến bay</button><div data-flight-detail-panel hidden>${offer.legs.map(legHtml).join('')}</div></div>
        </article>`;
    }

    function emptyHtml(data) {
        const links = airlines.filter(airline => airline.booking_url).map(airline => `<a class="fl-btn" href="${escape(airline.booking_url)}" target="_blank" rel="noopener noreferrer">Xem tại ${escape(airline.name)}</a>`).join('');
        const unknown = data.state === 'unresearched';
        const coverage = data.coverage.map(check => `<p class="fl-muted">${escape(check.airline_name)} · ${date(check.flight_date)}: ${check.status === 'no_flights' ? 'hãng không có chuyến trên tuyến này.' : 'đã có lịch, hãy thử bỏ bớt bộ lọc.'} <a href="${escape(check.source_url)}" target="_blank" rel="noopener noreferrer">Nguồn</a></p>`).join('');
        return `<div class="fl-empty"><strong>${unknown ? 'Chưa có dữ liệu lịch bay' : 'Không có chuyến phù hợp'}</strong><p>${unknown ? 'Angel chưa cập nhật lịch ngày này. Bạn thử ngày khác hoặc xem trực tiếp tại hãng.' : 'Thử đổi bộ lọc, chọn ngày khác hoặc xem trực tiếp tại hãng.'}</p>${links ? `<div class="fl-empty-links">${links}</div>` : ''}${coverage}</div>`;
    }

    function renderDirection(data, direction) {
        const day = direction === 'outbound' ? criteria.departure : criteria.return_date;
        return `<section class="flight-direction"><h3>${direction === 'outbound' ? 'Chiều đi' : 'Chiều về'}${day ? ` <span>${weekday(day)}, ${date(day)}</span>` : ''}</h3>${data.items.length ? data.items.map(offer => cardHtml(offer, direction)).join('') : emptyHtml(data)}</section>`;
    }

    let lastResults = null;
    function renderDirections() {
        if (!lastResults) return;
        $('#flight-directions').innerHTML = renderDirection(lastResults.outbound, 'outbound') + (lastResults.inbound ? renderDirection(lastResults.inbound, 'inbound') : '');
        $('#flight-directions').querySelectorAll('.flight-details').forEach(wrapper => {
            const button = wrapper.querySelector('button'), panel = wrapper.querySelector('[data-flight-detail-panel]');
            let pinned = false;
            const toggle = open => { panel.hidden = !open; button.setAttribute('aria-expanded', String(open)); };
            wrapper.addEventListener('pointerenter', () => { if (matchMedia('(hover:hover)').matches) toggle(true); });
            wrapper.addEventListener('pointerleave', () => { if (!pinned) toggle(false); });
            button.addEventListener('click', () => { pinned = !pinned; toggle(pinned); });
        });
    }

    function resetSelection() {
        quoteSerial++; quote = null; selected = {}; requestId = null;
        $('[data-summary-result]').hidden = true;
    }

    page.addEventListener('angel:flight-input', () => {
        searchSerial++; pendingSearch?.abort(); resetSelection();
        $('#flight-results').hidden = true; $('#flight-search-state').textContent = '';
    });
    page.addEventListener('angel:flight-search', event => {
        criteria = { ...event.detail }; appliedFilters = Object.fromEntries(new FormData($('#flight-filters')));
        search();
    });

    async function search() {
        const serial = ++searchSerial; pendingSearch?.abort(); pendingSearch = new AbortController(); resetSelection();
        $('#flight-results').hidden = false; $('#flight-search-state').textContent = 'Đang tìm chuyến bay…'; $('#flight-directions').replaceChildren();
        const params = new URLSearchParams({ ...criteria, origin_id: criteria.origin, destination_id: criteria.destination, ...appliedFilters });
        for (const [key,value] of [...params.entries()]) if (!value) params.delete(key);
        if (criteria.journey_type === 'one-way') params.delete('return_date');
        try {
            const data = await request('/search?' + params, { signal:pendingSearch.signal });
            if (serial !== searchSerial) return;
            lastResults = data; offers = new Map([...data.outbound.items, ...(data.inbound?.items || [])].map(offer => [offer.key, offer]));
            renderDirections();
            $('#flight-date-strip').innerHTML = data.date_strip.map(day => `<button type="button" data-flight-date="${day.date}" aria-pressed="${day.date === criteria.departure}" ${day.date < form.elements.departure.min ? 'disabled' : ''}><span>${weekday(day.date)}, ${shortDate(day.date)}</span><strong>${day.price == null ? day.state === 'unresearched' ? 'Chưa có lịch' : 'Xem chuyến' : money(day.price)}</strong></button>`).join('');
            $('#flight-date-strip-note').textContent = data.date_strip.some(day => day.price != null) ? data.date_strip_label : '';
            const found = data.outbound.items.length + (data.inbound?.items.length || 0);
            $('#flight-search-state').textContent = found ? `Có ${data.outbound.items.length} chuyến đi${data.inbound ? ' và ' + data.inbound.items.length + ' chuyến về' : ''}.` : '';
            $('#flight-results').scrollIntoView({ behavior:'auto', block:'start' });
        } catch (error) { if (error.name !== 'AbortError' && serial === searchSerial) $('#flight-search-state').textContent = error.message; }
    }

    $('#flight-filters').addEventListener('submit', event => { event.preventDefault(); if (criteria) { appliedFilters = Object.fromEntries(new FormData(event.target)); search(); } });
    $('#flight-filters').addEventListener('change', () => { if (criteria) { appliedFilters = Object.fromEntries(new FormData($('#flight-filters'))); search(); } });
    $('#flight-date-strip').addEventListener('click', event => {
        const button = event.target.closest('[data-flight-date]'); if (!button || button.disabled) return;
        form.elements.departure.value = button.dataset.flightDate;
        form.elements.departure.dispatchEvent(new Event('input', { bubbles:true }));
        criteria.departure = button.dataset.flightDate; search();
    });
    $('#flight-directions').addEventListener('click', async event => {
        const button = event.target.closest('[data-select-flight]'); if (!button || button.disabled) return;
        selected[button.dataset.direction] = offers.get(button.dataset.selectFlight);
        if (selected.inbound && selected.outbound && new Date(selected.inbound.departure_utc) <= new Date(selected.outbound.arrival_utc)) delete selected.inbound;
        renderDirections(); await updateQuote();
    });

    function chosenHtml() {
        return [['outbound', 'Chiều đi'], ['inbound', 'Chiều về']].filter(([side]) => selected[side]).map(([side, label]) => {
            const offer = selected[side], first = offer.legs[0], last = offer.legs.at(-1);
            return `<div class="fl-bar-leg"><span>${label} · ${shortDate(first.departure_local)}</span><strong>${escape(first.origin.code)} ${time(first.departure_local)} → ${escape(last.destination.code)} ${time(last.arrival_local)}</strong></div>`;
        }).join('');
    }

    async function updateQuote() {
        const serial = ++quoteSerial; quote = null;
        const target = $('[data-summary-details]'); target.replaceChildren(); target.innerHTML = chosenHtml();
        $('[data-summary-result]').hidden = false;
        const note = $('[data-summary-result] .transport-summary-note');
        const keys = [selected.outbound?.key, selected.inbound?.key].filter(Boolean);
        if (!selected.outbound || (criteria.journey_type === 'round-trip' && !selected.inbound)) {
            note.textContent = selected.outbound ? 'Chọn thêm chuyến về để tiếp tục.' : 'Chọn thêm chuyến đi để tiếp tục.';
            return;
        }
        note.textContent = 'Đang kiểm tra giá và ghế…';
        try {
            const data = await request('/quote', { method:'POST', body:JSON.stringify({ ...criteria, itineraries:keys }) });
            if (serial !== quoteSerial) return;
            quote = data; note.textContent = '';
            target.innerHTML = `${chosenHtml()}<div class="fl-bar-total"><span>Tổng ${guestTotal()} khách</span><strong>${money(data.total)}</strong></div>`;
            const book = document.createElement('button'); book.type = 'button'; book.className = 'fl-btn fl-btn--primary'; book.textContent = 'Tiếp tục';
            book.addEventListener('click', openCheckout); target.append(book);
        } catch (error) { if (serial === quoteSerial) note.textContent = error.message; }
    }

    function checkoutQuote() {
        $('#flight-checkout-quote').innerHTML = `<div class="fl-quote">${quote.offers.map((offer, index) => {
            const first = offer.legs[0], last = offer.legs.at(-1);
            return `<p><span>${index ? 'Chiều về' : 'Chiều đi'} · ${date(first.departure_local)}</span><strong>${escape(first.origin.code)} ${time(first.departure_local)} → ${escape(last.destination.code)} ${time(last.arrival_local)}</strong><small>${offer.legs.map(leg => escape(leg.flight_number)).join(' · ')}</small></p>`;
        }).join('')}<p class="fl-quote-total"><span>Tổng thanh toán</span><strong>${money(quote.total)}</strong><small>Giá giữ đến ${escape(new Date(quote.expires_at).toLocaleTimeString('vi-VN', { hour:'2-digit', minute:'2-digit' }))}</small></p></div>`;
    }
    function openCheckout() {
        if (!quote) return;
        if (!localStorage.getItem('token')) { window.requestCustomerLogin?.('Đăng nhập để đặt vé máy bay.'); return; }
        requestId = uuid(); passengerForm.reset(); $('#flight-checkout-message').textContent = ''; $('#flight-hold-submit').textContent = 'Giữ chỗ và thanh toán'; $('#flight-hold-submit').disabled = false;
        const groups = { adults:'Người lớn', children:'Trẻ em', infants:'Em bé' }; let index = 0;
        $('#flight-passenger-list').innerHTML = Object.entries(groups).flatMap(([kind,label]) => Array.from({ length:Number(criteria[kind]) }, (_, offset) => `<section class="flight-passenger" data-passenger-kind="${kind}"><h3>${label} ${offset+1}</h3><div class="flight-form-grid"><label>Họ tên theo giấy tờ<input name="passenger_${index++}_name" data-passenger-name required minlength="2" maxlength="120" autocomplete="off"></label><label>Ngày sinh<input type="date" data-passenger-dob required max="${new Intl.DateTimeFormat('en-CA').format(new Date())}"></label></div></section>`)).join('');
        checkoutQuote(); checkout.showModal();
    }
    $('[data-flight-close]').addEventListener('click', () => { if (!holdPending) checkout.close(); });
    checkout.addEventListener('cancel', event => { if (holdPending) event.preventDefault(); });
    passengerForm.addEventListener('submit', async event => {
        event.preventDefault(); if (holdPending || !quote) return;
        const passengers = [...$('#flight-passenger-list').querySelectorAll('[data-passenger-kind]')].map(row => ({ name:row.querySelector('[data-passenger-name]').value.trim(), dob:row.querySelector('[data-passenger-dob]').value, kind:row.dataset.passengerKind }));
        const payload = { ...criteria, itineraries:quote.offers.map(offer => offer.key), quote_hash:quote.quote_hash, quote_expires_at:quote.expires_at, request_id:requestId, passengers, contact_email:passengerForm.elements.contact_email.value, contact_phone:passengerForm.elements.contact_phone.value };
        holdPending = true; $('#flight-hold-submit').disabled = true; $('#flight-checkout-message').textContent = 'Đang giữ chỗ…';
        try {
            const result = await request('/bookings', { method:'POST', body:JSON.stringify(payload) }, true);
            window.location.assign('/flights/bookings/' + result.booking.id);
        } catch (error) {
            if (error.data?.quote_expired) {
                quote = null;
                $('#flight-checkout-message').textContent = error.message;
                const retry = document.createElement('button'); retry.type = 'button'; retry.className = 'fl-btn'; retry.textContent = 'Tìm lại chuyến bay';
                retry.addEventListener('click', () => { checkout.close(); form.requestSubmit(); });
                $('#flight-checkout-message').append(' ', retry);
            } else if (error.data?.price_changed) {
                quote = error.data.quote; requestId = uuid(); checkoutQuote();
                $('#flight-checkout-message').textContent = error.message;
                $('#flight-hold-submit').textContent = 'Xác nhận giá mới và giữ chỗ';
            } else {
                $('#flight-checkout-message').textContent = error.status ? error.message : 'Chưa rõ đã giữ được chỗ hay chưa. Hãy xem Vé của tôi trước khi thử lại.';
                const link = document.createElement('a'); link.href='/my-orders'; link.className='fl-btn'; link.textContent='Vé của tôi'; $('#flight-checkout-message').append(' ',link);
            }
        } finally { holdPending = false; $('#flight-hold-submit').disabled = !quote; }
    });

    async function loadMeta() {
        const submit = form.querySelector('[type="submit"]'); submit.disabled = true;
        $('#flight-module-state').textContent = 'Đang tải danh sách sân bay…';
        try {
            const meta = await request('/meta');
            airlines = meta.airlines;
            const brands = meta.airline_brands || meta.airlines;
            $('#flight-airline-catalog').hidden = brands.length === 0;
            $('[data-flight-airline-logos]').innerHTML = brands.map(airlineBrand).join('');
            for (const name of ['origin','destination']) form.elements[name].innerHTML = '<option value="">Chọn sân bay</option>' + meta.airports.map(airport => `<option value="${airport.id}" data-timezone="${escape(airport.timezone)}">${escape(airport.code)} · ${escape(airport.city)} — ${escape(airport.name)}</option>`).join('');
            page.angelAirportPicker?.setAirports(meta.airports);
            $('#flight-filters').elements.airline_id.innerHTML = '<option value="">Tất cả hãng</option>' + meta.airlines.map(airline => `<option value="${airline.id}">${escape(airline.name)}</option>`).join('');
            $('#flight-module-state').textContent = meta.airports.length >= 2 ? '' : 'Chưa có sân bay để tìm chuyến.';
            submit.disabled = meta.airports.length < 2;
        } catch (error) {
            $('#flight-module-state').textContent = error.message + ' ';
            const retry = document.createElement('button'); retry.type='button'; retry.className='fl-btn'; retry.textContent='Tải lại'; retry.addEventListener('click',loadMeta); $('#flight-module-state').append(retry);
        }
    }
    loadMeta();
})();
