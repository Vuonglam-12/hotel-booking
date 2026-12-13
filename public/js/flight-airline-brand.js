(() => {
    'use strict';
    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[char]));
    window.AngelFlightAirline = {
        html(airline = {}) {
            const code = String(airline.code || '').toUpperCase();
            const name = airline.name || code || 'Hãng bay';
            let logo = null;
            try {
                const url = new URL(airline.logo_url, location.origin);
                if (url.origin === location.origin && url.pathname.startsWith('/image/airlines/')) logo = url.href;
            } catch {}
            const picture = logo
                ? `<span class="flight-airline-logo ${airline.logo_variant === 'on-dark' ? 'flight-airline-logo--on-dark' : ''}"><img src="${escape(logo)}" width="152" height="56" alt="" loading="lazy" decoding="async" data-airline-logo="${escape(code)}"></span>`
                : `<span class="flight-airline-code" aria-hidden="true">${escape(code || '—')}</span>`;
            return `<span class="flight-airline-brand">${picture}<span class="flight-airline-name">${escape(name)}</span></span>`;
        }
    };
    document.addEventListener('error', event => {
        const image = event.target;
        if (!(image instanceof HTMLImageElement) || !image.hasAttribute('data-airline-logo')) return;
        const frame = image.parentElement;
        frame.className = 'flight-airline-code';
        frame.setAttribute('aria-hidden', 'true');
        frame.textContent = image.dataset.airlineLogo || '—';
    }, true);
})();
