{{-- Đánh giá từ Google Maps: tải ngầm sau khi trang hiện; không có dữ liệu thì khối tự ẩn. --}}
<section id="hotel-google-reviews" class="hv-reviews hv-google" aria-labelledby="hotel-google-title" data-hotel-id="{{ $hotel->id }}" hidden>
    <style>
        .hv-google-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
        .hv-google-score{display:flex;align-items:center;gap:10px}.hv-google-score strong{font-size:30px;line-height:1}
        .hv-google-by{font-size:12px;color:#64748B}.hv-google-by b{font-weight:800;letter-spacing:-.01em}.hv-google-by b i{font-style:normal}
        .hv-google-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px}
        .hv-google-card{border:1px solid #E2E8F0;border-radius:12px;padding:14px;background:#fff;display:flex;flex-direction:column;gap:8px}
        .hv-google-card header{display:flex;align-items:center;gap:10px}.hv-google-card img,.hv-google-ava{width:34px;height:34px;border-radius:50%;object-fit:cover;background:#E2E8F0}
        .hv-google-card a{color:inherit;font-weight:700;text-decoration:none}.hv-google-card small{color:#64748B}
        .hv-google-card p{margin:0;font-size:14px;line-height:1.6;color:#334155;overflow-wrap:anywhere}
        .hv-google-star{color:#F59E0B;letter-spacing:1px}
    </style>
    <div class="hv-google-head">
        <div><p class="hv-reviews-eyebrow">TỪ GOOGLE MAPS</p><h2 id="hotel-google-title">Đánh giá trên Google</h2></div>
        <div class="hv-google-score"><strong data-g-rating></strong><div><span class="hv-google-star" data-g-stars aria-hidden="true"></span><br><small data-g-count></small></div></div>
    </div>
    <div class="hv-google-list" data-g-list></div>
    <p class="hv-google-by"><b>Google</b> · Đánh giá hiển thị theo nguồn Google Maps. <a data-g-link href="#" target="_blank" rel="noopener noreferrer">Xem trên Google Maps</a></p>
    <script>
    (() => {
        const root = document.getElementById('hotel-google-reviews'); if (!root) return;
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const stars = (n) => '★'.repeat(n) + '☆'.repeat(5 - n);
        fetch('/api/hotels/' + root.dataset.hotelId + '/google-reviews', {headers: {Accept: 'application/json'}})
            .then((r) => r.ok ? r.json() : null).then((d) => {
                if (!d || !d.available) return;
                root.querySelector('[data-g-rating]').textContent = d.rating == null ? '—' : d.rating.toFixed(1);
                root.querySelector('[data-g-stars]').textContent = d.rating == null ? '' : stars(Math.round(d.rating));
                root.querySelector('[data-g-count]').textContent = d.count ? d.count.toLocaleString('vi-VN') + ' đánh giá trên Google' : '';
                const link = root.querySelector('[data-g-link]'); if (d.maps_url) link.href = d.maps_url; else link.hidden = true;
                root.querySelector('[data-g-list]').innerHTML = (d.reviews || []).filter((r) => r.text).map((r) => `<article class="hv-google-card"><header>${r.photo_url ? `<img src="${esc(r.photo_url)}" alt="" loading="lazy" referrerpolicy="no-referrer">` : '<span class="hv-google-ava"></span>'}<div>${r.author_url ? `<a href="${esc(r.author_url)}" target="_blank" rel="noopener noreferrer">${esc(r.author)}</a>` : `<b>${esc(r.author)}</b>`}<br><small>${esc(r.when)}</small></div></header><span class="hv-google-star" aria-label="${r.rating} trên 5 sao">${stars(r.rating)}</span><p>${esc(r.text)}</p></article>`).join('');
                root.hidden = false;
            }).catch(() => {});
    })();
    </script>
</section>
