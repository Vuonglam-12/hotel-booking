# 🏨 AUREL — HỆ THỐNG ĐẶT PHÒNG KHÁCH SẠN

## 📋 **TỔNG QUAN DỰ ÁN**
**AUREL** là hệ thống đặt phòng khách sạn được xây dựng bằng **Laravel 10** với tính năng tìm kiếm, đặt phòng, quản trị và AI hỗ trợ. Thanh toán hiện chỉ chạy ở chế độ **DEMO, không dùng tiền thật**. Hệ thống có hai actor: **Admin** quản trị toàn bộ website và **Customer** tìm kiếm, đăng ký, đăng nhập và đặt khách sạn.

| **Thông tin** | **Chi tiết** |
|---------------|-------------|
| **Framework** | Laravel 10 + Sanctum API + Vite + TailwindCSS |
| **Database** | MySQL 8 (97 migrations, 32 models) |
| **Payment** | DEMO trên máy local; VNPay và SePay đã có mã nhưng chưa mở |
| **Frontend** | Blade + Tailwind (responsive, glassmorphism UI) |
| **Ngôn ngữ phía khách** | Tiếng Việt, English (US) |
| **AI Features** | Chatbot + Itinerary generator |
| **Admin** | Dashboard quản lý booking/hotel/review/revenue |

## 🚀 **CÁC TÍNH NĂNG CHÍNH**

### **1. Khách hàng (Customer)**
```
✅ Tìm kiếm khách sạn (filter city/star/price/map)
✅ Xem chi tiết KS + rooms available
✅ Đăng ký/Đăng nhập (email/phone/OTP/Google)
✅ Wishlist + Reviews + Ratings
✅ Đặt phòng + thanh toán DEMO (Admin giả lập kết quả thanh toán)
✅ Invoice PDF + Email xác nhận (bật/tắt bằng BOOKING_CONFIRMATION_MAIL)
✅ Lịch sử booking + Hủy booking
✅ Chatbot AI tư vấn
✅ AI Itinerary generator (lịch trình du lịch + map)
✅ Đổi ngôn ngữ VIE / US trên giao diện khách
```

### **2. Admin Dashboard**
```
✅ Quản lý tất cả bookings (update status)
✅ Quản lý hotels (trạng thái active / inactive / closed)
✅ Quản lý customers
✅ Review moderation (delete spam)
✅ Revenue reports (monthly)
✅ Admin auth riêng bằng Sanctum, role admin và token admin_token
```

## 🏗️ **CẤU TRÚC DỰ ÁN**

```
📁 app/Http/Controllers/
├── Webcontroller.php (home, hotel detail, booking)
├── BookingController.php (bookings)
├── PaymentController.php (thanh toán, hiện đang đóng)
├── HotelController.php (search/map/rooms)
├── AdminController.php (admin dashboard)
├── AuthController.php (auth API)
├── ChatController.php (AI chatbot)
├── ItineraryController.php (AI lịch trình)
└── 10+ controllers khác...

📁 app/Models/ (32 models)
├── Hotel, Room, Booking, Payment
├── Customer, Review, Wishlist
├── ChatSession, Itinerary
├── Invoice...

📂 routes/
├── web.php (Blade views: home, login, deals...)
└── api.php (REST API đầy đủ + admin routes)

📂 resources/views/
├── Layout.blade.php (master layout đẹp)
├── Home.blade.php, Hotel-detail.blade.php
├── Dashboard.blade.php (user dashboard)
├── auth/ (login/register)
└── payment/, blog.blade.php, deals.blade.php...

📂 database/migrations/ (97 files)
📂 docs/ (báo cáo; dữ liệu kiểm chứng ở docs/validation/)
```

## 🔧 **Cài đặt & Chạy project**

### **1. Clone & Install**
```bash
git clone <repo>
cd hotel-booking
composer install
cp .env.example .env
php artisan key:generate
```

### **2. Config**
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hotel_booking
DB_USERNAME=root
DB_PASSWORD=

# AI lịch trình và địa điểm
GROQ_API_KEY=
GEOAPIFY_API_KEY=

# Đăng nhập Google
GOOGLE_CLIENT_ID=

# VNPay: chưa cần vì cổng đang đóng. Tên biến mà code đọc:
# VNPAY_TMN_CODE, VNPAY_HASH_SECRET, VNPAY_URL, VNPAY_RETURN_URL
```

### **3. Tạo bảng**
```bash
php artisan migrate
php artisan storage:link
```
Chỉ chạy `migrate` trên database trống, hoặc sau khi đã sao lưu. Nhiều file migration cùng mốc `2026_04_02_013436` không phải lỗi: Laravel phân biệt bằng tên file, còn khóa ngoại được thêm ở các file `013439` chạy sau.

### **4. Run**
```bash
php artisan serve
npm install && npm run dev  # Frontend
# Truy cập: http://127.0.0.1:8000
```

## ⚠️ **HẠN CHẾ HIỆN TẠI**
1. **Đặt phòng và thanh toán thật chưa mở.** Ngoài chế độ DEMO, API đặt phòng trả mã 503. Chế độ DEMO cần cấu hình riêng trên máy, xem [hướng dẫn DEMO](docs/booking-demo-local-live.md).
2. Trang `/booking/{id}` gọi view `booking` không tồn tại. Khi bật DEMO, trang này tự chuyển về trang khách sạn nên không bị lỗi.

## 📊 **API ENDPOINTS** (Prefix: `/api`)

### **Public**
```
POST /api/register, /api/login
GET  /api/hotels, /api/hotels/{id}/rooms
GET  /api/locations
GET  /api/payments/vnpay-return (đang đóng, trả 503)
```

### **Auth required** (Bearer token)
```
POST /api/bookings (chỉ hoạt động ở chế độ DEMO)
GET  /api/bookings/my
POST /api/payments/create (đang đóng, trả 503)
GET  /api/invoices/{booking_id}/pdf
POST /api/chat/start, /api/itineraries/generate
```

### **Admin** (`/api/admin/*`)
```
POST /api/admin/login (Customer có role admin)
GET  /api/admin/dashboard, /api/admin/bookings
PUT  /api/admin/bookings/{id}/status
```

Admin và Customer dùng Model `Customer`, với role lần lượt là `admin` và `user`. API Admin yêu cầu `auth:admin`, `AdminMiddleware` và token `admin_token` có ability `admin`. Thông tin giao diện Admin lưu dưới `admin_account`; login/logout không thu hồi phiên của actor còn lại.

Actor Staff đã được loại khỏi source đang hoạt động. Bảng `staff` không còn trên database chính (ghi nhận ngày 11/10/2026); các migration lịch sử vẫn được giữ. Xem [báo cáo loại bỏ Staff](docs/staff-removal.md) và [hiện trạng schema](docs/staff-schema-migration.md).

## 🎨 **Giao diện**
- **Design**: Glassmorphism navbar, responsive mobile-first
- **Colors**: Sky blue (#87CEFA) theme
- **Features**: Toast notifications, dropdowns, mobile hamburger

## 🔮 **TÍNH NĂNG ĐỈNH CAO**
1. **VNPay** đã có phần chống xử lý trùng và kiểm tra chữ ký (chưa mở cho khách)
2. **AI Chatbot** (ChatSession/Message models)
3. **Itinerary AI** tạo lịch trình, hiển thị bản đồ và mở chỉ đường trên Google Maps
4. **PDF Invoice** tự động từ dompdf
5. **Email confirmation** sau khi đặt thành công (tùy cấu hình)

## 📞 **LIÊN HỆ**
**Author**: Nguyen Tran Quoc Anh  
**License**: MIT  
**Demo**: `http://127.0.0.1:8000` (chạy trên máy local)

---

*\"Hệ thống đặt phòng khách sạn thông minh với AI hỗ trợ du lịch Việt Nam\"*

