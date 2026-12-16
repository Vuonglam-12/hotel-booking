# Yêu cầu lịch trình đã chốt

## Bổ sung ngày 11/12/2026 — thông báo khung đặt phòng dễ hiểu, nút Áp dụng luôn có phản hồi

- Người dùng yêu cầu: thông báo đang khó hiểu, hiện dồn dập gây chán; bấm “Áp dụng” mã giảm giá không thấy gì. Cần giao diện dễ dùng, soát lại tất cả.
- **Mỗi lỗi chỉ ghi một chỗ**, ngay dưới ô liên quan, câu ngắn, lời lẽ thân thiện. Chưa điền thì chưa coi là lỗi: mới vào trang chỉ có một dòng “Chọn ngày nhận và trả phòng để xem giá”, bấm là mở lịch. Chỉ thiếu loại phòng thì không nhắc, bấm đặt mới nhắc (như đã chốt).
- Điều chỉnh yêu cầu 02/11: danh sách mục cần sửa chỉ hiện khi có từ 2 lỗi trở lên hoặc không tải được dữ liệu; dưới nút đặt có một dòng bấm tới đúng chỗ.
- Số lượng phòng dùng nút − / +; gõ quá 10 tự về 10, không báo lỗi. Thiếu phòng cho số khách (hoặc chỉ còn ít phòng) có nút sửa một chạm, ví dụ “Chọn 2 phòng”.
- Bấm “Áp dụng” lần nào cũng có trả lời: ô trống thì nhắc nhập mã; chưa chọn ngày/phòng thì nói rõ và có nút “Chọn ngày”/“Chọn phòng”, chọn xong mã tự được trừ. Cách máy chủ tính mã giữ nguyên.

## Bổ sung ngày 11/12/2026 — “Tiện nghi riêng” trong cửa sổ chi tiết phòng

- Người dùng yêu cầu: đoạn tiện nghi viết liền một khối nhìn rối, cần trình bày lại cho đẹp.
- Tiện nghi chia nhóm có biểu tượng (Ban công & tầm nhìn, Phòng tắm, Ăn uống, Giải trí & Internet, Trong phòng, Khác), mỗi món một dòng, trải hết chiều ngang cửa sổ (máy tính 3 cột, điện thoại 1 cột). Câu mô tả dài gập trong “Xem mô tả chi tiết”.
- Chỉ đổi cách hiển thị (`rooms-script.blade.php`, hàm `renderAmenities`): bỏ chữ thừa như “tooltip” và dòng tiêu đề, gộp món trùng; dữ liệu trong DB giữ nguyên.

## Bổ sung ngày 11/12/2026 — một ô chọn loại phòng, nhìn là hiểu

- Người dùng chốt: khung đặt phòng ở trang khách sạn chỉ có **một ô “Chọn loại phòng”**, bấm vào xổ danh sách ngay tại chỗ (tên phòng, giá/đêm, còn mấy phòng; giá rẻ xếp trước). Chọn xong ô hiện tên và giá, bấm lại để đổi. Yêu cầu chung: trình bày dễ hiểu, nhìn không rối.
- Bỏ link “Chọn loại phòng”/“Đổi loại phòng” và các lời nhắc “chưa chọn loại phòng” lặp lại. Chỉ khi bấm đặt mà chưa chọn phòng mới hiện một câu nhắc ngắn và tự mở danh sách. Thẻ phòng có ảnh và cửa sổ chi tiết giữ nguyên.
- Nút trên thẻ phòng đổi từ “Xem chi tiết” thành **“Chọn phòng này”**, bấm là chọn luôn. Xem chi tiết bằng cách bấm ảnh hoặc tên phòng. Nút tô xanh đồng bộ với các nút chính (`hv-button--primary`).
- Khung **Mã giảm giá gập sẵn** (“Chọn hoặc nhập mã”), ai cần thì bấm xổ xuống. Chọn mã dùng được thì tự gập, tiêu đề hiện mã và số tiền giảm; mã lỗi thì giữ mở để đọc lý do.

## Bổ sung ngày 11/12/2026 — voucher riêng cho khách sạn đang giảm giá

- Người dùng chốt: khách sạn đã giảm giá phải **giảm tiếp được bằng voucher riêng**; áp voucher mà giá không đổi là không được. Nguyên nhân khi đó: đơn 600.000 ₫ không đủ điều kiện của cả 3 mã chung.
- Mã giảm giá có thêm ô **“Dùng tại”** trong Admin: mọi khách sạn (như cũ) hoặc một khách sạn. Cột `promotion.hotel_id` (migration `2026_12_11_000004`); máy chủ từ chối mã dùng sai khách sạn.
- Trang khách sạn liệt kê voucher dùng được, bấm là áp; voucher riêng đứng đầu; mã chưa đủ giá trị đơn ghi “Thiếu … ₫”. Điều kiện của 3 mã chung giữ nguyên.
- Ngày 11/12/2026 đã tạo, hạn 31/01/2027, không cần đơn tối thiểu, mỗi tài khoản một lần: `ANANTARA50` (50.000), `LASIESTA100` (100.000), `SIGNATURE50` (50.000), `LERECIT50` (50.000). Sao lưu DB trước đó: `%LOCALAPPDATA%/AUREL/backups/voucher-20261211-ce77d8c55c68/`.

## Bổ sung ngày 11/12/2026 — thẻ loại phòng chỉ hiện một giá

- Người dùng chốt: ở danh sách loại phòng chỉ hiện **một giá**, dạng `600.000 VND/đêm`. Bỏ chữ “/ phòng/đêm (bình quân)” và bỏ dòng tổng “… ₫ / 1 phòng · 1 đêm”. Cửa sổ chi tiết phòng trình bày giống vậy. Khi kỳ ở nhiều đêm có giá khác nhau, số hiện là giá trung bình mỗi đêm; tổng tiền và giá từng đêm vẫn ở khung Chi tiết giá.

## Bổ sung ngày 11/12/2026 — khách sạn giảm giá và trang Ưu đãi mới

- Người dùng chốt: cho một số khách sạn có **giá ưu đãi thật**, khách vẫn **nhập thêm được mã giảm giá**. Trang Ưu đãi có **banner** trên cùng, bên dưới là khách sạn giảm giá trình bày **đơn giản, không màu mè**, rồi đến mã giảm giá dạng voucher có nút Sao chép.
- Admin đặt tại `/admin/promotions` → "Khách sạn giảm giá": chọn khách sạn, % giảm (1–90), từ ngày – đến hết ngày. Mỗi khách sạn một đợt (lưu lại là sửa đợt đó). Bảng mới `hotel_sale` (migration `2026_12_11_000003`).
- Giảm theo **từng đêm lưu trú** nằm trong khoảng ngày, tính trên giá đêm đó (gồm cả phụ thu nếu có). Chỉ `RoomPricingService::quote()` tính giá; mã giảm giá trừ tiếp trên tiền phòng đã giảm. Đơn đã đặt giữ nguyên giá đã lưu.
- Trang khách sạn, trang thanh toán và hóa đơn ghi rõ đã giảm bao nhiêu phần trăm và giá gốc.
- Ngày 11/12/2026 đã đặt sẵn đến hết 31/01/2027: Anantara Hoi An Resort 25%, La Siesta Classic Ma May 20%, The Hanoi Signature Hotel 15%, Le Récit Boutique Đà Lạt 10%. Sao lưu DB trước khi thêm bảng: `%LOCALAPPDATA%/AUREL/backups/hotel-sale-20261211-2c31c572002c/`.
- Đã thử trên MySQL tạm (đặt phòng kèm mã, thanh toán, hóa đơn, Admin thêm/sửa/bỏ, hết hạn, tiếng Anh, điện thoại). Trên DB ứng dụng chỉ thêm bảng và 4 đợt giảm giá, không tạo đơn thử.

## Bổ sung ngày 11/12/2026 — lịch chọn ngày trong Admin và khung nhập file chuyến bay

- Người dùng chốt: **mọi ô chọn ngày trong Admin không dùng lịch mặc định của trình duyệt**, mà dùng lịch giống bên trang khách (2 tháng, CN–T7, hôm nay gạch chân), kích thước vừa phải theo từng giao diện. Chỗ hẹp và điện thoại hiện 1 tháng.
- Dùng chung `admin/partials/compact-picker-script.blade.php` và `compact-picker-styles.blade.php`, nạp trong layout Admin; ô `date`, `datetime-local` mới thêm sẽ tự được gắn. Ô gốc giữ nguyên giá trị `yyyy-mm-dd`, `min`/`max`, `required` và sự kiện `change`. Các thao tác cũ (gõ dd/mm/yyyy, bàn phím, chọn giờ 24h) được giữ; nút xóa chuyển vào trong bảng lịch.
- Khung nhập chuyến bay từ file (`/admin/flights`) trình bày 3 bước, nút chọn file tiếng Việt, bảng giải thích cột và danh sách số hãng/sân bay. Định dạng file và cách kiểm tra phía server không đổi.
- Bản cũ sao lưu tại `%LOCALAPPDATA%/AUREL/backups/admin-datepicker-20261211/`. Đã thử trên MySQL tạm; không ghi DB ứng dụng.

## Bổ sung ngày 11/12/2026 — chữ ở menu dịch vụ phải rõ

- Người dùng thấy hàng menu dịch vụ (Khách sạn, Chuyến bay, Thuê xe…) và ô tìm khách sạn bị mờ, yêu cầu chỉnh cho rõ. Giữ chữ màu đậm, nhãn ô tìm kiếm in đậm; không đổi lại sang xám nhạt. Sau đó người dùng chốt **hàng menu không cần in đậm**, chỉ cần khung nút bo tròn của mục đang chọn rõ (nền trắng, viền đậm, đổ bóng nhẹ). Chỉ sửa `site-shell.css`, `hotel-explore.css` rồi `npm run build`; bố cục giữ nguyên.

## Bổ sung ngày 11/12/2026 — làm lại giao diện và thanh toán Chuyến bay

- Người dùng không hài lòng bản Chuyến bay cũ, nhất là giao diện Admin và khách, yêu cầu làm lại.
- Người dùng chốt: **vẫn dùng lịch thật từ hãng** (bắt buộc link trang chính thức của hãng, thời điểm tra và ô xác nhận đã đối chiếu; website không tự sinh chuyến bay mẫu).
- Người dùng chốt: thanh toán bằng **chuyển khoản QR** như đặt phòng, lấy tài khoản nhận tiền ở trang Cài đặt; chỉ Admin bấm "Đã nhận tiền" thì đơn mới thành Đã thanh toán. **Thay thế** nút thanh toán Demo (24/11), mọi chữ "Demo" trên giao diện Chuyến bay, và hai ghi chú 11/12 "module Chuyến bay vẫn ghi Demo" / "Module Chuyến bay không đổi". Thời gian giữ chỗ vé cũng lấy theo Cài đặt.
- Khách: `/flights` là trang riêng (`flights/search.blade.php`), kết quả dạng thẻ vé, thanh chuyến đã chọn ở đáy màn hình, trang thanh toán có QR + đếm ngược, trang "Vé của tôi". Trang Thuê xe giữ nguyên.
- Admin `/admin/flights`: thẻ số liệu; tab **Đơn đặt vé** (xác nhận tiền, hủy đơn), **Chuyến bay**, **Hãng & sân bay**, **Ngày đã tra**, **Ghép chặng**. Form thêm chuyến chia 4 bước; "Sao chép" sang ngày kế tiếp vẫn bắt dán lại link và xác nhận. Giữ import CSV/JSON.
- Tên nội bộ (`demo_price`, `demo_capacity`, `mode = demo`) giữ nguyên, không migration. Đã bỏ route khách tự trả `pay-demo`.
- Giới hạn cần nhớ: Angel **không tự xuất vé của hãng**. Sau khi nhận tiền, Admin phải tự đặt vé với hãng và báo khách.
- Bản code cũ được sao lưu tại `%LOCALAPPDATA%/AUREL/backups/flights-ui-20261211-d78aa79e3853/`. Đã thử trên MySQL tạm; không ghi DB ứng dụng.

## Bổ sung ngày 11/12/2026 — trang Cài đặt trong Admin

- Người dùng duyệt `/admin/settings` gồm: tài khoản nhận tiền, đổi mật khẩu Admin, banner trang chủ, thời gian giữ phòng, và yêu cầu thêm chế độ sáng/tối cùng chọn màu giao diện.
- Giao diện (sáng/tối/theo máy, màu chủ đạo) chỉ áp dụng cho **Admin**, lưu trong trình duyệt. Chế độ tối dùng bộ lọc đảo màu trên toàn trang, ảnh được đảo lại. Màu quá nhạt tự làm đậm. Trang của khách không đổi.
- Người dùng phản ánh chữ ở chế độ tối bị mờ: đã tăng độ sáng bộ lọc (`brightness(1.3)`, ảnh được bù `brightness(.82)`). Chữ phụ, nhãn và menu phải đọc rõ trên nền tối.
- Tài khoản nhận tiền hiển thị ở trang thanh toán lấy từ cài đặt (mặc định là tài khoản Vietcombank cũ). Đổi ngân hàng hoặc số tài khoản **bắt buộc** tải ảnh QR mới.
- Thời gian giữ phòng chọn 10 phút đến 24 giờ, mặc định vẫn 10 phút (quyết định 31/10), chỉ áp dụng cho đơn tạo sau khi lưu. Module Chuyến bay không đổi.
- Banner trang chủ mặc định **tắt**; chữ do Admin sửa, nút dẫn tới `/offers`.
- Đổi mật khẩu Admin cần mật khẩu hiện tại, đăng xuất các phiên khác.
- Sửa kèm: trang tổng quan và trang Khách hàng vẫn loại thanh toán DEMO khỏi doanh thu, nay tính giống trang Báo cáo doanh thu.
- Database: đã sao lưu vào `%LOCALAPPDATA%/AUREL/backups/settings-20261211-2f4299a772f6/`, chỉ chạy migration `2026_12_11_000002_create_site_setting_table`. Đã thử trên MySQL tạm (đã tắt và xóa) bằng Chrome headless; không chạy bộ kiểm thử tự động.

## Bổ sung ngày 11/12/2026 — bỏ nhãn DEMO ở đặt phòng khách sạn và doanh thu

- Người dùng yêu cầu "bỏ demo, làm thật, sửa lại tên". **Thay thế** quyết định 04/11 về việc tách doanh thu thật/DEMO: `/admin/revenue` không còn ô chọn nguồn thanh toán, mọi thanh toán thành công đủ điều kiện đều tính vào doanh thu (gồm các đơn thử đã tạo trong tháng 10/2026). Thay nút "Xem thanh toán DEMO cả năm" bằng "Xem cả năm".
- Tên hiển thị: phương thức `demo` ghi là "Chuyển khoản QR"; mã hóa đơn/mã thanh toán/tên file từ `AUREL-…` thành `ANGEL-…`; hóa đơn mới không ghi "hóa đơn mô phỏng"; thông báo hủy bỏ chữ DEMO.
- Chỉ đổi phần hiển thị. Giá trị lưu trong DB (`payment_method = demo`, `DEMO_LOCAL_…`, `DEMO-INV-…`), tên class và luồng xử lý giữ nguyên; không sửa dữ liệu. Thanh toán vẫn là khách chuyển khoản theo QR rồi Admin xác nhận tay; **chưa** nối cổng thanh toán tự động.
- Chưa đổi: module Chuyến bay vẫn ghi "Demo" vì giá và số chỗ ở đó là số tự đặt.

## Bổ sung ngày 11/12/2026 — bảng báo cáo doanh thu Admin

- Người dùng yêu cầu "làm cái bảng báo cáo doanh thu". Đã **thêm** vào `/admin/revenue` một bảng dưới các thẻ tổng: gộp theo thời gian (ngày hoặc tháng) hoặc theo khách sạn; cột số giao dịch, tiền trước giảm, giảm giá, thực thu; dòng tổng cộng; nút "Xuất Excel" (file `.csv` UTF-16 phân cách bằng tab). Giữ nguyên các phần cũ, cách tính doanh thu và mặc định "Hôm nay + Thanh toán thực tế" đã chốt 04/11.
- Khi kỳ đang chọn không có số, trang có thêm nút "Xem thanh toán DEMO cả năm" vì hiện toàn bộ thanh toán trong database là DEMO.
- Đã đối chiếu tổng của bảng với tổng cũ trên database thật (chỉ đọc), bấm thử trong Chrome headless trên MySQL tạm (đã tắt và xóa) và mở file xuất ra bằng Excel. Không tạo đơn/thanh toán, không chạy bộ kiểm thử tự động.

## Bổ sung ngày 11/12/2026 — mã giảm giá khi đặt phòng

- Người dùng duyệt làm đủ bốn phần (admin tạo mã, khách nhập mã khi đặt, trang Ưu đãi hiện mã, bỏ giảm giá bịa ở `/deals`) và nhờ tạo sẵn mã. **Thay thế** quyết định 23/11 ở hai điểm: `/offers` không còn chỉ là trang chờ (vẫn hiện "Sắp có" khi không còn mã nào dùng được), và `/deals` được sửa. Menu điện thoại bỏ nhãn "Sắp có" cạnh Ưu đãi.
- Quy tắc: giảm theo % (có thể đặt mức tối đa) hoặc số tiền; đơn tối thiểu, ngày bắt đầu/hết hạn, tổng số lượt, tùy chọn chỉ lần đặt đầu. Mỗi tài khoản dùng một mã một lần, mỗi đơn một mã, khách luôn trả ít nhất 1.000đ. Đơn hủy hoặc hết hạn giữ phòng trả lại lượt. Mức giảm được chốt theo đơn (`booking_promotion`); sửa mã không đổi đơn cũ. Mã không xóa, chỉ tạm dừng.
- Máy chủ tự tính giá và mức giảm (`PromotionService`), không tin số từ trình duyệt. `booking.total_price` và thanh toán là số **sau giảm**; hóa đơn ghi `subtotal`, `discount`, `total`. Tổng giá từng đêm trừ mức giảm phải đúng bằng tổng đơn.
- Quản lý tại `/admin/promotions` (menu "Ưu đãi & Deal"). Mã ban đầu: `WELCOME10` (10%, tối đa 200.000đ, lần đặt đầu, đến 30/06/2027), `TET2027` (15%, tối đa 300.000đ, đơn từ 1.500.000đ, 100 lượt, đến 28/02/2027), `ANGEL150` (150.000đ, đơn từ 1.000.000đ, 200 lượt, đến 31/03/2027).
- `/deals` không còn phần trăm ngẫu nhiên, giá gạch ngang, đồng hồ đếm ngược, nhãn "Tiết kiệm X%" hoặc voucher viết cứng. Không thêm lại số giảm không lấy từ mã thật.
- Database: đã sao lưu vào `%LOCALAPPDATA%/AUREL/backups/promotions-20261211-77e5066e8965/`, chỉ chạy migration `2026_12_11_000001_create_promotion_tables` (các migration cũ đang chờ vẫn không chạy), rồi thêm ba mã.
- Sửa kèm: trên màn hình ≤520px, nút VIE / US chuyển vào menu ☰ vì để trên thanh đầu trang làm ô tìm kiếm bị bóp mất khi đã đăng nhập.
- Đã kiểm tra trên MySQL tạm nạp bản sao dữ liệu (đã tắt và xóa): tạo/sửa/tạm dừng mã, đặt có và không có mã, thanh toán, hóa đơn, PDF, lượt dùng, giao diện trong Chrome headless. Không tạo đơn trong database thật, không chạy bộ kiểm thử tự động.
- Còn lại, chưa sửa: ảnh banner `/deals` (`image/deal1.png`, `deal2.png`, `deal3.jpg`) không tồn tại từ trước.

## Bổ sung ngày 11/12/2026 — xem website trên điện thoại

- Người dùng muốn mở website trên điện thoại. Cấu hình nằm ngoài project: `C:/laragon/etc/apache2/sites-enabled/01-angel-mobile.conf`; truy cập bằng `http://<IP Wi-Fi của máy>/` khi điện thoại cùng mạng, sau khi Reload Apache. File này cũng chặn tải `.env` và `.git` qua web (trước đó `.env` tải được qua địa chỉ IP). Tắt: xóa file rồi Reload.
- Mở bằng IP không phải "secure context" nên `crypto.randomUUID` và `navigator.clipboard` không có; đã thêm phương án thay thế ở vé máy bay, chia sẻ lịch trình và sao chép mã ưu đãi. Giữ phương án này khi sửa các file đó.
- Đặt phòng DEMO vẫn chỉ nhận từ chính máy chạy web (`LocalBookingDemo::assertRequest`), không nới giới hạn này. Đăng nhập Google không dùng được qua địa chỉ IP.
- Đã kiểm tra: giả lập màn hình 375px (tiếng Việt) và 360px (tiếng Anh) không tràn ngang; cấu hình chạy thử trên Apache tạm. **Chưa thử trên điện thoại thật.**

## Bổ sung ngày 11/12/2026 — ngôn ngữ VIE / US phía khách và dọn tài liệu

- Giao diện khách có nút **VIE / US** (đầu trang, trang tài khoản, trang đăng nhập). Mặc định vẫn tiếng Việt; lựa chọn lưu ở `localStorage.angel_lang`, hoặc mở bằng `?lang=en` / `?lang=vi`. Không đổi nội dung Admin, backend hoặc database.
- Dịch ngay trên trình duyệt bằng từ điển `public/js/i18n/en-*.js` và bộ máy `angel-i18n.js`. Khi thêm chữ mới trên giao diện khách, thêm câu tiếng Anh vào file từ điển tương ứng. Phần không được dịch đặt `data-no-translate`. Nội dung từ database (mô tả khách sạn, đánh giá, bài viết, tên thành phố), PDF và email giữ tiếng Việt.
- Dữ liệu trong `docs/validation` được gom vào `catalog/`, `experiences/`, `rooms/`; mục lục và phần đính chính ở [docs/validation/README.md](validation/README.md). Thêm file mới phải đặt đúng thư mục con và ghi vào mục lục. Không xóa file dữ liệu hay sửa JSON bằng chứng cũ.
- Đã sửa nội dung sai trong `README-VI.md` (thanh toán thật đang đóng, chỉ hỗ trợ MySQL, trùng mốc migration không phải lỗi, tên biến VNPay) và thay `README.md` mẫu của Laravel bằng phần giới thiệu dự án.
- Tiện nghi khách sạn, tiện nghi phòng và kiểu giường trong database được dịch qua `en-amenities.js`; thêm tiện nghi mới thì bổ sung vào file này.
- Đã kiểm tra trên trình duyệt headless ở chế độ US: các trang công khai, trang chủ, chi tiết khách sạn (cả hộp chi tiết phòng), khuyến mãi, chuyển VIE ↔ US; trang tài khoản dùng phản hồi API giả, không đăng nhập thật. Chữ tiếng Việt còn lại là dữ liệu từ database. Sau khi chuyển thư mục, 28 file dữ liệu giữ nguyên nội dung và mọi đường dẫn trỏ đúng. Không chạy PHPUnit, không ghi database.
- Phát hiện, chưa sửa: `/dashboard` báo `ReferenceError: refreshNotifications is not defined` (đã có từ trước, `resources/views/Dashboard.blade.php:1874`).

## Bổ sung ngày 27/11/2026 — người dùng yêu cầu nhập tay từ lịch công khai, gửi ảnh ví dụ

- Người dùng yêu cầu tiếp tục nhập thủ công từ thông tin chuyến bay công khai thay vì chờ API/mã nguồn mở. API không phải điều kiện bắt buộc của nhập tay; vẫn giữ yêu cầu đủ số hiệu, tuyến, ngày giờ, nguồn hãng đã đọc và `checked_at`, không suy lịch hoặc tự điền giá/chỗ.
- Ảnh ví dụ có vẻ là kết quả SGN → PQC ngày 08/03/2027, có hai dòng Vietnam Airlines **05:40–06:40** và **20:40–21:40**; đây chỉ là quan sát từ ảnh người dùng, chưa phải chuyến đã được đối chiếu nguồn hãng. Ảnh không hiển thị số hiệu chuyến hoặc URL. Đã hỏi người dùng ảnh chỉ minh họa hay muốn nhập đúng tuyến/ngày trong ảnh, và xin URL/phần chi tiết có số hiệu; chưa coi ngày/tuyến này là thay thế phạm vi HAN ↔ SGN đã chốt.
- Kiểm tra trang tuyến SGN → PQC chính thức có bảng giá theo ngày, nhưng phần đọc được không có số hiệu/giờ theo ngày để đối chiếu ảnh. Các PDF ưu đãi có liệt kê mã chuyến không đủ để ghép mã vào giờ trong ảnh; lịch mùa 2018–2020 không được dùng cho năm 2026/2027. Không nhập bản ghi thiếu định danh hoặc gắn URL trang giá làm nguồn cho giờ chưa xác minh.
- API meta hiện đã có VN (ID 1), SGN (ID 2), PQC (ID 7), cả hai sân bay UTC+07; không cần thêm danh mục cho hai dòng Vietnam Airlines. Chưa ghi chuyến khi còn thiếu số hiệu/nguồn và đang chờ xác định phạm vi ảnh. Giới hạn sức chứa Demo NOT NULL đã ghi trước vẫn chưa được người dùng thay đổi; không tự gán giá/chỗ hoặc sửa schema.

## Xác minh ngày 27/11/2026 — nguồn Vietnam Airlines để hiển thị tự động

- Người dùng nhắc lại mục tiêu lấy lịch thật vào hệ thống và hỏi có nguồn mở để tự hiện thay cho nhập tay. Chưa hoàn thành nhập lịch; việc đọc được website không chứng minh đã lấy được dữ liệu chuyến. Không đánh đồng mã nguồn mở, dữ liệu mở, tài liệu API công khai và quyền gọi API.
- Đọc trực tiếp [NDC Information Hub chính thức](https://www.vietnamairlines.com/vn/en/agency-and-partner/NDC) ngày 27/11/2026. Hãng công bố **Direct NDC API**, nền tảng đại lý và kết nối qua aggregator; khả năng Shopping có `AirShopping`, `OfferPrice`, thông báo có thay đổi lịch. FAQ yêu cầu liên hệ nhóm NDC để xin sandbox bằng thông tin doanh nghiệp/phạm vi tích hợp; quyền thử nghiệm không tự cấp quyền production. Liên hệ công khai: `Distribution.drc@vietnamairlines.com`, `Reservation.drc@vietnamairlines.com`. Không tự gửi thư hoặc đăng ký thay người dùng.
- Trang hãng dẫn tới [cổng tài liệu API](https://apitest.vna.vn/portal/product/13/api/10), nhưng công cụ web không đọc được nội dung cổng (0 dòng); liên kết hướng dẫn là DOCX công khai mà công cụ web không đọc trực tiếp. Chưa xác minh endpoint, hợp đồng xác thực, schema payload, quyền truy cập hoặc chi phí. Không viết connector bằng cách đoán API, không coi tên miền apitest/sandbox là nguồn lịch thật, không coi kết quả AirShopping rỗng là bằng chứng hãng không khai thác chuyến.
- Chưa tìm thấy API lịch Vietnam Airlines miễn phí/không cần cấp quyền hoặc bộ dữ liệu lịch từng ngày có giấy phép mở trong các tài liệu chính thức đã tra. Đây là kết quả tìm kiếm có giới hạn, không khẳng định hãng không có API: **kênh NDC đã được hãng công bố**. Cần quyền truy cập/tài liệu tích hợp phù hợp trước khi xác nhận tự động lấy và hiển thị lịch thật.
- Code hiện có khung `OfficialScheduleSource`, lệnh `flights:sync --days=7` và Scheduler dự kiến mỗi 15 phút; `official_adapter=null`, chưa có lớp kết nối Vietnam Airlines. Chưa xác minh Scheduler Windows đang chạy. Không bật đồng bộ rỗng, không sửa schema/luồng hoặc ghi lịch giả; lần này chỉ xác minh tài liệu và đọc code, không nhập chuyến.

## Kiểm tra ngày 27/11/2026 — tra lịch Vietnam Airlines để nhập từ nguồn chính thức

- Người dùng yêu cầu tra hệ thống hãng rồi nhập lịch, lấy Vietnam Airlines làm ví dụ. Tiếp tục phạm vi đầu tiên **VN, HAN ↔ SGN, 27/11–03/12/2026**; không tạo lịch mùa, tự suy ngày hoặc đổi sang dữ liệu giả để lấp kết quả trống.
- **Đã xác minh truy cập trang, chưa xác minh lịch chuyến:** đọc được [Lịch bay & Mạng đường bay](https://www.vietnamairlines.com/vn/vi/plan-book/timetable-routemap) và [Trạng thái chuyến bay](https://www.vietnamairlines.com/vn/vi/flightstatus) bằng công cụ web và HTTPS GET thông thường. Kiểm tra trực tiếp cuối lần lượt lúc **2026-11-27T03:41:00.0665965Z** và **2026-11-27T03:41:01.8305537Z**. Trang lịch đọc được phần mạng đường bay; trang trạng thái có component động. Cả hai phản hồi đọc được không có dòng lịch đúng ngày với số hiệu/giờ đi/giờ đến, không có liên kết PDF lịch để nhập. Không coi ngày hiện tại trong script, giá vé quảng bá hoặc tần suất/lịch mùa là bằng chứng một chuyến cụ thể. Không khẳng định bị chặn hoặc cần đăng nhập; giới hạn lần này là không đọc được kết quả tra ngày của phần động bằng công cụ hiện có.
- **Kết quả: 0 chuyến mới, 0 ngày checked/no_flights mới.** Không ghi giá/chỗ Demo; không sửa schema hoặc tự gán 0 cho sức chứa chưa cấu hình. Chỉ đọc DB; mọi lần nhập đủ nguồn sau này vẫn phải qua `FlightCatalog`. Chưa hoàn tất mục tiêu nhập lịch thật. Cần tệp xuất lịch có ngày do hãng cung cấp hoặc API chính thức được cấp quyền để tiếp tục nếu phần tra cứu động vẫn không đọc được.
- Audit lúc **2026-11-27T03:41:40+00:00**: 2 hãng/26 sân bay, 0 chuyến/0 ngày đã tra/0 đơn/0 thanh toán; hash và số bản ghi trước/sau của mười bảng Flights không đổi, 0 nhóm chuyến trùng. Chạy `FlightSearch::search()` thật đủ **14 lượt (7 ngày × 2 chiều)**, lọc VN: tất cả `unresearched`, 0 kết quả/0 coverage. Không chạy lại bộ test vì không sửa logic. Hồ sơ nguồn/thời điểm, hạn chế và audit: `docs/data/flight-vietnam-airlines-review-2026-11-27.json`.

## Bổ sung ngày 27/11/2026 — thêm ảnh logo hãng bay

- Người dùng yêu cầu chỉ lấy ảnh logo và gắn lên giao diện, nêu thêm **Sun PhuQuoc Airways, Hàng không Việt Nam, Vietravel Airlines…**. Hàng không Việt Nam dùng logo **Vietnam Airlines** đã có, không tạo thương hiệu trùng. Bổ sung ảnh **Sun PhuQuoc Airways (9G), Vietravel Airlines (VU), Bamboo Airways (QH), Pacific Airlines (BL)**, cùng VN/VJ thành sáu logo trong hàng Hãng bay tại `/flights`. Giữ kiểu chỉ hiện ảnh trong hàng này, tên vẫn có cho trình đọc màn hình; các màn hình chi tiết/đơn/Admin giữ cách hiện tên cũ.
- Tải nguyên ảnh từ Wikimedia Commons về `public/image/airlines/`, không vẽ lại, đổi màu hay gắn ảnh từ xa. Nguồn từng tệp, ngày kiểm tra và tên hiển thị nằm trong `flights.airline_logos`: [Sun PhuQuoc Airways](https://commons.wikimedia.org/wiki/File:Sun_PhuQuoc_Airways_(SPA)_logo.svg), [Vietravel Airlines](https://commons.wikimedia.org/wiki/File:Vietravel_Airlines_Logo.png), [Bamboo Airways](https://commons.wikimedia.org/wiki/File:Bamboo_Airways_Logo.svg), [Pacific Airlines](https://commons.wikimedia.org/wiki/File:Pacific_Airlines_(_BL_-_PIC_)_Logo.svg). Đây là nguồn tệp logo công khai, không phải nguồn lịch bay.
- `AirlineBrand::displayBrands()` ghép logo đã cấu hình với hãng đang có theo mã, ưu tiên dữ liệu hãng hiện tại và không lặp logo. API Customer bổ sung `airline_brands` chỉ để hiển thị; `airlines` vẫn là danh mục DB thật dùng cho bộ lọc. Không thêm hãng vào DB, không tự tạo URL đặt vé, lịch, giá/chỗ hay trạng thái ngày đã tra. Khi một hãng được thêm đúng quy trình danh mục sau này, các vị trí logo hiện có tự dùng ảnh theo cấu hình.
- Giữ nguyên nguồn lịch/validation, công thức giá, giữ chỗ/thanh toán, danh mục sân bay và bản sửa focus tìm sân bay. Kiểm tra hồi quy gallery không ghi/thêm hãng vào DB, không trùng VN và không làm hãng chỉ có ảnh xuất hiện trong bộ lọc.
- Kết quả kiểm tra: PHPUnit Flights Customer trên schema MySQL test riêng qua **34 test / 277 assertion**. API thật trả **6 logo**, vẫn **2 hãng trong danh mục và 26 sân bay**; `/flights` và cả sáu URL ảnh trả HTTP 200, đúng MIME PNG/SVG, script có phiên bản chống cache cũ. PHP/JS hợp lệ; SVG mới đọc XML thành công, chỉ tham chiếu màu/gradient nội bộ. Chưa kiểm tra trực quan trong trình duyệt; không thử lại các lệnh trình duyệt đã bị từ chối trước đó.

## Sửa ngày 27/11/2026 — viền focus ô tìm sân bay bị chồng

- Theo ảnh lỗi người dùng gửi, input tìm sân bay nhận thêm outline hình chữ nhật từ quy tắc `:focus-visible` chung của design system, chồng lên viền bo góc của khung tìm kiếm. Tăng độ ưu tiên CSS chỉ cho input trong bộ chọn sân bay, bỏ border/outline/box-shadow riêng ở trạng thái thường và focus; giữ dấu focus xanh bằng `:focus-within` của cả khung để bàn phím vẫn nhận biết vị trí nhập.
- Input dùng flex, min-width 0 và padding/chiều cao rõ ràng để chữ, icon tìm và nút xóa native cùng nằm trong khung, không tràn. Font input trên màn hình hẹp là 16px để hạn chế tự zoom khi nhập trên điện thoại. Giữ nguyên tìm kiếm, lựa chọn, lịch sử, bàn phím và các form khác; chỉ sửa CSS của component này.

## Bổ sung ngày 27/11/2026 — bốn sân bay tại Nhật Bản, Hàn Quốc và Trung Quốc

- Người dùng yêu cầu thêm khoảng 3–4 sân bay ở Nhật/Hàn/Trung. Đã bổ sung **4 sân bay tổng cộng** qua `FlightCatalog::catalog('airports', ...)` trong một transaction: **NRT — Narita, Tokyo, Nhật Bản; HND — Haneda, Tokyo, Nhật Bản; ICN — Incheon, Seoul, Hàn Quốc; PVG — Phố Đông/Pudong, Thượng Hải, Trung Quốc**. Danh mục từ 22 lên **26**, giữ nguyên toàn bộ sân bay/ID/liên kết cũ. Tokyo và Seoul là nhãn điểm đến phục vụ khu vực đô thị, không coi vị trí hành chính của Narita/Incheon là trung tâm hai thành phố.
- Đối chiếu tên/mã tại [danh mục sân bay của Vietnam Airlines](https://www.vietnamairlines.com/nl/en/travel-information/check-in/online-check-in/airports-allow-online-check-in), thêm [nguồn Nhật Bản](https://www.vietnamairlines.com/en-sg/flights-to-japan). Múi giờ từ [IANA](https://data.iana.org/time-zones/tzdb/zone1970.tab): NRT/HND `Asia/Tokyo` (+09), ICN `Asia/Seoul` (+09), PVG `Asia/Shanghai` (+08), kiểm tra UTC offset thực tế bằng Carbon. Hồ sơ nguồn: `docs/data/flight-airports-international-2026-11-27.json`, đọc lúc **2026-11-27T02:39:53+00:00**.
- Không đổi schema để thêm cột quốc gia. Bổ sung cấu hình `flights.airport_countries` cho 22 mã VN, hai mã JP, ICN/KR và PVG/CN; `FlightCatalog::meta()` thêm `country_code/country_name` chỉ khi đọc, không ghi lại bản ghi sân bay. Mã chưa có ánh xạ trả quốc gia NULL và hiển thị trung tính, không tự gán Việt Nam theo múi giờ. Luồng nhập/sửa danh mục, lịch, giá/chỗ, đơn và thanh toán giữ nguyên.
- Bộ chọn sân bay có nhóm “Điểm đến quốc tế”, hiển thị đúng thành phố/quốc gia; tìm `Tokyo` trả riêng Narita và Haneda với ID khác nhau, hỗ trợ `Nhật Bản`, `Hàn Quốc`, `Seoul`, `Thượng Hải`, `Shanghai`, `Pudong` và mã IATA. Khi gõ trọn tên quốc gia, ưu tiên lọc đúng quốc gia để “Hàn Quốc” không khớp nhầm chữ HAN và “quốc tế” của sân bay Việt Nam. Lịch sử chọn, bàn phím, đổi chiều và chặn trùng sân bay tiếp tục dùng được.
- Mục **Phổ biến tại Việt Nam** lọc theo `country_code=VN`, giữ **22 điểm đến + 42 gợi ý trong nước**; không đưa Tokyo/Seoul/Thượng Hải vào danh sách Việt Nam. Tất cả 26 sân bay vẫn chọn được ở cả ô đi và đến. Không tạo lịch bay, giá/chỗ hoặc đánh dấu ngày đã tra cho các sân bay mới.
- Công cụ dữ liệu hiện có nhận `--international` để chọn hồ sơ quốc tế và báo cáo riêng, kiểm tra offset theo từng mã và ngày tìm kiếm theo múi giờ nơi đi. Đã chạy audit rồi `php tools/apply-flight-airport-catalog.php --international --apply`: **thêm 4, tổng 26, không trùng mã, 4 lượt search hợp lệ trả trạng thái chưa có lịch, các sân bay cũ và bảng Flights khác giữ nguyên**. API `/api/flights/meta` trả VN=22, JP=2, KR=1, CN=1. Bằng chứng: `storage/app/flight-airports-international-2026-11-27-apply.json`.
- Kiểm tra: `node tests/Frontend/flight-airport-picker.check.cjs` qua **50 ca**; PHPUnit riêng Flights Customer qua **33 Feature test / 265 assertion**, gồm metadata quốc gia không ghi DB và ca Nhật đã sang ngày mới trong khi Việt Nam vẫn hôm trước. Giữ các ca UI/search/quote/giữ chỗ đồng thời/pay/cancel đã có; kiểm tra cú pháp PHP/JS và dữ liệu meta thực tế. Chưa chạy trình duyệt, không thử lại các lệnh đã bị từ chối ở các lượt trước.

## Bổ sung ngày 27/11/2026 — tìm sân bay và Phổ biến tại Việt Nam theo mẫu giao diện

- Người dùng gửi hai ảnh tham khảo Traveloka và yêu cầu cải tiến giao diện/logic chọn sân bay, thêm các địa điểm phổ biến Việt Nam. Giữ màu xanh Angel, một chiều/khứ hồi, Số khách, hạng ghế, lịch ngày, logo chỉ hiển thị ảnh trong hàng Hãng bay và toàn bộ luồng search/quote/hold/pay đã chốt.
- Customer `/flights` dùng hai ô sân bay nối cùng khung, tên điểm đến/mã IATA/tên sân bay và nút đổi chiều; bảng tìm kiếm mở dưới ô, cuộn danh sách và vừa khung điện thoại. Tìm tên sân bay, thành phố, mã IATA, không phân biệt dấu/hoa thường và hỗ trợ tên quen như Sài Gòn/TPHCM, Nha Trang, Đà Lạt, Quảng Ninh; cho gõ liền như `danang`, `donghoi`, `condao`. Chỉ chốt lựa chọn từ danh mục API, vẫn gửi ID sân bay thật qua hai select `origin/destination` giữ nguyên để tương thích backend.
- Danh sách có nhóm “Bạn vừa chọn” từ lựa chọn thật trên thiết bị, tối đa sáu mã, loại mã đã mất khỏi danh mục, không tạo lịch sử giả. Lưu riêng key `angel.flight.airports.v1`, xóa lịch sử chỉ xóa key đó; localStorage bị chặn hoặc dữ liệu lỗi vẫn chọn sân bay được. Không đổi dữ liệu tài khoản hoặc lưu lịch bay/đơn vào lịch sử này.
- Hỗ trợ mũi tên, Home/End, Enter chọn, Esc/đóng/bấm ngoài/Tab ra ngoài; có nhãn dialog/listbox/combobox và trạng thái phù hợp trình đọc màn hình. Bỏ chọn điểm đang dùng ở chiều đối diện; form và backend tiếp tục kiểm tra khác sân bay. Tìm chữ chưa chọn không thay ID hay xóa kết quả hiện tại; chốt sân bay/đổi chiều/gợi ý mới sẽ bỏ kết quả và quote cũ. Nút đổi chiều đồng bộ nhãn và múi giờ nhưng giữ ngày/Số khách/hạng ghế. Ba bảng sân bay/ngày/khách không mở chồng nhau; lỗi sân bay đưa focus về nút chọn nhìn thấy.
- Thêm phần “Phổ biến tại Việt Nam” gồm ba tab có thao tác thật: **Các điểm đến** (22 sân bay hiện có), **Từ Hà Nội** (21 gợi ý khác HAN), **Từ TP.HCM** (21 gợi ý khác SGN). Tổng hiện tại **22 điểm đến + 42 gợi ý**, danh sách nhiều cột trên máy tính và một cột trên điện thoại, tự lấy ID/mã/tên từ danh mục hiện hành. Đây là lựa chọn biên tập để điền form, không dùng thống kê lượng khách giả, không khẳng định tuyến đang khai thác, có vé hoặc bay thẳng; trang hướng dẫn chọn ngày để tra lịch. Không thêm tab xe buýt/khách sạn hoặc liên kết quốc tế chưa có dữ liệu chỉ để giống ảnh.
- Bấm hành trình điền cả hai sân bay; bấm điểm đến giữ nơi đi nếu khác, nếu trùng thì xóa nơi đi và yêu cầu chọn lại. Giữ ngày và nhóm khách, cuộn về form và focus ngày đi/nơi đi phù hợp; không tự đặt vé hoặc tự tìm khi chưa chọn ngày. Danh mục mới thêm sau này tự xuất hiện; gợi ý hub chỉ hiện khi hub có trong API. Không ghi DB trong nhiệm vụ giao diện này.
- Các file Customer liên quan: `resources/views/transport/airport-picker.blade.php`, `resources/views/flights/popular.blade.php`, `resources/views/transport/index.blade.php`, `public/css/flight-airport-picker.css`, `public/js/flight-airport-picker.js`, tích hợp trong `customer-transport.js` và `customer-flights.js`. Thuê xe tiếp tục dùng form và lịch cũ, không nạp module sân bay.
- Kiểm tra: `node tests/Frontend/flight-airport-picker.check.cjs` qua **39 ca**, chạy script thật trong DOM/API giả lập ngay trong tiến trình Node (không tạo tiến trình con, không gọi mạng/DB). Có ca tích hợp script transport thật để xác nhận swap giữ ngày/Số khách và đóng qua lại các bảng chọn. `php vendor/phpunit/phpunit/phpunit -c phpunit.flights-customer.xml` qua **31 Feature test / 239 assertion** trên MySQL test độc lập, gồm hai ca Blade/ARIA mới và các ca search/quote/giữ chỗ đồng thời/thanh toán/hủy cũ. JS/CSS đã kiểm tra cú pháp; GET `/flights` và `/car-rentals` HTTP 200, trang xe không có module sân bay. Chưa kiểm tra tương tác/ảnh chụp bằng trình duyệt; không chạy lại các lệnh Chrome hoặc bộ Node tạo tiến trình con đã bị từ chối trước đó.

## Bổ sung ngày 27/11/2026 — mở rộng danh mục sân bay

- Người dùng yêu cầu thêm nhiều sân bay vì trước đó chỉ có Nội Bài và Tân Sơn Nhất. Đã thêm **20 sân bay tại Việt Nam**, nâng danh mục lên **22**, qua `FlightCatalog::catalog('airports', ...)` trong một transaction; giữ nguyên ID/tên/múi giờ và liên kết của HAN/SGN.
- Mã bổ sung: **DAD, CXR, PQC, HUI, HPH, VCA, DLI, UIH, BMV, PXU, VII, VDH, THD, VCL, VDO, DIN, VCS, VKG, CAH, TBB**. Tương ứng Đà Nẵng, Cam Ranh/Nha Trang, Phú Quốc, Phú Bài/Huế, Cát Bi/Hải Phòng, Cần Thơ, Liên Khương/Đà Lạt, Phù Cát/Quy Nhơn, Buôn Ma Thuột, Pleiku, Vinh, Đồng Hới, Thọ Xuân/Thanh Hóa, Chu Lai, Vân Đồn/Quảng Ninh, Điện Biên, Côn Đảo, Rạch Giá, Cà Mau và Tuy Hòa. Trường `city` là nhãn điểm đến phục vụ tìm kiếm, không khẳng định ranh giới hành chính hiện hành.
- Đối chiếu mã/tên từ [danh mục Vietnam Airlines tiếng Việt](https://www.vietnamairlines.com/vn/vi/plan-book/travel/travel-guide/cac-san-bay-o-viet-nam) và [tiếng Anh](https://www.vietnamairlines.com/us/en/plan-book/travel/travel-guide/airport-in-vietnam). Bảng tiếng Việt ghi nhầm HPH cho Chu Lai; đã đối chiếu [trang riêng của Chu Lai](https://www.vietnamairlines.com/vn/vi/plan-book/travel/travel-guide/san-bay-chu-lai) và bản tiếng Anh, dùng đúng **VCL**, còn HPH là Cát Bi. Hai bản phân loại Phù Cát khác nhau nên giữ tên trung tính “Sân bay Phù Cát”. Không thêm sân bay quân sự hoặc dự kiến xây dựng.
- Múi giờ theo [IANA](https://data.iana.org/time-zones/tzdb/zone1970.tab): dùng `Asia/Bangkok` cho các điểm phía Bắc (HPH, VII, VDH, THD, VDO, DIN), `Asia/Ho_Chi_Minh` cho các điểm còn lại; kiểm tra tất cả UTC+07 trong kỳ hiện tại, cùng cách chia miền của HAN/SGN đã có.
- API meta chung đã trả đủ 22 sân bay; hai ô Sân bay đi/Sân bay đến Customer và danh mục Admin tự lấy danh sách này, không cần thay luồng hoặc bố cục. Không tự tạo lịch bay, ngày đã tra, giá/chỗ hay đơn thử trong DB ứng dụng.
- Đã kiểm tra **0 mã trùng**, 20 lượt search dùng sân bay mới → HAN đều chấp nhận ID/múi giờ và hiện đúng `unresearched` khi chưa nhập lịch; dữ liệu các bảng Flights khác và toàn bộ sân bay cũ đối chiếu giữ nguyên. Bộ `php tools/check-flight-module.php` qua **51 ca** trên MySQL test riêng. Không thêm bộ test cho thay đổi dữ liệu có thể hoàn tác.
- Hồ sơ nguồn và 20 bản ghi: `docs/data/flight-airports-2026-11-27.json`, thời điểm đối chiếu **2026-11-27T02:18:06+00:00**. Công cụ riêng `tools/apply-flight-airport-catalog.php` mặc định audit, `--apply` thêm bản ghi còn thiếu qua service, không ghi đè sân bay có sẵn; apply khác ngày phải xác minh lại nguồn. Bằng chứng trước/sau, danh mục và từng lượt search: `storage/app/flight-airports-2026-11-27-apply.json`.

## Kiểm tra tiếp ngày 27/11/2026 — yêu cầu thêm chuyến Vietjet Air

- Người dùng yêu cầu thêm chuyến cho Vietjet Air đã có trong danh mục. Giữ điều kiện nguồn hãng theo ngày, không tự tạo giờ/số hiệu hoặc đổi ngày từ lịch cũ; không tự chuyển sang dữ liệu Demo.
- Audit DB lúc **2026-11-27T02:04:40+00:00** xác nhận VJ có logo, nhưng toàn module vẫn 0 chuyến/0 ngày đã tra. Search lọc VJ/HAN–SGN cho 27/11–03/12 đều `unresearched`, không thay dữ liệu ứng dụng.
- Đọc lại trang [Lịch bay căn cứ](https://www.vietjetair.com/vi/pages/lich-bay-can-cu-1785297706639) và bản SEO: danh sách ngày đọc được vẫn kết thúc ở 26/11. Đã mở và tải được [PDF nội địa 26/11](https://www.vietjetair.com/cdn/0-document/lbcc/112026/lbcc-dom-26nov.pdf), đúng PDF 392.978 byte, có tiêu đề kỳ 26/11–27/11 và ghi giờ địa phương. Các dòng ngày 27 đọc được là chuyến rạng sáng đã qua khi kiểm tra; không coi tiêu đề kỳ là bằng chứng cho những chuyến khác trong ngày 27. Không chép lịch 26 sang 27 hoặc bảy ngày sau.
- Kiểm tra thêm URL ứng viên `https://www.vietjetair.com/cdn/0-document/lbcc/112026/lbcc-dom-27nov.pdf` (suy đường dẫn công khai từ tên file ngày 26, chưa có liên kết trong chỉ mục): công cụ web không đọc được, tải trực tiếp trả HTML 10.460 byte thay vì PDF. Không coi URL này là nguồn đã xác minh, không nhập dữ liệu từ đó; xóa file tải không đúng định dạng. Đây không phải xác nhận hãng không có chuyến.
- Chưa tìm được lịch cho chuyến sắp khởi hành đủ căn cứ để nhập: **0 chuyến mới, không đánh dấu checked/no_flights, không ghi giá/chỗ hoặc sửa code/schema/luồng**. Giới hạn `demo_capacity` không nhận NULL đã nêu ở báo cáo trước vẫn giữ; không tự gán 0 khi chưa có quyết định mới. Không chạy lại các bộ test vì lần này không thay logic; dùng audit/search thực tế chỉ đọc.

## Bổ sung ngày 27/11/2026 — chỉ hiện logo trong hàng Hãng bay

- Theo ảnh người dùng gạch đỏ, bỏ phần tên chữ cạnh logo Vietjet Air và Vietnam Airlines trong hàng Hãng bay trên trang Customer `/flights`. Chỉ chỉnh riêng hàng này; giữ hai logo và nhãn “Hãng bay”. Tên vẫn có cho trình đọc màn hình; hãng thiếu/lỗi ảnh vẫn hiện mã và tên. Tên hãng ở kết quả, chi tiết, đơn vé và Admin giữ nguyên.

## Bổ sung ngày 27/11/2026 — logo Vietjet Air

- Người dùng yêu cầu hãng đã thêm cũng có logo riêng như Vietnam Airlines, sau đó nhấn mạnh chỉ lấy ảnh logo và gắn vào hệ thống. Áp dụng cho Vietjet Air (`VJ`) đã có trong danh mục; không tự thêm hãng khác.
- Dùng nguyên ảnh PNG logo Vietjet Air tại [Wikimedia Commons](https://commons.wikimedia.org/wiki/File:VietJet_Air_logo.png), [file gốc](https://upload.wikimedia.org/wikipedia/commons/8/8d/VietJet_Air_logo.png). Trang mô tả ghi tác giả VietJet Air và nguồn ảnh từ website hãng. Đây là bản sao công khai, không khẳng định đã tải trực tiếp từ website hãng hiện hành. Không vẽ lại hoặc đổi màu logo.
- Lưu tại `public/image/airlines/vietjet-air.png`, thêm cấu hình `flights.airline_logos.VJ`, biến thể `on-light` dùng khung trắng có sẵn. Tái sử dụng `AirlineBrand::decorate()` và component chung để hiển thị ở Customer, chi tiết hành trình, đơn vé/thanh toán và danh mục/lịch bay Admin. Giữ logo VN, fallback mã/tên khi thiếu hoặc lỗi ảnh, không sửa dữ liệu chuyến/đơn/snapshot hay luồng đã chốt.
- Test fallback logo dùng cấu hình logo trống riêng trong DB test, để bổ sung asset thật không làm mất kiểm tra tình huống thiếu logo.
- Đã kiểm tra file 337×67, 24.021 byte, SHA-1 khớp file nguồn; HTTP ảnh local trả 200/image/png. API `/api/flights/meta` trả URL logo VJ và giữ URL/biến thể VN. Test fallback riêng qua 1 ca/25 assertion trên MySQL test độc lập; không chạy thêm bộ kiểm thử không liên quan hoặc trình duyệt.

## Bổ sung ngày 27/11/2026 — thêm hãng và xác minh dữ liệu lịch bay từ nguồn hãng

- Phạm vi chỉ dữ liệu/danh mục; mọi ghi DB ứng dụng phải qua `FlightCatalog::catalog/save/check/import`. Không sửa schema, công thức giá, luồng Admin/Customer, whitelist domain hay logo để thêm hãng. Không bịa số hiệu/giờ/ngày/giá/sức chứa; không dùng lịch mùa/tần suất/trang giá vé để suy lịch từng ngày. Nguồn không đọc được thì ghi lý do và chuyển hãng; không vượt chặn hoặc đăng nhập bằng tài khoản khác. Chỉ `no_flights` khi có kết quả thật đúng hãng/tuyến/ngày.
- **Đã xác minh — code:** đã đọc `FlightCatalog`, `FlightSearch`, `FlightBooking`, `FlightStore`, `AirlineBrand`, config, hai migration Flights và lệnh tạo danh mục. Không có seeder flight riêng. `FlightStore::source()` dùng domain trong `website_url`, không có danh sách domain/mã hãng cứng; `airline()` tra ID trong DB. `AirlineBrand::decorate()` tra config theo mã và trả `logo_url/logo_variant=null` khi không có logo, giao diện có fallback mã/tên. Config hiện chỉ có logo VN, không phải whitelist hãng. `SetupFlightCatalog` có dữ liệu ban đầu VN/HAN/SGN, không chặn hãng khác; không chạy hoặc sửa lệnh đó vì nó ghi trực tiếp DB.
- **Đã xác minh — hãng đã thêm:** `VJ`, tên `Vietjet Air`, `website_url=https://www.vietjetair.com`, `booking_url=https://www.vietjetair.com/vi`. Trang chủ có form và liên kết đặt vé; [trang liên hệ do hãng đăng](https://seo.vietjetair.com/en/pages/contact-center-1774493882210) phân biệt VJ/VietJet với VZ/Thai VietJet, đối chiếu thêm [IATA](https://www.iata.org/en/about/members/airline-list/vietjet/486/). Thêm bằng `FlightCatalog::catalog('airlines', ...)` lúc **2026-11-27 01:08:14 UTC**. Danh mục VN và toàn bộ sân bay/chuyến/ngày tra/đơn/thanh toán cũ được đối chiếu giữ nguyên; không nhập logo chưa có nguồn.
- **Chưa xác minh theo yêu cầu nguồn hãng — hãng bỏ qua:** `QH / Bamboo Airways`: trang chủ `https://www.bambooairways.com/vn/vi` và trang chính sách chính thức được tìm thấy cùng trả **502 Bad Gateway**; dù có thông tin mã trong chỉ mục/IATA, chưa đọc được trang hãng gốc để xác minh trọn bộ mã và URL đặt vé. `BL / Pacific Airlines`: `https://www.pacificairlines.com` trả **403 Forbidden**, dừng truy cập. `VU / Vietravel Airlines`: `https://www.vietravelairlines.com/vn/vi` và tên miền ứng viên `https://www.vietravelairlines.vn` đều trả **502**, chưa xác minh URL đặt vé hiện hành. Không thêm ba hãng này vào DB; không thêm hãng ngoài danh sách.
- **Chưa xác minh — lịch thật:** chọn phạm vi tối đa bảy ngày **27/11–03/12/2026**, tính cả hôm nay, tuyến dự kiến **HAN–SGN** cho từng hãng. Với VJ, đọc được [Lịch bay căn cứ](https://seo.vietjetair.com/vi/pages/lich-bay-can-cu-1785297706639) và [bản tiếng Anh](https://seo.vietjetair.com/en/pages/reference-flight-schedule-1785301674403), nhưng danh sách ngày được xuất bản đọc được chỉ đến **26/11/2026**; `checked_at` cho lần đọc chỉ mục **2026-11-27T01:04:29+00:00**. Form đặt vé động không trả kết quả đã chọn ngày trong công cụ đọc hiện có. Không nhập lịch quá khứ hoặc suy ngày mới từ ngày cũ. QH/BL/VU không đọc được lịch vì các lỗi truy cập nêu trên; không khẳng định tuyến đang khai thác trong bảy ngày này. Mỗi hãng **0 chuyến mới, 0 nhóm lịch đủ điều kiện nhập, không có source_url/checked_at chuyến để công bố**; các URL/thời điểm ghi trong hồ sơ là lần tra nguồn, không phải bằng chứng chuyến đã xác minh. Không thêm bất cứ mốc `checked/no_flights` nào vào DB.
- **Đã xác minh — dữ liệu sau thao tác:** DB ứng dụng có VN và VJ; **0 chuyến, 0 ngày đã tra, 0 đơn vé, 0 thanh toán vé**. Kiểm tra group trùng `(airline_id, flight_number, flight_date, origin_id)` bằng truy vấn chỉ đọc: **0**. Chạy thật `FlightSearch::search()` lọc VJ/HAN–SGN cho đủ bảy ngày: cả bảy trả `unresearched`, 0 kết quả/0 coverage và “Chưa có dữ liệu lịch bay”. Đây là kết quả đúng cho dữ liệu chưa nhập, không phải xác minh hãng không có chuyến. Fallback logo VJ hoạt động; HAN `Asia/Bangkok`, SGN `Asia/Ho_Chi_Minh` cùng UTC+07 trong kỳ này. Chưa đối chiếu được giờ của chuyến thật do không có lịch đủ nguồn.
- **Đã xác minh — test:** bổ sung ba Feature test trong `FlightCustomerBookingTest` cho VJ/QH/BL/VU với website `.example.test` và fixture tổng hợp **chỉ trong DB test độc lập**: catalog/mã trùng/domain khác bị chặn/fallback logo; lọc nhiều hãng với lịch chỉ xem, giá NULL/không cho giữ Demo, local 10:00–12:00 tương ứng UTC 03:00–05:00 và thời lượng 120 phút; `checked/no_flights/unresearched` giữ đúng hãng/ngày. Đây không phải dữ liệu hãng thật. `php vendor/phpunit/phpunit/phpunit -c phpunit.flights-customer.xml` qua **29 test / 209 assertion**; `php tools/check-flight-module.php` qua **51 ca**. Không chạy lại Node hoặc trình duyệt đã bị từ chối ở lượt trước.
- **Đã xác minh — giá/sức chứa và giới hạn schema:** không tạo chuyến, không ghi giá/sức chứa Demo. `demo_price` hiện nhận NULL; `demo_capacity` là `unsigned int NOT NULL DEFAULT 0`, validator yêu cầu số nguyên, nên **không thể xác nhận đã để cả hai cột NULL**. Không tự thay NULL bằng 0, không sửa schema/validation trong nhiệm vụ dữ liệu. Nếu có lịch đủ nguồn ở lần sau, phải chốt riêng cách biểu diễn sức chứa chưa cấu hình trước khi nhập theo yêu cầu NULL. Giá/chỗ không lấy từ lịch hãng.
- Hồ sơ nguồn và lần truy cập: `docs/data/flight-source-review-2026-11-27.json`. Công cụ thao tác riêng: `tools/apply-flight-catalog-review.php`, mặc định audit; `--apply` chỉ thêm các hãng đã xác minh trong hồ sơ, bỏ qua bản ghi đã tồn tại khớp dữ liệu, không sửa bản ghi khác và không nhập lịch. Chỉ cho apply trong ngày xác minh, ngày khác cần đọc lại nguồn. Bằng chứng DB/search trước/sau: `storage/app/flight-catalog-review-2026-11-27-apply.json` (bản ghi thêm đầu tiên), file `...-audit.json` (đối chiếu chỉ đọc). Trạng thái đợt này là **thêm được một hãng; chưa đạt mục tiêu mỗi hãng có lịch thật**, không ghi “đã hoàn tất nhập lịch”.

## Bổ sung ngày 27/11/2026 — Flights Customer: giới hạn giữ chỗ, hành khách và hạn báo giá

- Phạm vi mới chỉ sửa Customer tìm kiếm/báo giá/giữ chỗ/đặt vé; giữ nguyên luồng Admin, schema đang có và công thức giá/chỗ Demo, kể cả em bé. Cho phép viết/chạy Feature test riêng trên MySQL test độc lập; không chạy bộ test toàn dự án hoặc tạo dữ liệu thử trong DB ứng dụng.
- P0: trong `FlightStore::atomic()` của `hold()`, giữ thứ tự khóa tồn kho hiện có rồi khóa bản ghi bảng **`customer`** bằng `lockForUpdate()`; đếm đơn `held` và insert trong cùng giao dịch, tối đa 3 đơn/tài khoản. Khóa toàn module hiện hữu đã tuần tự hóa thao tác; khóa customer bổ sung bảo vệ rõ giới hạn theo tài khoản, không bỏ khóa cũ.
- P1: ngưỡng tuổi Demo trong `flights.passenger_age_min`, mặc định `adults=12`, `children=2`, `infants=0` (giá trị là tuổi tối thiểu, nhóm nhỏ kết thúc trước ngưỡng nhóm kế tiếp). Đây là **ngưỡng tạm thời chưa được người dùng xác nhận nghiệp vụ**, không khẳng định chính sách hãng. Tính tuổi theo ngày cất cánh đầu tiên của chiều đi ở múi giờ sân bay đi; sai nhóm trả lỗi tiếng Việt `passengers.{index}.kind`. Chặn trùng tên đã trim/gộp khoảng trắng/không phân biệt hoa thường và cùng ngày sinh; cho phép cùng tên nếu khác ngày sinh.
- P1: `flights.demo_cabins=['Phổ thông']` là nguồn chung cho tìm kiếm, báo giá, giữ chỗ và lựa chọn trên giao diện; hạng chưa hỗ trợ trả lỗi `cabin` rõ ràng. Yêu cầu mới này thay lựa chọn hạng khác chuyển ra hãng trong bản 24/11 ở phần tìm Demo; nút xem/đặt tại hãng của chuyến chỉ có lịch vẫn giữ.
- P2: `flights.quote_minutes=10` là thời hạn báo giá, độc lập với `flights.hold_minutes=10`. Quote trả `expires_at` UTC, ký cùng toàn bộ canonical payload bằng HMAC. Client gửi lại `quote_expires_at` cùng hash; backend tái tạo chữ ký bằng **hạn đã nhận**, xác thực rồi kiểm tra hạn, không tính lại `now + TTL` để gia hạn âm thầm. Không cần thêm bảng/cột. Client thiếu trường mới phải tìm lại để nhận báo giá đúng giao thức.
- Quote hết hạn trả HTTP 409 với `price_changed=true`, `quote_expired=true`, thông báo tìm lại; không tạo đơn, không trả sẵn báo giá mới cho nhánh này. Giao diện khóa nút giữ chỗ và cho bấm tìm lại. Giá/lịch đổi vẫn trả báo giá mới để khách chủ động xác nhận; retry cùng yêu cầu đã giữ chỗ thành công vẫn trả đơn cũ, không nhân chỗ dù quote sau đó hết hạn.
- Các file `FlightStore`, `AirlineBrand` và `config/flights.php` đều có và đã đọc; không có phần bị bỏ do thiếu file. Không sửa hoàn tiền, thông báo đổi lịch phía Admin, nguồn lịch hãng hoặc tối ưu search trong lần này.
- Khi nối giao thức quote mới, phát hiện ô tổng số khách và vùng nhập khách checkout cùng dùng ID `flight-passengers`. Giữ ô đếm cũ, đổi vùng checkout thành `flight-passenger-list` và cập nhật selector để luôn tạo/đọc đúng các trường tên/ngày sinh; giữ bộ chọn Số khách cũ.
- Kiểm tra ngày 27/11: `php vendor/phpunit/phpunit/phpunit -c phpunit.flights-customer.xml` qua **26 Feature test / 165 assertion** trên schema MySQL riêng có tiền tố `hotel_flight_customer_test_` (tạo rồi xóa đúng schema test). Có hai tiến trình PHP xử lý HTTP hold cùng lúc sau barrier: từ 2 đơn held, kết quả **HTTP 200 + HTTP 422**, cuối cùng 3 đơn/3 chỗ; không chỉ kiểm tra tuần tự. Các ca tuổi 1990 khai trẻ em, em bé 1 tuổi, đúng biên 2/12, ngày sinh nhật ở ngày địa phương khác UTC, khứ hồi dùng ngày đi, ngưỡng cấu hình, tên trùng, cabin, quote hết hạn/đổi hạn/đổi giá/retry và pay/cancel/hết giữ chỗ đều qua.
- Bộ tương thích `php tools/check-flight-module.php` qua **51 ca** trên schema test riêng. Chỉ cập nhật payload thử để gửi `quote_expires_at`; giữ các ca Admin/quá cảnh/một chặng hết chỗ/đổi giờ/múi giờ/khứ hồi đã có. PHP/JavaScript đã rà cú pháp; GET `/flights` HTTP 200, API meta có `demo_cabins=['Phổ thông']`, HTML chỉ còn một ID ô đếm và vùng checkout riêng.
- Có thêm 3 test JavaScript chạy script checkout thật với DOM/API giả lập tại `tests/Frontend/flights-checkout.node.cjs` (gửi hạn ký, hết hạn buộc tìm lại, đổi giá cần xác nhận). **Chưa chạy được**: `node --test tests/Frontend/flights-checkout.node.cjs` bị sandbox chặn spawn `EPERM`; lần xin quyền thực thi ngoài sandbox bị người dùng từ chối. Không tính 3 test này vào số đã qua, không thử cách khác để vượt quyết định từ chối. Chưa kiểm tra tương tác bằng trình duyệt trong lần này.

## Bổ sung ngày 24/11/2026 — tính năng Chuyến bay đầy đủ

- Yêu cầu mới thay phạm vi Chuyến bay chỉ xem trước/Sắp ra mắt bằng luồng Admin nhập/import lịch theo ngày, Customer tìm một chiều/khứ hồi, xem chặng/quá cảnh, giữ chỗ và thanh toán **Demo**. Giữ UI Angel, bộ chọn Số khách và lịch ngày đã làm; Thuê xe/Ưu đãi và các chức năng khách sạn cũ giữ nguyên.
- Người dùng đã chọn **chưa có API, làm nhập/import từ nguồn hãng trước**. Đợt đầu dùng Vietnam Airlines, HAN ↔ SGN và dải 7 ngày. Không suy giờ từng ngày từ tần suất/lịch mùa, không đánh dấu ngày đã tra khi chưa có kết quả thật. Danh mục hãng/sân bay chỉ tạo một lần, mã dùng rồi không đổi; không ghi credentials vào project/public/Git, Sheet vẫn chỉ đọc.
- Admin mở `/admin/flights`: thêm/sửa hãng và sân bay; nhập chuyến theo ngày hoặc import CSV/JSON (1–500 dòng, giao dịch trọn file), có nguồn HTTPS thuộc hãng và thời điểm kiểm tra; chặn trùng hãng/số hiệu/ngày lịch gốc/sân bay đi. Thời gian nhập là giờ địa phương sân bay; có thể kèm UTC offset khi mơ hồ do DST. `checked_at` trong CSV nên dùng ISO 8601 có múi giờ; giá trống là chưa có giá, không tự gán 0.
- Lưu UTC để tính thời lượng/quá cảnh; hiển thị múi giờ và giờ địa phương từng sân bay, nhà ga chỉ khi có dữ liệu. Ngày lịch gốc định danh chuyến tách với ngày khởi hành hiện tại, để dời giờ qua nửa đêm vẫn giữ ID/đơn cũ và tìm được theo ngày mới. Khi import chuyến đã dời ngày, dùng `service_date` nếu nguồn cung cấp ngày lịch gốc; không đoán danh tính chuyến.
- Admin có tab kiểm tra 7 ngày hai chiều và đánh dấu hãng không có chuyến đúng hãng/tuyến/ngày. Ngày chưa tra phải hiện “Chưa có dữ liệu lịch bay”; không suy rộng một kết quả sang hãng, chiều hoặc ngày khác. Hủy/đổi giờ/nhà ga lưu lịch sử, trả danh sách đơn ảnh hưởng, hủy giữ chỗ chưa thanh toán và trả tất cả chặng; đơn đã thanh toán giữ snapshot gốc và được gắn cảnh báo, không tự đổi/hủy/hoàn tiền.
- Customer mở `/flights`: chọn sân bay đi/đến, ngày và Số khách; một chiều hoặc chọn riêng từng chiều khứ hồi. Backend đối chiếu chiều về khởi hành **sau giờ hạ cánh chiều đi theo UTC**; ngày địa phương chiều về có thể sớm hơn ngày địa phương chiều đi khi vượt đường đổi ngày. Lọc hãng/điểm dừng, sắp xếp giá hoặc tổng thời lượng; dải 7 ngày bấm tìm lại, giá ghi rõ Demo cho toàn bộ khách **chỉ chiều đi, chưa gồm chiều về**.
- Chi tiết từng chặng mở bằng rê chuột/bấm trên máy tính và chạm trên điện thoại, có thời gian chờ từ UTC, nguồn và thời điểm kiểm tra. Chặng ghép thủ công chỉ là **Hành trình ghép Demo**, không coi là tổ hợp vé hãng bán. Chuyến chưa có giá/chỗ Demo dùng “Xem giá và đặt vé tại hãng”; không tự xây tổ hợp bán thật hoặc gọi thanh toán thật khi chưa có API được cấp quyền.
- Cấu hình giá/chỗ Demo theo chặng, hạng Phổ thông; tính mọi nhóm khách đã chọn (kể cả em bé) như đơn vị chỗ/giá Demo, không khẳng định đây là chính sách vé của hãng. Hạng ghế khác giữ lựa chọn và chuyển xem/đặt tại hãng. Tối đa 9 khách, ít nhất 1 người lớn, em bé không vượt người lớn; nhập đủ họ tên/ngày sinh từng khách, email và điện thoại liên hệ.
- Báo giá có hash, kiểm tra lại backend trước giữ chỗ. Giá/lịch đổi cần xác nhận lại. Một giao dịch giữ **tất cả chặng/cả hai chiều**, thiếu một chặng không giữ chặng nào; chống gửi lặp bằng request ID, giới hạn 3 đơn giữ chỗ/tài khoản và khóa tồn kho trong MySQL. Bản đầu dùng một khóa giao dịch riêng của module, phù hợp phạm vi nhỏ; cần đánh giá lại thông lượng trước khi mở rộng.
- Giữ chỗ **10 phút**, `flights:expire` trả toàn bộ chỗ khi quá hạn, được đăng ký Laravel Scheduler mỗi phút/chống chồng. Không khôi phục đơn hết hạn/hủy bằng thanh toán. Thanh toán và trạng thái đơn tách riêng; thanh toán Demo chỉ xác nhận từ số tiền đã lưu của backend, không thu tiền/gửi cổng thật. Khách xem trong `/my-orders` hoặc `/flights/bookings/{id}`. Giữ `/bookings` là lịch sử đặt phòng cũ.
- `flights:sync` chỉ chạy khi cấu hình adapter triển khai `OfficialScheduleSource` với quyền truy cập API hãng; hiện **tắt**. Cả batch phải thành công mới ghi, giữ cấu hình giá/chỗ Demo nội bộ, không ghi token vào nguồn/log. Không thêm tác vụ Windows trùng lịch hiện có. Có heartbeat riêng của lệnh hết hạn, ghi rõ `manual_cli` hay `windows_scheduler`, không dùng lần chạy tay làm bằng chứng Scheduler Windows.
- Yêu cầu kiểm tra mới cho phép chạy **riêng các ca module Chuyến bay trên DB MySQL test độc lập**, thay yêu cầu dừng test trước đây trong phạm vi này; không chạy các bộ test cũ, không reset/seed DB ứng dụng hoặc tạo booking/thanh toán thật để thử.
- Bổ sung logo hãng ngày 24/11/2026: dùng logo chuyên biệt đúng hãng; Vietnam Airlines (`VN`) lấy nguyên SVG từ [website chính thức](https://www.vietnamairlines.com/vn/vi/), file nguồn [vna-logo.svg](https://www.vietnamairlines.com/content/dam/vna/logos/vna-logo.svg), lưu local tại `public/image/airlines/vietnam-airlines.svg`. Giữ nguyên hình/màu/tỷ lệ; phiên bản chữ trắng đặt trên nền đậm nhỏ để dễ đọc, không đổi màu hệ thống. Cấu hình nguồn/ngày kiểm tra/biến thể trong `config/flights.php` theo mã hãng.
- Logo xuất hiện ở hàng hãng trên trang Chuyến bay (kể cả chưa có lịch), kết quả tìm kiếm, từng chặng, Đơn của tôi/thanh toán và danh mục/lịch bay Admin. Hãng chưa có logo hoặc ảnh lỗi vẫn hiện mã và tên; không lấy logo ngẫu nhiên hay dùng logo hãng khác. Chỉ bổ sung metadata hiển thị khi đọc, không ghi lại snapshot/giá/chỗ/đơn cũ, không cần migration hoặc tạo lịch bay để thử logo.

### Trạng thái triển khai và cách vận hành ngày 24/11/2026

- Đã chạy riêng migration `2026_11_24_000001_create_flight_module` và `2026_11_24_000002_add_flight_actual_departure_date`, sau đó `php artisan flights:setup-catalog` (idempotent). Chỉ thêm bảng flight và danh mục 1 hãng/2 sân bay. Đối chiếu trước/sau: 40 khách sạn, 1.119 phòng, 7 đơn phòng, 8 thanh toán, 14 tài khoản đều giữ nguyên; bằng chứng `storage/app/flight-install-result.json`.
- DB ứng dụng hiện **0 chuyến/0 ngày đã tra/0 đơn vé/0 thanh toán vé**. Không có kết quả ngày cụ thể đủ căn cứ để nhập lịch thật trong môi trường này. VNA [tra lịch bay](https://www.vietnamairlines.com/vn/vi/flightschedule) chỉ trả khung tra cứu khi đọc; [hướng dẫn hãng](https://www.vietnamairlines.com/sg/vi/help-desk/common-topics/Flight-schedule/check-flight-I-have-booked) yêu cầu tra ở mục Mua vé. Các trang [HAN–SGN](https://www.vietnamairlines.com/en-vn/flights-from-hanoi-to-ho-chi-minh-city) và [SGN–HAN](https://www.vietnamairlines.com/en-vn/flights-from-ho-chi-minh-city-to-hanoi) dùng xác minh danh mục/link hãng, không phải lịch đã tra 7 ngày. Kiểm tra nguồn ngày 24/11/2026; không chuyển [PDF lịch mùa](https://cargo.vietnamairlines.com/content/dam/vna/vna-footer/Procurement/tthh/2026/VN%20winter%20flight%20schedule%202026.pdf) thành lịch ngày đã xác minh.
- Thứ tự nhập: Admin → Chuyến bay → Hãng và sân bay (đã có VN/HAN/SGN) → Lịch bay → Thêm chuyến hoặc tải CSV trống/import. Chọn đúng giờ địa phương, dán nguồn và thời điểm, xác nhận đã đối chiếu. Tab “Ngày đã kiểm tra” cho biết 7 ngày hai chiều; chỉ đánh dấu không có chuyến sau khi thật sự tra hãng. Muốn dùng giữ chỗ Demo, nhập rõ giá/sức chứa Demo; muốn quá cảnh, nhập các chặng có nguồn rồi ghép đúng thứ tự trong tab “Hành trình Demo”.
- Customer: `/flights` tìm/chọn từng chiều → Chi tiết hành trình → Nhập thông tin khách → Xác nhận giữ chỗ Demo → `/flights/bookings/{id}` → Thanh toán Demo → `/my-orders`. Đơn khách sạn cũ tiếp tục ở `/bookings`.
- Lệnh `php tools/check-flight-module.php` tạo **DB test mới có tiền tố `hotel_flights_check_`**, kiểm tra bộ 1 hãng/1 tuyến hai chiều/7 ngày bằng fixture tổng hợp, sau đó các ca quá cảnh/múi giờ. Không dùng fixture làm lịch hãng thật. Kết quả 51 ca qua: trùng danh mục/chuyến, import rollback/dòng sai, nguồn sai/thời điểm tương lai, bảo vệ mã đã dùng, chưa tra/không chuyến đúng phạm vi, một chiều/khứ hồi, qua đêm/khác múi giờ/DST/đường đổi ngày, đổi giờ/hủy/dời sang ngày mới, giữ nhiều chặng và hai chiều, thay giá cần xác nhận (tra lại nguồn không đổi giá/lịch thì giữ báo giá), hết hạn, chỗ cuối khi hai khách đồng thời, phân quyền Admin/khách và chống đọc đơn người khác. Báo cáo `storage/app/flight-check-results.json`.
- PHP/JS/CSS và Blade đã kiểm tra cú pháp; các trang mới render HTTP 200. Kiểm tra Chrome headless và đọc trạng thái Windows Scheduled Task đã bị từ chối cấp quyền trong phiên này: **chưa kiểm tra thao tác trực tiếp bằng trình duyệt và chưa xác minh tác vụ Windows thực sự chạy**. `php artisan schedule:list` có `flights:expire` mỗi phút; `flights:sync` bỏ qua vì chưa có API. Muốn tự trả chỗ khi không có truy cập, cần tác vụ Laravel Scheduler hiện hữu chạy bình thường hoặc chạy `php artisan schedule:work`; không tạo tác vụ Windows trùng.

### Danh sách kiểm tra giao diện Chuyến bay

- Admin thêm một chuyến có nguồn theo ngày, sửa giờ/nhà ga/trạng thái rồi mở “Đơn ảnh hưởng”; kiểm tra thông tin đã lưu và lịch mới tách rõ. Import lại cùng file phải báo trùng; file có một dòng lỗi không ghi phần còn lại. Chọn ngày đầu ở tab kiểm tra để xem đủ hai chiều/7 ngày.
- Customer tìm một chiều và khứ hồi, chọn về sau khi đi hạ cánh; thử bay qua đêm, chuyển sân bay khác múi giờ, xem chi tiết bằng rê chuột/bấm/chạm. Thử lọc hãng/điểm dừng, sắp giá/thời lượng và bấm dải ngày, kiểm tra ghi chú chỉ giá chiều đi.
- Thử ngày chưa tra và ngày đã xác minh hãng không có chuyến; không được báo “hết chuyến” cho ngày chưa tra. Tạo hành trình Demo hai chặng, làm một chặng hết chỗ và kiểm tra không giữ được riêng chặng còn lại. Đổi giá sau báo giá để yêu cầu xác nhận lại.
- Giữ chỗ khứ hồi, kiểm tra đếm ngược 10 phút và trạng thái thanh toán riêng; thanh toán Demo rồi xem Đơn của tôi. Giữ một đơn khác và để Scheduler chạy quá hạn không mở website; kiểm tra cả hai chiều trả chỗ, thanh toán muộn không khôi phục. Rà lại Số khách/lịch ngày, Thuê xe, Ưu đãi, lịch trình AI và lịch sử đặt phòng cũ.

## Bổ sung ngày 23/11/2026 — bố cục dịch vụ Customer

- Người dùng yêu cầu đọc dự án, giữ bố cục/tính năng hiện tại và sắp xếp thêm hai mục **Chuyến bay**, **Thuê xe** ở Customer. Theo yêu cầu bổ sung Ưu đãi, điều hướng dịch vụ theo thứ tự: Khách sạn → Chuyến bay → Thuê xe → Ưu đãi → Trải nghiệm → Cẩm nang → Lịch trình AI. Thanh dịch vụ có icon, trạng thái trang hiện tại và cuộn ngang trên điện thoại; giữ menu điện thoại, điểm đến, đăng nhập/thông báo và tìm khách sạn thu gọn khi cuộn.
- Hai trang `/flights`, `/car-rentals` dùng chung khung Angel, font và logo hiện có. Phạm vi triển khai lần này là giao diện chuẩn bị/xem trước hành trình, hiển thị rõ **Sắp ra mắt**; chưa có nguồn vé/xe, không dựng kết quả, giá, tồn kho hoặc xác nhận đặt dịch vụ. Không thêm booking, thanh toán hoặc thay logic khách sạn để mô phỏng hai dịch vụ này.
- Theo yêu cầu tiếp nối ngày 23/11/2026, URL dùng tên tiếng Anh: `/chuyen-bay` đổi thành `/flights`, `/thue-xe` đổi thành `/car-rentals`; URL cũ chuyển hướng 301 sang URL mới. Giữ tên route `flights.index`, `car-rentals.index` để menu desktop/điện thoại và footer tự sinh link mới; nhãn và nội dung giao diện vẫn tiếng Việt.
- Điều chỉnh theo yêu cầu tiếp nối ngày 23/11/2026: **Thuê xe dùng chung bảng màu xanh dương Angel** với hệ thống và Chuyến bay, lấy màu nhấn từ `--hv-accent`; bỏ bảng màu xanh ngọc riêng. Áp dụng đồng bộ cho tiêu đề, icon, nút, lựa chọn, viền/nền phụ và tóm tắt hành trình; giữ bố cục và chức năng đã có.
- Chuyến bay có khứ hồi/một chiều, đổi điểm đi/đến, ngày đi/về, **Số khách** và hạng ghế mong muốn. Theo yêu cầu tiếp nối ngày 23/11/2026, bỏ ô nhập “Số hành khách”; tham khảo bộ chọn Số khách của Khách sạn, dùng nút cộng/trừ Người lớn, Trẻ em, Em bé, tổng khách và chi tiết từng nhóm. Giữ tổng tối đa 9 khách cho bản xem trước, ít nhất 1 người lớn, số em bé không vượt số người lớn; giới hạn này là quy tắc giao diện chuẩn bị, không xác nhận chính sách của một hãng. Không tự gán độ tuổi/giá vé; điều kiện thực tế tùy hãng. Có Xong/đóng, đóng khi bấm ngoài/phím Esc và hỗ trợ bàn phím; phần tóm tắt giữ đủ từng nhóm và cập nhật sau khi đổi số khách.
- Thuê xe có tự lái/có tài xế, điểm nhận/trả giống hoặc khác nhau, ngày/giờ nhận/trả và số chỗ mong muốn. Thông tin hai dịch vụ chỉ được xử lý trên trang để xem lại, không lưu DB hoặc gửi yêu cầu đặt chỗ. Khi sửa thông tin, phần tóm tắt cũ phải được bỏ để khách xem lại trước.
- Bổ sung lịch chọn ngày ngày 23/11/2026: Chuyến bay và Thuê xe tham khảo style lịch check-in/check-out của tìm kiếm Khách sạn, tái sử dụng lưới tháng, ô tròn, màu khoảng ngày và nút Xóa ngày/Xong. Lịch mở trong form, hai tháng khi phần ngày rộng từ 600px, một tháng khi hẹp/điện thoại; không tràn khung. Giữ input/ngày thật và kiểm tra lỗi, hiển thị `dd/mm/yyyy`, điều hướng tháng/bàn phím/đóng bằng Esc hoặc bấm ngoài. Giữ khứ hồi/một chiều, nhận/trả cùng ngày, quy tắc giờ thuê xe; lịch và bộ chọn Số khách không mở chồng nhau. Sửa/xóa ngày phải bỏ tóm tắt cũ. Không đổi lịch tìm kiếm Khách sạn hoặc logic booking cũ.
- Bổ sung Ưu đãi theo yêu cầu tiếp nối ngày 23/11/2026: đã có trang `/deals` và link footer cũ nhưng thiếu mục trên menu Customer. Thêm UI chờ tại `/offers`, nhãn **Sắp có**, dùng chung khung Angel và màu nhấn hệ thống; menu desktop/điện thoại và link Ưu đãi ở footer dẫn tới trang chờ. Giữ nguyên route, controller, view và chức năng `/deals` cũ. Trang chờ không tạo chương trình, voucher, giá giảm, đếm ngược, nhận email hoặc ghi DB; có link tiếp tục khám phá khách sạn/lịch trình/chuyến bay/thuê xe.
- Giữ nguyên tài khoản, lịch sử đặt phòng, lịch trình AI, trải nghiệm, cẩm nang, Admin và dữ liệu cũ. Google Sheet vẫn chỉ đọc. Tiếp tục không chạy bộ kiểm thử tự động; rà cú pháp, build giao diện và cung cấp danh sách kiểm tra thủ công.

### Tự kiểm tra giao diện bổ sung

- Trên laptop/điện thoại: chuyển đủ bảy mục dịch vụ, cuộn thanh ngang, xem mục hiện tại và mở/đóng menu, danh sách điểm đến, cửa sổ đăng nhập bằng nút đóng/phím Esc.
- Ưu đãi: mở từ menu desktop/điện thoại/footer tới `/offers`, thấy “Sắp có”, kiểm tra các link tiếp tục khám phá và giao diện điện thoại. Trang `/deals` cũ vẫn được giữ nguyên.
- Chuyến bay: đổi điểm đi/đến, chuyển khứ hồi/một chiều, nhập ngày đã qua/ngày về trước ngày đi/số khách sai; sửa lại và xem tóm tắt. Sửa thông tin sau khi xem phải ẩn tóm tắt cũ.
- Số khách Chuyến bay: mở bộ chọn, tăng/giảm từng nhóm, kiểm tra tối thiểu 1 người lớn/tổng 9 khách/em bé không vượt người lớn; đóng bằng Xong, nút đóng, bấm ngoài, Tab ra ngoài hoặc Esc. Kiểm tra tổng, chi tiết từng nhóm, tóm tắt và bố cục điện thoại; bộ chọn khách ở Khách sạn giữ nguyên.
- Thuê xe: chuyển tự lái/có tài xế, bật/tắt trả cùng địa điểm, nhập thiếu địa điểm hoặc ngày/giờ trả trước nhận; sửa lại và xem tóm tắt. Không có đơn hoặc thanh toán mới.
- Lịch Chuyến bay/Thuê xe: kiểm tra 1/2 tháng theo chiều rộng form, chuyển tháng (kể cả cuối năm), tô khoảng ngày, chặn ngày quá khứ/ngày về trước ngày đi; chọn cùng ngày vẫn được, giờ trả xe phải sau giờ nhận. Kiểm tra một chiều ẩn ngày về, Xóa ngày/Xong/nút đóng/Esc/bấm ngoài, phím mũi tên, lỗi đưa focus tới nút ngày nhìn thấy và bộ chọn Số khách tiếp tục hoạt động.
- Hồi quy: trang khách sạn vẫn tìm địa điểm, chọn ngày/số khách và thu gọn/mở lại tìm kiếm khi cuộn; các link khách sạn, trải nghiệm, cẩm nang, lịch trình AI, tài khoản và lịch sử đặt phòng vẫn truy cập được.

## Cách tiếp nhận thay đổi

Yêu cầu mới bổ sung vào yêu cầu cũ, trừ khi người dùng nói rõ thay đổi/bỏ. Chỉ sửa phần liên quan, kiểm tra code trước và kiểm tra hồi quy sau. Giữ các lỗi đã sửa, không làm lại hoặc tự xóa chức năng. Có mâu thuẫn thật phải nêu rõ và hỏi trước. Quy tắc áp dụng lâu dài ở [AGENTS.md](../AGENTS.md).

## Các phần tiếp tục giữ

- Trang lịch trình ở trong khung tài khoản có sidebar/top bar, thương hiệu Angel, logo thật lấy từ `config('brand.logo_url')` (từ 13/12/2026 là `public/image/brand/angel-logo.png`, xem mục logo bên dưới). Top bar/sidebar #f8f8f8, vùng nội dung trắng.
- Hai bước: thông tin chuyến đi gọn (điểm đến DB, số ngày, số người, ngân sách tùy chọn, nhu cầu lưu trú), sau đó lịch trình/trợ lý AI với tỷ lệ laptop 60/40 và bố cục điện thoại phù hợp.
- Khách tự thêm/sửa/xóa/đổi giờ/ngày/thứ tự, hoàn tác, quay lại thông tin, tạo lịch mới, lưu, mở lịch đã lưu, tải PDF. Danh sách lịch có icon tải lại vòng tròn cạnh nút đóng. Giữ API/lịch cũ.
- AI chỉ đề xuất; khách Áp dụng/Bỏ qua. Đổi số ngày trong đề xuất toàn lịch được áp dụng đồng bộ; chỉnh riêng ngày/buổi giữ các phần còn lại. Đề xuất cũ không ghi đè chỉnh sửa mới. Giữ trạng thái đang tạo và lỗi thật, không giả lập AI thành công.
- Ảnh thật đúng địa điểm, có nguồn/quyền dùng, bấm xem lớn; ảnh còn thiếu tải bổ sung, giữ qua lưu/mở lại. Không thay ảnh bằng “Tìm ảnh địa điểm”. Thiếu ảnh phù hợp vẫn giữ thiếu, không dùng ảnh nơi khác. Mô tả thân thiện, không tự bịa đặc điểm hay giá.
- Liên kết địa điểm dùng Google Maps; Sheet dùng chính maps_url của bản ghi đã kiểm tra. Khách sạn xuống dòng theo danh sách, link xem khách sạn màu xanh, giữ ảnh phòng đã sửa.
- Dùng Groq, MySQL, Geoapify và các dịch vụ hiện có. Sheet chỉ đọc, đồng bộ theo nguồn/ID, không trùng, giữ dữ liệu thành công gần nhất khi nguồn lỗi, lịch 15 phút chống chồng. Không gợi ý địa điểm bị đóng vĩnh viễn/vô hiệu hóa. Không bịa điện thoại, tọa độ, giá, giờ hay ảnh.
- Lịch trải nghiệm tăng tham quan/ăn uống/vui chơi, không lấp cả buổi bằng nghỉ tự chèn; vẫn chừa ăn và di chuyển. Có ngân sách xét cả nhóm/toàn chuyến, chỉ dùng giá có nguồn, vượt nhẹ phải báo; thiếu giá không phải miễn phí. Không có ngân sách vẫn xếp sáng/chiều khi đủ dữ liệu. Tránh điểm trùng/cùng cụm, không tăng số lượng giả. Giờ ghé phải phù hợp ca tham khảo, thời lượng theo trải nghiệm; không mặc định mọi điểm một giờ hoặc chuyển điểm một phút không có cơ sở.

## Giờ hoạt động — cập nhật giao diện mới nhất

- Dòng có icon đồng hồ nằm ngay trên hàng Google Maps. Khi đủ dữ liệu: trạng thái hiện tại gọn, ví dụ “Đang mở cửa · Đóng cửa vào 22:00”, có mũi tên mở chi tiết.
- Trạng thái hiện tại tính bằng thời điểm hiện tại và múi giờ địa điểm, hoàn toàn tách với kết quả kiểm tra giờ ghé. Đây là suy ra từ lịch tham khảo, không xác nhận hoạt động thực tế.
- Có lịch nhưng chưa xác định hiện tại: “Giờ hoạt động: …”. Không có dữ liệu: chỉ “Chưa có thông tin giờ hoạt động”, trung tính; không bịa giờ để giống mẫu.
- Phần xổ xuống có lịch từng thứ, ngoại lệ ngày, nguồn, ngày kiểm tra/cập nhật được nguồn cung cấp và lưu ý giờ tham khảo. Không hiện đoạn giải thích dài thường trực ở mỗi thẻ.
- Bỏ ô “Ngày bắt đầu ghé (để đối chiếu giờ hoạt động)” trong bảng lịch trình theo yêu cầu rõ của người dùng. Giữ ngày đi đã có trong dữ liệu/luồng hội thoại để đối chiếu; không dùng ngày neo nội bộ của lịch sơ bộ như ngày đi thật.
- Giữ backend đối chiếu toàn khoảng bắt đầu–kết thúc, nhiều ca, nghỉ, 24 giờ, qua đêm, ngoại lệ ưu tiên tuần, trạng thái thiếu/mơ hồ khác nghỉ. Giữ kiểm tra sau khi đổi giờ/ngày/thứ tự; chỉ cảnh báo/gợi ý, không tự ghi đè lịch khách.

Chi tiết kỹ thuật: [trình soạn lịch](itinerary-two-step-editor.md), [giờ hoạt động](place-opening-hours.md), [nguồn Sheet](google-sheet-place-source.md).

## Bổ sung đã chốt ngày 31/10/2026 — đặt phòng DEMO

- Áp dụng vào luồng website DEMO hiện tại; không tự bật V2 hoặc thanh toán tiền thật. Giữ QR Banking, OTP, Google Login và cách chọn loại phòng/số lượng, không bắt chọn số phòng vật lý.
- Giá ngày cụ thể ưu tiên giá mùa, sau đó giá cơ bản. Cấm các khoảng giá cùng ưu tiên chồng nhau. Tính từng đêm, không tính ngày trả phòng; báo giá thống nhất và lưu bất biến chi tiết từng đêm trong đơn. Bảng giá mới không đổi đơn cũ.
- Thời gian giữ DEMO đổi từ 15 thành **10 phút**. Scheduler phải tự hủy đơn quá hạn và giải phóng phòng kể cả không có truy cập; không cài lịch trùng và báo rõ bằng chứng chạy thực tế.
- Giữ 1–10 phòng/lượt. Mặc định mỗi tài khoản tối đa **3 đơn chờ thanh toán / tổng 10 phòng**, có cấu hình; không tính đơn hủy/hết hạn và phải chống vượt hạn mức khi gửi đồng thời.
- Đơn hủy/hết hạn không được khôi phục; muốn đặt lại phải tạo đơn mới và kiểm tra tồn. Chỉ ghi thanh toán từ kết quả hợp lệ; DEMO tiếp tục công cụ giả lập của Admin. Hoàn thành cần đã thanh toán và tới giờ trả phòng của khách sạn vào ngày trả phòng.
- Thông báo lặp xử lý một lần; cùng mã thông báo nhưng đổi số tiền phải từ chối. Tiền đến sau hủy/hết hạn được lưu đối soát, không khôi phục đơn. Admin xem/ghi kết quả, giữ lịch sử; ghi nhận hoàn tiền phải có mã tham chiếu và tệp bằng chứng được lưu riêng tư.
- Kiểm thử dùng DB riêng, không phát sinh thanh toán thật, không reset/xóa dữ liệu hiện có. Chi tiết triển khai và vận hành: [bảo vệ booking DEMO](booking-demo-safeguards.md).

## Bổ sung đã chốt ngày 31/10/2026 — dữ liệu loại phòng khách sạn hiện có

- Chỉ bổ sung dữ liệu/ảnh cho đúng khách sạn và chi nhánh đang có; không thêm khách sạn, không đổi giao diện hay logic đặt phòng đã chốt.
- Phân biệt `room_type`/`hotel_room_type` (danh mục và thông tin riêng từng khách sạn) với `room` (phòng vật lý). Không suy ra tồn phòng từ số loại phòng, số giường hay tổng phòng quảng bá của cơ sở; thiếu dữ liệu phân bổ thì giữ nguyên tồn phòng.
- Khoảng 9–10 loại phòng chỉ là mục tiêu khi nguồn xác minh được. Giữ ít hơn khi thực tế/nguồn ít hơn; không tách ăn sáng, hủy miễn phí, số khách của gói giá hoặc quyền vào lounge đơn thuần thành loại phòng mới.
- Dùng website chính thức hoặc nguồn đặt phòng đáng tin cậy, đúng cơ sở. Lưu URL nguồn và ngày kiểm tra cho từng phần bổ sung; diện tích có khoảng thì giữ khoảng, không tự lấy trung bình. Thiếu hoặc mâu thuẫn dữ liệu thì để trống và ghi vấn đề; không suy ra sức chứa tối đa từ giường.
- Giá tham khảo cần ngày lưu trú và điều kiện rõ ràng; không dùng giá “từ…” làm giá cố định. Loại mới chưa có giá xác minh phải có `base_price = NULL`, trạng thái `inactive`, không tự tạo `room` hay bảng giá. Các giá/cấu hình DEMO cũ không được tự coi là giá/tồn kho thực tế đã xác minh.
- Giữ nguyên booking, ID/liên kết, gallery đã cấu hình, trạng thái lưu trữ và dữ liệu đúng. Chỉ điền trường trống, lưu riêng xung đột cần đối chiếu, không tự sửa sức chứa/giá cũ hoặc khôi phục hạng đã lưu trữ. Nhập lại không tạo trùng.
- Ảnh phải thuộc gallery chính hạng phòng hoặc được nguồn chú thích đúng hạng; kiểm tra nội dung, định dạng và file tải được. Không dùng ảnh ngẫu nhiên, ảnh sự kiện, trình tải hay ảnh khách sạn khác. Không khẳng định quyền tái sử dụng nếu nguồn chưa xác nhận.
- Kết thúc phải báo trước/sau số bản ghi danh mục, số phòng vật lý, nguồn và phần thiếu cho từng khách sạn; phân biệt phần đã ghi thực tế với phần chưa đủ bằng chứng. Báo cáo đợt này: [bổ sung loại phòng 31/10/2026](room-type-enrichment-2026-10-31.md).

## Bổ sung đã chốt ngày 31/10/2026 — hiển thị giá ngày/mùa

- Đối chiếu giá bằng đúng khách sạn, loại phòng, ngày lưu trú và bản ghi thực tế; không tự sửa giá kinh doanh để làm khớp giao diện. Khi Admin đổi bảng giá, tab khách phải tải lại báo giá phù hợp, giữ chống phản hồi cũ và kiểm tra quote hash khi tạo đơn.
- Admin tách rõ giá cơ bản, form giá ngày/mùa và danh sách đã lưu; có thời gian áp dụng, mức giá, sửa/xóa và link mở đúng phòng/ngày phía khách. Giữ form metadata, ảnh và các chức năng cũ.
- Khách có khối mở rộng “Chi tiết giá”: mỗi đêm, đơn giá × số phòng, thành tiền; tiền phòng và tổng thanh toán rõ, số tiền căn phải, không tràn điện thoại. Giữ nguyên yêu cầu thêm. Hiện tên loại giá dễ hiểu, không đưa mã nội bộ vào giao diện.
- Quyết định cũ ngày 31/10 về giá ngày/mùa thay thế giá cơ bản được người dùng thay đổi rõ ràng ngày 01/11/2026: các khoản nhập mới là **phụ thu cộng thêm**, theo quy tắc bổ sung dưới đây. Các khoản phí/giảm giá khác vẫn cần dữ liệu thực tế, không tự tạo phí.
- Kiểm chứng trên trình duyệt Admin/khách bằng dữ liệu thật ở chế độ chỉ đọc, kèm ảnh sau sửa; báo cáo [đối chiếu giá ngày/mùa](room-pricing-review-2026-10-31.md).
- Bổ sung kiểm thử ghi trên DB test riêng: lưu/sửa/xóa giá ngày và giá mùa qua Admin, chặn chồng chéo khi tạo/sửa, ưu tiên giá ngày và tab khách cập nhật đúng sau từng thao tác. Giữ nguyên code sản phẩm và giá DB chính; gửi ảnh hiển thị trực tiếp trong cuộc trò chuyện, không chỉ dẫn đường dẫn báo cáo.

## Bổ sung đã chốt ngày 01/11/2026 — phụ thu ngày/mùa

- Giữ giá cơ bản. Mỗi đêm = giá cơ bản + một khoản phụ thu: ngày cụ thể ưu tiên mùa, không cộng dồn; không có quy tắc thì phụ thu bằng 0. Giữ chặn khoảng cùng ưu tiên chồng chéo và loại trừ đêm trả phòng.
- Admin dùng nhãn “Phụ thu ngày/mùa (₫/phòng/đêm)” và giải thích “Cộng thêm vào giá cơ bản”; giữ bố cục/editor hiện có. Khách thấy giá cơ bản, phụ thu, số phòng, thành tiền từng đêm; checkout/hóa đơn dùng cùng giá đã lưu.
- Báo giá chưa đặt phải tải lại khi phụ thu đổi và yêu cầu khách xác nhận lại; đơn đã tạo giữ nguyên chi tiết/tiền đã lưu, không tính lại theo bảng giá mới.
- Chỉ xác nhận bản ghi `hotel_room_rate.id=1`, Regent Phu Quoc (`61`), Ocean View Suite (`64`), ngày 31/10/2026, `100000.00` là phụ thu. Giá cơ bản đối chiếu thực tế vẫn `6500000.00`, không cần khôi phục. Bản ghi cũ khác giữ ý nghĩa giá thay thế đến khi xác định; không chuyển hàng loạt hoặc đoán giá gốc. Khi chuyển qua Admin phải nhập số phụ thu và xác nhận rõ ràng.
- Theo yêu cầu mới nhất, dừng chạy thêm kiểm thử tự động; hoàn tất sửa và cung cấp danh sách để người dùng tự kiểm tra. Báo đúng phạm vi đã kiểm chứng và phần chưa chạy.

## Bổ sung đã chốt ngày 31/10/2026 — ảnh loại phòng

- Người dùng yêu cầu mỗi loại phòng còn thiếu có một ảnh là đủ; tiếp tục giữ gallery cũ. Gắn ảnh theo loại phòng trong từng khách sạn để các phòng vật lý tương ứng dùng chung; không tạo ảnh hay tồn kho giả cho từng số phòng.
- Được lấy ảnh phòng công khai từ website khách sạn và các nền tảng đặt phòng như Agoda, Trip.com, Traveloka… khi xác minh đúng cơ sở/chi nhánh và đúng loại phòng. Dự án dùng trình diễn cho thầy cô, không rao bán. Tiếp tục lưu URL trang, URL ảnh và ngày kiểm tra; không dùng ảnh ngẫu nhiên hoặc ảnh khách sạn khác.
- Đợt ảnh đã bổ sung 125 ảnh vào các gallery trống, giữ giá/tồn/booking/giao diện và trạng thái các loại chưa có giá. Báo cáo, nguồn và kiểm tra: [ảnh loại phòng 31/10/2026](room-type-photos-2026-10-31.md).

## Bổ sung đã chốt ngày 31/10/2026 — sức chứa, tiện ích và giá thật

- Người dùng cho phép tham khảo rồi đặt cấu hình sức chứa/tiện ích phù hợp cho DEMO, không cần giống khách sạn ngoài đời hoàn toàn. Phần bổ sung giả lập phải được ghi rõ là cấu hình DEMO trong bằng chứng và báo cáo; không đổi các dữ kiện đã xác minh thành thông tin tự đặt.
- Người dùng chốt riêng **giá phải lấy giá thật**. Tiếp tục cần đúng khách sạn/hạng, ngày lưu trú và điều kiện giá; không tự nhân giá theo tên hạng/số phòng ngủ, không coi giá thấp nhất của khách sạn là giá mọi hạng. Chưa xác minh được thì giữ trống. Mốc đối chiếu đợt này: 15–17/11/2026, 2 người lớn/1 phòng, ưu tiên VND; chỉ ghi giá ngày/mùa trong phạm vi nguồn chứng minh.
- Yêu cầu bật trạng thái áp dụng các loại chưa lưu trữ; các loại archived, phòng vật lý nghỉ quản lý/đang có booking và liên kết cũ vẫn được giữ. Bật danh mục không tự tạo tồn kho: loại chưa có phòng vật lý chưa thể đặt qua logic hiện tại. Không thay UI/logic, không thêm khách sạn hoặc phòng vật lý, không ghi đè giá ngày/mùa và giá trong booking cũ.

## Áp dụng ngày 01/11/2026 — danh mục DEMO và báo giá theo kỳ

- Đã bật 234 loại, hiện 362/362 loại chưa archived active; giữ 30 loại archived. Điền 133 sức chứa còn thiếu: 4 từ metadata Cloudbeds chính thức của MEANDER, 129 cấu hình DEMO. Bổ sung 5.134 mục tiện ích phòng và 315 tiện ích gắn khách sạn; các mục cũ được giữ.
- Giá xác minh đợt này là **7 tổng báo giá trọn kỳ 15–17/11/2026 của Meliá Vinpearl Huế**, 2 người lớn/1 phòng, VND gồm thuế/phí. Nguồn được kiểm tra 31/10/2026. Lưu nguyên tổng nguồn, điều kiện và URL/hash trong bằng chứng; phân bổ tổng/2 thành **giá bình quân tham khảo cho DEMO**, chỉ đêm 15 và 16/11. Label nêu rõ bình quân/kỳ/khách/thuế. Không mô tả phân bổ này là bảng giá riêng từng đêm của OTA, không biến thành giá cơ bản áp mọi ngày.
- Không điền giá tự đặt cho các hạng chưa có bằng chứng. Giữ giá cơ bản và bảng giá cũ. Số phòng vật lý vẫn 417; 234 loại chưa có phòng vật lý vẫn chưa có tồn để đặt dù active. Giữ ảnh, booking/payment/snapshots, giao diện và logic.
- Kết quả, nguồn và phần còn thiếu từng khách sạn: [cập nhật danh mục 01/11/2026](room-catalog-update-2026-11-01.md).

## Bổ sung đã chốt ngày 02/11/2026 — thông báo trong form đặt phòng

- Mỗi trạng thái phải nói cụ thể khách còn thiếu/sai gì và cách xử lý: ngày nhận/trả phòng riêng biệt, ngày đã qua/thứ tự ngày/kỳ tối đa, loại phòng, số khách, sức chứa, số lượng phòng, yêu cầu thêm. Hiện hướng dẫn sát trường, không chỉ một câu chung chung.
- Có danh sách mục cần sửa bấm tới đúng ô; nêu lý do nút tiếp tục chưa dùng được. Thông báo cập nhật khi sửa thông tin; phân biệt đang kiểm tra tồn, đang lấy giá, hết/thiếu phòng, giá đổi cần xác nhận, cần đăng nhập, sẵn sàng, đang tạo đơn và đã tạo/chuyển trang.
- Lỗi máy chủ hiển thị lý do hữu ích bằng tiếng Việt, giữ chi tiết giới hạn giữ phòng/đơn trùng; phân biệt phiên hết hạn, gửi quá nhanh, lỗi mạng hoặc chưa xác định kết quả tạo đơn. Có liên kết đăng nhập lại/lịch sử khi phù hợp. Không tự gửi lại POST khi chưa rõ kết quả, không hiện lỗi kỹ thuật nội bộ.
- Giữ luồng DEMO, công thức phụ thu, snapshot, giới hạn, QR Banking, OTP, Google Login và bố cục cũ. Không ghi giá/booking DB chính để kiểm tra giao diện. Tiếp tục không chạy bộ kiểm thử tự động theo yêu cầu trước; rà code, cú pháp và ghi danh sách tự kiểm tra.

## Bổ sung đã chốt ngày 02/11/2026 — giá, tổng phòng và thông báo Admin

- Tiếp tục cập nhật giá thật cho các loại phòng đã bổ sung, lưu nguồn/ngày/điều kiện; giữ giá và các đơn đã có, không suy ra giá của hạng khác.
- Người dùng cho phép tạo phòng quản lý cho các loại mới còn 0 phòng, không cần chèn nhãn DEMO/giả lập vào giao diện. Đây là số lượng cấu hình cho dự án, không xác nhận tồn kho thực tế của khách sạn; lưu căn cứ cấu hình nội bộ và giữ nguyên mọi phòng/booking/liên kết cũ.
- Admin phải thông báo từng trường thiếu/sai, ví dụ “Giá phòng chưa nhập.”; hiển thị đồng thời tất cả lỗi, đánh dấu dưới từng ô và đưa con trỏ tới ô đầu tiên cần sửa. Áp dụng cả trang chi tiết khách sạn và form quản lý loại phòng hiện có, giữ chức năng ảnh và phụ thu.
- Bảng danh mục hiển thị rõ giá chưa nhập, loại chưa có phòng quản lý và trạng thái chưa sẵn sàng thay vì chỉ hiện ký hiệu tiền hoặc khẳng định đang bán khi còn thiếu cấu hình.

### Quyết định tiếp nối về giá cơ bản — xác nhận trong cuộc trò chuyện, tiếp tục ngày 04/11/2026

- Người dùng chọn rõ “Dùng giá thật tham khảo làm giá cơ bản dự án”. Với loại còn trống giá cơ bản, được dùng mức giá thật của đúng hạng tại kỳ tham khảo (hoặc bình quân tổng giá kỳ có thuế/phí đã lưu) để cấu hình giá cơ bản; lưu ngày lưu trú, số khách, điều kiện, URL và ngày kiểm tra nguồn. Đây là giá quản lý dự án được người dùng chọn, không khẳng định OTA bán cùng giá mọi ngày.
- Quyết định này thay thế giới hạn trước đó chỉ lưu giá theo kỳ và để giá cơ bản trống dù đã có báo giá thật của hạng đó. Các quy tắc về giá thật, không suy ra giá hạng khác, giữ giá cũ/booking/ảnh và không thêm khách sạn vẫn áp dụng.
- Phòng quản lý bổ sung ngày 02/11: mỗi loại đang 0 phòng nhận 3 phòng, tổng 702 phòng mới/234 loại. Phòng chưa có giá giữ NULL và chưa sẵn sàng nhận đặt; khi có giá xác minh thì chỉ cập nhật các phòng mới tương ứng, bảo toàn phòng và booking cũ.

### Kết quả đã ghi DB ngày 04/11/2026

- Đã điền 104 giá cơ bản còn NULL của 30 khách sạn từ báo giá khớp hạng, cập nhật giá và trạng thái sẵn sàng cho 312 phòng mới tương ứng. Giữ 128 giá cơ bản cũ và các bảng giá/phụ thu/booking đã lưu.
- Hiện 232/362 loại có giá cơ bản; 130 loại còn thiếu nguồn giá khớp, tương ứng 390 phòng mới chưa sẵn sàng. Không có loại chưa lưu trữ nào còn 0 phòng quản lý. Tổng 1.119 phòng vật lý, 1.034 đang quản lý; 85 phòng nghỉ quản lý cũ được giữ.
- Đã thay thông báo chung của Admin bằng lỗi theo từng trường, danh sách bấm tới ô, đánh dấu và cập nhật khi sửa; áp dụng trang chi tiết và modal loại phòng. Rà cú pháp PHP/JavaScript, đối chiếu dữ liệu khi ghi và backup; tiếp tục không chạy bộ kiểm thử tự động theo yêu cầu đã chốt.
- Chi tiết từng khách sạn, từng loại và phần chưa đủ bằng chứng: [giá, tổng phòng và thông báo Admin 04/11/2026](room-admin-update-2026-11-04.md).

## Bổ sung đã chốt ngày 02/11/2026 — căn chỉnh chi tiết giá khách

- Trong bảng từng đêm, bỏ dòng giá cơ bản lặp lại và dòng “Không phụ thu”/“Phụ thu +0”. Giữ một đơn giá áp dụng, số phòng và thành tiền, căn cùng hàng với đêm lưu trú.
- Chỉ hiện ghi chú phụ thu ngày/mùa và số tiền khi phụ thu thực tế lớn hơn 0; không tự suy ra phụ thu từ quy tắc giá thay thế cũ. Ghi chú tổng quát về phụ thu cũng chỉ xuất hiện khi kỳ lưu trú có phụ thu.
- Cập nhật này thay thế yêu cầu trình bày giá cơ bản riêng trong dòng giá khách trước đó; giữ nguyên công thức, dữ liệu giá/snapshot, checkout/hóa đơn và các thông báo đã sửa.

## Bổ sung đã chốt ngày 04/11/2026 — logic Báo cáo doanh thu Admin

- Nối đúng route đang dùng `/api/admin/revenue` với một service báo cáo chung. Bộ lọc Hôm nay/7 ngày/30 ngày/Tháng này/Năm nay/Tùy chỉnh phải thực sự lọc KPI, biểu đồ, Top 5 khách sạn, loại phòng, dịch vụ, phương thức và giao dịch theo cùng kỳ. Kỳ tùy chỉnh tính cả hai đầu, tối đa 366 ngày, báo rõ ngày thiếu/sai.
- Doanh thu ghi nhận theo ngày thanh toán, múi giờ Việt Nam; chỉ tính thanh toán thành công, số tiền khớp DB, đơn đã xác nhận/hoàn thành; một đơn ghi nhận một lần. Không cộng đơn chờ/thất bại/hủy, thông báo lặp hoặc tiền đến muộn của đơn đã hủy.
- Giữ mặc định doanh thu thanh toán thực tế. Có lựa chọn riêng xem Thanh toán DEMO cho luồng giả lập đang dùng; không nhập số DEMO vào doanh thu thực tế, không bật cổng tiền thật.
- Tổng giao dịch đếm bản ghi thanh toán đủ điều kiện; tổng khách sạn đếm tất cả khách sạn có doanh thu, không dùng số hàng Top 5. Bảng giao dịch lấy giao dịch thực, có mã đơn/khách/số tiền/phương thức/trạng thái/thời điểm và phân trang; không dựng bảng từ tổng theo khách sạn.
- Tiền phòng theo loại dùng giá từng đêm đã lưu, fallback snapshot dòng đơn cũ; không dùng bảng giá hiện tại để tính lại. Phụ thu ngày/mùa đã nằm trong tiền phòng. Dịch vụ thêm chỉ đọc dữ liệu có sẵn; thiếu cơ chế/dữ liệu phải nói rõ, không tự tạo phí hoặc doanh thu.
- Giữ bố cục Admin hiện tại; thêm trạng thái đang tải/lỗi/rỗng/tải lại, chống phản hồi cũ ghi đè bộ lọc mới; số tiền không bị làm tròn thành triệu trước khi vẽ biểu đồ. Giữ dữ liệu tháng cho phần khách hàng đang dùng API cũ.
- Đối chiếu DB chính chỉ đọc, không tạo đơn/thanh toán hoặc sửa dữ liệu để làm báo cáo có số. Tiếp tục không chạy bộ test tự động theo yêu cầu trước; cung cấp danh sách để người dùng tự kiểm tra.

## Bổ sung đã chốt ngày 04/11/2026 — Sheet là nguồn địa điểm chính để tạo lịch Đà Lạt

- Người dùng yêu cầu thay nguồn tra địa điểm Geoapify đang không dùng được ở Đà Lạt bằng Google Sheet. Luồng tạo lịch tại địa phương cấu hình nguồn Sheet là **Google Sheets → đồng bộ MySQL → backend chọn địa điểm → Groq → backend kiểm tra → lịch trình**. Giữ nguồn và chức năng cũ ở các địa phương khác.
- Tạo lịch và tư vấn tại Đà Lạt dùng các hàng hợp lệ, đang được phép gợi ý, đúng nguồn/địa phương trong `travel_source_place`. Lấy toàn bộ danh mục để chọn ứng viên, độc lập với giới hạn 12 thẻ tư vấn. Không tự quay lại tra ranh giới/địa điểm Geoapify khi nguồn Sheet thiếu hoặc không có điểm phù hợp; báo rõ vấn đề nguồn. Groq chỉ được chọn ID backend đã cung cấp.
- Giữ nguyên URL Maps, địa chỉ, thời lượng ghé, giá tham khảo và thông tin giờ từ nguồn qua đề xuất/lưu/mở lại. Không suy ra tọa độ, ảnh, giá vé cả nhóm hoặc giờ hoạt động khi Sheet chưa có dữ liệu rõ. Giữ bộ đối chiếu giờ, cảnh báo ngân sách, lọc điểm đóng/vô hiệu hóa, chỉnh sửa thủ công, Áp dụng/Bỏ qua, hoàn tác và PDF.
- Các điểm hiện thiếu tọa độ vẫn được xếp lịch. Tạm chừa **30 phút giữa các điểm** như khoảng đệm lập kế hoạch, ghi rõ chưa xác minh thời gian/quãng đường thực tế; không gắn nhãn thời gian Geoapify hoặc trạng thái đã kiểm tra tuyến. Mở đúng liên kết Maps từng điểm; chưa có tọa độ thì không vẽ tuyến giả. Không ghi nguồn Sheet thành ranh giới hành chính đã xác minh.
- Giữ thời lượng ghé từ nguồn, cân đối các điểm với quỹ giờ, bữa ăn và khoảng đệm; báo khi phải cân đối lại. Khi có yêu cầu/sở thích/ăn uống riêng, không tự thay bằng điểm ngoài lựa chọn AI chỉ để đủ giờ. Rút gọn dữ liệu gửi Groq và giữ đại diện tham quan, ăn uống, cà phê, vui chơi để phù hợp giới hạn yêu cầu; dữ liệu đầy đủ vẫn nằm trong MySQL/snapshot.
- Kiểm tra kết nối/tạo đề xuất thực tế chỉ đọc, không lưu lịch thử hoặc ghi DB/Sheet. Tiếp tục không chạy bộ kiểm thử tự động. Chi tiết triển khai, bằng chứng và danh sách kiểm tra thủ công: [nguồn địa điểm Google Sheet](google-sheet-place-source.md).

## Bổ sung đã chốt ngày 04/11/2026 — Phú Quốc cũng dùng nguồn Sheet

- Theo yêu cầu tiếp nối, bỏ tra địa điểm/ranh giới Geoapify khi tư vấn và tạo lịch Phú Quốc; dùng **tab Phú Quốc → MySQL → Groq → lịch trình**, đồng thời giữ luồng Sheet của Đà Lạt. Các địa phương ngoài hai nguồn này giữ nguyên cách xử lý cũ.
- Hai nguồn có ánh xạ tab/Location và khóa nguồn riêng. Tra Location bằng tên trong DB, không đoán ID. Kiểm tra tiền tố ID `DL`/`PQ`, lọc theo cả nguồn và Location cho việc tạo lịch, tư vấn, nạp lại thẻ, Maps và giờ hoạt động; không trộn điểm giữa hai địa phương.
- Tab Đà Lạt đã được đổi từ `Dia_diem` thành `Đà Lạt` trên Sheet. Đọc được tên mới nhưng giữ khóa nguồn `Dia_diem`, các ID/liên kết/snapshot cũ. Không chép dữ liệu Đà Lạt sang Phú Quốc hoặc sửa Sheet để kết nối.
- Cho phép gợi ý tham khảo với đúng nhãn nguồn mới “Có trong nguồn công khai; cần kiểm tra hoạt động”; nhãn này không xác minh đang hoạt động/mở cửa. Các dòng “Cần đối chiếu hoạt động trước sử dụng”, trạng thái lạ, đóng cửa hoặc bị vô hiệu hóa tiếp tục không được tự bật.
- Đồng bộ cả hai nguồn bằng lịch 15 phút hiện có, giữ chống chồng, không trùng ID. Đọc và kiểm tra tất cả nguồn trước khi ghi; ghi trong một transaction để lỗi một nguồn không cập nhật dở nguồn khác. Lấy dữ liệu thật từ Sheet vào MySQL là công việc đã được yêu cầu; kiểm tra tạo lịch vẫn không lưu lịch thử hoặc ghi Sheet.
- Bản chụp đồng bộ ngày 04/11: Phú Quốc có 80 dòng, 50 được phép gợi ý; Đà Lạt có 82 dòng, 50 được phép gợi ý. Các dòng còn chờ đối chiếu vẫn giữ trong nguồn và bị lọc. Nguồn đã thay đổi số dòng trong lúc thực hiện; giữ các thay đổi đúng theo Sheet, không khôi phục dữ liệu cũ đè lên nguồn mới. Tiếp tục giữ quy tắc giờ/giá/ảnh thiếu, khoảng đệm chuyển điểm chưa xác minh, Áp dụng/Bỏ qua, sửa thủ công, hoàn tác, PDF và không chạy bộ test tự động.

## Bổ sung đã chốt ngày 04/11/2026 — sửa lỗi tạo lịch từ 3 ngày

- Người dùng kiểm tra Đà Lạt: lịch 1 ngày tạo được nhưng từ 3 ngày gặp “AI trả lịch chưa hợp lệ”. Phải sửa cả luồng nhiều ngày và giữ luồng 1 ngày, không giảm số ngày người dùng chọn hoặc bỏ bước kiểm tra dữ liệu để báo thành công.
- Đã tái hiện lỗi thật: Groq trả HTTP 200, JSON hợp lệ nhưng `days` có 5 phần tử cho yêu cầu 3 ngày, trong đó 2 phần tử thiếu ngày/hoạt động. Với GPT-OSS 20B/120B, dùng schema chặt có đúng khóa từng ngày yêu cầu rồi chuẩn hóa về định dạng lịch hiện có. Các model khác giữ JSON object cùng kiểm tra backend. Không tự thêm hoạt động cho ngày thiếu hoặc bỏ qua phần tử lạ để giả lập lịch hợp lệ.
- Mỗi phần yêu cầu AI của nguồn Sheet tối đa 3 ngày để phù hợp giới hạn kích thước yêu cầu. Ghép đủ toàn bộ lịch; giữ danh sách loại trừ địa điểm và chi phí đã tính qua các phần. Không mất ngày, trùng điểm, tính ngân sách lại từ đầu hoặc ghi lịch dở nếu một phần thất bại. Giữ cách sửa riêng ngày/buổi, Áp dụng/Bỏ qua, hoàn tác, lưu/mở lại và PDF.
- Kiểm tra cấu trúc/ngày/ID/kiểu số/điểm trùng vẫn bắt buộc. Khi AI trả sai, yêu cầu sửa đúng các trường lỗi tối đa một lần; vẫn báo lỗi thật nếu chưa đạt. Ghi mã trường và metadata an toàn để truy nguyên, không ghi prompt, phản hồi thô, nội dung suy luận hoặc credentials.
- Số điểm ưu tiên không được khiến lịch có trải nghiệm dài từ nguồn bị loại vô lý: nguồn Sheet được phép ít điểm hơn khi thời lượng ghé và các khoảng chừa đã chiếm ít nhất 75% quỹ giờ. Giữ mức tối thiểu đã yêu cầu rõ ràng và chặn lịch quá ít điểm/thời lượng ngắn. Không cắt thời lượng nguồn hay bịa thời gian tuyến đi để làm vừa lịch.
- Nếu Groq trả 429 kèm `Retry-After` không quá 45 giây, chờ theo header và thử lại tối đa một lần trong phần đang tạo, giữ kiểm tra hủy/hết thời gian. Hạn mức không phục hồi hoặc thời gian chờ quá dài vẫn báo lỗi quota; không tự đổi model, nâng gói hoặc tạo lịch giả.
- Tiếp tục không chạy bộ test tự động và không lưu lịch thử/ghi DB hay Sheet để kiểm tra. Bằng chứng tái hiện, xác nhận Groq thật và danh sách tự kiểm tra: [sửa lịch nhiều ngày 04/11/2026](itinerary-multi-day-fix-2026-11-04.md).

## Bổ sung đã chốt ngày 13/12/2026 — logo mới “Gối đôi”

- Người dùng chọn rõ logo mới thay logo chữ cũ: icon **cánh mềm / gối đôi** (hai lớp cánh trên một đường giường) đặt bên trái chữ **ANGEL** (Libre Caslon Text Bold, đã chuyển thành path), màu navy `#142b49` đồng bộ UI.
- File trong `public/image/brand/`: `angel-logo.png` (2172×724, tỷ lệ 3:1 như logo cũ, nền trong suốt), `angel-logo.svg` (bản gốc vector), `angel-logo-white.png/.svg` (dùng trên nền tối), `angel-mark.png/.svg` (icon vuông không chữ).
- Mọi nơi dùng logo đi qua `config/brand.php` (`logo`, `logo_url`, `mark_url`…); không hard-code đường dẫn. Email và PDF tiếp tục dùng PNG. Sidebar Admin thu gọn dùng `mark_url` thay vì cắt ảnh logo.
- Người dùng yêu cầu áp dụng mẫu “Gối đôi” cho **toàn bộ dự án**: header/footer khách, trang đăng nhập/đăng ký, khung tài khoản, sidebar Admin (đầy đủ + thu gọn), email, hóa đơn PDF, og:image đều lấy logo qua `config/brand.php`.
- Nền tối dùng bản trắng: partial `partials.brand-logo` nhận `['brandLogoVariant' => 'white']`; hiện áp dụng cho panel trái trang Login Admin (nền xám đậm, bản navy gần như không đọc được).
- Dùng **cả 2 bản logo theo theme** (người dùng chốt 13/12/2026): mặc định bản navy; khi `<html>` có `data-theme="dark"` hoặc class `dark` thì logo và icon sidebar thu gọn tự đổi sang bản trắng (`partials/brand-logo-theme-styles`). Hiện Admin **chưa có nút đổi sáng/tối**; chỉ làm sẵn logic logo, chưa thêm dark mode. Khi làm dark mode chỉ cần đặt một trong hai dấu hiệu trên cho `<html>`.
- Logo vuông cho kênh thanh toán: `public/image/brand/angel-payment-white.png` (khuyên dùng) và `angel-payment-navy.png`, 512×512, nền đặc.
- Favicon `public/favicon.ico` (16/32/48) dùng icon Gối đôi trắng trên ô navy bo góc; bản gốc `public/image/brand/angel-favicon.svg` và `angel-favicon-256.png`.
- Giữ file cũ `public/image/Logo thương hiệu.png`, không xóa. Các mã nội bộ `AUREL-HD-…`, `AUREL-PAY-…` là mã đơn/thanh toán, không phải logo nên giữ nguyên.

## Bổ sung đã chốt ngày 13/12/2026 — thanh toán payOS tự xác nhận

- Người dùng yêu cầu tích hợp payOS, đọc khóa từ `.env` (`PAYOS_CLIENT_ID`, `PAYOS_API_KEY`, `PAYOS_CHECKSUM_KEY`), và hệ thống **tự xác nhận** thanh toán. Áp dụng vào luồng đặt phòng hiện tại; không bật V2.
- Tắt mặc định (`PAYOS_ENABLED=false`): khi tắt giữ nguyên màn hình QR chuyển khoản tĩnh và công cụ Admin như cũ.
- Chỉ xác nhận khi payOS báo đã nhận tiền (webhook có chữ ký hợp lệ hoặc server tự hỏi API payOS); trình duyệt không được tự báo thành công. Dùng lại sổ chống trùng, kiểm tra số tiền, đối soát, hóa đơn và thông báo đã chốt. Thiếu/lệch tiền hay tiền đến muộn → đối soát, không tự xác nhận.
- Link payOS hết hạn cùng thời gian giữ phòng 10 phút; khách hủy đơn thì hủy link. Không lưu/in khóa trong code, log hay Git.
- Chi tiết, cách cấu hình và kết quả kiểm thử: [tích hợp payOS](payos-integration.md).

## Bổ sung đã chốt ngày 13/12/2026 — tiêu đề trang Quản lý Khách sạn

- Khối tiêu đề trang Admin “Quản lý Khách sạn” được làm đẹp theo yêu cầu người dùng (thẻ nổi nhẹ, ô icon navy, nút “Thêm khách sạn” căn phải, gọn trên điện thoại). Chỉ áp dụng cho trang này qua class `hotels-hero` trong `resources/views/admin/hotels.blade.php`; breadcrumb top bar và các trang Admin khác giữ nguyên. Nút “Thêm khách sạn” (`data-admin-action="add"`, `openAddModal()`), thống kê, bộ lọc và bảng không đổi.

## Bổ sung đã chốt ngày 13/12/2026 — hoàn thiện danh mục và logo phía khách

- Người dùng yêu cầu điền giá cho các loại phòng còn trống giá, bật hết khách sạn và điền thông tin còn thiếu; **được tự chọn giá, không cần báo giá thật, và không ghi nhãn DEMO trong giao diện/nội dung hiển thị**. Quyết định này chỉ thay yêu cầu “giá phải lấy giá thật” cho các loại còn **thiếu giá**; giá đã có giữ nguyên. Căn cứ nội bộ vẫn lưu trong `hotel_room_type_evidence` (`project-price-20261213`) để phiên sau không coi các giá này là giá đã xác minh.
- Thực hiện bằng `php artisan catalog:complete` (mặc định chỉ xem kế hoạch, `--apply` mới ghi; chạy lại không đổi thêm). Không bịa số điện thoại/email; không tạo phòng/khách sạn/loại mới. Chi tiết: [hoàn thiện danh mục](catalog-completion.md).
- Logo phía khách: header/footer/đăng nhập đã dùng logo Gối đôi qua `partials.brand-logo`. Header thu gọn trên điện thoại (≤639px) dùng icon vuông `config('brand.mark_url')` vì logo đầy đủ quá nhỏ ở 44px.

## Bổ sung ngày 13/12/2026 — gộp thay đổi local và logo theo chế độ tối của Admin

- Đã gộp nhánh `local-backup` (thay đổi local của người dùng: chuyến bay, mã giảm giá, giá ưu đãi theo khách sạn, Cài đặt Admin, đổi tên AUREL → ANGEL…) với logo Gối đôi, payOS, tiêu đề Admin và lệnh `catalog:complete`. Giữ nguyên các tính năng của cả hai bên.
- Xung đột đã giải quyết: hủy đơn vừa hủy link payOS vừa dùng thông báo không còn chữ DEMO; trang thanh toán dùng payOS khi bật, khi tắt dùng tài khoản nhận tiền/QR từ Cài đặt Admin (`SiteSettings`); nút tải hóa đơn giữ tên tệp `ANGEL-hoa-don-`.
- Chế độ tối Admin (Cài đặt → Giao diện) bật `html.admin-dark` (đảo màu bằng bộ lọc). Logo và icon sidebar thu gọn tự đổi sang bản trắng khi có `html.admin-dark`, `html[data-theme="dark"]` hoặc `html.dark` (`partials/brand-logo-theme-styles`).
- Test `LocalBookingDemoTest` cập nhật mã hóa đơn hiển thị `ANGEL-HD-` theo việc đổi tên của người dùng.

## Bổ sung đã chốt ngày 13/12/2026 — tài khoản nhận tiền là MB Bank

- Người dùng chọn nhận tiền vào **MB Bank** (tài khoản đã liên kết payOS) và dùng payOS để tự xác nhận. Mặc định “Tài khoản nhận tiền” trong code đổi từ Vietcombank sang MB Bank `98833066778899` (NGUYEN TRAN QUOC ANH), ảnh QR `image/payments/mb-transfer-qr.png`; ảnh Vietcombank cũ vẫn giữ trong thư mục. Cài đặt Admin đã lưu vẫn được ưu tiên. Chi tiết: [tích hợp payOS](payos-integration.md#tài-khoản-nhận-tiền-13122026).

## Bổ sung đã chốt ngày 13/12/2026 — QR thanh toán điền sẵn số tiền

- Người dùng yêu cầu khi quét QR thanh toán phải hiện sẵn số tiền. payOS dùng QR động của payOS; khi payOS tắt, QR dự phòng dựng theo từng đơn với số tiền và nội dung `AG{mã đơn}` cho các ngân hàng có BIN đã biết, còn lại giữ ảnh QR tĩnh trong Cài đặt. Chi tiết: [tích hợp payOS](payos-integration.md).

## Sửa ngày 13/12/2026 — không có mã QR payOS với đơn 1 ₫

- Nguyên nhân: code tự đặt mức tối thiểu 1.000 ₫ (không phải quy định của payOS) nên đơn 1 ₫ bị từ chối, và thông báo bị dòng trạng thái tự làm mới che mất. Đã bỏ mức tự đặt (chỉ cần số tiền > 0, mức tối thiểu do payOS kiểm tra) và hiện lý do lỗi cố định dưới khung QR (chi tiết từ payOS chỉ trả về ở môi trường local/test).

## Bổ sung đã chốt ngày 13/12/2026 — tab Thanh toán riêng cho khách

- Người dùng yêu cầu thanh toán không nằm dưới “Lịch sử đặt phòng”: tạo model và một tab/trang riêng. Đã thêm mục **Thanh toán** trong khung tài khoản khách (`/payments`), trang trả tiền sáng mục này thay vì “Lịch sử đặt phòng”, model `PayosPaymentLink`. Giữ nguyên trang lịch sử đặt phòng, trang trả tiền và bảng “Lịch sử thanh toán” trong trang trả tiền. Chi tiết: [tab Thanh toán của khách](customer-payments.md).

## Bổ sung đã chốt ngày 13/12/2026 — thanh toán chạy trong dự án, tốc độ, quay lại và email

- Người dùng yêu cầu khách thanh toán ngay trong dự án (mở tab payOS chỉ là lựa chọn phụ, giao diện phải thiết kế lại), tối ưu thời gian tải 3–4 giây, màn hình thành công khi quay lại và email xác nhận sau thanh toán. Đã làm: khung thanh toán mới, thẻ “Thanh toán thành công”, email tách khỏi request xác nhận, công cụ chẩn đoán email (`booking:mail-status`) và đo thời gian (`Server-Timing`). Chi tiết: [tốc độ và email](payment-speed-and-email.md).
- Phần chậm do máy chủ một luồng (`php artisan serve`) và OPcache CLI chưa bật chỉ khắc phục được trên máy chạy site, đã ghi hướng dẫn; chưa đo được trên máy thật của người dùng.

## Bổ sung đã chốt ngày 13/12/2026 — đặt thêm đơn cùng kỳ lưu trú và tăng tốc chọn phòng

- Người dùng yêu cầu bỏ giới hạn "mỗi khách một đơn cho cùng khách sạn và cùng ngày" vì không đặt thêm được. Quyết định: khác loại phòng luôn đặt thêm được; cùng loại chỉ bị chặn khi đang có đơn **chờ thanh toán** của loại đó (tránh bấm đúp); đơn đã thanh toán, đã hủy hay hết hạn không chặn. Giữ hạn mức 3 đơn/10 phòng chờ, tồn phòng và thời gian giữ phòng. Cần `php artisan migrate` (thay đổi chỉ mục `uq_booking_active`, giữ tên/5 cột/tính duy nhất).
- Người dùng yêu cầu giao diện đặt phòng và chọn phòng phản hồi trong khoảng 0,5 giây: một API `stay-options` thay cho 13–14 lời gọi, nhớ kết quả 30 giây, đổi số khách và chọn loại phòng không gọi server, +/- chờ 150 ms, kiểm tra schema được nhớ. Chi tiết, số đo và giới hạn: [đặt nhiều đơn và tăng tốc](booking-speed-and-multi-orders.md).

## Bổ sung đã chốt ngày 13/12/2026 — trang thanh toán độc lập 2 bước (Thông tin → Thanh toán)

- Người dùng yêu cầu: (1) thêm bước nhập thông tin khách như Traveloka; (2) không hiện QR ở màn đầu, thay nút "Mở trang thanh toán payOS" bằng **"Tiếp tục"**, bấm xong mới hiện QR payOS ngay trong trang của dự án; bỏ hẳn liên kết sang trang payOS (không còn dùng `checkout_url` trên giao diện khách); (3) trang thanh toán là **trang riêng**, không nằm trong khung tài khoản/"Lịch sử đặt phòng"; (4) giao diện thanh toán theo logic Traveloka (đếm ngược giữ phòng, "Quét mã QR để thanh toán", "Lưu mã QR", "Cách thanh toán bằng QR", "Đã thanh toán xong? — Vâng, tôi đã trả tiền", thẻ "Tóm tắt khách sạn"), có hình nền riêng của Angel (SVG tự vẽ, không dùng hình/logo của bên khác).
- **Giữ nguyên logic thanh toán** đã chốt: tạo mã payOS sớm, tự xác nhận khi tiền về, màn hình thành công, email xác nhận, QR VietQR dự phòng khi payOS tắt, `payos=return|cancel`, lịch sử giao dịch của đơn. Chỉ đổi cách tổ chức giao diện.
- Trang khách `/payments/bookings/{id}` dùng view `demo.checkout` (+ `public/css/angel-checkout.css`, `public/js/angel-checkout.js`). Trang Admin xử lý thanh toán vẫn dùng `demo.payment-panel`/`payment-script`, không đổi. Tab "Thanh toán" trong khung tài khoản (`/payments`) vẫn giữ.
- Bước 1 lưu vào bảng mới `booking_guest` (migration `2026_12_13_000004`) qua `PUT /api/demo/bookings/{id}/guest`: họ, tên đệm & tên riêng, email, điện thoại, yêu cầu đặc biệt (ghép vào `booking.special_request`, tối đa 500 ký tự). Chỉ sửa được khi đơn còn chờ thanh toán. Email xác nhận gửi tới **email liên hệ** nhập ở bước 1 (nếu hợp lệ), nếu không thì email tài khoản.
- Chi tiết: [docs/checkout-two-step.md](checkout-two-step.md).
- Nút "Tiếp tục" đặt trong thẻ tóm tắt bên phải (người dùng yêu cầu), không nằm cuối form.
- Ô "Tên đệm" (trước là "Tên đệm & tên riêng") và "Họ" không tự lấy từ tên tài khoản đăng nhập (họ tên là của người lưu trú, khách tự nhập); bỏ dòng "Đăng nhập với tên …". Email và số điện thoại vẫn điền sẵn từ tài khoản.
- Banner đếm ngược "Chúng tôi giữ phòng…" chỉ hiện ở bước 2 (Thanh toán, khi có QR), không hiện ở bước 1. Đơn vẫn bị giữ/hết hạn theo thời hạn như cũ ở phía máy chủ.
- QR thanh toán là mã VietQR (chuẩn NAPAS): hiện nhãn "VietQR" và dòng "Đơn vị nhận: Angel · Đặt phòng khách sạn". Nội dung chuyển khoản đổi từ `AG{id}` thành `ANGEL{id}` (≤9 ký tự theo giới hạn payOS). Tên chủ tài khoản vẫn là tên thật của tài khoản ngân hàng nhận tiền, không đặt tên công ty giả.
- "← Quay lại thông tin liên hệ" nằm đầu bước 2, phía trên đồng hồ và mã QR.
- Sửa theo yêu cầu: nội dung chuyển khoản payOS là "Thanh toan tien phong" (không dấu, 21 ký tự, tối đa 25 với tài khoản đã liên kết); bỏ dòng "Đơn vị nhận". Khi payOS tắt, QR dự phòng vẫn dùng `ANGEL{id}` để đối soát thủ công.
- Nền trang thanh toán đổi sang chủ đề "gối đôi" (phòng ngủ: giường, hai gối, đèn ngủ, cửa sổ trăng sao), SVG tự vẽ tại `public/image/checkout/angel-checkout-bg.svg`. Dòng "Ngân hàng" hiện logo nếu có file `public/image/banks/{mã BIN}.png` (MB = `970422.png`), không có thì hiện ô chữ viết tắt (MB).
- Giữ nền phòng ngủ đêm, giảm 10% độ sáng (`filter:brightness(.9)`). Email xác nhận: chào theo tên người lưu trú (họ tên nhập ở bước Thông tin, nếu có), thêm dòng "Người lưu trú" và "Liên hệ", logo bản trắng trên header navy (trước đó logo navy chìm vào nền).
- Hóa đơn PDF: logo hiện đúng trong file đính kèm email (sửa cấu hình `chroot` của dompdf bị `setOptions` ghi đè), thông tin khách trên hóa đơn dùng họ tên/email/điện thoại người lưu trú nhập ở bước Thông tin (nếu có). Tên người gửi email là ảnh/logo: không làm được (Gmail chỉ hiện tên chữ + ảnh đại diện của tài khoản gửi), logo đã nằm trong header email.
- Hóa đơn PDF không lấy tên tài khoản: "Họ tên" = Họ + Tên đệm nhập ở bước Thông tin (đơn cũ chưa có thì hiện "—"); lời chào email dùng "Quý khách" khi chưa có tên người lưu trú. Đang chờ người dùng chọn kiểu giao diện hóa đơn mới (3 mẫu: banner / tối giản / biên lai).
- Hóa đơn PDF đổi sang kiểu **biên lai** (mẫu C người dùng chọn): thẻ trắng bo góc trên nền trang xanh nhạt `#DCE8F8` (để thẻ không chìm), đầu thẻ xanh có logo trắng, số tiền lớn, đường xé đứt nét, chi tiết từng đêm, tổng cộng. Giữ nguyên dữ liệu: giá cơ bản/phụ thu từng đêm, giảm giá, tên người lưu trú.

## Bổ sung đã chốt ngày 13/12/2026 — bỏ quyền Admin duyệt đánh giá

- Người dùng yêu cầu bỏ bước Admin duyệt đánh giá. Quyết định: đánh giá của khách đã thanh toán thành công được **đăng ngay** (`review.status='approved'`), vẫn giữ các điều kiện cũ (chủ đơn, đã thanh toán đủ, mỗi khách một đánh giá/khách sạn). Thông báo cho khách đổi thành "đã được đăng".
- Admin chỉ còn **xem, lọc và xóa** đánh giá; đã bỏ route `PATCH /api/admin/reviews/{id}/status` và các nút Duyệt/Ẩn. Dashboard Admin: "Đánh giá chờ duyệt" đổi thành "Đánh giá mới" (7 ngày) và danh sách 5 đánh giá mới nhất.
- Migration `2026_12_13_000005_publish_pending_reviews`: đánh giá đang "pending" cũ được đăng và tính lại điểm trung bình; đánh giá "hidden" Admin từng ẩn giữ nguyên ẩn.
- `tests/Frontend/hotel-feedback.browser.cjs` còn mô tả luồng duyệt cũ (không chạy được trong môi trường này), cần viết lại khi có máy chạy trình duyệt thật.

## Bổ sung đã chốt ngày 13/12/2026 — trang "Chi tiết thanh toán" của Admin chỉ để xem

- Người dùng đồng ý hướng: nút "Xử lý thanh toán" đổi thành **"Chi tiết thanh toán"**; bốn nút tay "Thông báo thành công/thất bại/Hủy/Kết thúc thời hạn" **ẩn mặc định** (tiền thật do payOS tự xác nhận). Chỉ bật bằng `PAYMENT_ADMIN_SIMULATE=true` trong `.env` khi demo/test (server cũng trả 403 cho `POST /api/admin/demo/bookings/{id}/simulate` khi cờ tắt; môi trường `testing` mặc định bật).
- Trang có thẻ **Thanh toán payOS** (chỉ xem: mã payOS, trạng thái, số tiền, đã nhận), nút **"Kiểm tra lại với payOS"** (`POST /api/admin/demo/bookings/{id}/payos-sync`, cùng đường xác nhận an toàn như scheduler/webhook) và cảnh báo + liên kết "Giao dịch cần đối soát" khi có tiền đến sau lúc đơn kết thúc.

## Bổ sung đã chốt ngày 13/12/2026 — hiển thị đánh giá Google Maps (chỉ xem)

- Người dùng chỉ cần **hiển thị** đánh giá lấy từ Google Maps, không cần chức năng viết thêm. Đã thêm khối "Từ Google Maps" ngay dưới "Đánh giá khách hàng" ở trang khách sạn: điểm Google, số đánh giá và tối đa 5 đánh giá gần đây, có ghi nguồn Google, tên tác giả và liên kết "Xem trên Google Maps". Đánh giá của khách Angel vẫn là phần chính, hai khối tách riêng.
- Dùng Places API (New) qua `GET /api/hotels/{id}/google-reviews` (`App\Services\GooglePlacesReviews`). Khóa nằm trong `.env` (`GOOGLE_PLACES_API_KEY`), không in/commit. Chỉ cache 1 giờ, **không lưu nội dung đánh giá của Google vào cơ sở dữ liệu** (chỉ `hotel.google_place_id`). Không có khóa, không có Place ID hoặc Google lỗi thì khối tự ẩn, trang không bị ảnh hưởng.
- Lệnh `php artisan hotels:find-google-places [--apply]` gợi ý Place ID theo tên + địa chỉ khách sạn (mặc định chỉ liệt kê; `--apply` chỉ ghi khi tên khớp ≥ 60%).

## Bổ sung đã chốt ngày 13/12/2026 — chọn Claude làm AI cho Lịch trình AI

- Người dùng nhận xét câu trả lời của AI trong Lịch trình AI/trợ lý chưa tự nhiên (mô hình đang dùng là `openai/gpt-oss-20b` chạy trên **Groq**) và muốn chuyển sang **Claude**.
- Đã thêm lớp `App\Services\Itinerary\AiGateway`: mọi lời gọi AI (tư vấn chat, tạo lịch theo khung giờ, trình tạo lịch cũ, chat lịch trình cũ) đi qua đây. `AI_PROVIDER=groq` (mặc định, giữ nguyên hành vi cũ) hoặc `AI_PROVIDER=anthropic`. Claude dùng `ANTHROPIC_API_KEY` và `ANTHROPIC_MODEL` (mặc định `claude-sonnet-5-5`); khóa nằm trong `.env`, không in/commit.
- **Gói Claude Pro không kèm API.** Cần API key riêng từ Anthropic Console (trả theo lượng dùng). Chưa có khóa thì giữ `AI_PROVIDER=groq`.
- Khi dùng Claude, schema JSON của bộ lập lịch được đưa vào chỉ dẫn hệ thống; kiểm tra kết quả (`FixedSlotPlanner::issues`) giữ nguyên nên câu trả lời sai vẫn bị từ chối và thử lại.
- Chưa thử với khóa Claude thật (chỉ kiểm tra bằng Http::fake). `groq-config`, `itineraries`, `itinerary-planner`, `itinerary-geoapify`, `travel-assistant` cho kết quả y như trước khi thêm lớp này.

## Bổ sung đã chốt ngày 13/12/2026 — gộp danh sách khi khách bổ sung trong chat

- Người dùng đồng ý sửa điểm yếu: trước đây `interests`, `constraints`, `food_restrictions`, `excluded_ids` do AI gửi lên **thay hẳn** danh sách cũ nên một câu "thêm món chay" có thể làm mất sở thích đã có.
- Nay `ConversationState::merge` **cộng** mục mới vào mục cũ (bỏ trùng không phân biệt hoa/thường, giữ thứ tự, tối đa 30 mục; địa điểm loại trừ 500). Chỉ thay hẳn khi khách nói rõ: AI ghi danh sách mới đầy đủ kèm `replace_lists=[tên trường]`; muốn xóa hết thì đặt trường đó là `null`. Các trường vô hướng (ngày, ngân sách, số người...) vẫn thay khi khách đính chính.
- Prompt `AUREL:UNDERSTAND` được cập nhật tương ứng. Test: `phpunit.conversation-state.xml`.

## Bổ sung đã chốt ngày 13/12/2026 — khu "Cảm hứng cho chuyến đi" ở bước 1 của Lịch trình AI

- Người dùng muốn học theo trang gợi ý hướng dẫn du lịch nước ngoài: ở màn đầu của Lịch trình AI thêm **điểm đến nổi bật** và **cẩm nang gợi ý**. Chọn làm mức 1 + 2 (giữ nguyên form và toàn bộ logic lập lịch).
- Phần mới `user/itineraries/inspiration-section.blade.php` (CSS cuối `aurel-itinerary-planner.css`), nằm dưới form bước 1 và tự ẩn ở bước 2. Dùng dữ liệu thật của Angel: chip điểm đến lấy từ chính ô "Điểm đến" (chỉ gồm điểm đến đã hỗ trợ lập lịch), thẻ cẩm nang lấy từ `GET /api/guides?per_page=24` (ảnh bìa, danh mục, địa phương, ngày đăng; không có lượt thích/xem giả).
- Bấm chip: tự chọn điểm đến trong form, cuộn lên form và lọc cẩm nang theo nơi đó (bấm lại để bỏ lọc). Điểm đến chưa có cẩm nang thì báo rõ, không để trống. Thẻ cẩm nang mở bài ở tab mới để không mất form đang nhập. Cẩm nang lỗi/chưa có thì phần đó tự ẩn.
- Chưa làm mức 3 ("Dùng cẩm nang này để lên lịch", đưa nội dung bài vào AI) và chưa thêm khối "Trải nghiệm"; để sau khi AI ổn.
- Lệnh chỉ đọc `php artisan guides:audit-media` liệt kê từng cẩm nang (trạng thái, địa phương, ảnh bìa có file thật hay thiếu) và số trải nghiệm có ảnh kèm nguồn. Lưu ý: cẩm nang nhập từ blog cũ ở trạng thái nháp, chưa gán địa phương và trỏ ảnh `image/<file>` không có trong repo; chip điểm đến ở Lịch trình AI chỉ đếm bài đã xuất bản và đã gán địa phương.
- Cập nhật sau khi người dùng xác nhận trải nghiệm có ảnh thật: khu "Cảm hứng cho chuyến đi" thêm khối **Trải nghiệm gợi ý** (từ `GET /api/experiences`, ảnh có nguồn, danh mục, tóm tắt) đặt trên khối Cẩm nang. Chip điểm đến đếm cả trải nghiệm lẫn cẩm nang theo **tên địa phương** (API trải nghiệm không có id), lọc cả hai khối khi chọn chip.

## Bổ sung đã chốt ngày 13/12/2026 — bỏ thông báo nguồn Sheet, bỏ khung xám ảnh, thêm đường cấp ảnh cho dòng Sheet

- Người dùng yêu cầu **bỏ** đoạn "Lịch dùng danh sách địa điểm từ nguồn Google Sheet; bạn cần kiểm tra đúng chi nhánh… Lịch tạm chừa 30 phút… quãng đường và tuyến đi chưa được xác minh" khỏi Lịch trình AI. Đã bỏ ở ghi chú khu vực lập lịch, cảnh báo của lịch, tóm tắt trợ lý và lịch cũ đã lưu (lọc khi hiển thị). **Hành vi xếp lịch giữ nguyên** (vẫn chừa khoảng đệm 30 phút), chỉ không còn nói ra.
- Địa điểm không có ảnh **không còn khung xám** "Chưa có ảnh phù hợp cho địa điểm này"; chỉ còn "Thử lại" khi tải ảnh lỗi mạng. Địa điểm có ảnh vẫn hiện như cũ.
- Cho phép dòng Google Sheet có ảnh **khi có bản ghi duyệt tay** (`"providers":["google_sheet"]`, khớp đúng tên, có tác giả + giấy phép); không suy đoán ảnh. Google Sheet vẫn chỉ đọc. Hướng dẫn và kiểm tra: [itinerary-place-photos.md](itinerary-place-photos.md), `phpunit.place-photo.xml`.
- Hồi quy: các bộ `itineraries`, `itinerary-planner`, `itinerary-geoapify`, `travel-assistant`, `groq-config` cho số liệu y hệt trước khi sửa. `tests/Frontend/itinerary-planner.browser.cjs` đã sửa theo (chưa chạy được vì cần trình duyệt thật).
- Người dùng cho biết bản quyền ảnh không cần chặt vì chỉ để demo (Codex cũng từng thêm ảnh). Đã thêm lệnh `itinerary:fetch-place-photos` (xem trước, `--apply` mới ghi) tự tìm ảnh cho địa điểm Sheet từ cột "Ảnh có quyền sử dụng" hoặc Wikimedia Commons; chi tiết trong [itinerary-place-photos.md](itinerary-place-photos.md). Chưa chạy được với Commons thật từ môi trường làm việc (mạng bị chặn), mới kiểm bằng Http::fake.
- Người dùng muốn ảnh địa điểm Sheet "tự lấy trên mạng, tự cập nhật": đã làm tìm ảnh tự động trên Wikimedia Commons khi mở lịch (có nhớ kết quả, lỗi mạng không ảnh hưởng, ưu tiên bản ghi duyệt tay). Rủi ro chấp nhận: có thể ra ảnh chưa đúng địa điểm; bản quyền không chặt vì chỉ demo.
- Lưu ý thực tế (13/12/2026): Wikimedia trả HTTP 429 cho yêu cầu ẩn danh từ địa chỉ mạng dùng chung của môi trường làm việc nên chưa kiểm chứng được bằng Commons thật. Code coi 429/5xx là lỗi tạm (không ghi nhớ "không có ảnh", chỉ nhớ 10 phút); lệnh `itinerary:fetch-place-photos` chờ theo Retry-After và nghỉ 0,7 giây giữa các yêu cầu.

## Bổ sung đã chốt ngày 13/12/2026 — mở rộng điểm đến cho Lịch trình AI (tỉnh/thành khác)

- Người dùng thấy danh sách điểm đến bị "cố định". Nguyên nhân: danh sách lấy từ bảng `itinerary_destination`, bảng này chỉ được điền **một lần** lúc chạy migration; điểm đến thêm sau đó không có dòng nên không bao giờ hiện.
- Quy tắc cũ được **giữ**: điểm đến phải được bật (`itinerary_destination.enabled`) và **không tạo địa điểm từ chữ gõ bất kỳ** (test `test_supported_destination_search_and_no_free_text_creation` vẫn pass).
- Cách mở rộng: danh mục địa danh du lịch Việt Nam `resources/content/itinerary/destinations.json` (47 nơi: Huế, Hội An, Nha Trang, Sa Pa, Hạ Long, Ninh Bình, Cần Thơ, Mũi Né, Côn Đảo, Phong Nha… kèm biệt danh, vùng, tọa độ gần đúng). Ở form tạo lịch có link **"Không thấy điểm đến của bạn? Thêm tỉnh/thành khác"**: nhập hoặc chọn gợi ý → `POST /api/v2/itineraries/destinations` → máy chủ khớp tên (bỏ dấu, biệt danh "Sài Gòn", "Khánh Hòa"…) với danh mục, tạo `location` nếu chưa có và bật `itinerary_destination`, rồi chọn luôn điểm đến đó. Tên ngoài danh mục bị từ chối (422), điểm đến Admin đã khóa vẫn bị khóa. Giới hạn 20 lần/phút.
- Lưu ý: tạo lịch tự động ở điểm đến mới cần nguồn địa điểm: Google Sheet riêng cho địa phương đó, hoặc Geoapify (`GEOAPIFY_API_KEY`) kèm trải nghiệm đã duyệt. Thiếu nguồn thì hiện thông báo rõ và vẫn lập lịch thủ công được. Trợ lý chat (khung hội thoại) chưa đổi: vẫn chỉ nhận điểm đến đã bật.
- Test: `phpunit.itinerary-destinations.xml` (5 test); các bộ lịch trình khác cho số liệu y hệt trước khi sửa.
- Lệnh chẩn đoán `php artisan itinerary:check-destinations [tên…]` (người dùng đã có `GEOAPIFY_API_KEY`): thử từng điểm đến, báo số địa điểm, nguồn (Google Sheet / Geoapify ranh giới hành chính / vùng tìm gần đúng) hoặc mã lỗi (`region_unverified`, `insufficient_places`, `geoapify_quota`, `geoapify_access_denied`). Không in khóa. Tên truyền vào được thêm từ danh mục nếu chưa có.
- Kết quả chạy `itinerary:check-destinations` trên máy người dùng (13/12/2026): Nha Trang (vùng tìm gần đúng, 11 địa điểm), Huế (23), Đà Nẵng (18), Hà Nội (25) tạo lịch được; **Hội An và Sa Pa** không xác minh được ranh giới (`region_unverified`). Người dùng yêu cầu: tỉnh/nơi vướng ranh giới thì **ghi "đang cập nhật"** cho khách. Đã làm: lỗi `region_unverified`/`insufficient_places` nay có thông báo thân thiện ("Dữ liệu địa điểm của … đang được cập nhật…"), điểm đến đó được đánh dấu `updating` (nhớ 6 giờ, tự xóa khi lần sau xác minh được) → trong ô điểm đến hiện "(đang cập nhật)", khi chọn có thông báo ngay dưới ô, chip điểm đến ghi "đang cập nhật". Mã lỗi giữ nguyên; lập lịch thủ công vẫn dùng được.

## Bổ sung đã chốt ngày 13/12/2026 — ngày 1 (và các ngày) ít hoạt động: thêm Ngày khởi hành và Nhịp độ vào form

- Người dùng thấy lịch trình, nhất là ngày 1, có quá ít hoạt động. **Nguyên nhân tìm được** (có test `tests/Feature/DailySlotDatedHoursTest.php`): khi form **không có ngày khởi hành**, `DailySlotPolicy::start` coi lịch là "chưa rõ ngày" và chỉ nhận địa điểm **mở cửa đúng khung giờ cả 7 ngày trong tuần**; quán/điểm nghỉ một ngày bất kỳ bị loại hẳn khỏi mọi ngày. Form trước đây không hỏi ngày nên luôn rơi vào trường hợp này.
- Đã thêm vào form bước 1: **Ngày khởi hành (không bắt buộc)** → gửi `visit_start_date` để dùng giờ mở cửa đúng thứ trong tuần; **Nhịp độ** Thong thả / Vừa phải (mặc định, 3–4 điểm tham quan/ngày) / Dày → gửi `pace`. Backend đã hỗ trợ sẵn hai trường này; không đổi luật chọn địa điểm đã chốt (vẫn không xếp địa điểm chưa rõ giờ mở cửa).
- Lệnh chẩn đoán `php artisan itinerary:explain-day "Đà Lạt" [YYYY-MM-DD]`: đếm địa điểm đủ điều kiện cho từng khung (sáng/trưa/chiều/tối/khuya) khi có và khi không có ngày cụ thể, và số địa điểm bị loại vì thiếu giờ mở cửa.

## Bổ sung đã chốt ngày 13/12/2026 — Cài đặt khách hàng lưu theo tài khoản

- Người dùng yêu cầu làm logic cho trang Cài đặt (trước đó chỉ lưu "giảm chuyển động" trên trình duyệt). Chọn làm cả bốn nhóm.
- Migration `2026_12_13_000006` (bảng `customer_setting`, `account_deletion_request`); `CustomerSettingsService`; API `GET/PUT /api/me/settings`, `GET /api/me/export`, `POST /api/me/sessions/revoke-others`, `POST/DELETE /api/me/deletion-request`. Phiên Admin bị từ chối (403). Cần `php artisan migrate`.
- Trang `/settings`: **Giao diện/ngôn ngữ** (chuyển động, VIE/US, đồng bộ một lần mỗi phiên trình duyệt qua `account-script`), **Thông báo** (nhắc lịch trình, ưu đãi, tin tính năng; thư giao dịch/bảo mật luôn bật; hiện chưa có kênh gửi thư quảng bá/nhắc lịch nên lựa chọn chỉ được lưu và ghi rõ trên trang), **Mặc định khi lập lịch** (số khách, nhịp độ, kiêng ăn → tự điền form Lịch trình AI nếu chưa chỉnh), **Quyền riêng tư** (tải dữ liệu JSON không có mật khẩu/token, đăng xuất thiết bị khác cần mật khẩu, yêu cầu xóa tài khoản cần mật khẩu — chỉ tạo yêu cầu, **không xóa ngay**, hủy được).
- Test: `phpunit.customer-settings.xml` (6 test). `tests/Frontend/customer-account-phase2.cjs` còn mô tả cách lưu chỉ trong trình duyệt (không chạy được ở đây) cần cập nhật khi có trình duyệt thật.

## Bổ sung đã chốt ngày 13/12/2026 — logic Thuê xe (giai đoạn 1)

- Người dùng yêu cầu làm logic Thuê xe đầy đủ: đặt xe, thanh toán, Admin. Trước đó `/car-rentals` chỉ là trang xem trước "Sắp ra mắt". Làm theo giai đoạn; **giai đoạn 1 (đã xong):** đội xe, tìm xe trống, báo giá, giữ xe, đơn của khách, Admin. **Giai đoạn 2 (chưa làm): thanh toán QR payOS cho đơn thuê xe** — hiện đơn chờ Admin bấm "Đã nhận tiền" để xác nhận.
- Dữ liệu: migration `2026_12_13_000007` (`car_vehicle`, `car_order`). Mô hình: mỗi mẫu xe có `quantity` xe trong đội; xe bị chiếm bởi đơn đã xác nhận và đơn đang giữ chưa hết hạn trùng giờ; đặt xe khóa dòng xe trong giao dịch nên không đặt trùng quá số xe.
- Giá: mỗi 24 giờ (làm tròn lên) là một ngày thuê; tự lái = giá/ngày; có tài xế = giá/ngày + phụ phí tài xế/ngày (xe không có phụ phí thì không bán có tài xế); tiền cọc hiển thị cho tự lái. Giữ xe 15 phút, tối đa 3 đơn đang giữ mỗi khách, tối đa 30 ngày/đơn, giờ theo Asia/Ho_Chi_Minh.
- API: công khai `GET /api/cars/meta`, `GET /api/cars/search`; khách `POST/GET /api/cars/orders`, `GET /api/cars/orders/{id}`, `POST …/cancel`; Admin `/api/admin/cars` (CRUD, xe đã có đơn chỉ chuyển "ngừng cho thuê"), `/api/admin/car-orders` và `PATCH …/status` (confirm | cancel | complete).
- Giao diện: `/car-rentals` (form có chọn thành phố, kết quả và hộp thoại đặt xe), trang đơn `/car-rentals/orders/{id}` có đếm ngược và hủy đơn, mục "Đơn thuê xe của tôi" trong `/my-orders`, trang Admin `/admin/cars` (mục "Thuê xe" ở menu).
- Dữ liệu mẫu: `php artisan cars:seed-fleet --apply` (6 mẫu xe cho Hà Nội, Hồ Chí Minh, Đà Nẵng, Đà Lạt, Phú Quốc, Nha Trang, Huế; giá do người dùng cho phép đặt tự do, sửa trong Admin). Chưa có ảnh xe: hiện biểu tượng theo loại xe, Admin có trường `image_url`.
- Test: `phpunit.car-rental.xml` (5 test).
- **Giai đoạn 2 (đã xong): thanh toán QR payOS cho đơn thuê xe.** Migration `2026_12_13_000008` (`car_payment_link`, cột `car_order.payment_issue`). `CarPayOSService` dùng lại `PayOSClient`; `POST/GET /api/cars/orders/{id}/payos`; trang đơn hiện QR (số tiền, ngân hàng, STK, nội dung "Thanh toan thue xe"), tự cập nhật khi tiền về; webhook chung `/api/payos/webhook` nhận cả đơn thuê xe (tra mã đơn ở bảng khách sạn trước, rồi bảng thuê xe) và `payos:sync-pending` cũng quét mã thuê xe. Đủ tiền → `confirmed`; thiếu tiền hoặc đơn đã hủy/hết hạn mà xe không còn trống → giữ nguyên và ghi `payment_issue` cho Admin đối soát (hiện ở trang Admin). Hết hạn giữ nhưng xe còn trống → vẫn xác nhận. payOS chưa bật: trang báo Admin xác nhận thủ công ("Đã nhận tiền").
- Đơn thuê xe hiện thêm ở mục "Thanh toán" (khối "Thuê xe") và "Đơn của tôi". **Chưa làm:** email xác nhận/hóa đơn riêng cho đơn thuê xe, hoàn tiền tự động; trang thanh toán độc lập kiểu khách sạn (đang dùng trang đơn). Test: `phpunit.car-payment.xml` (5 test).

## Bổ sung đã chốt ngày 14/12/2026 — thư thông báo thật theo Cài đặt khách
- Bảng `notification_log` (migration `2026_12_13_000009`) chống gửi trùng; `CustomerNotifier` + mailable `CustomerNotice` (`emails/notice.blade.php`, footer link `/settings`).
- Lệnh `php artisan notify:send reminders|offers|news` (news cần `--title --body [--key] [--dry-run]`). Lịch: nhắc lịch 08:00 hằng ngày, ưu đãi thứ Hai 09:00 (giờ VN). Cần `NOTIFICATION_MAIL=true` (mặc định bật khi APP_ENV=local) và `php artisan schedule:work` hoặc cron.
- Nhắc lịch (mặc định bật): đơn khách sạn / thuê xe đã xác nhận có ngày nhận phòng/nhận xe là ngày mai. Ưu đãi + tin mới (mặc định tắt): chỉ gửi cho khách đã bật. Thư giao dịch (xác nhận, thanh toán) không phụ thuộc cài đặt.
- Đã bỏ dòng "chưa gửi thư" trong trang Cài đặt. Test: `phpunit.customer-notifier.xml`.

## Bổ sung đã chốt ngày 14/12/2026 — ảnh xe thuê + test trình duyệt Cài đặt
- Thêm 4 mẫu VinFast (VF 5 Plus, VF e34, VF 8, VF 9) vào `cars:seed-fleet`. `php artisan cars:fetch-images [--apply]` lấy ảnh Wikipedia/Commons theo tên mẫu xe vào `public/image/cars/`, gán `car_vehicle.image_url` cho mọi xe cùng mẫu, ghi tác giả/giấy phép vào `resources/content/cars/image-credits.json`. Kết quả xe ttìm tiếp được hiện ảnh; xe chưa có ảnh vẫn hiện biểu tượng cũ. Test: `phpunit.car-images.xml`.
- `tests/Frontend/customer-account-phase2.cjs` đã cập nhật theo Cài đặt lưu trên tài khoản (stub `/api/me/settings`). Chưa chạy được trong môi trường cloud (cần Chrome + máy người dùng) — cần chạy lại trên máy local.

## Bổ sung đã chốt ngày 14/12/2026 — voucher gọn + thêm khách sạn
- Thẻ voucher (`partials/offers/promotion-cards`, dùng ở /offers và /deals) chỉ hiện tên, mức giảm, hạn dùng, mã + nút Sao chép; điều kiện đầy đủ nằm trong hộp "Xem chi tiết" (`<dialog id="promoDialog">`, có nút sao chép mã).
- Mục "Những ngôi nhà ở …" trên trang chủ hiện tối đa 10 khách sạn/thành phố (trước là 6). `php artisan hotels:seed-more [--apply]` thêm ~3 khách sạn demo mỗi thành phố (phòng, tiện nghi, ảnh dùng lại bộ `img_hotel`/`img_room` như seeder gốc); chạy lại không tạo trùng. Test: `phpunit.seed-hotels.xml`.

## Bổ sung đã chốt ngày 14/12/2026 — đợt rà soát cuối
- Đổi tên file cho khớp tên class/view (Linux phân biệt hoa thường): `Webcontroller.php` → `WebController.php`; views `Layout/Home/Hotel-detail/Dashboard.blade.php` → chữ thường. Nội dung không đổi. Nhờ vậy `route:list` và `LocalBookingDemoTest` (trước đây fail) chạy được trên Linux.
- `hotels:seed-more` còn gán đợt giảm giá (hotel_sale, đến 31/03/2027) cho khoảng một nửa khách sạn mới để hiện ở trang Ưu đãi; trang Ưu đãi hiện mọi khách sạn đang giảm giá (không giới hạn 4).
- Thuê xe: thư xác nhận kèm biên lai PDF khi thanh toán xong (`CarOrderConfirmed`), tải biên lai ở trang đơn (`GET /api/cars/orders/{id}/invoice`, chỉ đơn đã thanh toán). Trang thanh toán riêng = trang đơn hiện có (QR payOS). **Không làm hoàn tiền tự động.** Giờ nhận xe mặc định tự đẩy sang giờ tròn kế tiếp nếu 09:00 hôm nay đã qua.
- Lịch trình AI: Hội An (bán kính 6 km) và Sa Pa (8 km) dùng khung tìm kiếm cố định theo danh mục (`search_radius_km` trong `destinations.json`, `evidence.method = curated_search_area`) khi Geoapify không trả đúng một thành phố; các điểm đến khác giữ nguyên quy tắc cũ (cần ranh giới xác minh).
- Chatbot tư vấn: nếu khách nhắc một địa danh có trong danh mục du lịch nhưng chưa bật, tự thêm như nút "Thêm tỉnh/thành khác" thay vì từ chối.

## Bổ sung đã chốt ngày 14/12/2026 — địa điểm nhận/trả xe có gợi ý (Google Places)
- Ô "Địa điểm nhận xe" không còn bắt buộc: bỏ trống = "Trung tâm {thành phố}". Khi gõ/focus, hiện gợi ý từ `GET /api/cars/places?location_id=&q=` (`CarPlaceSuggest`).
- Có `GOOGLE_PLACES_API_KEY`: dùng Google Places Autocomplete (New), thiên về vùng quanh thành phố đã chọn, giới hạn Việt Nam, cache 10 phút; khóa chỉ ở server. Không có khóa hoặc Google lỗi: gợi ý điểm hẹn phổ biến (sân bay, ga/bến xe, trung tâm, khách sạn). Địa điểm vẫn lưu dạng chữ (chưa lưu place_id/tọa độ).
- Cần bật "Places API (New)" trong Google Cloud cho khóa này.
- Cập nhật cùng ngày: gợi ý địa điểm xe ưu tiên **miễn phí**: Google Places (nếu có khóa) → Geoapify Autocomplete (dùng `GEOAPIFY_API_KEY` sẵn có, dữ liệu OpenStreetMap) → gợi ý có sẵn. Người dùng quyết định không bật billing Google.

## Bổ sung đã chốt ngày 14/12/2026 — thanh toán thuê xe dùng chung giao diện với đặt phòng
- Nút "Đặt xe" không còn mở hộp thoại; chuyển sang trang độc lập `/car-rentals/checkout` (bước 1 Thông tin → bước 2 Thanh toán QR), cùng CSS `angel-checkout.css` (+ `car-checkout.css`) và nền như đặt phòng. Đơn (giữ xe 15 phút) chỉ được tạo khi bấm "Tiếp tục" ở bước 1; sau đó URL đổi thành `/car-rentals/orders/{id}` (cũng dùng trang này: thanh toán, thành công, đã hủy/hết hạn).
- **Họ tên và số điện thoại do khách tự nhập** (không lấy từ tên tài khoản); chỉ gợi ý sẵn email tài khoản. Địa điểm nhận/trả có gợi ý (Geoapify/Google/có sẵn).
- Đã xóa view `transport/car-order.blade.php` và hộp thoại trong `car-results.blade.php` (thay bằng trang mới). Mẫu voucher kiểu Traveloka đang chờ người dùng chọn.
- Voucher (đã chốt): khối màu bên trái (4 tông xoay vòng: xanh navy, xanh ngọc, tím, cam) + nội dung gọn bên phải (tên, hạn dùng, "Xem chi tiết", mã + Sao chép); điều kiện đầy đủ trong hộp chi tiết.

## Bổ sung đã chốt ngày 14/12/2026 — bảng xác nhận trượt từ dưới lên + trang chi tiết xe
- `AngelSheet` (`public/js/angel-sheet.js`, `public/css/angel-sheet.css`): bảng xác nhận trượt từ dưới lên, thiết kế riêng của Angel (biểu tượng + tiêu đề + ghi chú + 2 nút: nút xanh "ở lại/giữ", nút viền "thực hiện"). Dùng cho: hủy đơn thuê xe, thoát trang thanh toán xe/đặt phòng khi còn đang giữ chỗ, hủy giữ chỗ vé máy bay. Hộp xác nhận trong khu vực tài khoản (`#confirmModal`) cũng đổi sang kiểu trượt từ dưới lên bằng CSS.
- Luồng thuê xe: Tìm xe → **Chọn xe** → trang chi tiết `/car-rentals/vehicle` (ảnh, thông số, thời gian + địa điểm có link bản đồ, "Thông tin quan trọng", chi tiết giá) → Tiếp tục → thanh toán 2 bước.
- Đang chờ người dùng chọn mẫu: form tìm xe (3 mẫu) và danh sách xe (3 mẫu).

## Quyết định ngày 15/12/2026 — BỎ HẲN tính năng Chuyến bay
- Lý do: không có API chuyến bay của bên thứ ba nên dữ liệu chỉ là demo. Người dùng chọn **xóa hẳn code** (không chỉ ẩn).
- Đã xóa: trang khách `/flights` + đặt/thanh toán vé, `/admin/flights`, `routes/flights-api.php`, `app/Services/Flights`, 2 controller, 3 lệnh `flights:*`, lịch Scheduler, cấu hình `config/flights.php`, CSS/JS/ảnh hãng bay, 2 migration tạo module (`2026_11_24_*`), tool/test/tài liệu dữ liệu chuyến bay, mục menu/footer/sidebar admin và bản dịch tiếng Anh liên quan.
- **Không đụng vào DB**: các bảng `flight_*` đã tạo vẫn còn nguyên dữ liệu (chỉ không còn code dùng). Muốn dọn thì tự `DROP TABLE` sau khi sao lưu.
- Trang `/my-orders` nay là "Đơn thuê xe của tôi" (`user/car-orders.blade.php`, `public/css/car-orders.css`); `transport/index` và các picker ngày chỉ còn phục vụ Thuê xe.
- Các đoạn mô tả Chuyến bay ở phần trên của tài liệu này là lịch sử, **không còn hiệu lực**.

## Rà soát logic ngày 15/12/2026 — Thuê xe và Lịch trình AI
- Thuê xe: gửi lại cùng một yêu cầu đặt (bấm đúp, quay lại rồi gửi lại) dùng lại đơn đang giữ thay vì giữ thêm xe; hủy đơn **đã thanh toán** (khách hoặc admin) ghi cảnh báo `payment_issue` "cần hoàn tiền thủ công" để admin thấy; admin xác nhận tay cũng gửi thư + biên lai.
- Lịch trình AI: không thấy lỗi mới ở phần đã sửa trong phiên này. Các bộ test itinerary cũ vẫn fail y hệt trước đó (lệch fixture so với thiết kế hiện tại, ví dụ kỳ vọng 503 khi AI trả sai nhưng hệ thống nay tự loại/bù và trả 201); chưa được viết lại.

## Bổ sung đã chốt ngày 15/12/2026 — nâng cấp Thuê xe (+ thiết kế lại giao diện)
- Migration `2026_12_15_000001`: `car_extra` (ghế trẻ em, bảo hiểm, giao xe tận nơi, WiFi), `car_price_rule` (cuối tuần +10%, Giáng sinh–Tết Dương +20%, Tết Nguyên đán 2027 +30%), `car_order_extra`, `car_order_document`, `car_review`, cột `car_order.surcharge_total/extras_total`. Cần `php artisan migrate`.
- Giá: mỗi ngày thuê áp **một** quy tắc phụ thu có % cao nhất (không cộng dồn); tổng = giá ngày × số ngày + phụ thu + tài xế + tùy chọn thêm; payOS thu đúng tổng này (cọc vẫn trả trực tiếp khi nhận xe). Admin chỉnh ở tab "Giá & tùy chọn".
- Kết quả tìm xe: lọc hộp số / nhiên liệu / giá, sắp xếp (giá, số chỗ, đánh giá), "chỉ xe còn trống", xe hết luôn xuống cuối kèm "Có xe từ ngày X" (trong 14 ngày) và "xem xe tương tự".
- Trang chi tiết xe: chọn tùy chọn thêm, chi tiết giá (phụ thu + tùy chọn), bản đồ Leaflet/OpenStreetMap (toạ độ qua `/api/cars/geocode`, Geoapify hoặc trung tâm thành phố), đánh giá của khách. Leaflet 1.9.4 được đặt tại `public/vendor/leaflet`.
- Tự lái: khách tải giấy phép lái xe/CCCD (JPG/PNG/WebP/PDF ≤ 5 MB, lưu riêng tư `storage/app/car-docs`, chỉ chủ đơn và admin xem), admin Duyệt/Từ chối trong trang Thuê xe → "Giấy tờ".
- Đánh giá xe: chỉ sau khi đơn "hoàn tất", mỗi đơn một lần.
- Thư nhắc: thêm nhắc trả xe trong ngày trả (theo tùy chọn "nhắc lịch" của khách).
- Giao diện form tìm xe và danh sách xe được thiết kế lại (mẫu 2 + mẫu 1 người dùng đã xem).
- **Chưa làm (cố ý):** quản lý từng xe vật lý/biển số/bảo dưỡng, và phụ phí giao xe theo km (cần đổi cấu trúc DB / lưu toạ độ điểm nhận).

## Bổ sung đã chốt ngày 15/12/2026 — tài nguyên giao diện chạy offline và sửa báo cáo tốt nghiệp
- ApexCharts, Swiper và font Nunito Sans được phục vụ từ chính dự án (`public/vendor/apexcharts`, `public/vendor/swiper`, `public/fonts/nunito-sans`) thay cho CDN; biểu đồ Dashboard/Doanh thu hiển thị được khi mất mạng hoặc CDN bị chặn (nguyên nhân thầy góp ý "chưa hiển thị được biểu đồ").
- Báo cáo đồ án (.docx, không nằm trong repo) đã được sửa theo góp ý của giảng viên: căn đều toàn bài, bỏ nội dung Chuyến bay, thêm nghiệp vụ thanh toán tự động payOS, cập nhật ảnh chương 4, thêm đặc tả Use Case (Đặt phòng, Thanh toán), 3 sơ đồ tuần tự, 12 hình kết quả kiểm thử và danh mục tài liệu tham khảo đánh số. Quyết định nội dung còn chờ người dùng: đánh giá hiện hiển thị ngay (không còn duyệt) nhưng báo cáo vẫn ghi "đã duyệt"; mẫu email hóa đơn dùng dấu phân cách hàng nghìn kiểu Anh ("1,400,000 VND").

## Báo cáo đồ án – Hình 4.3 đến 4.11 (ảnh thật do người dùng chụp)

- Hình 4.3–4.11 dùng ảnh người dùng chụp từ bản chạy thật (MEANDER Sai Gon, đơn #18, thanh toán payOS thật). Ảnh dài được cắt/ghép hai cột cho gọn; số tài khoản ngân hàng ở Hình 4.10 được che.
- Hình 4.5 vẫn dùng ảnh báo giá đã chụp có hiển thị giá, vì ảnh người dùng gửi đang ở trạng thái "Đang kiểm tra giá" (chưa có số tiền). Khi có ảnh mới có giá thì thay.

## Báo cáo đồ án – tài liệu tham khảo (góp ý của thầy)

- Danh sách tham khảo có 26 mục, đánh số [1]–[26], mỗi mục đều được trích dẫn trong bài. Mục A là tiếng Việt, mục B là tiếng Anh; mỗi nhóm dùng một khuôn thống nhất (Tác giả/Cơ quan, năm, tên tài liệu, nơi xuất bản, đường dẫn, ngày truy cập 15/12/2026). Bản tiếng Anh dùng "Available at / Accessed", không trộn từ tiếng Việt.
- Đã bổ sung tài liệu chuyên ngành CNTT: Elmasri & Navathe (cơ sở dữ liệu), Fowler (UML Distilled), Fielding (REST), RFC 2104 (HMAC), OWASP Top 10.
- Với tài liệu trực tuyến không ghi năm đăng, năm trong ngoặc là năm truy cập (2026). Báo cáo của Booking.com chỉ có bản tiếng Anh nên đưa sang mục B; mục [5] là bài báo tiếng Việt dẫn lại số liệu của Booking.com.
- Khổ giấy A4 (21 × 29,7 cm), lề trái 3 cm, các lề còn lại 2 cm, Times New Roman 13, giãn dòng 1,5.

## Báo cáo đồ án – góp ý vòng 3 của thầy

- Mục lục được dựng lại theo đúng các heading trong bài (có 3.5 "Sơ đồ Use Case, Activity và Sequence", 3.5.1–3.5.3 và 4.4.5 payOS). Mỗi heading có bookmark `_Toc…`.
- Câu truy vấn khóa dòng ghi đầy đủ `SELECT ... FROM ... FOR UPDATE`. Số hóa đơn hiển thị là `ANGEL-HD-NNNNNN` (NNNNNN = mã đơn, đủ 6 chữ số), đúng với code đang chạy.
- Mọi bảng: căn giữa theo chiều dọc; tiêu đề căn giữa; cột chỉ chứa số (STT, phiên bản) căn giữa; cột chữ căn trái.
- Còn mở: thầy yêu cầu dữ liệu demo đúng giá thực tế (không dùng 2.000đ). Người dùng sẽ tự làm lại demo thanh toán và gửi ảnh mới; sau đó cập nhật Hình 4.5–4.11 cho cùng một phòng, cùng ngày, cùng giá.

## Ghi chú báo cáo – demo đặt phòng #19 (16/12/2026)

- Hình 4.2–4.11 thay bằng ảnh chụp thật từ người dùng: MEANDER Sai Gon, phòng tập thể nam nữ 400.000 đ/đêm, 16/12 → 17/12/2026, 4 khách, đơn #19 (thay dữ liệu 2.000 đ theo góp ý của thầy). Hình 4.4 và 4.11 chia hai cột; Hình 4.10 che số tài khoản (`9883•••••8899`).
- Hình 4.9 (email + hóa đơn PDF) dựng lại từ đúng template `emails/booking_confirmed.blade.php` và `pdf/invoice.blade.php` với dữ liệu đơn #19 (không phải ảnh Gmail thật); số hóa đơn hiển thị `ANGEL-HD-000019`. Mã hiển thị `ANGEL-HD-NNNNNN` đúng với code cho đơn demo (`DEMO-INV-{id}`); đơn thường dùng `INV-YYYYMMDD-NNNN`.
- Còn mở: ảnh báo giá Hình 4.5 và ảnh chi tiết Hình 4.4 độ phân giải thấp, cần chụp lại nét hơn; Hình 4.8 đang hiện dòng "Chưa gửi được email xác nhận" do SMTP chưa cấu hình trên máy dev.

## Ghi chú báo cáo – rà soát v8 (16/12/2026)

- Đã rà TOC ↔ heading (58/58 khớp, cấp 4 không đưa vào mục lục), bảng, font. Sửa định dạng ở v10: tài liệu tham khảo 13pt, giữ nguyên bảng nhỏ trên cùng trang, điền ô trống Bảng 4.1, giãn cách sau bảng.
- Phát hiện còn mở (chờ người dùng duyệt, chưa sửa nội dung): đơn quá hạn trong code chuyển `cancelled` (cancelled_by=system) + payment `expired`, báo cáo ghi `expired`; mục 5.3 còn ghi "thêm mã giảm giá, gửi email thật" nhưng hệ thống đã có; quy tắc đánh giá (code: đơn confirmed/completed đã thanh toán, không cần lưu trú xong); đồng hồ giữ chỗ hiển thị ở bước 2 chứ không phải bước 1; Hình 4.3 thực chất là trang chủ; Hình 4.11 còn đơn 2.000/1.000 VND; thiếu mô tả hoàn tiền thủ công và quy tắc giá cuối tuần (chờ code).

- 16/12/2026: viết lại mục 5.2 (làm rõ thanh toán payOS chạy đủ quy trình nhưng webhook cần máy chủ công khai; giới hạn khác) và 5.3 (hướng phát triển dành cho người có kinh nghiệm: vận hành quy mô thật/DevOps, Google Maps, channel manager, hoàn tiền tự động + hóa đơn điện tử, kiểm thử xâm nhập + dữ liệu cá nhân, định giá động/AI). Bỏ "thêm mã giảm giá, gửi email thật" vì đã có trong hệ thống; bỏ ý mua tên miền.

## Báo cáo đồ án – mục 5.1 (v12, 16/12/2026)
- Mục 5.1 chỉ ghi tính năng đã hoàn thành; hạn chế chưa làm xong nằm ở 5.2, không ghi ở 5.1 và Bảng 5.1.
- Bổ sung vào 5.1: mã giảm giá, tự hủy đơn quá hạn, xác thực chữ ký HMAC-SHA256 và tự đồng bộ payOS, giới hạn tần suất trợ lý AI/lịch trình.
- Bảng 5.1 giữ 8 mục tiêu theo mục 1.2; cột Ghi chú chỉ nêu phần đã làm (bỏ "chưa dùng Google Maps", "hoàn tiền thủ công", "cần khóa API").
- Hoàn tiền và giá cuối tuần chưa được push nên chưa đưa vào 5.1; thêm sau khi code được đẩy lên.

## Báo cáo đồ án – rà soát định dạng bản v11 của người dùng (16/12/2026)
- Chỉ sửa định dạng, không đổi nội dung: thu nhỏ Hình 4.11 còn 86% để không để trống nửa trang 29; thêm khoảng cách trước tiêu đề 5.2 (sát Bảng 5.1); cập nhật số trang mục lục (báo cáo còn 53 trang; 4.3.6 → 30, 4.4 → 33, 4.4.2–4.4.4 → 34, 4.4.5 → 35, 4.4.6 và 4.5 → 36, Chương 5 và 5.1 → 40, 5.2 → 41, 5.3 → 42, Tài liệu tham khảo → 43).
- Bản người dùng upload vẫn giữ 5.1/Bảng 5.1/5.2 cũ (chưa có nội dung v12); khi hợp nhất cần áp dụng lại nội dung 5.1 của v12 và bản 5.2 rút gọn.

## Báo cáo đồ án – vẽ lại Hình 3.1 (16/12/2026)
- Hình 3.1 vẽ lại cho khớp Bảng 3.1: thêm tác nhân Khách vãng lai (Khách hàng kế thừa) và Hệ thống; thêm use case Quản lý tài khoản cá nhân, Nhận thông báo, Quản lý mã giảm giá (route admin/promotions), áp dụng mã giảm giá trong Đặt phòng, đăng nhập Google; nhóm "Chức năng hệ thống (tự động)" gồm tự hủy đơn quá hạn, webhook payOS, đồng bộ định kỳ, gửi email/hóa đơn. Người dùng tự paste vào báo cáo.

## Báo cáo đồ án – vẽ lại Hình 3.2 và Hình 3.3 (16/12/2026)
- Hình 3.2 (use case nhóm đặt phòng): thêm use case "Áp dụng mã giảm giá" (extend của Đặt phòng); Khách hàng đặt trong sơ đồ, nối với Đặt phòng và Hủy đơn; nhãn include/extend không đè lên mũi tên.
- Hình 3.3 (activity đặt phòng): thêm bước "Nhập mã giảm giá (nếu có)" của khách sau khi xem báo giá; điều kiện rẽ nhánh đặt trong hình thoi; giữ nguyên nhánh "Hết hạn" của Bộ lập lịch (chưa đổi sang "Đã hủy/hết hạn thanh toán" vì cần người dùng chốt cùng các mục 2.2, 3.2.3, 3.2.6, 4.4.3, UC-06, Test 7).

## Báo cáo đồ án – căn chỉnh bảng theo yêu cầu của giáo viên (16/12/2026)
- Giáo viên yêu cầu mọi bảng phải canh theo Table Layout → Alignment → Align Center (căn giữa cả ngang và dọc trong ô).
- Áp dụng cho cả 9 bảng (3.1–3.6, 4.1, 4.2, 5.1): tất cả đoạn trong ô đặt `jc=center` (trước đó chỉ tiêu đề và cột STT căn giữa, các cột chữ căn trái), vAlign giữ `center`. Không có chiều cao hàng cố định, nên chữ không bị cắt; độ rộng bảng, nội dung và số trang (53) không đổi.
- Quy tắc này thay cho ghi chú cũ "chữ trong bảng căn trái" ở các lần rà soát trước: bảng căn giữa theo yêu cầu giáo viên.
