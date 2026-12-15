<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $orderId ? 'Thanh toán thuê xe #'.$orderId : 'Đặt xe' }} — Angel</title>
    @include('partials.language-head')
    <link rel="stylesheet" href="{{ asset('fonts/admin/be-vietnam-pro.css') }}">
    <link rel="stylesheet" href="{{ asset('css/angel-checkout.css') }}?v={{ filemtime(public_path('css/angel-checkout.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/angel-sheet.css') }}?v={{ filemtime(public_path('css/angel-sheet.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/car-checkout.css') }}?v={{ filemtime(public_path('css/car-checkout.css')) }}">
</head>
<body class="ck" data-step="info" data-state="loading">
<div class="ck-bg" aria-hidden="true"></div>
<header class="ck-top">
    <div class="ck-top-in">
        <a class="ck-logo" href="/" aria-label="Angel — Trang chủ">@include('partials.brand-logo')</a>
        <ol class="ck-steps" aria-label="Các bước thuê xe">
            <li data-s="info"><span>1</span> Thông tin</li><li class="ck-sep" aria-hidden="true"></li><li data-s="pay"><span>2</span> Thanh toán</li>
        </ol>
        <a class="ck-exit" id="ck-exit" href="/car-rentals">Thoát</a>
    </div>
</header>

<main class="ck-main" id="ck-main">
    <div id="ck-alert" class="ck-alert" role="status" aria-live="polite" hidden></div>

    <section id="ck-ended" class="ck-card ck-ended" hidden>
        <h1 id="ck-ended-title">Đơn thuê xe đã kết thúc</h1>
        <p id="ck-ended-text"></p>
        <div class="ck-actions"><a class="ck-btn ck-btn--primary" href="/car-rentals">Đặt xe lại</a><a class="ck-btn" href="/my-orders">Đơn của tôi</a></div>
    </section>

    <section id="ck-success" class="ck-card ck-success" aria-live="polite" hidden>
        <div class="ck-success-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></div>
        <h1>Thanh toán thành công</h1>
        <p id="ps-lead"></p>
        <dl class="ck-facts">
            <div><dt>Số tiền</dt><dd id="ps-amount"></dd></div><div><dt>Xe</dt><dd id="ps-car"></dd></div>
            <div><dt>Thời gian thuê</dt><dd id="ps-period"></dd></div><div><dt>Mã đơn</dt><dd id="ps-code"></dd></div>
        </dl>
        <p class="ck-mail" id="ps-note">Angel sẽ liên hệ qua số điện thoại của bạn để hẹn giờ giao/nhận xe. Hãy mang theo giấy phép lái xe và CCCD/hộ chiếu khi nhận xe.</p>
        <div class="ck-actions">
            <button type="button" class="ck-btn ck-btn--primary" id="ps-invoice">Tải biên lai</button>
            <a class="ck-btn" href="/my-orders">Đơn của tôi</a>
            <a class="ck-btn" href="/payments">Tất cả thanh toán</a>
        </div>
    </section>

    <section id="ck-paid-extra" class="ck-paid-extra" hidden></section>

    <div class="ck-grid" id="ck-grid" hidden>
        <div class="ck-col">
            {{-- ===== Bước 1: Thông tin ===== --}}
            <div id="ck-step-info" class="ck-pane">
                <form id="ck-form" class="ck-card" novalidate autocomplete="on">
                    <h2>Thông tin người thuê</h2>
                    <p class="ck-sub">Dùng để liên hệ giao/nhận xe và gửi xác nhận thuê xe.</p>
                    <div class="ck-field"><label for="f-name">Họ và tên</label><input id="f-name" name="contact_name" maxlength="120" autocomplete="name" required><small class="ck-err" data-err="contact_name"></small></div>
                    <div class="ck-field"><label for="f-phone">Số điện thoại</label><input id="f-phone" name="contact_phone" type="tel" maxlength="24" autocomplete="tel" inputmode="tel" required><small class="ck-err" data-err="contact_phone"></small></div>
                    <div class="ck-field"><label for="f-email">Email <span class="ck-opt">(không bắt buộc)</span></label><input id="f-email" name="contact_email" type="email" maxlength="100" autocomplete="email" inputmode="email"><small class="ck-err" data-err="contact_email"></small></div>
                    <h2 class="ck-h2b">Nhận và trả xe</h2>
                    <p class="ck-sub">Gõ để xem gợi ý địa điểm. Để trống ô trả xe nếu trả tại nơi nhận.</p>
                    <div class="ck-field ck-sug"><label for="f-pickup">Địa điểm nhận xe</label><input id="f-pickup" name="pickup_location" maxlength="160" autocomplete="off" data-suggest required><small class="ck-err" data-err="pickup_location"></small></div>
                    <div class="ck-field ck-sug"><label for="f-dropoff">Địa điểm trả xe <span class="ck-opt">(không bắt buộc)</span></label><input id="f-dropoff" name="dropoff_location" maxlength="160" autocomplete="off" data-suggest><small class="ck-err" data-err="dropoff_location"></small></div>
                    <div class="ck-field"><label for="f-note">Ghi chú <span class="ck-opt">(không bắt buộc)</span></label><textarea id="f-note" name="note" rows="3" maxlength="300" placeholder="Ví dụ: cần ghế trẻ em, giao xe trước 7:00"></textarea><small class="ck-err" data-err="note"></small></div>
                </form>
                <section class="ck-card ck-policy">
                    <h2>Điều kiện thuê xe</h2>
                    <ul id="pol-list">
                        <li>Giá tính theo ngày (mỗi 24 giờ). Xe được giữ cho bạn 15 phút kể từ khi sang bước thanh toán.</li>
                        <li>Tự lái: mang theo giấy phép lái xe và CCCD/hộ chiếu khi nhận xe. Tiền cọc (nếu có) thanh toán trực tiếp khi nhận xe.</li>
                        <li>Thanh toán bằng QR chuyển khoản: hệ thống tự xác nhận ngay khi tiền về.</li>
                    </ul>
                </section>
            </div>

            {{-- ===== Bước 2: Thanh toán ===== --}}
            <div id="ck-step-pay" class="ck-pane" hidden>
                <p class="ck-backrow"><button type="button" id="ck-cancel" class="ck-link">Hủy đơn thuê xe này</button></p>
                <div class="ck-hold" data-hold><span class="ck-hold-ico" aria-hidden="true">⏱</span><span>Chúng tôi giữ xe cho bạn! Hoàn tất thanh toán trong <b data-countdown>--:--</b></span></div>
                <section class="ck-card ck-qr">
                    <h2>Quét mã QR để thanh toán</h2>
                    <div class="ck-qr-body">
                        <div class="ck-qr-left">
                            <div class="ck-qrbox"><div id="ck-qr" class="ck-qrimg" role="img" aria-label="Mã QR thanh toán"><span class="ck-qr-ph"><span class="ck-spin" aria-hidden="true"></span>Đang tạo mã QR…</span></div></div>
                            <p class="ck-vietqr"><span class="ck-vietqr-mark">Viet<b>QR</b></span> Quét bằng app ngân hàng bất kỳ</p>
                            <p id="ck-live" class="ck-live" hidden><span class="ck-dot" aria-hidden="true"></span>Đang chờ thanh toán. Trang tự cập nhật khi tiền về.</p>
                        </div>
                        <div class="ck-qr-right">
                            <div class="ck-total"><span>Tổng số tiền phải trả</span><strong id="ck-total"></strong></div>
                            <dl id="ck-bank" class="ck-bank" hidden>
                                <div><dt>Ngân hàng</dt><dd class="ck-bankname"><span id="pi-bank-mark" class="ck-bankmark" aria-hidden="true"></span><span id="pi-bank"></span></dd></div>
                                <div><dt>Số tài khoản</dt><dd><span id="pi-account"></span><button type="button" class="ck-copy" data-copy="pi-account">Sao chép</button></dd></div>
                                <div><dt>Chủ tài khoản</dt><dd id="pi-name"></dd></div>
                                <div><dt>Số tiền</dt><dd><span id="pi-amount"></span><button type="button" class="ck-copy" data-copy="pi-amount">Sao chép</button></dd></div>
                                <div><dt>Nội dung</dt><dd><span id="pi-content"></span><button type="button" class="ck-copy" data-copy="pi-content">Sao chép</button></dd></div>
                            </dl>
                        </div>
                    </div>
                    <p id="ck-pay-error" class="ck-note ck-note--err" role="alert" hidden></p>
                    <p id="ck-manual" class="ck-note" hidden></p>
                    <button type="button" id="ck-newqr" class="ck-btn" hidden>Tạo mã QR mới</button>
                </section>
                <section class="ck-card ck-how">
                    <h2>Cách thanh toán bằng QR</h2>
                    <ol>
                        <li>Mở ứng dụng ngân hàng hoặc ví điện tử có hỗ trợ quét mã QR.</li>
                        <li>Quét mã QR ở trên. Số tiền và nội dung đã được điền sẵn, không cần sửa.</li>
                        <li>Kiểm tra thông tin rồi xác nhận chuyển tiền.</li>
                        <li>Giữ nguyên trang này. Khi ngân hàng báo thành công, đơn được xác nhận tự động.</li>
                    </ol>
                </section>
                <section class="ck-card ck-paid">
                    <div><h2>Đã thanh toán xong?</h2><p class="ck-sub">Nếu bạn đã chuyển tiền, bấm nút bên cạnh để kiểm tra ngay.</p></div>
                    <button type="button" id="ck-paid" class="ck-btn ck-btn--primary">Vâng, tôi đã trả tiền</button>
                </section>
            </div>
        </div>

        <aside class="ck-side" aria-label="Tóm tắt thuê xe">
            <section class="ck-card ck-sum">
                <h2>Tóm tắt thuê xe</h2>
                <p class="ck-code" id="sum-code" hidden></p>
                <div class="ck-carhead"><div class="ck-carpic" id="sum-pic"></div><div><strong id="sum-car"></strong><small id="sum-meta"></small></div></div>
                <div class="ck-dates">
                    <div><small>Nhận xe</small><b id="sum-in"></b><em id="sum-in-t"></em></div>
                    <div class="ck-nights" id="sum-days"></div>
                    <div><small>Trả xe</small><b id="sum-out"></b><em id="sum-out-t"></em></div>
                </div>
                <dl class="ck-lines">
                    <div><dt>Nhận tại</dt><dd id="sum-pick"></dd></div>
                    <div><dt>Trả tại</dt><dd id="sum-drop"></dd></div>
                    <div><dt>Hình thức</dt><dd id="sum-type"></dd></div>
                    <div id="sum-contact-row" hidden><dt>Liên hệ</dt><dd id="sum-contact"></dd></div>
                </dl>
                <dl class="ck-price">
                    <div><dt id="sum-rent-label">Thuê xe</dt><dd id="sum-rent"></dd></div>
                    <div id="sum-driver-row" hidden><dt>Tài xế</dt><dd id="sum-driver"></dd></div>
                    <div id="sum-surcharge-row" hidden><dt id="sum-surcharge-label">Phụ thu</dt><dd id="sum-surcharge"></dd></div>
                    <div id="sum-extras" hidden></div>
                    <div class="ck-price-total"><dt>Tổng cộng</dt><dd id="sum-total"></dd></div>
                </dl>
                <p class="ck-assure" id="sum-deposit" hidden></p>
                <div class="ck-submitbar" id="ck-submitbar">
                    <p id="ck-form-error" class="ck-err ck-err--block" role="alert" hidden></p>
                    <button type="button" id="ck-continue" class="ck-btn ck-btn--primary ck-btn--lg">Tiếp tục</button>
                </div>
            </section>
        </aside>
    </div>
</main>


<template id="ck-docs-tpl">
    <section class="ck-card ck-docs" id="ck-docs">
        <h2>Giấy tờ người thuê</h2>
        <p class="ck-sub">Tải trước ảnh giấy phép lái xe và CCCD/hộ chiếu để Angel kiểm tra, nhận xe nhanh hơn. Chỉ bạn và quản trị viên xem được.</p>
        <ul class="ck-doclist" id="ck-doclist"></ul>
        <div class="ck-upload">
            <select id="ck-doc-kind" aria-label="Loại giấy tờ"><option value="license">Giấy phép lái xe</option><option value="id">CCCD / Hộ chiếu</option></select>
            <input type="file" id="ck-doc-file" accept="image/jpeg,image/png,image/webp,application/pdf" aria-label="Chọn tệp giấy tờ">
            <button type="button" class="ck-btn ck-btn--primary" id="ck-doc-upload">Tải lên</button>
        </div>
        <p id="ck-doc-msg" class="ck-note" role="status" hidden></p>
    </section>
</template>
<template id="ck-review-tpl">
    <section class="ck-card ck-review" id="ck-review">
        <h2>Bạn thấy chuyến thuê xe này thế nào?</h2>
        <div id="ck-review-form">
            <div class="ck-stars-pick" role="radiogroup" aria-label="Số sao"><button type="button" data-r="1" aria-label="1 sao">★</button><button type="button" data-r="2" aria-label="2 sao">★</button><button type="button" data-r="3" aria-label="3 sao">★</button><button type="button" data-r="4" aria-label="4 sao">★</button><button type="button" data-r="5" aria-label="5 sao">★</button></div>
            <textarea id="ck-review-text" maxlength="500" placeholder="Chia sẻ trải nghiệm của bạn (không bắt buộc)"></textarea>
            <p id="ck-review-msg" class="ck-note ck-note--err" role="alert" hidden></p>
            <button type="button" class="ck-btn ck-btn--primary" id="ck-review-send" style="margin-top:10px">Gửi đánh giá</button>
        </div>
        <p id="ck-review-done" class="ck-sub" hidden></p>
    </section>
</template>
<script type="application/json" id="ck-config">@json(['orderId' => $orderId, 'next' => request()->fullUrl()])</script>
<script src="{{ asset('vendor/qrcode-generator/qrcode.js') }}"></script>
<script src="{{ asset('js/angel-sheet.js') }}?v={{ filemtime(public_path('js/angel-sheet.js')) }}"></script>
<script src="{{ asset('js/car-checkout.js') }}?v={{ filemtime(public_path('js/car-checkout.js')) }}"></script>
</body>
</html>
