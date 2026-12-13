{{-- Khu "Cảm hứng cho chuyến đi": điểm đến nổi bật (chip) + cẩm nang gợi ý. Chỉ hiện ở bước 1; lỗi tải thì tự ẩn phần đó. --}}
<section class="trip-inspire" id="tripInspire" aria-labelledby="tripInspireTitle" hidden>
    <div class="trip-inspire-block" id="tripInspireDestinations" hidden>
        <h2 id="tripInspireTitle">Chưa biết đi đâu?</h2>
        <p class="trip-inspire-sub">Chọn một điểm đến nổi bật để điền sẵn vào form phía trên.</p>
        <div class="trip-chips" id="tripChips" role="group" aria-label="Điểm đến nổi bật"></div>
    </div>
    <div class="trip-inspire-block" id="tripInspireGuides" hidden>
        <div class="trip-inspire-head"><h2 id="tripGuidesTitle">Cẩm nang gợi ý</h2><a class="trip-inspire-more" href="/cam-nang" target="_blank" rel="noopener">Xem tất cả cẩm nang</a></div>
        <div class="trip-guide-grid" id="tripGuideGrid"></div>
        <p class="trip-inspire-empty" id="tripGuideEmpty" hidden></p>
    </div>
    <script>
    (() => {
        const $ = (id) => document.getElementById(id), select = $('tripDestination'), root = $('tripInspire');
        if (!select || !root) return;
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        let guides = [], filter = '';
        const destinations = () => [...select.options].filter((o) => o.value).map((o) => ({id: o.value, name: o.textContent}));
        function paintChips() {
            const list = destinations(), box = $('tripChips');
            $('tripInspireDestinations').hidden = !list.length;
            box.innerHTML = list.map((d) => {
                const n = guides.filter((g) => String(g.location?.id) === d.id).length;
                return `<button type="button" class="trip-chip" data-id="${esc(d.id)}" aria-pressed="${filter === d.id}">${esc(d.name)}${n ? `<small>${n} cẩm nang</small>` : ''}</button>`;
            }).join('');
            root.hidden = !list.length && !guides.length;
        }
        function paintGuides() {
            const picked = destinations().find((d) => d.id === filter);
            const shown = (filter ? guides.filter((g) => String(g.location?.id) === filter) : guides).slice(0, 8);
            $('tripInspireGuides').hidden = !guides.length;
            $('tripGuidesTitle').textContent = picked ? 'Cẩm nang về ' + picked.name : 'Cẩm nang gợi ý';
            $('tripGuideEmpty').hidden = !!shown.length;
            $('tripGuideEmpty').textContent = shown.length ? '' : 'Chưa có cẩm nang riêng cho ' + (picked?.name || 'điểm đến này') + '. Bạn vẫn có thể tạo lịch trình ngay ở form phía trên.';
            $('tripGuideGrid').innerHTML = shown.map((g) => `<a class="trip-guide-card" href="${esc(g.url)}" target="_blank" rel="noopener">
                <span class="trip-guide-cover">${g.cover_url ? `<img src="${esc(g.cover_url)}" alt="" loading="lazy" decoding="async">` : '<span class="trip-guide-ph" aria-hidden="true"></span>'}${g.category?.name ? `<em>${esc(g.category.name)}</em>` : ''}</span>
                <strong>${esc(g.title)}</strong><span class="trip-guide-excerpt">${esc(g.excerpt || '')}</span>
                <small>${esc([g.location?.name, g.published_label].filter(Boolean).join(' · '))}</small></a>`).join('');
        }
        function refresh() { paintChips(); paintGuides(); }
        $('tripChips').addEventListener('click', (e) => {
            const chip = e.target.closest('.trip-chip'); if (!chip) return;
            const id = chip.dataset.id, on = filter !== id;
            filter = on ? id : '';
            if (on) { select.value = id; select.dispatchEvent(new Event('input', {bubbles: true})); select.dispatchEvent(new Event('change', {bubbles: true}));
                $('tripForm')?.scrollIntoView({behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start'}); }
            refresh();
        });
        select.addEventListener('change', () => { if (select.value && select.value !== filter) { filter = select.value; refresh(); } });
        new MutationObserver(refresh).observe(select, {childList: true});
        refresh();
        fetch('/api/guides?per_page=24', {headers: {Accept: 'application/json'}}).then((r) => r.ok ? r.json() : null)
            .then((d) => { guides = Array.isArray(d?.data) ? d.data : []; refresh(); }).catch(() => {});
    })();
    </script>
</section>
