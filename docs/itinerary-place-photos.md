# Ảnh địa điểm trong Lịch trình AI — 13/12/2026

Chính sách giữ nguyên: **chỉ hiện ảnh có tác giả + giấy phép rõ ràng**, không suy đoán ảnh cho dòng nguồn Google Sheet. Địa điểm không có ảnh thì **không hiện khung gì** (đã bỏ khung xám "Chưa có ảnh phù hợp cho địa điểm này"); khi tải lỗi mạng vẫn có nút "Thử lại".

## Nguồn ảnh
1. Địa điểm Geoapify/Aurel: ảnh P18 của Wikidata/Wikimedia Commons khi tên + tọa độ (<500 m) khớp, giấy phép CC BY/CC BY-SA/CC0/Public domain (như cũ).
2. **Bản ghi duyệt tay** `resources/content/itinerary/place-photos.json` (như cũ, khớp tên + tọa độ trong `radius_metres`).
3. **Mới:** bản ghi duyệt tay cho **dòng Google Sheet** (thường không có tọa độ). Khai `"providers": ["google_sheet"]` và `names`; chỉ khớp khi tên giống hệt sau khi bỏ dấu/chữ hoa. Bản ghi này không áp cho nguồn khác và ngược lại.

## Thêm ảnh cho một địa điểm
1. Tải ảnh có quyền sử dụng (Commons hoặc ảnh của chính Angel), đặt vào `public/image/ai-places/ten-dia-diem.jpg` (khuyến nghị ≤ 150 KB, ngang ~720 px).
2. Thêm vào `place-photos.json`:
```json
{"names": ["Đợi Một Người Cafe", "Đợi Một Người Cafe – Yersin"], "providers": ["google_sheet"], "reviewed_on": "2026-12-13",
 "image": {"url": "/image/ai-places/doi-mot-nguoi.jpg", "alt": "Đợi Một Người Cafe", "author": "Tên tác giả", "source": "Wikimedia Commons",
           "source_url": "https://commons.wikimedia.org/wiki/File:...", "license": "CC BY-SA 4.0"}}
```
3. Chạy `vendor/bin/phpunit -c phpunit.place-photo.xml` để kiểm tra mọi bản ghi có tác giả, giấy phép, nguồn và file ảnh thật.

## Cập nhật: lệnh tự tìm ảnh cho địa điểm Sheet (chạy trên máy có internet)
Người dùng cho biết bản quyền không cần chặt vì chỉ để demo cho thầy xem (trước đó Codex cũng đã thêm ảnh vào dự án). Vì vậy có lệnh tự động hóa việc thêm ảnh:

```bash
php artisan itinerary:fetch-place-photos          # xem trước: liệt kê ảnh tìm được cho từng địa điểm chưa có ảnh
php artisan itinerary:fetch-place-photos --apply  # tải ảnh về public/image/ai-places và ghi vào place-photos.json
```
- Nguồn theo thứ tự: cột **"Ảnh có quyền sử dụng"** của bảng nguồn (https), rồi **Wikimedia Commons** tìm theo tên + địa phương; chỉ nhận khi tên khớp ≥ 60% (`--min-score=0.6`) và là ảnh thật (JPEG/PNG/WebP, ≥ 400 px). Không khớp thì bỏ qua, địa điểm đó không có ảnh.
- Ảnh luôn được **tải về lưu trong dự án** (trang chỉ cho phép ảnh cùng máy chủ hoặc Wikimedia). Mỗi bản ghi mang `auto_matched: true`, tác giả, nguồn, giấy phép (nếu Commons không ghi thì "Chưa xác minh giấy phép") và ghi chú "ảnh tìm tự động cho bản demo, cần xem lại".
- Lệnh chỉ **đọc** bảng nguồn, không sửa Google Sheet; luôn sao lưu `place-photos.json.bak` trước khi ghi; chạy lại được (địa điểm đã có ảnh được bỏ qua).
- Nên xem bản xem trước trước khi `--apply` vì tìm theo tên có thể ra ảnh sai; ảnh sai thì xóa bản ghi tương ứng trong `place-photos.json`.

## Cập nhật: trang tự tìm ảnh khi mở lịch (không cần chạy lệnh)
Theo yêu cầu "ảnh tự lấy trên mạng, tự cập nhật": với địa điểm Google Sheet **chưa có bản ghi duyệt tay**, khi người dùng mở lịch, trang tự gọi `place-photo` → `PlacePhoto::autoForSheet` tìm trên Wikimedia Commons theo tên (+ khu vực), tên phải khớp ≥ 60%, ảnh thật ≥ 400 px. Ảnh hiện trực tiếp từ `upload.wikimedia.org` (host trang cho phép), kèm tác giả/giấy phép/nguồn và ghi chú "tự tìm cho bản demo, có thể chưa đúng địa điểm".
- Kết quả được nhớ: có ảnh 7 ngày, không có 1 ngày, lỗi mạng 10 phút. Lỗi mạng không làm hỏng trang; địa điểm không có ảnh thì không hiện gì.
- Bản ghi duyệt tay trong `place-photos.json` luôn được ưu tiên; lệnh `itinerary:fetch-place-photos --apply` vẫn dùng để **lưu cố định** ảnh vào dự án.
- Tắt toàn bộ việc tìm ảnh ngoài: `services.geoapify.external_photos=false` (cấu hình có sẵn).
- Bước tạo lịch (đồng bộ) vẫn **không gọi mạng** để không làm chậm; ảnh được tải sau, từng địa điểm khi cuộn tới.

## Cập nhật sau lần chạy thử đầu tiên (13/12/2026)
Bản xem trước đầu tiên chỉ có 5/60 địa điểm có ảnh và **2 ảnh sai** (một công văn cổ cho "Bảo tàng Lâm Đồng", một công trình khác cho "Vườn quốc gia Phú Quốc") vì chấm điểm bằng từng chữ rời. Đã đổi cách tìm:
1. **Wikipedia tiếng Việt trước:** lấy ảnh đầu bài của bài có tên trùng/chứa tên địa điểm (loại bài quá ngắn như "Đà Lạt" khi tìm "Ga Đà Lạt"), và phần giới thiệu bài phải nhắc đúng địa phương (loại nhà thơ "Hồ Xuân Hương" khi tìm cái hồ). Tác giả/giấy phép tra thêm trên Commons.
2. **Commons sau:** bắt buộc **cụm tên đầy đủ** xuất hiện trong tên tệp/mô tả.
3. Thử nhiều cách gọi: tên đầy đủ, bỏ chữ chung đầu tên ("Khu du lịch …"), phần trước/sau dấu gạch.
Quán cà phê/quán ăn nhỏ vẫn sẽ không có ảnh (không có bài hay tệp tương ứng). Lỗi tạm 429/5xx được xử lý như lỗi, không coi là "không có ảnh". Chạy lại `php artisan itinerary:fetch-place-photos` và xem bản xem trước trước khi `--apply`.
