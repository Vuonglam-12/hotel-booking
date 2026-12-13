/*
 * Angel — chọn ngôn ngữ VIE / US cho giao diện khách.
 *
 * Tiếng Việt là mặc định: không đụng vào nội dung trang.
 * Khi chọn US, chữ tiếng Việt cố định của giao diện được thay bằng tiếng Anh theo từ điển
 * trong các file en-*.js (phải nạp trước file này). Chữ không có trong từ điển (tên khách sạn,
 * mô tả, nhận xét, bài viết lấy từ cơ sở dữ liệu) được giữ nguyên.
 *
 * Thêm chữ mới: thêm một dòng 'Tiếng Việt': 'English' vào file en-*.js phù hợp.
 * Không muốn dịch một vùng: gắn thuộc tính data-no-translate.
 */
(() => {
    'use strict';

    const KEY = 'angel_lang';
    const LANGUAGES = ['vi', 'en'];

    const stored = () => {
        try { return localStorage.getItem(KEY); } catch { return null; }
    };
    const store = value => {
        try { localStorage.setItem(KEY, value); return true; } catch { return false; }
    };

    const query = new URLSearchParams(window.location.search).get('lang');
    const requested = LANGUAGES.includes(query) ? query : null;
    if (requested) store(requested);
    const lang = (requested || stored()) === 'en' ? 'en' : 'vi';

    const normalize = value => value.normalize('NFC').replace(/\s+/g, ' ').trim();
    const dictionary = new Map();
    // Chữ chỉ được dịch khi nằm trong <option> vì ở nơi khác có thể là tên riêng (ví dụ "Nam").
    const optionDictionary = new Map();
    const patterns = [];
    for (const pack of window.AngelEnUS || []) {
        for (const [vietnamese, english] of Object.entries(pack.text || {})) dictionary.set(normalize(vietnamese), english);
        for (const [vietnamese, english] of Object.entries(pack.options || {})) optionDictionary.set(normalize(vietnamese), english);
        patterns.push(...(pack.patterns || []));
    }

    // Phần ký hiệu bao quanh câu: "✓ Còn phòng", "Ngày đi:", "Xem thêm →".
    const EDGES = /^([^\p{L}\p{N}]*)([\s\S]*?)([\s:;.,!?…*→←↑↓›»✓✗]*)$/u;
    const SEPARATORS = [' · ', ' — ', ' | '];

    function lookup(key, depth = 0) {
        if (dictionary.has(key)) return dictionary.get(key);
        if (depth > 3 || !/\p{L}/u.test(key)) return null;
        const part = value => lookup(normalize(value), depth + 1) ?? value;

        for (const [expression, replacement] of patterns) {
            const match = key.match(expression);
            if (!match) continue;
            return typeof replacement === 'function' ? replacement(match, part) : key.replace(expression, replacement);
        }

        const [, before, core, after] = key.match(EDGES);
        if (core && core !== key) {
            const found = lookup(core, depth + 1);
            if (found !== null) return before + found + after;
        }

        for (const separator of SEPARATORS) {
            if (!key.includes(separator)) continue;
            const pieces = key.split(separator);
            const translated = pieces.map(part);
            if (translated.some((value, index) => value !== pieces[index])) return translated.join(separator);
        }
        return null;
    }

    function translate(source) {
        if (lang !== 'en' || typeof source !== 'string' || !source.trim()) return source;
        const found = lookup(normalize(source));
        if (found === null) return source;
        return source.match(/^\s*/)[0] + found + source.match(/\s*$/)[0];
    }

    function select(next) {
        if (!LANGUAGES.includes(next) || next === lang) return;
        const url = new URL(window.location.href);
        if (store(next)) {
            // Bỏ ?lang= để lựa chọn vừa bấm không bị địa chỉ cũ ghi đè.
            url.searchParams.delete('lang');
            window.history.replaceState(window.history.state, '', url);
            window.location.reload();
            return;
        }
        // Trình duyệt chặn localStorage: giữ lựa chọn trên địa chỉ trang.
        url.searchParams.set('lang', next);
        window.location.assign(url);
    }

    window.AngelI18n = { lang, select, translate };

    document.addEventListener('click', event => {
        const button = event.target.closest?.('[data-lang-option]');
        if (button) select(button.dataset.langOption);
    });

    const syncControls = () => {
        document.querySelectorAll('[data-lang-option]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.langOption === lang));
        });
        if (lang === 'en') {
            document.querySelectorAll('[data-lang-current]').forEach(element => { element.textContent = 'English (US)'; });
        }
    };

    if (lang !== 'en') {
        document.addEventListener('DOMContentLoaded', syncControls);
        return;
    }

    document.documentElement.lang = 'en-US';

    // Những ô hiển thị tên người dùng: không bao giờ dịch.
    const USER_NAMES = '.hv-account-name,.hv-account-greeting p + p,#sidebarUserName,#welcome-name,[data-review-name]';
    const SKIP_TEXT = `script,style,noscript,textarea,code,pre,[contenteditable="true"],[data-no-translate],[translate="no"],${USER_NAMES}`;
    const SKIP_ATTRIBUTES = '[data-no-translate],[translate="no"]';
    const ATTRIBUTES = ['placeholder', 'title', 'aria-label', 'alt'];

    function translateText(node) {
        const parent = node.parentElement;
        if (!parent || parent.closest(SKIP_TEXT)) return;
        const option = parent.tagName === 'OPTION' ? optionDictionary.get(normalize(node.nodeValue)) : undefined;
        const next = option ?? translate(node.nodeValue);
        if (next === node.nodeValue) return;
        // <option> không khai báo value sẽ gửi chính chữ hiển thị: giữ giá trị tiếng Việt cho máy chủ.
        if (parent.tagName === 'OPTION' && !parent.hasAttribute('value')) parent.setAttribute('value', parent.value);
        node.nodeValue = next;
    }

    function translateAttributes(element) {
        // Nút Google tự vẽ chữ: khai báo ngôn ngữ trước khi thư viện Google đọc đến.
        if (element.classList.contains('g_id_signin')) element.setAttribute('data-locale', 'en_US');
        if (element.closest(SKIP_ATTRIBUTES)) return;
        const names = element.tagName === 'INPUT' && ['button', 'submit', 'reset'].includes(element.type)
            ? [...ATTRIBUTES, 'value'] : ATTRIBUTES;
        for (const name of names) {
            const value = element.getAttribute(name);
            if (value === null) continue;
            const next = translate(value);
            if (next !== value) element.setAttribute(name, next);
        }
    }

    function translateTree(root) {
        if (root.nodeType === Node.TEXT_NODE) { translateText(root); return; }
        if (root.nodeType !== Node.ELEMENT_NODE) return;
        translateAttributes(root);
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT);
        for (let node = walker.nextNode(); node; node = walker.nextNode()) {
            if (node.nodeType === Node.TEXT_NODE) translateText(node);
            else translateAttributes(node);
        }
    }

    // Theo dõi cả nội dung do JavaScript dựng sau khi gọi API.
    new MutationObserver(records => {
        for (const record of records) {
            if (record.type === 'childList') record.addedNodes.forEach(translateTree);
            else if (record.type === 'characterData') translateText(record.target);
            else translateAttributes(record.target);
        }
    }).observe(document.documentElement, {
        subtree: true,
        childList: true,
        characterData: true,
        attributes: true,
        attributeFilter: [...ATTRIBUTES, 'value']
    });

    for (const name of ['alert', 'confirm', 'prompt']) {
        const original = window[name].bind(window);
        window[name] = (message, ...rest) => original(typeof message === 'string' ? translate(message) : message, ...rest);
    }

    document.addEventListener('DOMContentLoaded', () => {
        translateTree(document.documentElement);
        syncControls();
    });
})();
