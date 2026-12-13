@extends('Layout')

@section('title', 'Ưu đãi')
@section('description', 'Các chương trình ưu đãi trên Angel sẽ sớm được cập nhật. Khám phá khách sạn và chuẩn bị chuyến đi trong lúc chờ.')
@section('header-search', 'hidden')
@section('body-class', 'offers-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-offers.css') }}?v={{ filemtime(public_path('css/customer-offers.css')) }}">
@endpush

@section('content')
<div class="offers-page hv-ui">
    <div class="hv-shell-container">
        <p class="offers-eyebrow">Angel / Ưu đãi</p>
        <section class="offers-coming-soon" aria-labelledby="offers-title" aria-describedby="offers-description">
            <div class="offers-symbol" aria-hidden="true">@include('partials.layout.service-icon', ['serviceIcon' => 'tag'])</div>
            <span class="offers-badge">Sắp có</span>
            <h1 id="offers-title">Ưu đãi cho<br><span>chuyến đi của bạn.</span></h1>
            <p id="offers-description">Những chương trình ưu đãi mới đang được chuẩn bị. Quay lại sau để khám phá thêm lựa chọn cho hành trình cùng Angel.</p>
            <div class="offers-actions">
                <a href="{{ route('home') }}" class="hv-button hv-button--primary">Khám phá khách sạn</a>
                <a href="/itineraries" class="hv-button">Lên lịch trình AI</a>
            </div>
            <p class="offers-note">Thông tin chương trình và điều kiện áp dụng sẽ được cập nhật tại đây.</p>
        </section>
        <section class="offers-explore" aria-labelledby="offers-explore-title">
            <h2 id="offers-explore-title">Tiếp tục chuẩn bị chuyến đi</h2>
            <div class="offers-explore-grid">
                <a href="{{ route('flights.index') }}" class="offers-explore-card">
                    <span class="offers-explore-icon">@include('partials.layout.service-icon', ['serviceIcon' => 'plane'])</span>
                    <div><h3>Chuyến bay</h3><p>Tìm chuyến bay và đặt vé cùng Angel.</p></div>
                    <span class="offers-service-status">Đặt vé</span>
                </a>
                <a href="{{ route('car-rentals.index') }}" class="offers-explore-card">
                    <span class="offers-explore-icon">@include('partials.layout.service-icon', ['serviceIcon' => 'car'])</span>
                    <div><h3>Thuê xe</h3><p>Chọn điểm nhận xe và thời gian.</p></div>
                    <span class="offers-service-status">Sắp ra mắt</span>
                </a>
            </div>
        </section>
    </div>
</div>
@endsection
