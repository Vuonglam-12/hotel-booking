@extends('user.layouts.user')
@section('title', 'Thanh toán vé máy bay')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/flight-airline-brand.css') }}?v={{ filemtime(public_path('css/flight-airline-brand.css')) }}">
<link rel="stylesheet" href="{{ asset('css/flights.css') }}?v={{ filemtime(public_path('css/flights.css')) }}">
@endsection
@section('content')
@php($bank = \App\Support\SiteSettings::all())
<div class="flight-orders" data-flight-orders data-booking-id="{{ $flightBookingId }}">
    <div class="fl-page-head">
        <h1>Thanh toán vé máy bay</h1>
        <a href="{{ route('flights.orders') }}" class="fl-btn">Vé của tôi</a>
    </div>
    <p id="flight-orders-state" class="fl-state" role="status"></p>
    <div class="fl-pay-grid">
        <div id="flight-orders-list"></div>
        <aside class="fl-transfer" data-flight-transfer hidden aria-label="Thông tin chuyển khoản">
            <h2>Quét mã để chuyển khoản</h2>
            <img src="{{ asset($bank['bank_qr']) }}" width="200" height="200" alt="QR chuyển khoản {{ $bank['bank_name'] }}">
            <dl>
                <div><dt>Ngân hàng</dt><dd data-no-translate>{{ $bank['bank_name'] }}</dd></div>
                <div><dt>Chủ tài khoản</dt><dd data-no-translate>{{ $bank['bank_account_name'] }}</dd></div>
                <div><dt>Số tài khoản</dt><dd><span data-no-translate>{{ $bank['bank_account_number'] }}</span><button type="button" class="fl-copy" data-flight-copy="{{ $bank['bank_account_number'] }}">Sao chép</button></dd></div>
                <div><dt>Số tiền</dt><dd data-transfer-amount></dd></div>
                <div><dt>Nội dung</dt><dd><span data-transfer-code data-no-translate></span><button type="button" class="fl-copy" data-flight-copy="">Sao chép</button></dd></div>
            </dl>
            <p class="fl-countdown">Giữ chỗ còn <strong data-transfer-timer>—</strong></p>
            <p class="fl-muted">Angel xác nhận sau khi nhận được tiền. Trang này tự cập nhật.</p>
        </aside>
    </div>
    <div id="flight-orders-pages" class="fl-actions"></div>
</div>
@endsection
@section('scripts')
<script src="{{ asset('js/flight-airline-brand.js') }}?v={{ filemtime(public_path('js/flight-airline-brand.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/angel-sheet.css') }}?v={{ filemtime(public_path('css/angel-sheet.css')) }}">
<script src="{{ asset('js/angel-sheet.js') }}?v={{ filemtime(public_path('js/angel-sheet.js')) }}" defer></script>
<script src="{{ asset('js/flight-orders.js') }}?v={{ filemtime(public_path('js/flight-orders.js')) }}" defer></script>
@endsection
