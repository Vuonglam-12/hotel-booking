# Trang thanh toán độc lập 2 bước — 13/12/2026

Bổ sung vào [tích hợp payOS](payos-integration.md) và [tốc độ + email](payment-speed-and-email.md); logic thanh toán không đổi.

## Luồng khách
1. Đặt phòng xong → `/payments/bookings/{id}` (trang riêng, không có menu tài khoản).
2. **Bước 1 – Thông tin**: đồng hồ giữ phòng, "Đăng nhập với tên …", họ / tên đệm & tên riêng / email / số điện thoại (mã vùng), yêu cầu đặc biệt, chính sách, tóm tắt giá. Điền sẵn từ tài khoản (hoặc từ lần nhập trước). Nút **Tiếp tục** nằm trong thẻ tóm tắt bên phải (theo yêu cầu người dùng), lưu thông tin rồi sang bước 2. Mã QR payOS được tạo nền ngay khi mở trang nên bước 2 hiện tức thì.
3. **Bước 2 – Thanh toán**: QR payOS (có "Lưu mã QR" tải PNG), số tiền, ngân hàng/số tài khoản/nội dung kèm nút sao chép, hướng dẫn, nút **Vâng, tôi đã trả tiền** (kiểm tra ngay với payOS), thẻ "Tóm tắt khách sạn". Trang tự cập nhật khi tiền về → màn hình thành công + email.
4. Quay lại từ payOS (`?payos=return|cancel`) mở thẳng bước 2.
5. Hết hạn/hủy: thẻ thông báo kèm nút "Đặt lại" về trang khách sạn.

## Kỹ thuật
- View `demo.checkout`, CSS `public/css/angel-checkout.css`, JS `public/js/angel-checkout.js` (dữ liệu từ JSON `#ck-config`), nền `public/image/checkout/angel-checkout-bg.svg`.
- API mới: `PUT /api/demo/bookings/{id}/guest` (chủ đơn, chỉ khi `pending`). `GET /api/demo/bookings/{id}` thêm khóa `checkout` {hotel, guest, account}.
- Bảng `booking_guest` (additive). Cần chạy `php artisan migrate`.
- Khi payOS tắt: QR VietQR theo đơn (hoặc ảnh QR tĩnh của Admin) + thông báo chờ quản trị viên đối soát.

## Kiểm tra
- PHPUnit: `phpunit.local-booking-demo.xml`, `phpunit.payos.xml`, `phpunit.customer-payments.xml`.
- Chromium (đã chụp desktop và mobile): bước 1 → lỗi email → bước 2 → tải PNG → "đã trả tiền" chưa có tiền → thành công + email → quay lại từ payOS.
- Chưa thử với khóa payOS thật trên máy người dùng.
