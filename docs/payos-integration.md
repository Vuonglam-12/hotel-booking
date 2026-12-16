# Tích hợp payOS — thanh toán tự xác nhận (13/12/2026)

Bổ sung vào luồng đặt phòng hiện tại (LocalBookingDemo), không thay thế. Tuân theo [AGENTS.md](../AGENTS.md) và [yêu cầu đã chốt](itinerary-approved-requirements.md).

## Cách hoạt động

1. Khách đặt phòng như cũ (giữ phòng 10 phút, hạn mức đơn chờ giữ nguyên).
2. Trang `/payments/bookings/{id}` gọi `POST /api/demo/bookings/{id}/payos`. Server tạo **một payment link payOS** cho lượt thanh toán hiện tại:
   - Số tiền = `booking.total_price` (số nguyên đồng, > 0; mức tối thiểu do payOS kiểm tra, không tự đặt trong code). Nếu payOS từ chối, lý do hiện ngay dưới khung QR (ở môi trường local).
   - Nội dung chuyển khoản "Thanh toan tien phong" (payOS tối đa 25 ký tự với tài khoản đã liên kết; khi payOS tắt, QR dự phòng dùng `ANGEL{mã đơn}`); `expiredAt` = đúng hạn giữ phòng.
   - `orderCode` ngẫu nhiên 12 chữ số, không trùng; lưu ở bảng `payos_payment_link`.
   - Gọi lại khi link còn mở thì dùng lại link cũ, không tạo thêm.
3. Khách quét QR (vẽ bằng `public/vendor/qrcode-generator`, MIT) hoặc mở trang checkout payOS.
4. **Tự xác nhận**: đơn chỉ chuyển `confirmed` khi chính payOS báo đã nhận tiền, qua 3 đường, cả 3 đều hỏi lại payOS (`GET /v2/payment-requests/{orderCode}`) rồi mới ghi:
   - trang thanh toán hỏi server mỗi 4 giây (`GET /api/demo/bookings/{id}/payos`);
   - webhook `POST /api/payos/webhook` (kiểm chữ ký HMAC trước khi làm gì);
   - lệnh `payos:sync-pending` chạy mỗi phút qua scheduler (khách đã đóng trang hoặc webhook không tới).
5. Ghi nhận dùng lại đúng đường của công cụ thông báo thanh toán Admin: sổ `booking_demo_payment_notice` (lặp không ghi hai lần), kiểm tra số tiền, hóa đơn, thông báo khách (`payment_mode = payos`), email xác nhận, sự kiện `actor_kind = payos`.
   - Thiếu tiền (`UNDERPAID`) hoặc lệch tiền → hồ sơ đối soát `amount_mismatch`, đơn giữ nguyên chờ.
   - Tiền đến sau khi đơn hủy/hết hạn → đối soát `late_payment`, không khôi phục đơn.
6. Khách hủy đơn → server hủy luôn link payOS đang mở (best effort).

Trình duyệt không bao giờ tự báo "đã thanh toán". Phản hồi payOS sai chữ ký bị bỏ qua.

## Cấu hình (.env)

```
PAYOS_ENABLED=true
PAYOS_CLIENT_ID=...
PAYOS_API_KEY=...
PAYOS_CHECKSUM_KEY=...
# Tùy chọn: URL công khai payOS chuyển khách về (mặc định APP_URL)
PAYOS_RETURN_BASE_URL=
```

- Lấy 3 khóa ở my.payos.vn → Kênh thanh toán. Không commit `.env`, không dán khóa vào code/chat.
- `PAYOS_ENABLED=false` (mặc định) hoặc thiếu khóa → giữ nguyên màn hình chuyển khoản QR tĩnh cũ, không gọi payOS.
- Sau khi sửa `.env`: `php artisan config:clear`.

## Triển khai

1. `php artisan migrate` — chỉ thêm bảng `payos_payment_link` (không xóa/sửa bảng cũ; `down()` từ chối xóa khi đã có dữ liệu).
2. Scheduler đã có (Windows Task `HotelBooking-Laragon-Scheduler`) tự chạy `payos:sync-pending` mỗi phút; không cần tạo task mới. Log: `storage/logs/payos-sync.log`.
3. Webhook (khuyến nghị, để xác nhận tức thì): payOS cần URL **https công khai**. Khi chạy Laragon local, mở tunnel (vd. ngrok/cloudflared) tới máy rồi đăng ký:
   `php artisan payos:confirm-webhook https://<ten-mien-tunnel>/api/payos/webhook`
   Không có webhook hệ thống vẫn tự xác nhận nhờ trang thanh toán + scheduler (chậm tối đa ~1 phút).

## Kiểm thử

- `tests/Feature/PayOSPaymentTest.php` (`phpunit.payos.xml`), MySQL test riêng, payOS giả lập bằng `Http::fake` với phản hồi ký đúng chuẩn: tắt mặc định, tạo/dùng lại link, chữ ký request, xác nhận một lần + hóa đơn, webhook thật/giả, phản hồi sai chữ ký, thiếu tiền → đối soát, khách hủy, số tiền lẻ. **8 test / 64 assertion đạt.**
- Thuật toán chữ ký PHP đã đối chiếu trực tiếp với SDK chính thức `@payos/node` 2.0.6 trên cùng dữ liệu (tiếng Việt có dấu, null, mảng giao dịch): trùng khớp.
- Hồi quy: `LocalBookingDemoTest` 22/23 và `BookingSafeguardsTest` 23/26, **giống hệt kết quả trên code trước khi sửa** (các test lỗi là lỗi có sẵn: redirect `/booking/1` trả 500 và 3 test chưa cập nhật theo quy tắc phụ thu 01/11).
- Giao diện: chạy trên Chromium với API giả lập: hiện QR + nút payOS + nội dung chuyển khoản; khi payOS báo PAID trang tự chuyển "Đặt phòng đã được xác nhận", hiện nút tải hóa đơn.
- **Chưa** thử với tài khoản payOS thật/giao dịch ngân hàng thật.

## Lưu ý

- Lượt thanh toán vẫn lưu `payment_method = demo`, mã `DEMO_LOCAL_…` để giữ nguyên các khóa/kiểm tra đã chốt; nguồn payOS nằm ở `payos_payment_link` và sự kiện `actor_kind = payos`. Báo cáo doanh thu hiện vẫn loại các lượt này (`Payment::withoutDemo`), cần quyết định riêng nếu muốn tính.
- Admin vẫn dùng được công cụ thông báo thanh toán thủ công như trước.

## Tài khoản nhận tiền (13/12/2026)

- Khi payOS bật, QR do payOS tạo cho từng đơn và tiền vào tài khoản ngân hàng đã liên kết trong payOS (**MB Bank**, số `98833066778899`, NGUYEN TRAN QUOC ANH). Mục Cài đặt → Tài khoản nhận tiền **không** dùng ở chế độ này.
- Khi payOS tắt hoặc chưa cấu hình, trang thanh toán hiện QR tĩnh theo Cài đặt → Tài khoản nhận tiền. Mặc định trong code đã đổi sang cùng tài khoản MB để khách không chuyển nhầm sang ngân hàng khác; ảnh QR `public/image/payments/mb-transfer-qr.png` là mã VietQR chuyển khoản tới đúng tài khoản MB (BIN 970422), đã kiểm tra giải mã và CRC.
- Giá trị mặc định chỉ áp dụng khi Cài đặt chưa từng lưu. Nếu Admin đã lưu tài khoản khác, vào Cài đặt sửa lại và tải ảnh QR MB.

## Số tiền và nội dung điền sẵn khi quét (13/12/2026)

- **payOS bật:** QR do payOS tạo cho từng đơn, hiển thị đúng chuỗi `qrCode` payOS trả về (đã gắn số tiền và nội dung theo đơn; khách không phải nhập tay).
- **payOS tắt (QR dự phòng):** trang tự dựng QR VietQR riêng cho từng đơn từ tài khoản trong Cài đặt, gắn sẵn số tiền (`total_price`, số nguyên ≥ 1.000 ₫) và nội dung `AG{mã đơn}`. Chỉ áp dụng cho ngân hàng có mã BIN đã biết (MB, Vietcombank, Techcombank, VietinBank, BIDV, Agribank, ACB, Sacombank, VPBank, TPBank); ngân hàng khác hoặc số tiền lẻ thì giữ ảnh QR tĩnh Admin tải lên. Hàm dựng chuỗi đã đối chiếu với bản Python và quét lại đúng số tiền, nội dung, CRC.

## Cập nhật 13/12/2026 — giao diện, quay lại, email, tốc độ

- Khung thanh toán trong trang: 3 bước, QR, thông tin chuyển khoản (ngân hàng, số tài khoản, chủ tài khoản, số tiền, nội dung) có nút sao chép; liên kết sang trang payOS chỉ còn là lựa chọn phụ mở tab mới.
- Cần chạy `php artisan migrate` (thêm cột người nhận `bank_bin`, `account_number`, `account_name`); code vẫn chạy nếu chưa migrate nhưng sẽ không hiện thông tin người nhận.
- Chi tiết tốc độ, quay lại từ payOS và email: [tốc độ và email](payment-speed-and-email.md).
