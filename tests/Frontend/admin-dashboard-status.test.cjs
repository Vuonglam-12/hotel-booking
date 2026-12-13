const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('Dashboard renders expired booking status in Vietnamese', () => {
    const source = fs.readFileSync(path.join(__dirname, '../../resources/views/admin/dashboard.blade.php'), 'utf8');
    const script = [...source.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)]
        .map(match => match[1]).find(value => value.includes('function renderBookings'));
    const body = { innerHTML: '' };
    const context = {
        document: { addEventListener() {}, getElementById: () => body },
        escapeHtml: value => String(value),
        formatMoney: value => String(value),
    };

    vm.runInNewContext(script, context);
    context.renderBookings([{ status: 'expired', total_price: 1200000 }]);

    assert.match(body.innerHTML, /Hết hạn/);
    assert.doesNotMatch(body.innerHTML, />expired</);
});
