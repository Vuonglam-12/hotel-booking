/* Angel — bảng xác nhận trượt từ dưới lên. AngelSheet.confirm({title,text,items,tone,icon,keepText,goText,onConfirm}) → Promise<boolean>.
   "keep" = nút an toàn (ở lại, giữ nguyên); "go" = hành động (hủy/rời đi). Esc, bấm nền hoặc nút an toàn = false. */
(() => {
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let open = false;
    function confirm(o = {}) {
        if (open) return Promise.resolve(false);
        open = true;
        const tone = o.tone || 'info', icon = o.icon || (tone === 'danger' ? '🗑️' : tone === 'warn' ? '⏳' : 'ℹ️');
        const root = document.createElement('div'); root.className = 'as-root';
        root.innerHTML = '<div class="as-backdrop"></div><div class="as-sheet" role="alertdialog" aria-modal="true" data-tone="' + esc(tone) + '" aria-labelledby="as-t" aria-describedby="as-d">'
            + '<div class="as-grip" aria-hidden="true"></div><div class="as-head"><div class="as-icon" aria-hidden="true">' + esc(icon) + '</div><div><h2 class="as-title" id="as-t">' + esc(o.title || 'Xác nhận') + '</h2>'
            + '<p class="as-text" id="as-d">' + esc(o.text || '') + '</p></div></div>'
            + ((o.items || []).length ? '<ul class="as-list">' + o.items.map((i) => '<li>' + esc(i) + '</li>').join('') + '</ul>' : '')
            + '<div class="as-actions"><button type="button" class="as-btn as-btn--go" data-as="go">' + esc(o.goText || 'Xác nhận') + '</button><button type="button" class="as-btn as-btn--keep" data-as="keep">' + esc(o.keepText || 'Ở lại') + '</button></div></div>';
        const previous = document.activeElement; document.body.append(root); document.body.classList.add('as-lock');
        const sheet = root.querySelector('.as-sheet'), go = root.querySelector('[data-as=go]'), keep = root.querySelector('[data-as=keep]');
        requestAnimationFrame(() => requestAnimationFrame(() => { root.classList.add('is-open'); keep.focus(); }));
        return new Promise((resolve) => {
            let busy = false;
            const close = (value) => {
                if (busy) return; document.removeEventListener('keydown', onKey, true); root.classList.remove('is-open');
                const done = () => { root.remove(); document.body.classList.remove('as-lock'); open = false; if (previous?.isConnected) previous.focus(); resolve(value); };
                const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches; reduce ? done() : setTimeout(done, 300);
            };
            function onKey(e) {
                if (e.key === 'Escape') { e.preventDefault(); close(false); return; }
                if (e.key !== 'Tab') return; const items = [go, keep].filter((b) => !b.disabled), i = items.indexOf(document.activeElement);
                e.preventDefault(); items[(i + (e.shiftKey ? -1 : 1) + items.length) % items.length]?.focus();
            }
            document.addEventListener('keydown', onKey, true);
            root.querySelector('.as-backdrop').addEventListener('click', () => close(false));
            keep.addEventListener('click', () => close(false));
            go.addEventListener('click', async () => {
                if (typeof o.onConfirm === 'function') {
                    busy = true; go.disabled = keep.disabled = true; const label = go.textContent; go.textContent = 'Đang xử lý…';
                    try { await o.onConfirm(); busy = false; close(true); }
                    catch (e) { busy = false; go.disabled = keep.disabled = false; go.textContent = label; const p = sheet.querySelector('.as-text'); p.textContent = (e && e.message) || 'Chưa thực hiện được. Vui lòng thử lại.'; p.style.color = '#B91C1C'; }
                } else close(true);
            });
        });
    }
    window.AngelSheet = {confirm};
})();
