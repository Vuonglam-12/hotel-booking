# Hoàn thiện danh mục khách sạn / loại phòng — 13/12/2026

Bổ sung theo yêu cầu người dùng; không thay giao diện hay logic đặt phòng. Tuân theo [AGENTS.md](../AGENTS.md) và [yêu cầu đã chốt](itinerary-approved-requirements.md).

## Lệnh

```
php artisan catalog:complete            # chỉ in kế hoạch, KHÔNG ghi gì
php artisan catalog:complete --apply    # ghi vào database
```

Chỉ chạy ở môi trường `local`. Nên sao lưu trước, ví dụ với Laragon: `mysqldump -u root hotel_booking > backup-truoc-catalog-complete.sql`.

## Lệnh làm gì

1. **Giá cơ bản còn trống** (`hotel_room_type.base_price IS NULL`, chưa lưu trữ): điền giá theo mặt bằng giá chính khách sạn đó.
   - Mốc = trung vị của (giá ÷ hệ số hạng phòng) các loại đã có giá trong cùng khách sạn; giá mới = mốc × hệ số hạng của loại cần điền, làm tròn 50.000 ₫, tối thiểu 300.000 ₫.
   - Hệ số hạng suy từ tên: Standard/Superior 1,0; Deluxe 1,15; Premium/Executive/Club 1,4; Junior Suite 1,6; Suite 2,0; Presidential/Royal 6,0; Villa ×1,6; thêm phòng ngủ +0,8 mỗi phòng; hướng biển/hồ bơi ×1,1; giường tập thể 0,45.
   - Khách sạn chưa có loại nào có giá: dùng trung vị theo số sao, rồi toàn danh mục, rồi bảng mặc định theo sao.
2. **Phòng quản lý của loại vừa có giá**: các phòng `price IS NULL`, `status='maintenance'`, chưa lưu trữ và chưa từng gắn booking được gán giá và chuyển `available`. Giá cũ, phòng nghỉ quản lý, phòng đã có booking không đổi. Không tạo phòng mới.
3. **Loại phòng** chưa lưu trữ đang `inactive` mà vừa được điền giá được bật `active`. Loại `archived` không đụng tới. `room_type.base_price` chung chỉ điền khi đang NULL và chỉ một khách sạn dùng.
4. **Khách sạn**: bật mọi khách sạn không ở trạng thái `active`; điền `description` trống bằng câu dựng từ dữ liệu có sẵn (tên, số sao, thành phố, số hạng phòng, giá thấp nhất, giờ nhận/trả); điền `address` trống bằng tên thành phố. Nội dung đã có không bị ghi đè.
5. Ghi bằng chứng nội bộ `hotel_room_type_evidence` (`source_key = project-price-20261213`) cho từng giá: giá do người dùng yêu cầu điền cho dự án, **không phải báo giá đã xác minh**. Không đưa nhãn DEMO lên giao diện hay vào nội dung hiển thị cho khách.

Chạy lại không đổi thêm gì (chỉ xử lý giá NULL; bằng chứng có khóa duy nhất).

## Cố ý không làm

- Không bịa số điện thoại, email, tọa độ, giờ hay ảnh. Lệnh báo số khách sạn còn thiếu điện thoại/email để người dùng tự nhập.
- Không tạo phòng, khách sạn hay loại phòng mới; không đụng booking, thanh toán, giá ngày/mùa và phụ thu.

## Kiểm thử

`tests/Feature/CatalogCompletionTest.php` (`phpunit.catalog-completion.xml`, MySQL test riêng): chạy thử không ghi gì; điền giá và chuyển phòng sẵn sàng, giữ giá cũ; chỉ điền chữ còn trống và bật khách sạn; chạy lại không đổi; phòng đã gắn booking/đã lưu trữ không đổi; loại archived không đổi; thứ tự hệ số hạng. **6 test / 51 assertion đạt.** Thử mô phỏng bằng file `docs/validation/room-admin-prices-inventory-2026-11-04.csv`: 130 loại thiếu giá đều có mốc cùng khách sạn.
