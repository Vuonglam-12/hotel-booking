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
