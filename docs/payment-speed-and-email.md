# Tốc độ trang thanh toán, quay lại từ payOS và email xác nhận — 13/12/2026

Bổ sung vào [tích hợp payOS](payos-integration.md); không đổi quy tắc đã chốt.

## Vì sao trang chậm 3–4 giây (đo ngày 13/12)
- Phần PHP rất nhẹ: mỗi API dưới 20 ms, bước xác nhận kèm dựng PDF và email giả lập khoảng 160 ms (105 truy vấn). Trang nặng ~556 KB, không gọi tên miền ngoài.
- Site chạy bằng `php artisan serve` (`http://127.0.0.1:8000`): máy chủ PHP **một luồng**, theo tài liệu PHP không dùng được nhiều luồng trên Windows. Mọi request (trang, ~15 tệp tĩnh, 4–5 lời gọi API) xếp hàng; mỗi API là một lần Laravel khởi động; lời gọi tới payOS và SMTP **chặn cả máy chủ** trong lúc chờ.
- Trước đây còn: email (PDF + SMTP, timeout 15 giây) gửi ngay trong request xác nhận; mở trang gọi API nối tiếp (chi tiết → hỏi trạng thái → tạo mã QR).

## Đã sửa trong code
- Mở trang: tạo mã QR chạy song song với tải chi tiết đơn; bỏ lời gọi hỏi trạng thái thừa.
- Hỏi trạng thái chỉ đọc bảng của mình (một truy vấn nhẹ); chỉ hỏi payOS khi lần trả lời cũ quá 4 giây (1 giây ngay sau khi khách quay về); trả luôn trạng thái đơn để trang đổi sang màn hình thành công không cần gọi thêm.
- Email xác nhận **tách khỏi** request xác nhận: trang gọi riêng `POST /api/demo/bookings/{id}/confirmation-email` sau khi hiện thành công; webhook và scheduler (`payos:sync-pending`, mỗi phút) tự gửi/gửi bù. Nhật ký gửi giữ mỗi đơn đúng một email.
- Logo web dùng bản 640 px (~20 KB) thay bản 2172 px (~80 KB); email/PDF/og:image vẫn dùng bản gốc.
- Header `Server-Timing` (chỉ khi `APP_ENV=local`): mở DevTools → Network → chọn request → Timing để thấy `app` (thời gian PHP) và `db`. Request chậm hơn 700 ms ghi vào `storage/logs/slow-requests.log`. Nếu `app` nhỏ mà tổng chờ lớn thì request đang xếp hàng trong máy chủ một luồng.

## Việc cần làm trên máy chạy site (không thể làm từ code)
1. **Bật OPcache cho `php artisan serve`** (CLI): trong `php.ini` của Laragon đặt `opcache.enable=1`, `opcache.enable_cli=1`, `opcache.memory_consumption=256`, `opcache.max_accelerated_files=20000`, `opcache.validate_timestamps=1`, `opcache.revalidate_freq=2`, rồi chạy lại `php artisan serve`. Kiểm tra bằng `php -i | findstr opcache.enable`. Thường giảm mỗi lần khởi động Laravel từ vài trăm ms xuống còn khoảng một phần ba.
2. **Webhook payOS** qua tunnel (xem `payos:confirm-webhook`): payOS đẩy kết quả về ngay, không phải hỏi liên tục, giảm lời gọi chặn máy chủ.
3. Khi chạy ổn định có thể `php artisan optimize` (nhớ `php artisan config:clear` mỗi khi sửa `.env`).

## Quay lại từ payOS
- `returnUrl`/`cancelUrl` dùng đúng địa chỉ khách đang mở trang (localhost/127.0.0.1 kèm cổng), chỉ rơi về `APP_URL` khi không phải địa chỉ nội bộ; `PAYOS_RETURN_BASE_URL` vẫn được ưu tiên nếu có.
- `?payos=return`: hiện ngay màn hình “Đang xác nhận thanh toán…”, hỏi trạng thái mỗi 1,2 giây (tối đa 90 giây); đã xác nhận thì chuyển sang thẻ **Thanh toán thành công** (số tiền, khách sạn, ngày ở, mã đơn, trạng thái email, nút Tải hóa đơn / Xem đặt phòng / Tất cả thanh toán). `?payos=cancel`: thông báo đã hủy và gợi ý tạo lại mã.

## Email xác nhận
- Đường payOS đã có test: một email, đính kèm hóa đơn PDF, không gửi lặp từ trang, webhook hay scheduler.
- Chẩn đoán trên máy chạy site: `php artisan booking:mail-status {mã đơn}` (cấu hình mailer, người nhận đã che, trạng thái nhật ký, mã lỗi SMTP); `--test=địa-chỉ-email` gửi thư thử; `--send` gửi cho đơn; `--reset-journal --send` chỉ khi chắc email chưa tới. Không in mật khẩu SMTP.
- Nguyên nhân thường gặp khi không có email: `MAIL_MAILER=log` (thư chỉ ghi vào log), sai tài khoản/mật khẩu ứng dụng SMTP, `BOOKING_CONFIRMATION_MAIL=false`, email khách không hợp lệ.
