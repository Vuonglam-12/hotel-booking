@extends('user.layouts.user')
@section('title','Thanh toán đặt phòng — Angel')
@section('content')
@include('demo.payment-panel', ['bookingId'=>$bookingId, 'adminMode'=>false, 'payosEnabled'=>$payosEnabled ?? false])
@endsection
@section('scripts')
@if($payosEnabled ?? false)<script src="{{ asset('vendor/qrcode-generator/qrcode.js') }}"></script>@endif
@include('demo.payment-script', ['bookingId'=>$bookingId, 'adminMode'=>false])
@endsection
