{{-- Khu "Cảm hứng cho chuyến đi": điểm đến nổi bật (chip) + trải nghiệm + cẩm nang gợi ý. Chỉ hiện ở bước 1; lỗi tải thì tự ẩn phần đó. --}}
<section class="trip-inspire" id="tripInspire" aria-labelledby="tripInspireTitle" hidden>
    <div class="trip-inspire-block" id="tripInspireDestinations" hidden>
        <h2 id="tripInspireTitle">Chưa biết đi đâu?</h2>
        <p class="trip-inspire-sub">Chọn một điểm đến nổi bật để điền sẵn vào form phía trên.</p>
        <div class="trip-chips" id="tripChips" role="group" aria-label="Điểm đến nổi bật"></div>
    </div>
    <div class="trip-inspire-block" id="tripInspireExperiences" hidden>
        <div class="trip-inspire-head"><h2 id="tripExperiencesTitle">Trải nghiệm gợi ý</h2><a class="trip-inspire-more" href="/trai-nghiem" target="_blank" rel="noopener">Xem tất cả trải nghiệm</a></div>
        <div class="trip-guide-grid" id="tripExperienceGrid"></div>
        <p class="trip-inspire-empty" id="tripExperienceEmpty" hidden></p>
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
        const norm = (v) => String(v ?? '').trim().toLowerCase();
        let guides = [], experiences = [], filter = ''; // filter = id điểm đến trong ô chọn
        const destinations = () => [...select.options].filter((o) => o.value).map((o) => ({id: o.value, name: o.textContent.replace(/ \(đang cập nhật\)$/, ''), updating: o.dataset.updating === '1'}));
        const picked = () => destinations().find((d) => d.id === filter);
        const count = (list, d) => list.filter((x) => norm(x.location?.name) === norm(d.name)).length;
        const pick = (list) => { const p = picked(); return (p ? list.filter((x) => norm(x.location?.name) === norm(p.name)) : list).slice(0, 8); };
        function section(prefix, list, title, plural, render) {
            const p = picked(), shown = pick(list);
            $('tripInspire' + prefix).hidden = !list.length;
            $('trip' + prefix + 'Title').textContent = p ? title + ' tại ' + p.name : title;
            const empty = $('trip' + prefix.slice(0, -1) + 'Empty') ?? $('trip' + prefix + 'Empty');
            empty.hidden = !!shown.length;
            empty.textContent = shown.length ? '' : 'Chưa có ' + plural + ' riêng cho ' + (p?.name || 'điểm đến này') + '. Bạn vẫn có thể tạo lịch trình ngay ở form phía trên.';
            $('trip' + prefix.slice(0, -1) + 'Grid').innerHTML = shown.map(render).join('');
        }
        const cover = (url, alt, label, source) => `<span class="trip-guide-cover">${url ? `<img src="${esc(url)}" alt="${esc(alt)}" loading="lazy" decoding="async"${source ? ` title="Ảnh: ${esc(source)}"` : ''}>` : '<span class="trip-guide-ph" aria-hidden="true"></span>'}${label ? `<em>${esc(label)}</em>` : ''}</span>`;
        function paint() {
            const list = destinations();
            $('tripInspireDestinations').hidden = !list.length;
            $('tripChips').innerHTML = list.map((d) => {
                const n = count(experiences, d) + count(guides, d);
                return `<button type="button" class="trip-chip" data-id="${esc(d.id)}" aria-pressed="${filter === d.id}">${esc(d.name)}${d.updating ? '<small>đang cập nhật</small>' : (n ? `<small>${n} gợi ý</small>` : '')}</button>`;
            }).join('');
            section('Experiences', experiences, 'Trải nghiệm gợi ý', 'trải nghiệm', (x) => `<a class="trip-guide-card" href="${esc(x.url)}" target="_blank" rel="noopener">${cover(x.cover?.url, x.cover?.alt || x.name, x.category?.label, x.cover?.source)}<strong>${esc(x.name)}</strong><span class="trip-guide-excerpt">${esc(x.summary || '')}</span><small>${esc(x.location?.name || '')}</small></a>`);
            section('Guides', guides, 'Cẩm nang gợi ý', 'cẩm nang', (g) => `<a class="trip-guide-card" href="${esc(g.url)}" target="_blank" rel="noopener">${cover(g.cover_url, '', g.category?.name)}<strong>${esc(g.title)}</strong><span class="trip-guide-excerpt">${esc(g.excerpt || '')}</span><small>${esc([g.location?.name, g.published_label].filter(Boolean).join(' · '))}</small></a>`);
            if (filter && !pick(experiences).length && !pick(guides).length) $('tripInspireGuides').hidden = true; // không lặp hai thông báo trống
            root.hidden = !list.length && !guides.length && !experiences.length;
        }
        $('tripChips').addEventListener('click', (e) => {
            const chip = e.target.closest('.trip-chip'); if (!chip) return;
            const id = chip.dataset.id, on = filter !== id;
            filter = on ? id : '';
            if (on) { select.value = id; select.dispatchEvent(new Event('input', {bubbles: true})); select.dispatchEvent(new Event('change', {bubbles: true}));
                $('tripForm')?.scrollIntoView({behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start'}); }
            paint();
        });
        select.addEventListener('change', () => { if (select.value && select.value !== filter) { filter = select.value; paint(); } });
        new MutationObserver(paint).observe(select, {childList: true});
        paint();
        const load = (url) => fetch(url, {headers: {Accept: 'application/json'}}).then((r) => r.ok ? r.json() : null).then((d) => Array.isArray(d?.data) ? d.data : []).catch(() => []);
        load('/api/experiences?per_page=24').then((d) => { experiences = d; paint(); });
        load('/api/guides?per_page=24').then((d) => { guides = d; paint(); });
    })();
    </script>
</section>
