(() => {
    'use strict';

    // Reuse the hotel search calendar's month grid, range markers and picker controls.
    window.createAngelTransportDatePicker = ({ page, start, end, isFlight, beforeOpen }) => {
        const host = page.querySelector('[data-transport-date-range]');
        const panel = host.querySelector('.transport-date-picker');
        const months = host.querySelector('[data-transport-calendar-months]');
        const error = host.querySelector('[data-transport-calendar-error]');
        const inputs = { start, end };
        const toggles = Object.fromEntries(['start', 'end'].map(boundary => [boundary,
            host.querySelector(`[data-transport-date-boundary="${boundary}"]`)]));
        const parse = value => new Date(`${value}T00:00:00Z`);
        const iso = date => date.toISOString().slice(0, 10);
        const monthStart = date => new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth(), 1));
        const shiftMonth = (date, amount) => new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth() + amount, 1));
        const format = value => value ? value.split('-').reverse().join('/') : 'Chọn ngày';
        const oneWay = () => isFlight && end.disabled;
        const minimum = () => inputs[boundary].min || start.min;
        const monthCount = () => host.getBoundingClientRect().width >= 600 ? 2 : 1;
        let boundary = 'start';
        let visibleMonth = monthStart(parse(start.min));
        let opener = toggles.start;
        let changingDates = false;

        function syncLabels() {
            if (oneWay()) boundary = 'start';
            host.querySelector('[data-transport-calendar-title]').textContent = isFlight
                ? (oneWay() ? 'Chọn ngày khởi hành' : 'Chọn ngày đi và về') : 'Chọn ngày nhận và trả xe';
            host.querySelector('[data-transport-calendar-hint]').textContent = oneWay() ? 'Chọn ngày khởi hành cho chuyến một chiều.'
                : boundary === 'start' ? (isFlight ? 'Chọn ngày đi, sau đó chọn ngày về.' : 'Chọn ngày nhận xe, sau đó chọn ngày trả xe.')
                : (isFlight ? 'Chọn ngày về theo giờ sân bay. Chiều về phải khởi hành sau khi chiều đi hạ cánh.' : 'Chọn ngày trả xe cùng ngày hoặc sau ngày nhận xe.');
            panel.dataset.oneWay = String(oneWay());
            panel.dataset.months = String(monthCount());
            toggles.end.disabled = end.disabled;
            Object.entries(inputs).forEach(([name, input]) => {
                host.querySelector(`[data-transport-date-label="${name}"]`).textContent = format(input.value);
                host.querySelector(`[data-transport-calendar-value="${name}"]`).textContent = format(input.value);
                const selection = host.querySelector(`[data-transport-calendar-boundary="${name}"]`);
                selection.hidden = name === 'end' && oneWay();
                selection.setAttribute('aria-pressed', String(name === boundary));
                toggles[name].setAttribute('aria-expanded', String(!panel.hidden && name === boundary));
            });
        }

        function renderCalendar() {
            syncLabels();
            const firstMonth = monthStart(parse(minimum()));
            if (visibleMonth < firstMonth) visibleMonth = firstMonth;
            months.replaceChildren();
            for (let offset = 0; offset < monthCount(); offset++) {
                const month = shiftMonth(visibleMonth, offset);
                const section = document.createElement('section');
                section.className = 'hv-calendar-month';
                const title = document.createElement('h3');
                title.textContent = new Intl.DateTimeFormat('vi-VN', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(month);
                section.append(title);
                const weekdays = document.createElement('div');
                weekdays.className = 'hv-calendar-weekdays';
                weekdays.setAttribute('aria-hidden', 'true');
                ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'].forEach(name => {
                    const label = document.createElement('span');
                    label.textContent = name;
                    weekdays.append(label);
                });
                section.append(weekdays);
                const days = document.createElement('div');
                days.className = 'hv-calendar-days';
                for (let empty = 0; empty < month.getUTCDay(); empty++) days.append(document.createElement('span'));
                const length = new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth() + 1, 0)).getUTCDate();
                for (let day = 1; day <= length; day++) {
                    const value = iso(new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth(), day)));
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'hv-calendar-day';
                    button.dataset.transportCalendarDate = value;
                    button.textContent = String(day);
                    button.disabled = value < minimum();
                    button.setAttribute('aria-label', new Intl.DateTimeFormat('vi-VN', { dateStyle: 'full', timeZone: 'UTC' }).format(parse(value)));
                    const selectedStart = value === start.value;
                    const selectedEnd = !oneWay() && value === end.value;
                    button.setAttribute('aria-pressed', String(selectedStart || selectedEnd));
                    if (value === start.min) button.setAttribute('aria-current', 'date');
                    button.classList.toggle('is-start', selectedStart);
                    button.classList.toggle('is-end', selectedEnd);
                    button.classList.toggle('is-in-range', Boolean(!oneWay() && start.value && end.value && value > start.value && value < end.value));
                    days.append(button);
                }
                section.append(days);
                months.append(section);
            }
            host.querySelector('[data-transport-calendar-prev]').disabled = visibleMonth <= firstMonth;
        }

        function focusDate(value) {
            const candidate = value && months.querySelector(`[data-transport-calendar-date="${value}"]:not(:disabled)`);
            (candidate || months.querySelector('.hv-calendar-day:not(:disabled)'))?.focus({ preventScroll: true });
        }

        function sync() {
            syncLabels();
            if (!panel.hidden && !changingDates) renderCalendar();
        }

        function close(restoreFocus = false) {
            if (panel.hidden) return;
            const hadFocus = panel.contains(document.activeElement);
            panel.hidden = true;
            syncLabels();
            if (restoreFocus || hadFocus) {
                const returnControl = opener.disabled ? toggles.start : opener;
                returnControl.focus({ preventScroll: true });
                returnControl.scrollIntoView({ block: 'nearest', behavior: 'auto' });
            }
        }

        function open(name) {
            beforeOpen();
            boundary = name === 'end' && !end.disabled ? 'end' : 'start';
            opener = toggles[boundary];
            const selected = inputs[boundary].value || start.value || minimum();
            visibleMonth = monthStart(parse(selected >= minimum() ? selected : minimum()));
            error.hidden = true;
            panel.hidden = false;
            renderCalendar();
            focusDate(inputs[boundary].value);
            panel.scrollIntoView({ block: 'nearest', behavior: 'auto' });
        }

        function emitChanges(previous) {
            changingDates = true;
            Object.entries(inputs).forEach(([name, input]) => {
                if (input.value !== previous[name]) input.dispatchEvent(new Event('input', { bubbles: true }));
            });
            changingDates = false;
            sync();
        }

        function choose(value) {
            if (value < minimum()) return;
            const previous = { start: start.value, end: end.value };
            if (boundary === 'start' || !start.value) {
                start.value = value;
                if (!isFlight && end.value && end.value < value) end.value = '';
                boundary = oneWay() ? 'start' : 'end';
            } else {
                end.value = value;
                boundary = 'start';
            }
            error.hidden = true;
            emitChanges(previous);
            focusDate(value);
        }

        Object.entries(toggles).forEach(([name, toggle]) => toggle.addEventListener('click', () => {
            if (!panel.hidden && boundary === name && opener === toggle) close(true);
            else open(name);
        }));
        host.querySelector('[data-transport-calendar-close]').addEventListener('click', () => close(true));
        host.querySelector('[data-transport-calendar-prev]').addEventListener('click', () => {
            visibleMonth = shiftMonth(visibleMonth, -1);
            renderCalendar();
        });
        host.querySelector('[data-transport-calendar-next]').addEventListener('click', () => {
            visibleMonth = shiftMonth(visibleMonth, 1);
            renderCalendar();
        });
        host.querySelectorAll('[data-transport-calendar-boundary]').forEach(button => button.addEventListener('click', () => {
            boundary = button.dataset.transportCalendarBoundary;
            const selected = inputs[boundary].value || start.value || minimum();
            visibleMonth = monthStart(parse(selected >= minimum() ? selected : minimum()));
            renderCalendar();
            focusDate(inputs[boundary].value);
        }));
        host.querySelector('[data-transport-calendar-clear]').addEventListener('click', () => {
            const previous = { start: start.value, end: end.value };
            start.value = '';
            end.value = '';
            boundary = 'start';
            visibleMonth = monthStart(parse(start.min));
            error.hidden = true;
            emitChanges(previous);
        });
        host.querySelector('[data-transport-calendar-done]').addEventListener('click', () => {
            const invalid = Object.entries(inputs).find(([, input]) => !input.disabled && !input.checkValidity());
            if (!invalid) { close(true); return; }
            boundary = invalid[0];
            const input = invalid[1];
            error.textContent = !input.value ? input.dataset.required : (boundary === 'end'
                ? (isFlight ? 'Ngày về cần cùng ngày hoặc sau ngày đi.' : 'Ngày trả xe cần cùng ngày hoặc sau ngày nhận xe.')
                : 'Chọn ngày từ hôm nay trở đi.');
            error.hidden = false;
            visibleMonth = monthStart(parse(minimum()));
            renderCalendar();
            focusDate(input.value);
        });
        months.addEventListener('click', event => {
            const button = event.target.closest('[data-transport-calendar-date]');
            if (button && !button.disabled) choose(button.dataset.transportCalendarDate);
        });
        months.addEventListener('keydown', event => {
            const value = event.target.dataset.transportCalendarDate;
            const delta = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[event.key];
            if (!value || !delta) return;
            event.preventDefault();
            const date = parse(value);
            date.setUTCDate(date.getUTCDate() + delta);
            const target = iso(date);
            if (target < minimum()) return;
            if (!months.querySelector(`[data-transport-calendar-date="${target}"]`)) {
                visibleMonth = monthStart(date);
                renderCalendar();
            }
            focusDate(target);
        });
        document.addEventListener('click', event => {
            if (!panel.hidden && !host.contains(event.target) && !event.composedPath().includes(host)) close();
        });
        host.addEventListener('focusout', () => setTimeout(() => {
            if (!host.contains(document.activeElement)) close();
        }, 0));
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !event.defaultPrevented && !panel.hidden) {
                event.preventDefault();
                close(true);
            }
        });
        let previousWidth = 0;
        new ResizeObserver(() => {
            const width = host.getBoundingClientRect().width;
            if (width === previousWidth) return;
            previousWidth = width;
            if (!panel.hidden) renderCalendar();
        }).observe(host);
        sync();
        return { sync, close };
    };
})();
