@extends('layout')
@section('title', 'Chi tiết xe thuê')
@section('header-search', 'hidden')
@section('body-class', 'transport-body')
@push('styles')<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<link rel="stylesheet" href="{{ asset('css/car-detail.css') }}?v={{ filemtime(public_path('css/car-detail.css')) }}">@endpush
@section('content')
<div class="cd hv-ui" id="cd" data-state="loading">
    <p class="cd-crumb"><a href="/car-rentals">Thuê xe</a> <span aria-hidden="true">/</span> <span id="cd-type">Tự lái</span></p>
    <div class="cd-bar">
        <div><h1 id="cd-title">Chi tiết xe thuê</h1><p id="cd-sub" role="status"></p></div>
        <a class="cd-change" href="/car-rentals" id="cd-change">Thay đổi tìm kiếm</a>
    </div>
    <p class="cd-error" id="cd-error" role="alert" hidden></p>
    <div class="cd-grid" id="cd-grid" hidden>
        <div class="cd-main">
            <section class="cd-card cd-hero">
                <div class="cd-pic" id="cd-pic"></div>
                <div class="cd-hero-info">
                    <h2 id="cd-name"></h2>
                    <p class="cd-cat" id="cd-cat"></p>
                    <ul class="cd-specs" id="cd-specs"></ul>
                    <p class="cd-feat" id="cd-feat"></p>
                </div>
            </section>

            <section class="cd-card">
                <h2>Thời gian và địa điểm</h2>
                <div class="cd-period">
                    <div><small>Nhận xe</small><b id="cd-in"></b><em id="cd-in-t"></em></div>
                    <span class="cd-days" id="cd-days"></span>
                    <div><small>Trả xe</small><b id="cd-out"></b><em id="cd-out-t"></em></div>
                </div>
                <div class="cd-places">
                    <div><small>Địa điểm nhận xe</small><b id="cd-pick"></b><a id="cd-pick-map" target="_blank" rel="noopener">Xem trên bản đồ</a></div>
                    <div><small>Địa điểm trả xe</small><b id="cd-drop"></b><a id="cd-drop-map" target="_blank" rel="noopener">Xem trên bản đồ</a></div>
                </div>
                <p class="cd-hint">Bạn có thể sửa địa điểm nhận/trả ở bước điền thông tin tiếp theo.</p>
            </section>

            <section class="cd-card" id="cd-extras-card" hidden>
                <h2>Tùy chọn thêm</h2>
                <p class="cd-hint" style="margin-top:0">Chọn thêm dịch vụ cho chuyến đi, giá được cộng vào tổng tiền.</p>
                <div class="cd-extras" id="cd-extras"></div>
            </section>

            <section class="cd-card" id="cd-map-card">
                <h2>Bản đồ điểm nhận / trả xe</h2>
                <div class="cd-map" id="cd-map" role="img" aria-label="Bản đồ điểm nhận và trả xe"></div>
                <p class="cd-hint" id="cd-map-note"></p>
            </section>

            <section class="cd-card cd-info">
                <h2>Thông tin quan trọng</h2>
                <h3>Trước khi đặt</h3>
                <ul>
                    <li>Giá tính theo ngày (mỗi 24 giờ). Thuê quá giờ trả xe sẽ tính thêm theo ngày.</li>
                    <li>Sau khi bấm "Tiếp tục" ở bước thông tin, xe được giữ cho bạn <b>15 phút</b>; hết thời gian mà chưa thanh toán, đơn tự hủy.</li>
                    <li>Hình thức tự lái: người thuê chịu trách nhiệm điều khiển xe và phải đủ điều kiện lái xe hợp lệ.</li>
                </ul>
                <h3>Sau khi đặt</h3>
                <ul>
                    <li>Angel gửi email xác nhận kèm biên lai PDF và liên hệ qua số điện thoại bạn nhập để hẹn giờ giao/nhận xe.</li>
                    <li>Bạn có thể hủy đơn trên website trước giờ nhận xe. Nếu đã chuyển tiền, hãy liên hệ Angel để được đối soát và hoàn tiền.</li>
                </ul>
                <h3>Khi nhận xe</h3>
                <ul>
                    <li>Mang theo <b>giấy phép lái xe hợp lệ</b> (hạng phù hợp, hoặc bằng lái quốc tế kèm bản dịch) và <b>CCCD/hộ chiếu</b> bản gốc.</li>
                    <li id="cd-deposit-li">Tiền cọc thanh toán trực tiếp khi nhận xe và được hoàn lại khi trả xe nguyên trạng.</li>
                    <li>Cùng nhân viên kiểm tra tình trạng xe, mức nhiên liệu/pin và chụp ảnh trước khi nhận; trả xe với mức nhiên liệu/pin tương đương lúc nhận.</li>
                </ul>
            </section>

            <section class="cd-card" id="cd-reviews-card" hidden>
                <h2>Đánh giá từ khách đã thuê <span class="cd-rate" id="cd-rate"></span></h2>
                <div id="cd-reviews"></div>
            </section>
        </div>

        <aside class="cd-side" aria-label="Chi tiết giá">
            <section class="cd-card cd-price">
                <h2>Chi tiết giá</h2>
                <dl id="cd-lines">
                    <div><dt id="cd-rent-label">Thuê xe</dt><dd id="cd-rent"></dd></div>
                    <div id="cd-driver-row" hidden><dt>Tài xế</dt><dd id="cd-driver"></dd></div>
                    <div class="cd-total"><dt>Tổng cộng</dt><dd id="cd-total"></dd></div>
                </dl>
                <p class="cd-deposit" id="cd-deposit" hidden></p>
                <p class="cd-avail" id="cd-avail"></p>
                <a class="cd-go" id="cd-go" href="#">Tiếp tục</a>
                <p class="cd-note">Chưa bị trừ tiền ở bước này.</p>
            </section>
        </aside>
    </div>
</div>
@endsection
@push('scripts')<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script><script src="{{ asset('js/car-detail.js') }}?v={{ filemtime(public_path('js/car-detail.js')) }}" defer></script>@endpush
