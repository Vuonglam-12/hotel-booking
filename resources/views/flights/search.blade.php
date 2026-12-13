@extends('Layout')

@section('title', 'Vé máy bay')
@section('description', 'Tìm chuyến bay một chiều hoặc khứ hồi, giữ chỗ và thanh toán bằng chuyển khoản cùng Angel.')
@section('header-search', 'hidden')
@section('body-class', 'transport-body')

@push('styles')
    @foreach(['customer-transport', 'flight-airline-brand', 'flight-airport-picker', 'flights'] as $style)
        <link rel="stylesheet" href="{{ asset("css/{$style}.css") }}?v={{ filemtime(public_path("css/{$style}.css")) }}">
    @endforeach
@endpush

@section('content')
<div class="transport-page hv-ui transport-flights" data-transport="flights">
    <section class="fl-hero" aria-labelledby="transport-title">
        <div class="hv-shell-container fl-hero-inner">
            <div>
                <h1 id="transport-title">Vé máy bay</h1>
                <p>Tìm chuyến phù hợp, giữ chỗ và thanh toán bằng chuyển khoản.</p>
            </div>
            <a href="{{ route('flights.orders') }}" class="fl-hero-link">Vé của tôi</a>
        </div>
    </section>

    <div class="hv-shell-container">
        <section class="fl-search" id="transport-planner" aria-label="Tìm chuyến bay">
            <noscript><p class="fl-search-note">Bật JavaScript để tìm chuyến bay.</p></noscript>
            <form data-transport-form novalidate hidden>
                <div class="fl-search-options">
                    <fieldset class="transport-options">
                        <legend class="sr-only">Loại chuyến bay</legend>
                        <label><input type="radio" name="journey_type" value="round-trip" checked><span>Khứ hồi</span></label>
                        <label><input type="radio" name="journey_type" value="one-way"><span>Một chiều</span></label>
                    </fieldset>
                    <div class="fl-search-extra">
                        @include('transport.guest-picker')
                        <div class="transport-field fl-cabin"><label for="flight-cabin" class="sr-only">Hạng ghế</label><select id="flight-cabin" name="cabin">@foreach(\App\Services\Flights\FlightSearch::demoCabins() as $cabin)<option value="{{ $cabin }}">{{ $cabin }}</option>@endforeach</select></div>
                    </div>
                </div>
                @include('transport.airport-picker')
                <div class="fl-search-row">
                    @include('transport.date-picker', ['isFlight' => true])
                    <button type="submit" class="transport-primary fl-search-submit">Tìm chuyến bay</button>
                </div>
            </form>
        </section>

        {{-- customer-transport.js cần các phần tử này để báo lỗi nhập liệu. --}}
        <div class="sr-only" data-summary tabindex="-1"><p data-summary-placeholder></p><p role="status" data-summary-status></p></div>

        @include('flights.results')
        @include('flights.popular')

        <section class="transport-discover" aria-labelledby="transport-discover-title">
            <div class="transport-discover-heading"><h2 id="transport-discover-title">Còn nhiều điều cho chuyến đi</h2></div>
            <div class="transport-discover-grid">
                <a href="{{ route('home') }}" class="transport-discover-card"><span class="transport-discover-icon">@include('partials.layout.service-icon', ['serviceIcon' => 'hotel'])</span><div><h3>Tìm nơi dừng chân</h3><p>Khách sạn phù hợp cho hành trình.</p><span>Khám phá khách sạn</span></div></a>
                <a href="/itineraries" class="transport-discover-card"><span class="transport-discover-icon">@include('partials.layout.service-icon', ['serviceIcon' => 'route'])</span><div><h3>Một lịch trình riêng</h3><p>Cùng AI lên kế hoạch từng ngày.</p><span>Lên lịch trình</span></div></a>
                <a href="{{ route('experiences.index') }}" class="transport-discover-card"><span class="transport-discover-icon">@include('partials.layout.service-icon', ['serviceIcon' => 'compass'])</span><div><h3>Thêm trải nghiệm mới</h3><p>Tìm nơi muốn ghé, món muốn thử.</p><span>Khám phá trải nghiệm</span></div></a>
            </div>
        </section>
    </div>

    {{-- Thanh chuyến đã chọn, dính dưới màn hình. --}}
    <aside class="fl-bar" data-summary-result hidden aria-label="Chuyến đã chọn">
        <div class="hv-shell-container fl-bar-inner">
            <div class="fl-bar-details" data-summary-details></div>
            <p class="transport-summary-note" role="status"></p>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
    @foreach(['customer-date-picker', 'flight-airport-picker', 'customer-transport', 'flight-airline-brand', 'customer-flights'] as $script)
        <script src="{{ asset("js/{$script}.js") }}?v={{ filemtime(public_path("js/{$script}.js")) }}" defer></script>
    @endforeach
@endpush
