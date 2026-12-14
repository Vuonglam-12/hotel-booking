{{-- Voucher mã giảm giá, dùng chung cho /offers và /deals. Dữ liệu từ PromotionService::available(). --}}
<div class="promo-grid">
    @foreach($promotions as $promotion)
    <article class="promo-card">
        <div class="promo-card-value">
            <span>Giảm</span>
            <strong data-no-translate>{{ $promotion['value'] }}</strong>
        </div>
        <div class="promo-card-body">
            <h3 class="promo-card-name">{{ $promotion['name'] }}</h3>
            <p class="promo-card-headline">{{ $promotion['headline'] }}</p>
            <p class="promo-card-expiry">{{ $promotion['expires'] }}</p>
            <button type="button" class="promo-card-more" data-promo-detail="{{ json_encode(['name' => $promotion['name'], 'code' => $promotion['code'], 'value' => $promotion['value'], 'headline' => $promotion['headline'], 'conditions' => array_values($promotion['conditions']), 'expires' => $promotion['expires']], JSON_UNESCAPED_UNICODE) }}">Xem chi tiết</button>
            <div class="promo-card-redeem">
                <span class="promo-card-code" data-no-translate>{{ $promotion['code'] }}</span>
                <button type="button" class="promo-card-copy" data-promo-copy="{{ $promotion['code'] }}">Sao chép</button>
            </div>
        </div>
    </article>
    @endforeach
</div>
<dialog class="promo-dialog" id="promoDialog" aria-labelledby="promoDialogName">
    <div class="promo-dialog-head">
        <div class="promo-dialog-value"><span>Giảm</span><strong data-no-translate id="promoDialogValue"></strong></div>
        <button type="button" class="promo-dialog-close" id="promoDialogClose" aria-label="Đóng">×</button>
    </div>
    <h3 id="promoDialogName"></h3>
    <p class="promo-card-headline" id="promoDialogHeadline"></p>
    <h4>Điều kiện áp dụng</h4>
    <ul class="promo-dialog-list" id="promoDialogList"></ul>
    <div class="promo-card-redeem">
        <span class="promo-card-code" data-no-translate id="promoDialogCode"></span>
        <button type="button" class="promo-card-copy" id="promoDialogCopy">Sao chép</button>
    </div>
</dialog>
<script>
function copyPromo(button, code) {
    // navigator.clipboard không có khi mở bằng địa chỉ IP trên điện thoại; khi đó chỉ hiện mã.
    (navigator.clipboard ? navigator.clipboard.writeText(code) : Promise.reject())
        .then(() => {
            button.textContent = '✓ Đã chép';
            button.classList.add('is-copied');
            clearTimeout(button.resetTimer);
            button.resetTimer = setTimeout(() => { button.textContent = 'Sao chép'; button.classList.remove('is-copied'); }, 2000);
            showToast('✅ Đã sao chép mã: ' + code);
        })
        .catch(() => showToast('Mã: ' + code));
}
document.querySelectorAll('[data-promo-copy]').forEach(button => button.addEventListener('click', () => copyPromo(button, button.dataset.promoCopy)));
(function () {
    const dialog = document.getElementById('promoDialog');
    let current = '';
    const $ = id => document.getElementById(id);
    document.querySelectorAll('[data-promo-detail]').forEach(btn => btn.addEventListener('click', () => {
        const d = JSON.parse(btn.dataset.promoDetail);
        current = d.code;
        $('promoDialogValue').textContent = d.value;
        $('promoDialogName').textContent = d.name;
        $('promoDialogHeadline').textContent = d.headline;
        $('promoDialogCode').textContent = d.code;
        $('promoDialogList').innerHTML = '';
        d.conditions.concat([d.expires]).forEach(text => { const li = document.createElement('li'); li.textContent = text; $('promoDialogList').appendChild(li); });
        dialog.showModal();
    }));
    $('promoDialogCopy').addEventListener('click', e => copyPromo(e.currentTarget, current));
    $('promoDialogClose').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
})();
</script>
