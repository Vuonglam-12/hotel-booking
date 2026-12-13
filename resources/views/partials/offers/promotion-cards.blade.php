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
            <ul class="promo-card-conditions">
                @foreach($promotion['conditions'] as $condition)
                <li>{{ $condition }}</li>
                @endforeach
                <li>{{ $promotion['expires'] }}</li>
            </ul>
            <div class="promo-card-redeem">
                <span class="promo-card-code" data-no-translate>{{ $promotion['code'] }}</span>
                <button type="button" class="promo-card-copy" data-promo-copy="{{ $promotion['code'] }}">Sao chép</button>
            </div>
        </div>
    </article>
    @endforeach
</div>
<script>
document.querySelectorAll('[data-promo-copy]').forEach(button => button.addEventListener('click', () => {
    const code = button.dataset.promoCopy;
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
}));
</script>
