// Runs the actual customer script against a small DOM/API harness; no browser or live bookings.
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const vm = require('node:vm');
const { randomUUID } = require('node:crypto');

async function checkoutHarness(responses) {
    class Element {
        constructor() { this.listeners = {}; this.children = []; this.elements = {}; this.dataset = {}; this.disabled = false; this.textContent = ''; }
        addEventListener(name, listener) { this.listeners[name] = listener; }
        emit(name, event = {}) { return this.listeners[name]?.({ preventDefault() {}, ...event }); }
        append(...children) { this.children.push(...children); }
        replaceChildren(...children) { this.children = children; }
        querySelector(selector) { return this.selectors?.[selector] || get(selector); }
        querySelectorAll(selector) { return selector === '[data-passenger-kind]' ? this.rows || [] : []; }
        set innerHTML(value) {
            this.html = value;
            this.rows = [...value.matchAll(/data-passenger-kind="([^"]+)"/g)].map(([, kind]) => {
                const row = new Element(); row.dataset.passengerKind = kind;
                row.selectors = { '[data-passenger-name]': { value: 'Fixture Adult' }, '[data-passenger-dob]': { value: '1990-01-01' } };
                return row;
            });
        }
        get innerHTML() { return this.html || ''; }
        reset() {}
        scrollIntoView() {}
        showModal() { this.open = true; }
        close() { this.open = false; }
    }
    const nodes = new Map();
    const get = selector => { if (!nodes.has(selector)) nodes.set(selector, new Element()); return nodes.get(selector); };
    const page = new Element();
    const form = get('[data-transport-form]');
    form.elements = { departure: { min: '2026-11-27' }, origin: {}, destination: {} };
    let searches = 0;
    const criteria = { origin: '1', destination: '2', departure: '2026-12-01', journey_type: 'one-way', cabin: 'Phổ thông', adults: 1, children: 0, infants: 0 };
    form.requestSubmit = () => { searches++; page.emit('angel:flight-search', { detail: criteria }); };
    get('#flight-passenger-form').elements = { contact_email: { value: 'fixture@example.test' }, contact_phone: { value: '0900000000' } };
    const airport = code => ({ code, name: code, city: code, timezone: 'Asia/Ho_Chi_Minh' });
    const leg = { flight_number: 'VN123', airline: { code: 'VN', name: 'Fixture airline' }, origin: airport('HAN'), destination: airport('SGN'),
        departure_local: '2026-12-01T10:00:00+07:00', arrival_local: '2026-12-01T12:00:00+07:00' };
    const offer = { key: 's_1', legs: [leg], departure_utc: '2026-12-01T03:00:00+00:00', arrival_utc: '2026-12-01T05:00:00+00:00',
        price: 500000, stops: 0, duration_minutes: 120, mode: 'demo', bookable: true, cabin: 'Phổ thông', demo_remaining: 20 };
    const quote = { offers: [offer], total: 500000, quote_hash: 'a'.repeat(64), expires_at: '2026-11-27T00:10:00+00:00' };
    const calls = []; let assigned = null;
    const fetch = async (url, options = {}) => {
        calls.push({ url, body: options.body ? JSON.parse(options.body) : null });
        let status = 200, body;
        if (url.endsWith('/meta')) body = { airlines: [], airports: [{ id: 1, ...airport('HAN') }, { id: 2, ...airport('SGN') }] };
        else if (url.includes('/search?')) body = { outbound: { items: [offer], coverage: [] }, date_strip: [], date_strip_label: 'Demo' };
        else if (url.endsWith('/quote')) body = quote;
        else if (url.endsWith('/bookings')) ({ status, body } = responses.shift());
        else throw Error('Unexpected request');
        return { ok: status < 400, status, json: async () => body };
    };
    vm.runInNewContext(readFileSync(join(__dirname, '../../public/js/customer-flights.js'), 'utf8'), {
        document: { querySelector: () => page, createElement: () => new Element() },
        window: { location: { assign: url => { assigned = url; } } },
        localStorage: { getItem: () => 'isolated-fixture-session' }, fetch,
        crypto: { randomUUID }, Intl, Date, AbortController, URLSearchParams,
        FormData: class { *[Symbol.iterator]() { yield ['sort', 'departure']; } },
    });
    const settle = async () => { await new Promise(setImmediate); await new Promise(setImmediate); };
    await settle();
    form.requestSubmit(); await settle();
    const button = { dataset: { direction: 'outbound', selectFlight: 's_1' }, disabled: false };
    await get('#flight-directions').emit('click', { target: { closest: () => button } });
    const book = get('[data-summary-details]').children.find(child => typeof child !== 'string');
    assert.ok(book, 'A quote must enable checkout.');
    book.emit('click');
    return { get, calls, quote, settle, submit: () => get('#flight-passenger-form').emit('submit'), assigned: () => assigned, searches: () => searches };
}

test('valid checkout submits the signed expiry and passenger details, then opens the held order', async () => {
    const screen = await checkoutHarness([{ status: 200, body: { booking: { id: 17 } } }]);
    await screen.submit();
    const payload = screen.calls.find(call => call.url.endsWith('/bookings')).body;
    assert.equal(payload.quote_expires_at, screen.quote.expires_at);
    assert.equal(payload.quote_hash, screen.quote.quote_hash);
    assert.deepEqual(payload.passengers, [{ name: 'Fixture Adult', dob: '1990-01-01', kind: 'adults' }]);
    assert.equal(screen.assigned(), '/flights/bookings/17');
});

test('expired quote disables hold, asks to search again and never silently obtains another quote', async () => {
    const screen = await checkoutHarness([{ status: 409, body: { price_changed: true, quote_expired: true, message: 'Báo giá đã hết hạn. Vui lòng tìm lại.' } }]);
    await screen.submit();
    assert.equal(screen.get('#flight-hold-submit').disabled, true);
    assert.match(screen.get('#flight-checkout-message').textContent, /hết hạn/);
    await screen.submit();
    assert.equal(screen.calls.filter(call => call.url.endsWith('/bookings')).length, 1);
    assert.equal(screen.calls.filter(call => call.url.endsWith('/quote')).length, 1);
    const retry = screen.get('#flight-checkout-message').children.find(child => typeof child !== 'string');
    assert.equal(retry.textContent, 'Tìm lại chuyến bay');
    retry.emit('click'); await screen.settle();
    assert.equal(screen.searches(), 2);
    assert.equal(screen.get('#flight-checkout').open, false);
});

test('changed price shows confirmation and only the next user submit uses the replacement quote', async () => {
    const replacement = { total: 650000, quote_hash: 'b'.repeat(64), expires_at: '2026-11-27T00:11:00+00:00' };
    const responses = [{ status: 409, body: { price_changed: true, message: 'Giá đã thay đổi.', quote: replacement } }, { status: 200, body: { booking: { id: 18 } } }];
    const screen = await checkoutHarness(responses);
    replacement.offers = screen.quote.offers;
    await screen.submit();
    assert.equal(screen.get('#flight-hold-submit').disabled, false);
    assert.match(screen.get('#flight-hold-submit').textContent, /Xác nhận giá mới/);
    assert.equal(screen.calls.filter(call => call.url.endsWith('/bookings')).length, 1);
    await screen.submit();
    const payloads = screen.calls.filter(call => call.url.endsWith('/bookings')).map(call => call.body);
    assert.equal(payloads[1].quote_expires_at, replacement.expires_at);
    assert.equal(payloads[1].quote_hash, replacement.quote_hash);
    assert.notEqual(payloads[1].request_id, payloads[0].request_id);
    assert.equal(screen.assigned(), '/flights/bookings/18');
});
