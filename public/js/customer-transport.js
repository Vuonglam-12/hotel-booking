(() => {
    'use strict';

    const page = document.querySelector('[data-transport]');
    if (!page) return;
    const form = page.querySelector('[data-transport-form]');
    const field = name => form.elements.namedItem(name);
    const controls = [...form.querySelectorAll('input:not([type="radio"]):not([type="checkbox"]):not([type="hidden"]), select')].filter(control => !control.closest('[data-airport-panel]'));
    const summary = page.querySelector('[data-summary]');
    const placeholder = page.querySelector('[data-summary-placeholder]');
    const result = page.querySelector('[data-summary-result]');
    const details = page.querySelector('[data-summary-details]');
    const status = page.querySelector('[data-summary-status]');
    let datePicker = null;

    function localNow(timeZone = 'Asia/Ho_Chi_Minh') {
        const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {
            timeZone, year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
        }).formatToParts(new Date()).map(part => [part.type, part.value]));
        return { date: `${parts.year}-${parts.month}-${parts.day}`, time: `${parts.hour}:${parts.minute}` };
    }

    function showError(control, message = '') {
        const error = document.getElementById(`${control.id}-error`);
        const dateToggle = page.querySelector(`[data-transport-date-for="${control.id}"]`);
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
        const today = localNow().date;
        const start = field('pickup_date');
        const end = field('return_date');
        start.min = today;
        end.min = start.value && start.value > today ? start.value : today;

        const sameLocation = field('same_location').checked;
        page.querySelector('[data-dropoff-field]').hidden = sameLocation;
        field('dropoff').disabled = sameLocation;
        if (sameLocation) showError(field('dropoff'));
        datePicker?.sync();
    }

    function invalidateSummary() {
        const hadResult = !result.hidden;
        result.hidden = true;
        placeholder.hidden = false;
        details.replaceChildren();
        if (hadResult) status.textContent = 'Thông tin đã thay đổi. Bấm Xem hành trình để cập nhật.';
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
                addError(control, 'Ngày trả xe cần cùng ngày hoặc sau ngày nhận xe.');
            } else if (!control.validity.valid) {
                addError(control, 'Thông tin chưa hợp lệ. Vui lòng kiểm tra lại.');
            }
        });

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

        errors.forEach((message, control) => showError(control, message));
        if (errors.size) {
            status.textContent = `Có ${errors.size} mục cần kiểm tra. ${errors.values().next().value}`;
            const firstInvalid = errors.keys().next().value;
            const dateToggle = page.querySelector(`[data-transport-date-for="${firstInvalid.id}"]`);
            (dateToggle || firstInvalid).focus();
            return false;
        }
        return true;
    }

    form.addEventListener('input', event => {
        if (event.target.matches('input, select')) showError(event.target);
        syncFields();
        invalidateSummary();
    });
    form.addEventListener('change', event => {
        if (event.target.matches('input, select')) showError(event.target);
        syncFields();
        invalidateSummary();
    });

    form.addEventListener('submit', event => {
        event.preventDefault();
        datePicker?.close();
        syncFields();
        invalidateSummary();
        if (!validate()) return;
        // Tìm xe thật (customer-cars.js)
        page.dispatchEvent(new CustomEvent('angel:car-search', { detail: Object.fromEntries(new FormData(form)) }));
    });

    syncFields();
    datePicker = window.createAngelTransportDatePicker({
        page,
        start: field('pickup_date'),
        end: field('return_date'),
        beforeOpen: () => {}
    });
    form.hidden = false;
})();
