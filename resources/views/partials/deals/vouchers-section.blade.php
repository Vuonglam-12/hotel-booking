@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-offers.css') }}?v={{ filemtime(public_path('css/customer-offers.css')) }}">
@endpush
<section id="vouchers">
    <h2 class="section-title mb-6">🎟 Mã giảm giá đang áp dụng</h2>
    @if($promotions->isEmpty())
        <p class="section-sub">Hiện chưa có mã giảm giá nào. Bạn quay lại sau nhé.</p>
    @else
        @include('partials.offers.promotion-cards')
    @endif
</section>
