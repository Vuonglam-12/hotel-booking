@extends('layout')

@php
    $isFlight = $service === 'flights';
    $serviceName = $isFlight ? 'Chuyến bay' : 'Thuê xe';
    $transportIcon = $isFlight ? 'plane' : 'car';
@endphp

@section('title', $serviceName)
@section('description', $isFlight ? 'Tra lịch bay từ nguồn hãng, tìm một chiều hoặc khứ hồi và trải nghiệm đặt vé Demo cùng Angel.' : 'Chuẩn bị chuyến đi tự do cùng Angel. Dịch vụ thuê xe sắp ra mắt.')
@section('header-search', 'hidden')
@section('body-class', 'transport-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-transport.css') }}?v={{ filemtime(public_path('css/customer-transport.css')) }}">
    @if($isFlight)
        <link rel="stylesheet" href="{{ asset('css/flight-airline-brand.css') }}?v={{ filemtime(public_path('css/flight-airline-brand.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/flights.css') }}?v={{ filemtime(public_path('css/flights.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/flight-airport-picker.css') }}?v={{ filemtime(public_path('css/flight-airport-picker.css')) }}">
    @endif
@endpush

@section('content')
<div class="transport-page hv-ui {{ $isFlight ? 'transport-flights' : 'transport-cars' }}" data-transport="{{ $service }}">
    <div class="hv-shell-container">
        <section class="transport-hero" aria-labelledby="transport-title">
            <div class="transport-hero-copy">
                <div class="transport-eyebrow"><span class="transport-service-name">Angel / {{ $serviceName }}</span><span class="transport-badge">{{ $isFlight ? 'Lịch từ hãng · Đặt vé Demo' : 'Đặt xe trực tuyến' }}</span></div>
                <h1 id="transport-title">{{ $isFlight ? 'Đi xa hơn.' : 'Tự do trên' }}<br><span>{{ $isFlight ? 'Thêm những điều mới.' : 'mọi hành trình.' }}</span></h1>
                <p>{{ $isFlight ? 'Một chuyến bay mở ra một hành trình mới. Bắt đầu từ nơi bạn muốn đến, để Angel cùng bạn chuẩn bị phần còn lại.' : 'Từ những con phố quen đến cung đường mới. Chuẩn bị một chiếc xe phù hợp với cách bạn muốn khám phá.' }}</p>
                <a href="#transport-planner" class="transport-text-link">{{ $isFlight ? 'Chuẩn bị hành trình bay' : 'Chuẩn bị chuyến đi' }}</a>
            </div>
            <div class="transport-journey-art" aria-hidden="true">
                <div class="transport-orbit transport-orbit-one"></div><div class="transport-orbit transport-orbit-two"></div>
                <div class="transport-art-icon">@include('partials.layout.service-icon', ['serviceIcon' => $transportIcon])</div>
                <div class="transport-journey-ticket">
                    <span>CHUYẾN ĐI CỦA BẠN</span>
                    <strong>{{ $isFlight ? 'Điểm đến mới đang chờ' : 'Đi theo cách của riêng bạn' }}</strong>
                    <div class="transport-ticket-route"><span>{{ $isFlight ? 'Khởi hành' : 'Nhận xe' }}</span><i></i>@include('partials.layout.service-icon', ['serviceIcon' => $transportIcon])<i></i><span>{{ $isFlight ? 'Khám phá' : 'Lên đường' }}</span></div>
                    <small>Cùng Angel, chuẩn bị từng chặng đi.</small>
                </div>
            </div>
        </section>

        <div class="transport-workspace" id="transport-planner">
            <section class="transport-planner" aria-labelledby="transport-form-title">
                <div class="transport-section-heading"><span class="transport-heading-icon">@include('partials.layout.service-icon', ['serviceIcon' => $transportIcon])</span><div><h2 id="transport-form-title">{{ $isFlight ? 'Bạn muốn bay đến đâu?' : 'Chuyến đi của bạn bắt đầu ở đâu?' }}</h2><p>{{ $isFlight ? 'Chọn sân bay, ngày đi và số khách để tìm lịch bay.' : 'Chọn thông tin để xem trước hành trình.' }}</p></div></div>
                <p class="transport-availability" id="transport-availability">{{ $isFlight ? 'Lịch bay có nguồn và thời điểm kiểm tra theo ngày. Giá/chỗ và thanh toán trong website là Demo, không phát hành vé thật. Chưa có lịch đã tra sẽ được báo rõ.' : 'Dịch vụ thuê xe đang được chuẩn bị. Hiện chưa hỗ trợ tìm xe, báo giá hoặc đặt xe.' }}</p>
                <noscript><p class="transport-availability">Bật JavaScript để chọn thông tin và xem trước hành trình.</p></noscript>
                <form data-transport-form aria-describedby="transport-availability" novalidate hidden>
                    <fieldset class="transport-options">
                        <legend class="sr-only">{{ $isFlight ? 'Loại chuyến bay' : 'Hình thức thuê xe' }}</legend>
                        <label><input type="radio" name="journey_type" value="{{ $isFlight ? 'round-trip' : 'self-drive' }}" checked><span>{{ $isFlight ? 'Khứ hồi' : 'Tự lái' }}</span></label>
                        <label><input type="radio" name="journey_type" value="{{ $isFlight ? 'one-way' : 'with-driver' }}"><span>{{ $isFlight ? 'Một chiều' : 'Có tài xế' }}</span></label>
                    </fieldset>

                    @if($isFlight)
                        @include('transport.airport-picker')
                        @include('transport.date-picker')
                        <div class="transport-field-grid">
                            @include('transport.guest-picker')
                            <div class="transport-field"><label for="flight-cabin">Hạng ghế Demo</label><select id="flight-cabin" name="cabin">@foreach(\App\Services\Flights\FlightSearch::demoCabins() as $cabin)<option value="{{ $cabin }}">{{ $cabin }}</option>@endforeach</select></div>
                        </div>
                    @else
                        <div class="transport-field"><label for="car-location">Thành phố nhận xe</label><select id="car-location" name="location_id" required data-required="Chọn thành phố nhận xe." aria-describedby="car-location-error"><option value="">Đang tải…</option></select><span class="transport-field-error" id="car-location-error" hidden></span></div>
                        <div class="transport-field"><label for="car-pickup">Địa điểm nhận xe</label><input id="car-pickup" name="pickup" type="text" maxlength="160" autocomplete="off" placeholder="Sân bay, khách sạn hoặc địa chỉ (bỏ trống = trung tâm thành phố)" aria-describedby="car-pickup-error car-pickup-hint" data-place-suggest><span class="transport-field-hint" id="car-pickup-hint">Gõ để xem gợi ý địa điểm trong thành phố đã chọn.</span><span class="transport-field-error" id="car-pickup-error" hidden></span></div>
                        <label class="transport-checkbox"><input type="checkbox" name="same_location" checked><span>Trả xe tại địa điểm nhận</span></label>
                        <div class="transport-field" data-dropoff-field hidden><label for="car-dropoff">Địa điểm trả xe</label><input id="car-dropoff" name="dropoff" type="text" maxlength="160" placeholder="Sân bay, khách sạn hoặc địa chỉ trả xe" autocomplete="off" data-place-suggest required disabled data-required="Nhập địa điểm muốn trả xe." aria-describedby="car-dropoff-error"><span class="transport-field-error" id="car-dropoff-error" hidden></span></div>
                        @include('transport.date-picker')
                        <div class="transport-field"><label for="car-seats">Số chỗ mong muốn</label><select id="car-seats" name="seats"><option value="">Tất cả</option><option value="4">Từ 4–5 chỗ</option><option value="7">Từ 7 chỗ</option><option value="16">16 chỗ</option></select><span class="transport-field-hint">Hiện các xe có từ số chỗ bạn chọn.</span></div>
                    @endif
                    <div class="transport-form-actions"><p>{{ $isFlight ? 'Giá và chỗ hiển thị là Demo.' : 'Giá tính theo ngày (mỗi 24 giờ).' }}<br>{{ $isFlight ? 'Chỉ giữ chỗ khi bạn xác nhận thông tin khách.' : 'Xe được giữ cho bạn 15 phút sau khi đặt.' }}</p><button type="submit" class="transport-primary">{{ $isFlight ? 'Tìm chuyến bay' : 'Tìm xe' }}</button></div>
                </form>
            </section>

            <aside class="transport-sidebar" aria-label="Thông tin hành trình">
                <section class="transport-summary" data-summary tabindex="-1" aria-labelledby="transport-summary-title">
                    <span class="transport-summary-icon">@include('partials.layout.service-icon', ['serviceIcon' => 'route'])</span>
                    <h2 id="transport-summary-title">Hành trình của bạn</h2>
                    <p data-summary-placeholder>Điền thông tin bên cạnh để xem lại {{ $isFlight ? 'chặng bay' : 'chuyến đi' }} bạn đang chuẩn bị.</p>
                    <div data-summary-result hidden><p class="transport-summary-caption">Thông tin dự kiến</p><dl data-summary-details></dl><p class="transport-summary-note">{{ $isFlight ? 'Chưa phải vé máy bay hoặc xác nhận đặt chỗ. Angel chưa cung cấp giá và tình trạng chuyến bay.' : 'Chưa phải xác nhận đặt xe. Angel chưa cung cấp giá và tình trạng xe.' }}</p></div>
                    <p class="sr-only" role="status" data-summary-status></p>
                </section>
                <div class="transport-side-note"><h3>Chuẩn bị theo cách của bạn</h3><p>{{ $isFlight ? 'Ngày đi, điểm đến và hạng ghế đều có thể thay đổi trước khi bạn đặt vé.' : 'Chọn thời gian, điểm nhận xe và số chỗ phù hợp với nhóm của bạn.' }}</p></div>
            </aside>
        </div>

        @unless($isFlight) @include('transport.car-results') @endunless
        @if($isFlight) @include('flights.results') @endif

        @if($isFlight) @include('flights.popular') @endif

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
    @if($isFlight)
        <script src="{{ asset('js/flight-airport-picker.js') }}?v={{ filemtime(public_path('js/flight-airport-picker.js')) }}" defer></script>
    @endif
    <script src="{{ asset('js/customer-transport.js') }}?v={{ filemtime(public_path('js/customer-transport.js')) }}" defer></script>
    @unless($isFlight)
        <script src="{{ asset('js/customer-cars.js') }}?v={{ filemtime(public_path('js/customer-cars.js')) }}" defer></script>
    @endunless
    @if($isFlight)
        <script src="{{ asset('js/flight-airline-brand.js') }}?v={{ filemtime(public_path('js/flight-airline-brand.js')) }}" defer></script>
        <script src="{{ asset('js/customer-flights.js') }}?v={{ filemtime(public_path('js/customer-flights.js')) }}" defer></script>
    @endif
@endpush
