# Tab "Thanh toán" của khách — 13/12/2026

Bổ sung theo yêu cầu người dùng: thanh toán không còn nằm dưới mục "Lịch sử đặt phòng". Giữ nguyên trang `/bookings`, trang trả tiền `/payments/bookings/{id}` và bảng "Lịch sử thanh toán" trong trang trả tiền.

## Thay đổi
- Khung tài khoản có mục riêng **Thanh toán** (`/payments`, icon ví). `/payments` và `/payments/bookings/{id}` sáng mục này; `/bookings` chỉ sáng "Lịch sử đặt phòng". Sáng mục được quyết định ở **hai nơi**: `request()->is(...)` trong `user/layouts/user.blade.php` (server) và `setActiveNav()` trong `user/layouts/account-script.blade.php` (trình duyệt, ghi đè server) — sửa một nơi phải sửa cả hai.
- Trang `/payments` (`user/payments.blade.php`): khối **Cần thanh toán** (đơn còn giữ phòng, nút "Thanh toán ngay", giờ hết giữ phòng) và bảng **Lịch sử giao dịch** (đơn, số tiền, hình thức payOS/chuyển khoản, trạng thái, thời gian, liên kết), phân trang 15 dòng, tự làm mới 30 giây; trên điện thoại bảng chuyển thành thẻ.
- Trang trả tiền có liên kết "← Tất cả thanh toán" (chỉ phía khách).
- API `GET /api/payments/my` (đăng nhập khách; khai báo trước `/payments/{booking_id}`): chỉ trả lượt thanh toán của chính khách. `can_pay` chỉ đúng khi đơn `pending`, lượt trả `pending` và chưa quá hạn giữ phòng; đơn quá hạn được chuyển sang hủy trước khi liệt kê.
- Model mới `App\Models\PayosPaymentLink` (bảng `payos_payment_link`, quan hệ `booking`, `payment`) và `Payment::payosLinks()`.
- Bản dịch tiếng Anh các nhãn tĩnh trong `public/js/i18n/en-account.js`.

## Kiểm thử
`tests/Feature/CustomerPaymentsTest.php` (`phpunit.customer-payments.xml`): bắt buộc đăng nhập và chỉ thấy của mình; `can_pay` đúng cho đơn còn hạn, sai cho đơn quá hạn/đã hủy; nhãn đối soát; nhãn payOS và quan hệ model; phân trang mới nhất trước; mục sáng đúng trên `/payments`, trang trả tiền và `/bookings`. **5 test / 48 assertion đạt.** Phần sáng mục phía trình duyệt đã kiểm trên Chromium (API giả lập), gồm điện thoại.
