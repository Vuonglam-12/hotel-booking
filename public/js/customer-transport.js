(() => {
    'use strict';

    const page = document.querySelector('[data-transport]');
    if (!page) return;
    const form = page.querySelector('[data-transport-form]');
    const isFlight = page.dataset.transport === 'flights';
    const field = name => form.elements.namedItem(name);
    const controls = [...form.querySelectorAll('input:not([type="radio"]):not([type="checkbox"]):not([type="hidden"]), select')].filter(control => !control.closest('[data-airport-panel]'));
    const summary = page.querySelector('[data-summary]');
    const placeholder = page.querySelector('[data-summary-placeholder]');
    const result = page.querySelector('[data-summary-result]');
    const details = page.querySelector('[data-summary-details]');
    const status = page.querySelector('[data-summary-status]');
    let datePicker = null;
    let airportPicker = null;
    const guestField = page.querySelector('[data-flight-guest-field]');
    const guestToggle = page.querySelector('#flight-guests');
    const guestPanel = page.querySelector('#flight-guests-panel');
    const guestLabels = { adults: 'người lớn', children: 'trẻ em', infants: 'em bé' };
    const guestCounts = () => Object.fromEntries(Object.keys(guestLabels).map(kind => [kind, Number(field(kind).value)]));
    const guestTotal = counts => Object.values(counts).reduce((total, count) => total + count, 0);
    const guestBreakdown = counts => Object.entries(counts).filter(([, count]) => count > 0).map(([kind, count]) => `${count} ${guestLabels[kind]}`).join(', ');

    function validGuestCounts(counts) {
        return Object.values(counts).every(count => Number.isSafeInteger(count) && count >= 0)
            && counts.adults >= 1 && counts.infants <= counts.adults && guestTotal(counts) <= 9;
    }

    function canStepGuests(counts, kind, step) {
        return validGuestCounts({ ...counts, [kind]: counts[kind] + step });
    }

    function renderGuests() {
        const counts = guestCounts();
        const total = guestTotal(counts);
        field('passengers').value = String(total);
        page.querySelector('[data-flight-guest-total]').textContent = `${total} khách`;
        page.querySelector('[data-flight-guest-breakdown]').textContent = guestBreakdown(counts);
        guestPanel.querySelectorAll('[data-flight-guest-count]').forEach(output => {
            const value = String(counts[output.dataset.flightGuestCount]);
            if (output.textContent !== value) output.textContent = value;
        });
        const focused = document.activeElement;
        guestPanel.querySelectorAll('[data-flight-guest-step]').forEach(button => {
            button.disabled = !canStepGuests(counts, button.dataset.flightGuestKind, Number(button.dataset.flightGuestStep));
        });
        // Keep focus usable when a counter reaches its lower or upper boundary.
        if (guestPanel.contains(focused) && focused.matches('[data-flight-guest-step]') && focused.disabled) {
            const alternative = guestPanel.querySelector(`[data-flight-guest-kind="${focused.dataset.flightGuestKind}"]:not(:disabled)`);
            (alternative || guestToggle).focus({ preventScroll: true });
        }
    }

    function setGuestPicker(open, restoreFocus = false) {
        if (!isFlight) return;
        if (open) { datePicker?.close(); airportPicker?.close(); }
        guestPanel.hidden = !open;
        guestToggle.setAttribute('aria-expanded', String(open));
        if (open) {
            renderGuests();
            guestPanel.querySelector('[data-flight-guest-step]:not(:disabled)')?.focus({ preventScroll: true });
        } else if (restoreFocus || guestPanel.contains(document.activeElement)) {
            guestToggle.focus({ preventScroll: true });
        }
    }

    function initializeGuestPicker() {
        if (!isFlight) return;
        renderGuests();
        guestToggle.addEventListener('click', () => setGuestPicker(guestPanel.hidden));
        guestPanel.querySelectorAll('[data-flight-guest-close]').forEach(button => {
            button.addEventListener('click', () => setGuestPicker(false, true));
        });
        guestPanel.querySelectorAll('[data-flight-guest-step]').forEach(button => {
            button.addEventListener('click', () => {
                const counts = guestCounts();
                const kind = button.dataset.flightGuestKind;
                const step = Number(button.dataset.flightGuestStep);
                if (!canStepGuests(counts, kind, step)) return;
                field(kind).value = String(counts[kind] + step);
                renderGuests();
                showError(guestToggle);
                invalidateSummary();
            });
        });
        document.addEventListener('click', event => {
            if (!guestPanel.hidden && !guestField.contains(event.target) && !event.composedPath().includes(guestField)) setGuestPicker(false);
        });
        guestField.addEventListener('focusout', () => setTimeout(() => {
            if (!guestField.contains(document.activeElement)) setGuestPicker(false);
        }, 0));
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !event.defaultPrevented && !guestPanel.hidden) {
                event.preventDefault();
                setGuestPicker(false, true);
            }
        });
    }

    function localNow(timeZone = 'Asia/Ho_Chi_Minh') {
        const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {
            timeZone, year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
        }).formatToParts(new Date()).map(part => [part.type, part.value]));
        return { date: `${parts.year}-${parts.month}-${parts.day}`, time: `${parts.hour}:${parts.minute}` };
    }

    function showError(control, message = '') {
        const error = document.getElementById(`${control.id}-error`);
        const dateToggle = page.querySelector(`[data-transport-date-for="${control.id}"]`) || page.querySelector(`[data-airport-for="${control.id}"]`);
        if (message) control.setAttribute('aria-invalid', 'true');
        else control.removeAttribute('aria-invalid');
        if (dateToggle) {
            if (message) dateToggle.setAttribute('aria-invalid', 'true');
            else dateToggle.removeAttribute('aria-invalid');
        }
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
    }

    function syncFields() {
        const today = localNow(isFlight ? field('origin').selectedOptions[0]?.dataset.timezone || 'Asia/Ho_Chi_Minh' : undefined).date;
        const start = field(isFlight ? 'departure' : 'pickup_date');
        const end = field('return_date');
        start.min = today;
        end.min = isFlight ? localNow(field('destination').selectedOptions[0]?.dataset.timezone || 'Asia/Ho_Chi_Minh').date : start.value && start.value > today ? start.value : today;

        if (isFlight) {
            const oneWay = field('journey_type').value === 'one-way';
            page.querySelector('[data-return-field]').hidden = oneWay;
            end.disabled = oneWay;
            if (oneWay) showError(end);
        } else {
            const sameLocation = field('same_location').checked;
            page.querySelector('[data-dropoff-field]').hidden = sameLocation;
            field('dropoff').disabled = sameLocation;
            if (sameLocation) showError(field('dropoff'));
        }
        datePicker?.sync();
    }

    function invalidateSummary() {
        const hadResult = !result.hidden;
        result.hidden = true;
        placeholder.hidden = false;
        details.replaceChildren();
        if (hadResult) status.textContent = 'Thông tin đã thay đổi. Bấm Xem hành trình để cập nhật.';
        if (isFlight) page.dispatchEvent(new CustomEvent('angel:flight-input'));
    }

    function validate() {
        const errors = new Map();
        const addError = (control, message) => {
            if (!errors.has(control)) errors.set(control, message);
        };
        const now = localNow();
        controls.forEach(control => {
            showError(control);
            if (control.disabled) return;
            if (control.type === 'text') control.value = control.value.trim();
            if (control.validity.valueMissing || control.validity.badInput) {
                addError(control, control.dataset.required || 'Kiểm tra lại thông tin này.');
            } else if (control.type === 'date' && control.value < control.min) {
                addError(control, 'Ngày đã qua. Chọn từ hôm nay trở đi.');
            } else if (control.type === 'date' && control.validity.rangeUnderflow) {
                addError(control, isFlight ? 'Ngày về cần cùng ngày hoặc sau ngày đi.' : 'Ngày trả xe cần cùng ngày hoặc sau ngày nhận xe.');
            } else if (!control.validity.valid) {
                addError(control, 'Thông tin chưa hợp lệ. Vui lòng kiểm tra lại.');
            }
        });

        if (isFlight) {
            showError(guestToggle);
            if (!validGuestCounts(guestCounts())) {
                addError(guestToggle, 'Chọn từ 1 đến 9 khách, có ít nhất 1 người lớn và số em bé không vượt số người lớn.');
            }
            const normalized = value => value.trim().normalize('NFC').toLocaleLowerCase('vi').replace(/\s+/g, ' ');
            if (field('origin').value && field('destination').value && normalized(field('origin').value) === normalized(field('destination').value)) {
                addError(field('destination'), 'Điểm đến cần khác điểm khởi hành.');
            }
        } else {
            const start = field('pickup_date').value;
            const end = field('return_date').value;
            const startTime = field('pickup_time').value;
            const endTime = field('return_time').value;
            if (start === now.date && startTime && startTime <= now.time) {
                addError(field('pickup_time'), 'Giờ nhận xe đã qua. Chọn thời gian sau thời điểm hiện tại.');
            }
            if (start && end && end < start) {
                addError(field('return_date'), 'Ngày trả xe cần cùng ngày hoặc sau ngày nhận xe.');
            } else if (start && end && startTime && endTime && start === end && endTime <= startTime) {
                addError(field('return_time'), 'Giờ trả xe cần sau giờ nhận xe khi thuê trong ngày.');
            }
        }

        errors.forEach((message, control) => showError(control, message));
        if (errors.size) {
            status.textContent = `Có ${errors.size} mục cần kiểm tra. ${errors.values().next().value}`;
            const firstInvalid = errors.keys().next().value;
            const dateToggle = page.querySelector(`[data-transport-date-for="${firstInvalid.id}"]`) || page.querySelector(`[data-airport-for="${firstInvalid.id}"]`);
            (dateToggle || firstInvalid).focus();
            return false;
        }
        return true;
    }

    function addDetail(label, value) {
        const row = document.createElement('div');
        const term = document.createElement('dt');
        const description = document.createElement('dd');
        term.textContent = label;
        description.textContent = value;
        row.append(term, description);
        details.append(row);
    }

    function formatDate(value) {
        const [year, month, day] = value.split('-');
        return `${day}/${month}/${year}`;
    }

    form.addEventListener('input', event => {
        if (event.target.closest('[data-airport-panel]')) return;
        if (event.target.matches('input, select')) showError(event.target);
        syncFields();
        invalidateSummary();
    });
    form.addEventListener('change', event => {
        if (event.target.closest('[data-airport-panel]')) return;
        if (event.target.matches('input, select')) showError(event.target);
        syncFields();
        invalidateSummary();
    });

    page.querySelector('[data-swap-route]')?.addEventListener('click', () => {
        const origin = field('origin');
        const destination = field('destination');
        [origin.value, destination.value] = [destination.value, origin.value];
        airportPicker?.close();
        showError(origin);
        showError(destination);
        form.dispatchEvent(new Event('change', { bubbles:true }));
        (page.querySelector(`[data-airport-for="${origin.id}"]`) || origin).focus();
    });

    form.addEventListener('submit', event => {
        event.preventDefault();
        setGuestPicker(false);
        datePicker?.close();
        syncFields();
        invalidateSummary();
        if (!validate()) return;
        if (isFlight) {
            page.dispatchEvent(new CustomEvent('angel:flight-search', { detail: Object.fromEntries(new FormData(form)) }));
            return;
        }
        if (!isFlight) { // Thuê xe: tìm xe thật (customer-cars.js)
            page.dispatchEvent(new CustomEvent('angel:car-search', { detail: Object.fromEntries(new FormData(form)) }));
            return;
        }
        details.replaceChildren();
        if (isFlight) {
            addDetail('Chặng bay', `${field('origin').value} → ${field('destination').value}`);
            addDetail('Hình thức', field('journey_type').value === 'one-way' ? 'Một chiều' : 'Khứ hồi');
            addDetail('Ngày đi', formatDate(field('departure').value));
            if (!field('return_date').disabled) addDetail('Ngày về', formatDate(field('return_date').value));
            const counts = guestCounts();
            addDetail('Số khách', `${guestTotal(counts)} khách (${guestBreakdown(counts)})`);
            addDetail('Hạng ghế mong muốn', field('cabin').value);
        } else {
            addDetail('Hình thức', field('journey_type').value === 'self-drive' ? 'Tự lái' : 'Có tài xế');
            addDetail('Nhận xe', field('pickup').value);
            addDetail('Trả xe', field('same_location').checked ? field('pickup').value : field('dropoff').value);
            addDetail('Thời gian nhận', `${field('pickup_time').value} · ${formatDate(field('pickup_date').value)}`);
            addDetail('Thời gian trả', `${field('return_time').value} · ${formatDate(field('return_date').value)}`);
            addDetail('Số chỗ mong muốn', field('seats').value);
        }
        placeholder.hidden = true;
        result.hidden = false;
        status.textContent = 'Đã cập nhật hành trình dự kiến. Dịch vụ sắp ra mắt, chưa tạo đặt chỗ.';
        summary.focus({ preventScroll: true });
        summary.scrollIntoView({ behavior: 'auto', block: 'nearest' });
    });

    initializeGuestPicker();
    syncFields();
    datePicker = window.createAngelTransportDatePicker({
        page,
        start: field(isFlight ? 'departure' : 'pickup_date'),
        end: field('return_date'),
        isFlight,
        beforeOpen: () => { setGuestPicker(false); airportPicker?.close(); }
    });
    if (isFlight) {
        airportPicker = window.createAngelFlightAirportPicker({ page, form, beforeOpen: () => { datePicker?.close(); setGuestPicker(false); } });
        page.angelAirportPicker = airportPicker;
    }
    form.hidden = false;
})();
