# Đặt nhiều đơn cùng kỳ lưu trú và tăng tốc chọn phòng — 13/12/2026

Bổ sung theo yêu cầu người dùng; giữ nguyên giá, phòng trống, hạn mức đơn chờ và cách thanh toán đã chốt.

## 1. Quy tắc "một đơn / khách sạn / ngày" đã đổi
**Trước:** mỗi khách chỉ có **một** đơn đang giữ hoặc đã xác nhận cho cùng khách sạn và cùng ngày nhận/trả, bất kể loại phòng (kiểm tra trong `LocalBookingDemoService::create` **và** chỉ mục `uq_booking_active` của database). Một đơn vẫn đặt được 1–10 phòng cùng loại.
**Bây giờ** (sau migration `2026_12_13_000003_allow_more_orders_for_same_stay`):
- Khác loại phòng: luôn đặt thêm được (cùng khách sạn, cùng ngày).
- Cùng loại phòng: chỉ bị chặn khi đang có **đơn chờ thanh toán** của loại đó (tránh bấm đúp). Đơn đã thanh toán không chặn đơn kế tiếp; đơn hủy/hết hạn giải phóng ngay.
- Vẫn áp dụng: tối đa 3 đơn chờ / 10 phòng chờ mỗi tài khoản, tồn phòng, hết hạn giữ phòng.
- Cách làm trong database: cột mới `booking.duplicate_scope`; `active_duplicate_key` thành `BIGINT` sinh tự động `COALESCE(duplicate_scope + 1, 1)`. Chỉ mục giữ **tên, 5 cột và tính duy nhất** như cũ. Đơn cũ, đơn V2 và luồng khác không có `duplicate_scope` nên hành vi y hệt trước (khóa = 1). Luồng demo đặt `duplicate_scope = mã loại phòng` khi chưa trả tiền và `1.000.000.000 + mã đơn` khi đã trả (tách hai dãy số để không trùng).
- Chưa chạy migration thì code tự dùng quy tắc cũ (không lỗi). Hoàn tác: `down()` từ chối nếu đang có nhiều đơn cùng khách/khách sạn/ngày.
- **Lưu ý V2:** DDL bảng `booking` đã thay đổi; trước khi bật V2 phải tạo lại dấu vân tay DDL của bước kiểm tra trước chuyển đổi (V2 hiện đang tắt, các kiểm tra `RoomTypeV2SchemaReadiness` vẫn đạt: biểu thức sinh tự động có `confirmed`, chỉ mục 5 cột duy nhất).

## 2. Vì sao chọn phòng chậm và đã sửa gì
Nguyên nhân (đo ngày 13/12, khách sạn mẫu 12 loại phòng):
- Mỗi lần đổi ngày/số lượng trang gửi **13–14 request** (phòng trống + một báo giá cho từng loại), và đổi số lượng còn chờ 0,6 giây mới bắt đầu. **Chọn một loại phòng cũng gọi lại tất cả** kèm cờ "đang kiểm tra". Máy chủ một luồng (`php artisan serve`) xếp hàng từng request.
- 126/184 truy vấn của API phòng trống và 11/20 truy vấn của mỗi báo giá chỉ là kiểm tra "bảng có tồn tại không" (`information_schema`), lặp lại cho từng loại phòng.
- Mỗi báo giá xem trước còn khóa dòng khách sạn (`lockForUpdate`) dù chỉ để đọc.

Đã sửa:
- `App\Support\SchemaMemo`: nhớ kết quả "có" của kiểm tra bảng/cột (trong request và 10 phút qua cache; kết quả "không" không bao giờ được nhớ). Áp dụng ở đường đặt phòng (`HotelRoomTypeService::enabled`, giá, giảm giá, cài đặt, khuyến mãi). API phòng trống: 238 → 80 ms, 184 → 61 truy vấn; mỗi báo giá 15 → 4 ms.
- API mới `GET /api/hotels/{id}/stay-options?check_in&check_out&quantity`: phòng trống **và** báo giá mọi loại phòng trong **một** request (12 loại: ~9 ms, 12 truy vấn). Dùng chung phép tính với báo giá cũ (`RoomPricingService::build`, `RoomAvailabilityService::inspect`) nên số liệu và `quote_hash` giống hệt; báo giá xem trước không khóa dòng, còn báo giá lúc tạo đơn vẫn khóa như cũ. `/rooms` và `/quote` giữ nguyên cho nơi khác dùng.
- Trang đặt phòng (`sidebar-script`): một lời gọi `stay-options`; nhớ kết quả của từng (ngày, số phòng) 30 giây nên quay lại số đã xem hoặc **chọn loại phòng khác không gọi server**; đổi số khách không gọi server; +/- chờ 150 ms thay vì 600 ms và bấm liên tiếp chỉ gửi một lời gọi; cùng kỳ lưu trú thì cập nhật êm, không nháy trạng thái chờ; lỗi mạng/máy chủ hiện rõ và "Tải lại giá và phòng trống" hồi phục.

Kết quả mô phỏng máy chủ một luồng (mỗi lời gọi API 150 ms, Chromium thật, trang thật, dữ liệu 12 loại phòng): mở trang 2,5 s → 0,55 s (14 → 1 lời gọi); bấm +/- 2,6 s → 0,36 s lần đầu, 0,2 s khi đã xem; chọn loại phòng 2,1–2,3 s → 0,04 s (không gọi server). Số thật trên máy người dùng phụ thuộc OPcache và tốc độ khởi động Laravel: xem [tốc độ và email](payment-speed-and-email.md).

## 3. Kiểm thử
- `StayOptionsTest` (4 test, 119 assertion): cùng số liệu và `quote_hash` với `/rooms` + từng `/quote` cho mọi loại phòng và số lượng 1–3, có đơn xác nhận, giữ chỗ còn hạn/đã hết hạn, đơn hủy, giá mùa/giá ngày/mùa chồng chéo, loại chưa có giá, loại ẩn; `forHotelTypes` khớp `forTypeWithRooms`; kiểm tra tham số.
- `BookingSameStayTest` (8 test): khác loại được đặt thêm; trùng loại chưa trả bị chặn với lý do rõ; đặt thêm sau khi đã trả; hủy giải phóng; tồn phòng và hạn mức 3 đơn vẫn chặn; chỉ mục database cho khác loại và chặn cùng loại chưa trả; đơn không có `duplicate_scope` giữ quy tắc cũ; migration lặp lại và hoàn tác được.
- Trình duyệt thật (Chromium, API từ dữ liệu thật của test): một lời gọi khi mở trang, mã băm báo giá và số phòng khớp, bấm + hai lần chỉ một lời gọi, đổi số khách không gọi server, lỗi 500 rồi hồi phục.
- Hồi quy: các bộ test PHP khác cho kết quả giống hệt trước khi sửa (các lỗi có sẵn: `LocalBookingDemoTest` 1, `BookingSafeguardsTest` 3, `hotel-roomtype` 6, `hotel-search` 2). Các test JavaScript cũ `booking-pricing` và `hotel-booking-phase1` đã lỗi sẵn trên môi trường này (khung giả lập trình duyệt hỏng) và mô tả cách gọi cũ; cần viết lại theo `stay-options` khi sửa khung giả lập.
