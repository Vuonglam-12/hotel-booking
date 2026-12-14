@extends('layout')

@section('title', 'Ưu đãi')
@section('description', 'Khách sạn đang giảm giá và mã giảm giá đặt phòng trên Angel.')
@section('header-search', 'hidden')
@section('body-class', 'offers-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-offers.css') }}?v={{ filemtime(public_path('css/customer-offers.css')) }}">
@endpush

@section('content')
@php($bestSale = $sales->first())
<div class="offers-page hv-ui">
    <div class="hv-shell-container">
        <section class="offers-hero {{ $bestSale ? '' : 'offers-hero--plain' }}" aria-labelledby="offers-title">
            <div class="offers-hero-text">
                <p class="offers-hero-eyebrow">Ưu đãi Angel</p>
                @if($bestSale)
                    <h1 id="offers-title">Giảm đến {{ $sales->max('percent') }}% cho kỳ nghỉ của bạn</h1>
                    <p class="offers-hero-lead">Khách sạn chọn lọc đang giảm giá. Nhập thêm mã khi đặt phòng để tiết kiệm hơn.</p>
                @else
                    <h1 id="offers-title">Mã giảm giá cho chuyến đi của bạn</h1>
                    <p class="offers-hero-lead">Sao chép mã, chọn phòng rồi dán vào ô Mã giảm giá trước khi đặt.</p>
                @endif
                <div class="offers-hero-actions">
                    @if($bestSale)<a href="#hotel-sales" class="offers-hero-button">Xem khách sạn giảm giá</a>@endif
                    @if($promotions->isNotEmpty())<a href="#promo-codes" class="offers-hero-button offers-hero-button--ghost">Lấy mã giảm giá</a>@endif
                </div>
            </div>
            @if($bestSale)
                <div class="offers-hero-photo"><img src="{{ $bestSale['image'] }}" data-accommodation-image alt="" width="640" height="420"></div>
            @endif
        </section>

        @if($sales->isNotEmpty())
        <section class="offers-section" id="hotel-sales" aria-labelledby="hotel-sales-title">
            <h2 id="hotel-sales-title">Khách sạn đang giảm giá</h2>
            <p class="offers-lead">Giá đã giảm cho các đêm nằm trong thời gian ưu đãi.</p>
            <div class="sale-grid">
                @foreach($sales as $sale)
                <a class="sale-card" href="{{ $sale['url'] }}">
                    <span class="sale-card-photo">
                        <img src="{{ $sale['image'] }}" data-accommodation-image alt="" width="640" height="480" loading="lazy">
                        <span class="sale-card-tag" data-no-translate>-{{ $sale['percent'] }}%</span>
                    </span>
                    <h3>{{ $sale['name'] }}</h3>
                    <p class="sale-card-place">{{ $sale['city'] }}</p>
                    <p class="sale-card-price">
                        <s>{{ number_format($sale['price'], 0, ',', '.') }} ₫</s>
                        <strong>{{ number_format($sale['sale_price'], 0, ',', '.') }} ₫</strong>
                        <span>/ đêm</span>
                    </p>
                    <p class="sale-card-period">Đến hết {{ \Carbon\Carbon::parse($sale['ends_on'])->format('d/m/Y') }}</p>
                </a>
                @endforeach
            </div>
        </section>
        @endif

        @if($promotions->isNotEmpty())
        <section class="offers-section" id="promo-codes" aria-labelledby="promo-codes-title">
            <h2 id="promo-codes-title">Mã giảm giá</h2>
            <p class="offers-lead">Sao chép mã, chọn phòng rồi dán vào ô Mã giảm giá trước khi đặt.</p>
            @include('partials.offers.promotion-cards')
        </section>
        @endif

        <div class="offers-actions">
            <a href="{{ route('home') }}" class="hv-button hv-button--primary">Khám phá khách sạn</a>
            <a href="/itineraries" class="hv-button">Lên lịch trình AI</a>
        </div>
    </div>
</div>
@endsection
