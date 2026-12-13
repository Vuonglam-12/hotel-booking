@extends('user.layouts.user')
@section('title', 'Vé máy bay của tôi')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/flight-airline-brand.css') }}?v={{ filemtime(public_path('css/flight-airline-brand.css')) }}">
<link rel="stylesheet" href="{{ asset('css/flights.css') }}?v={{ filemtime(public_path('css/flights.css')) }}">
@endsection
@section('content')
<div class="flight-orders" data-flight-orders>
    <div class="fl-page-head">
        <h1>Vé máy bay của tôi</h1>
        <div class="fl-actions"><a class="fl-btn fl-btn--primary" href="{{ route('flights.index') }}">Tìm chuyến bay</a><a class="fl-btn" href="/bookings">Lịch sử đặt phòng</a></div>
    </div>
    <p id="flight-orders-state" class="fl-state" role="status"></p>
    <div id="flight-orders-list"></div>
    <div id="flight-orders-pages" class="fl-actions"></div>
</div>
@endsection
@section('scripts')
<script src="{{ asset('js/flight-airline-brand.js') }}?v={{ filemtime(public_path('js/flight-airline-brand.js')) }}" defer></script>
<script src="{{ asset('js/flight-orders.js') }}?v={{ filemtime(public_path('js/flight-orders.js')) }}" defer></script>
@endsection
