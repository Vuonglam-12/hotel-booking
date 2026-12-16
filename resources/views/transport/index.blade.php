@extends('layout')

@php
    $serviceName = 'Thuê xe';
    $transportIcon = 'car';
@endphp

@section('title', $serviceName)
@section('description', 'Thuê xe tự lái hoặc có tài xế cùng Angel: xem xe còn trống, báo giá theo ngày và thanh toán bằng QR.')
@section('header-search', 'hidden')
@section('body-class', 'transport-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-transport.css') }}?v={{ filemtime(public_path('css/customer-transport.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/car-search.css') }}?v={{ filemtime(public_path('css/car-search.css')) }}">
@endpush

@section('content')
<div class="transport-page hv-ui transport-cars" data-transport="cars">
    <div class="hv-shell-container">
        <section class="transport-hero" aria-labelledby="transport-title">
            <div class="transport-hero-copy">
                <div class="transport-eyebrow"><span class="transport-service-name">Angel / {{ $serviceName }}</span><span class="transport-badge">Đặt xe trực tuyến</span></div>
                <h1 id="transport-title">Tự do trên<br><span>mọi hành trình.</span></h1>
                <p>Từ những con phố quen đến cung đường mới. Chuẩn bị một chiếc xe phù hợp với cách bạn muốn khám phá.</p>
                <a href="#transport-planner" class="transport-text-link">Chuẩn bị chuyến đi</a>
            </div>
            <div class="transport-journey-art" aria-hidden="true">
                <div class="transport-orbit transport-orbit-one"></div><div class="transport-orbit transport-orbit-two"></div>
                <div class="transport-art-icon">@include('partials.layout.service-icon', ['serviceIcon' => $transportIcon])</div>
                <div class="transport-journey-ticket">
                    <span>CHUYẾN ĐI CỦA BẠN</span>
                    <strong>Đi theo cách của riêng bạn</strong>
                    <div class="transport-ticket-route"><span>Nhận xe</span><i></i>@include('partials.layout.service-icon', ['serviceIcon' => $transportIcon])<i></i><span>Lên đường</span></div>
                    <small>Cùng Angel, chuẩn bị từng chặng đi.</small>
                </div>
            </div>
        </section>

        <div class="transport-workspace cf-workspace" id="transport-planner">
            <section class="transport-planner cf-card" aria-labelledby="transport-form-title">
                <form data-transport-form aria-describedby="transport-availability" novalidate hidden>
                    <div class="cf-top">
                        <div><h2 id="transport-form-title">Chuyến đi của bạn bắt đầu ở đâu?</h2>
                            <p class="transport-availability" id="transport-availability">Chọn thành phố, thời gian và hình thức thuê để xem xe còn trống và báo giá theo ngày.</p></div>
                        <fieldset class="transport-options cf-seg">
                            <legend class="sr-only">Hình thức thuê xe</legend>
                            <label><input type="radio" name="journey_type" value="self-drive" checked><span>Tự lái</span></label>
                            <label><input type="radio" name="journey_type" value="with-driver"><span>Có tài xế</span></label>
                        </fieldset>
                    </div>
                    <noscript><p class="transport-availability">Bật JavaScript để chọn thông tin và tìm xe.</p></noscript>
                    <div class="cf-body">
                        <div class="cf-row">


                        <div class="transport-field"><label for="car-location">Thành phố nhận xe</label><select id="car-location" name="location_id" required data-required="Chọn thành phố nhận xe." aria-describedby="car-location-error"><option value="">Đang tải…</option></select><span class="transport-field-error" id="car-location-error" hidden></span></div>

                        <div class="transport-field"><label for="car-pickup">Địa điểm nhận xe</label><input id="car-pickup" name="pickup" type="text" maxlength="160" autocomplete="off" placeholder="Sân bay, khách sạn hoặc địa chỉ (bỏ trống = trung tâm thành phố)" aria-describedby="car-pickup-error car-pickup-hint" data-place-suggest><span class="transport-field-hint" id="car-pickup-hint">Gõ để xem gợi ý địa điểm trong thành phố đã chọn.</span><span class="transport-field-error" id="car-pickup-error" hidden></span></div>
                        </div>
                        <label class="transport-checkbox cf-same"><input type="checkbox" name="same_location" checked><span>Trả xe tại địa điểm nhận</span></label>

                        <div class="transport-field" data-dropoff-field hidden><label for="car-dropoff">Địa điểm trả xe</label><input id="car-dropoff" name="dropoff" type="text" maxlength="160" placeholder="Sân bay, khách sạn hoặc địa chỉ trả xe" autocomplete="off" data-place-suggest required disabled data-required="Nhập địa điểm muốn trả xe." aria-describedby="car-dropoff-error"><span class="transport-field-error" id="car-dropoff-error" hidden></span></div>
                        <div class="cf-dates">
                            @include('transport.date-picker')
                            <span class="cf-days" id="car-days-badge" aria-live="polite" hidden></span>
                        </div>
                        <fieldset class="cf-seats">
                            <legend>Số chỗ mong muốn</legend>
                            <label><input type="radio" name="seats" value="" checked><span>Tất cả</span></label>
                            <label><input type="radio" name="seats" value="4"><span>4–5 chỗ</span></label>
                            <label><input type="radio" name="seats" value="7"><span>7 chỗ</span></label>
                            <label><input type="radio" name="seats" value="16"><span>16 chỗ</span></label>
                        </fieldset>
                    </div>
                    <div class="cf-foot">
                        <p>Giá tính theo ngày (mỗi 24 giờ) · Xe được giữ 15 phút sau khi đặt · Thanh toán bằng QR</p>
                        <button type="submit" class="transport-primary cf-submit">Tìm xe trống</button>
                    </div>
                    <p class="sr-only" role="status" data-summary-status></p>
                </form>
            </section>

            <ul class="cf-perks" aria-label="Vì sao thuê xe cùng Angel">
                <li><b>Giá rõ ràng</b><span>Báo giá theo ngày, phụ thu cuối tuần/lễ hiển thị trước khi đặt.</span></li>
                <li><b>Giữ xe ngay</b><span>Xe được giữ 15 phút để bạn thanh toán bằng QR, không phải chờ duyệt.</span></li>
                <li><b>Tùy chọn linh hoạt</b><span>Thêm ghế trẻ em, bảo hiểm, giao xe tận nơi chỉ vài cú chạm.</span></li>
                <li><b>Hỗ trợ trước giờ nhận</b><span>Thư nhắc lịch và biên lai PDF gửi thẳng vào email của bạn.</span></li>
            </ul>
        </div>

        @include('transport.car-results')

        <section class="transport-discover" aria-labelledby="transport-discover-title">
            <div class="transport-discover-heading"><h2 id="transport-discover-title">Còn nhiều điều cho chuyến đi</h2><p>Trong lúc chờ, khám phá những gì Angel đã sẵn sàng.</p></div>
            <div class="transport-discover-grid">
                <a href="{{ route('home') }}" class="transport-discover-card"><span class="transport-discover-icon">@include('partials.layout.service-icon', ['serviceIcon' => 'hotel'])</span><div><h3>Tìm nơi dừng chân</h3><p>Khách sạn phù hợp cho hành trình.</p><span>Khám phá khách sạn</span></div></a>
                <a href="/itineraries" class="transport-discover-card"><span class="transport-discover-icon">@include('partials.layout.service-icon', ['serviceIcon' => 'route'])</span><div><h3>Một lịch trình riêng</h3><p>Cùng AI lên kế hoạch từng ngày.</p><span>Lên lịch trình</span></div></a>
                <a href="{{ route('experiences.index') }}" class="transport-discover-card"><span class="transport-discover-icon">@include('partials.layout.service-icon', ['serviceIcon' => 'compass'])</span><div><h3>Thêm trải nghiệm mới</h3><p>Tìm nơi muốn ghé, món muốn thử.</p><span>Khám phá trải nghiệm</span></div></a>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/customer-date-picker.js') }}?v={{ filemtime(public_path('js/customer-date-picker.js')) }}" defer></script>
    <script src="{{ asset('js/customer-transport.js') }}?v={{ filemtime(public_path('js/customer-transport.js')) }}" defer></script>
    <script src="{{ asset('js/customer-cars.js') }}?v={{ filemtime(public_path('js/customer-cars.js')) }}" defer></script>
@endpush
