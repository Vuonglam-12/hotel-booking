<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Thanh toán đặt phòng #{{ $bookingId }} — Angel</title>
    @include('partials.language-head')
    <link rel="stylesheet" href="{{ asset('fonts/admin/be-vietnam-pro.css') }}">
    <link rel="stylesheet" href="{{ asset('css/angel-checkout.css') }}?v={{ filemtime(public_path('css/angel-checkout.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/angel-sheet.css') }}?v={{ filemtime(public_path('css/angel-sheet.css')) }}">
</head>
<body class="ck" data-step="info" data-state="loading">
<div class="ck-bg" aria-hidden="true"></div>
<header class="ck-top">
    <div class="ck-top-in">
        <a class="ck-logo" href="/" aria-label="Angel — Trang chủ">@include('partials.brand-logo')</a>
        <ol class="ck-steps" aria-label="Các bước đặt phòng">
            <li data-s="info"><span>1</span> Thông tin</li><li class="ck-sep" aria-hidden="true"></li><li data-s="pay"><span>2</span> Thanh toán</li>
        </ol>
        <a class="ck-exit" id="ck-exit" href="/payments">Thoát</a>
    </div>
</header>

<main class="ck-main" id="ck-main">
    <div id="ck-alert" class="ck-alert" role="status" aria-live="polite" hidden></div>

    <section id="ck-ended" class="ck-card ck-ended" hidden>
        <h1 id="ck-ended-title">Đơn đặt phòng đã kết thúc</h1>
        <p id="ck-ended-text"></p>
        <div class="ck-actions"><a class="ck-btn ck-btn--primary" id="ck-rebook" href="/hotels">Đặt lại</a><a class="ck-btn" href="/payments">Tất cả thanh toán</a></div>
    </section>

    <section id="ck-returning" class="ck-returning" role="status" aria-live="polite" hidden>
        <span class="ck-spin ck-spin--lg" aria-hidden="true"></span>
        <div><strong id="ck-returning-title">Đang xác nhận thanh toán…</strong><p id="ck-returning-text">Hệ thống đang kiểm tra với ngân hàng. Bạn không cần làm gì thêm, đừng đóng trang.</p></div>
    </section>

    <section id="ck-success" class="ck-card ck-success" aria-live="polite" hidden>
        <div class="ck-success-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.2 4.2L19 7"/></svg></div>
        <h1>Thanh toán thành công</h1>
        <p id="ps-lead"></p>
        <dl class="ck-facts">
            <div><dt>Số tiền</dt><dd id="ps-amount"></dd></div><div><dt>Khách sạn</dt><dd id="ps-hotel"></dd></div>
            <div><dt>Lưu trú</dt><dd id="ps-stay"></dd></div><div><dt>Mã đơn</dt><dd id="ps-code"></dd></div>
        </dl>
        <p id="ps-mail" class="ck-mail" hidden></p>
        <p id="demo-delivery" class="ck-mail" hidden></p>
        <div class="ck-actions">
            <button type="button" class="ck-btn ck-btn--primary" id="ps-invoice">Tải hóa đơn</button>
            <a class="ck-btn" href="/bookings">Xem đặt phòng của tôi</a>
            <a class="ck-btn" href="/payments">Tất cả thanh toán</a>
        </div>
    </section>

    <div class="ck-grid" id="ck-grid" hidden>
        <div class="ck-col">
            {{-- ===== Bước 1: Thông tin ===== --}}
            <div id="ck-step-info" class="ck-pane">
                                <form id="ck-form" class="ck-card" novalidate autocomplete="on">
                    <h2>Thông tin liên hệ</h2>
                    <p class="ck-sub">Thông tin này dùng để gửi xác nhận đặt phòng và hóa đơn.</p>
                    <div class="ck-field"><label for="f-last">Họ</label><input id="f-last" name="last_name" maxlength="60" autocomplete="family-name" required><small class="ck-err" data-err="last_name"></small></div>
                    <div class="ck-field"><label for="f-given">Tên đệm</label><input id="f-given" name="given_name" maxlength="80" autocomplete="given-name" required><small class="ck-err" data-err="given_name"></small><small class="ck-hint">Nhập tên của người sẽ lưu trú, đúng như trên giấy tờ tùy thân.</small></div>
                    <div class="ck-field"><label for="f-email">Email</label><input id="f-email" name="email" type="email" maxlength="100" autocomplete="email" inputmode="email" required><small class="ck-err" data-err="email"></small><small class="ck-hint">Xác nhận đặt phòng và hóa đơn sẽ gửi tới email này.</small></div>
                    <div class="ck-field"><label for="f-phone">Số điện thoại</label>
                        <div class="ck-phone"><select id="f-code" aria-label="Mã quốc gia"><option value="+84">Việt Nam (+84)</option><option value="+1">Hoa Kỳ (+1)</option><option value="+44">Anh (+44)</option><option value="+61">Úc (+61)</option><option value="+65">Singapore (+65)</option><option value="+81">Nhật Bản (+81)</option><option value="+82">Hàn Quốc (+82)</option><option value="+86">Trung Quốc (+86)</option><option value="+66">Thái Lan (+66)</option></select>
                        <input id="f-phone" name="phone" type="tel" maxlength="16" autocomplete="tel-national" inputmode="tel" required></div>
                        <small class="ck-err" data-err="phone"></small></div>
                    <h2 class="ck-h2b">Yêu cầu đặc biệt <span class="ck-opt">(không bắt buộc)</span></h2>
                    <p class="ck-sub">Khách sạn sẽ cố gắng đáp ứng nhưng không đảm bảo.</p>
                    <div class="ck-checks">
                        <label><input type="checkbox" name="requests" value="non_smoking"> Phòng không hút thuốc</label>
                        <label><input type="checkbox" name="requests" value="connecting"> Các phòng kết nối</label>
                        <label><input type="checkbox" name="requests" value="high_floor"> Tầng cao</label>
                    </div>
                    <div class="ck-field"><label for="f-note">Yêu cầu khác</label><textarea id="f-note" name="note" rows="3" maxlength="300" placeholder="Ví dụ: đến muộn sau 22:00"></textarea><small class="ck-err" data-err="note"></small></div>
                </form>
                <section class="ck-card ck-policy" id="ck-policy">
                    <h2>Chính sách đặt phòng</h2>
                    <ul>
                        <li id="pol-times"></li>
                        <li>Đơn được giữ phòng trong thời gian đếm ngược; hết hạn mà chưa thanh toán, phòng sẽ được giải phóng.</li>
                        <li>Thanh toán bằng QR chuyển khoản: hệ thống tự xác nhận ngay khi tiền về, không cần gửi chứng từ.</li>
                    </ul>
                </section>
            </div>

            {{-- ===== Bước 2: Thanh toán ===== --}}
            <div id="ck-step-pay" class="ck-pane" hidden>
                <p class="ck-backrow"><button type="button" id="ck-back" class="ck-link">← Quay lại thông tin liên hệ</button></p>
                <div class="ck-hold" data-hold><span class="ck-hold-ico" aria-hidden="true">⏱</span><span>Chúng tôi giữ phòng cho bạn! Hoàn tất thanh toán trong <b data-countdown>--:--</b></span></div>
                <section class="ck-card ck-qr">
                    <h2>Quét mã QR để thanh toán</h2>
                    <div class="ck-qr-body">
                        <div class="ck-qr-left">
                            <div class="ck-qrbox"><div id="ck-qr" class="ck-qrimg" role="img" aria-label="Mã QR thanh toán"><span class="ck-qr-ph"><span class="ck-spin" aria-hidden="true"></span>Đang tạo mã QR…</span></div></div>
                            <p class="ck-vietqr"><span class="ck-vietqr-mark">Viet<b>QR</b></span> Quét bằng app ngân hàng bất kỳ</p>
                            <button type="button" id="ck-save-qr" class="ck-link" hidden>⭳ Lưu mã QR</button>
                            <p id="ck-live" class="ck-live" hidden><span class="ck-dot" aria-hidden="true"></span>Đang chờ thanh toán. Trang tự cập nhật khi tiền về.</p>
                        </div>
                        <div class="ck-qr-right">
                            <div class="ck-total"><span>Tổng số tiền phải trả</span><strong id="ck-total"></strong></div>
                            <dl id="ck-bank" class="ck-bank" hidden>
                                <div><dt>Ngân hàng</dt><dd class="ck-bankname"><span id="pi-bank-mark" class="ck-bankmark" aria-hidden="true"></span><img id="pi-bank-logo" class="ck-banklogo" alt="" hidden><span id="pi-bank"></span></dd></div>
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

        <aside class="ck-side" aria-label="Tóm tắt đặt phòng">
            <section class="ck-card ck-sum">
                <h2 id="sum-title">Tóm tắt đặt phòng</h2>
                <p class="ck-code" id="sum-code"></p>
                <div class="ck-hotel"><strong id="sum-hotel"></strong><span id="sum-stars" class="ck-stars" aria-hidden="true"></span><small id="sum-addr"></small></div>
                <div class="ck-dates">
                    <div><small>Nhận phòng</small><b id="sum-in"></b><em id="sum-in-t"></em></div>
                    <div class="ck-nights" id="sum-nights"></div>
                    <div><small>Trả phòng</small><b id="sum-out"></b><em id="sum-out-t"></em></div>
                </div>
                <dl class="ck-lines">
                    <div><dt>Phòng</dt><dd id="sum-room"></dd></div>
                    <div><dt>Khách</dt><dd id="sum-guests"></dd></div>
                    <div id="sum-contact-row" hidden><dt>Liên hệ</dt><dd id="sum-contact"></dd></div>
                </dl>
                <details id="sum-nightly" class="ck-nightly" hidden><summary>Chi tiết giá từng đêm</summary><ul id="sum-nightly-rows"></ul></details>
                <dl class="ck-price">
                    <div id="sum-sub-row" hidden><dt>Tiền phòng</dt><dd id="sum-sub"></dd></div>
                    <div id="sum-promo-row" hidden class="ck-promo"><dt id="sum-promo-code"></dt><dd id="sum-promo"></dd></div>
                    <div class="ck-price-total"><dt>Tổng cộng</dt><dd id="sum-total"></dd></div>
                </dl>
                <p class="ck-assure">✓ Giá đã gồm thuế và phí. Xác nhận ngay khi thanh toán xong.</p>
                <div class="ck-submitbar" id="ck-submitbar">
                    <p id="ck-form-error" class="ck-err ck-err--block" role="alert" hidden></p>
                    <button type="button" id="ck-continue" class="ck-btn ck-btn--primary ck-btn--lg">Tiếp tục</button>
                </div>
            </section>
            <details class="ck-card ck-hist"><summary>Lịch sử giao dịch của đơn này</summary>
                <table><thead><tr><th>Mã giao dịch</th><th>Kết quả</th><th>Số tiền</th></tr></thead><tbody id="demo-history"></tbody></table>
            </details>
        </aside>
    </div>
</main>

<script type="application/json" id="ck-config">@json($checkout)</script>
<script src="{{ asset('vendor/qrcode-generator/qrcode.js') }}"></script>
<script src="{{ asset('js/angel-sheet.js') }}?v={{ filemtime(public_path('js/angel-sheet.js')) }}"></script>
<script src="{{ asset('js/angel-checkout.js') }}?v={{ filemtime(public_path('js/angel-checkout.js')) }}"></script>
</body>
</html>
