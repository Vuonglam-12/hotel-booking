# AUREL — Hệ thống đặt phòng khách sạn

Website đặt phòng khách sạn cho khách hàng và quản trị viên, xây dựng bằng Laravel 10 và MySQL 8. Giao diện phía khách có tiếng Việt và tiếng Anh (nút **VIE / US**). Thanh toán hiện chỉ chạy ở chế độ DEMO, không dùng tiền thật.

## Tài liệu

| Nội dung | File |
|---|---|
| Tính năng, cài đặt, API | [README-VI.md](README-VI.md) |
| Kiến trúc | [ARCHITECTURE.md](ARCHITECTURE.md) |
| Yêu cầu đã chốt | [docs/itinerary-approved-requirements.md](docs/itinerary-approved-requirements.md) |
| Dữ liệu kiểm chứng (CSV, JSON) | [docs/validation/README.md](docs/validation/README.md) |

## Chạy nhanh

```bash
composer install
npm install
php artisan serve   # http://127.0.0.1:8000
npm run dev         # chạy ở cửa sổ terminal thứ hai
```

Cần có file `.env` và database MySQL đang chạy. Cài đặt lần đầu: xem [README-VI.md](README-VI.md).
