(() => {
    'use strict';
    const root = document.querySelector('[data-flight-orders]'); if (!root) return;
    const state = document.getElementById('flight-orders-state'), list = document.getElementById('flight-orders-list'), pages = document.getElementById('flight-orders-pages');
    const transfer = root.querySelector('[data-flight-transfer]');
    const single = Boolean(root.dataset.bookingId);
    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[char]));
    const airlineBrand = airline => window.AngelFlightAirline?.html(airline) || escape(airline?.name || airline?.code || 'Hãng bay');
    const labels = { held:'Chờ thanh toán', confirmed:'Đã thanh toán', expired:'Đã hết hạn', cancelled:'Đã hủy' };
    const kinds = { adults:'Người lớn', children:'Trẻ em', infants:'Em bé' };
    const money = value => new Intl.NumberFormat('vi-VN').format(value) + ' ₫';
    const time = value => value.slice(11,16);
    const date = value => value.slice(0,10).split('-').reverse().join('/');
    let currentPage = 1, pending = false, serial = 0, held = null;

    async function request(path, options={}) {
        const response = await api('/flights' + path, options); const data = await response.json().catch(()=>({}));
        if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Chưa tải được vé.');
        return data;
    }
    const isOpen = booking => booking.status === 'held' && !booking.expired_now && new Date(booking.expires_at) > new Date();

    function legHtml(leg) {
        const flight = leg.snapshot;
        return `<div class="fl-order-leg">${airlineBrand(flight.airline || leg.current.airline)}<div class="fl-order-route"><strong>${escape(flight.origin.code)} ${time(flight.departure_local)} → ${escape(flight.destination.code)} ${time(flight.arrival_local)}</strong><span>${leg.direction === 'outbound' ? 'Chiều đi' : 'Chiều về'} · ${date(flight.departure_local)} · ${escape(flight.flight_number)}</span></div></div>`;
    }

    function card(booking) {
        const open = isOpen(booking);
        const changed = booking.schedule_affected ? `<p class="fl-alert">Hãng đã đổi giờ, nhà ga hoặc hủy chuyến. Giờ mới: ${booking.legs.map(leg => `${escape(leg.snapshot.flight_number)} ${leg.current.status === 'cancelled' ? 'đã bị hủy' : time(leg.current.departure_local) + ' ' + date(leg.current.departure_local)}`).join('; ')}. Vui lòng liên hệ Angel.</p>` : '';
        const passengers = single ? `<div class="fl-passengers"><strong>Hành khách</strong><br>${booking.passengers.map(guest => `<span data-no-translate>${escape(guest.name)}</span> · ${kinds[guest.kind] || ''}`).join('<br>')}<br><span data-no-translate>${escape(booking.contact_email)} · ${escape(booking.contact_phone)}</span></div>` : '';
        const done = single && booking.status === 'confirmed' ? '<p class="fl-alert" data-tone="success">Angel đã nhận được tiền của bạn. Hãy giữ mã đơn để đối chiếu khi cần.</p>' : '';
        const closed = single && ['expired','cancelled'].includes(booking.status) ? '<p class="fl-alert">Đơn đã đóng và ghế đã được trả lại. Nếu bạn đã chuyển tiền, vui lòng liên hệ Angel.</p>' : '';
        return `<article class="fl-order">
            <div class="fl-order-head"><span class="fl-order-code">Mã đơn <strong data-no-translate>${escape(booking.reference)}</strong></span><span class="fl-badge" data-status="${escape(booking.status)}">${labels[booking.status] || escape(booking.status)}</span></div>
            ${booking.legs.map(legHtml).join('')}${changed}${passengers}${done}${closed}
            <div class="fl-order-foot"><div class="fl-order-total"><span>${booking.seat_count} khách</span><strong>${money(booking.total)}</strong></div>
            <div class="fl-actions">${open && !single ? `<a class="fl-btn fl-btn--primary" href="/flights/bookings/${booking.id}">Thanh toán</a>` : ''}${!open && !single ? `<a class="fl-btn" href="/flights/bookings/${booking.id}">Xem chi tiết</a>` : ''}${open ? `<button type="button" class="fl-btn fl-btn--danger" data-flight-cancel="${booking.id}">Hủy giữ chỗ</button>` : ''}${single && !open ? '<a class="fl-btn" href="/flights">Tìm chuyến khác</a>' : ''}</div></div>
        </article>`;
    }

    function showTransfer(booking) {
        if (!transfer) return;
        held = booking && isOpen(booking) ? booking : null;
        transfer.hidden = !held;
        if (!held) return;
        transfer.querySelector('[data-transfer-amount]').textContent = money(held.total);
        const code = transfer.querySelector('[data-transfer-code]');
        code.textContent = held.reference;
        code.nextElementSibling.dataset.flightCopy = held.reference;
    }

    async function load(page=currentPage, quiet=false) {
        const token = ++serial; currentPage=page; if (!quiet) state.textContent='Đang tải vé…';
        try {
            const data = await request(single ? '/bookings/'+root.dataset.bookingId : '/bookings?page='+page);
            if (token !== serial) return;
            const bookings = single ? [data] : data.data;
            list.innerHTML=bookings.map(card).join(''); state.textContent=bookings.length ? '' : 'Bạn chưa đặt vé máy bay nào.';
            showTransfer(single ? data : null);
            pages.replaceChildren();
            if (!single) {
                for (const [label,target] of [['Trang trước',page-1],['Trang sau',page+1]]) if (target>=1 && target<=data.last_page) {
                    const button=document.createElement('button'); button.className='fl-btn'; button.textContent=label; button.addEventListener('click',()=>load(target)); pages.append(button);
                }
            }
            tick();
        } catch(error) {
            if (quiet) return;
            state.textContent=error.message; const button=document.createElement('button'); button.className='fl-btn'; button.textContent='Tải lại'; button.addEventListener('click',()=>load()); state.append(' ',button);
        }
    }

    async function cancel(id) {
        if (pending) return;
        const go = await AngelSheet.confirm({tone:'danger', icon:'✈️', title:'Hủy giữ chỗ đơn vé này?', text:'Chỗ đang giữ sẽ được trả lại và bạn cần đặt lại từ đầu nếu vẫn muốn bay.',
            items:['Nếu bạn đã chuyển tiền cho đơn này, hãy liên hệ hỗ trợ để được đối soát.'], keepText:'Giữ chỗ, tiếp tục', goText:'Hủy giữ chỗ'});
        if (!go) return;
        pending=true; state.textContent='Đang hủy…';
        try { await request('/bookings/'+id+'/cancel', {method:'POST',body:'{}'}); await load(); }
        catch(error) { state.textContent=error.message; }
        finally { pending=false; }
    }
    root.addEventListener('click', async event => {
        const stop = event.target.closest('[data-flight-cancel]'), copy = event.target.closest('[data-flight-copy]');
        if (stop) cancel(stop.dataset.flightCancel);
        if (copy && copy.dataset.flightCopy) {
            try { await navigator.clipboard.writeText(copy.dataset.flightCopy); copy.textContent='Đã chép'; setTimeout(()=>{copy.textContent='Sao chép';},1500); }
            catch { state.textContent='Trình duyệt không cho sao chép tự động, bạn hãy chép tay.'; }
        }
    });

    let expiredReload = false;
    function tick() {
        if (!held) return;
        const seconds = Math.max(0, Math.ceil((new Date(held.expires_at) - new Date()) / 1000));
        const hours = Math.floor(seconds / 3600), minutes = Math.floor(seconds % 3600 / 60);
        transfer.querySelector('[data-transfer-timer]').textContent = (hours ? hours + ':' + String(minutes).padStart(2,'0') : minutes) + ':' + String(seconds % 60).padStart(2,'0');
        if (!seconds && !expiredReload && !pending) { expiredReload = true; load(); }
    }
    setInterval(tick, 1000);
    // Chờ Admin xác nhận tiền: tự cập nhật, không bắt khách bấm tải lại.
    if (single) setInterval(() => { if (held && !pending && !document.hidden) load(currentPage, true); }, 10000);
    load();
})();
