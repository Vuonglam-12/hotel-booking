# Dữ liệu kiểm chứng

Thư mục này chứa dữ liệu thô (CSV, JSON) đi kèm các báo cáo trong [docs/](../). **Mỗi file ghi lại tình trạng tại ngày của nó, không phải tình trạng hiện tại.** Hãy xem phần đính chính trước khi dùng số liệu.

Cập nhật mục lục: 11/12/2026. Số liệu ở phần đính chính và việc còn dở đã được đối chiếu (chỉ đọc) với database cùng ngày.

| Thư mục | Nội dung | Số file |
|---|---|---:|
| [catalog/](catalog/) | Rà dữ liệu địa điểm, ảnh khách sạn, mức sẵn sàng triển khai (23–25/10/2026) | 12 |
| [experiences/](experiences/) | Nội dung, ảnh, sao lưu và kế hoạch sửa dữ liệu Trải nghiệm (25–26/10/2026) | 11 |
| [rooms/](rooms/) | Loại phòng, ảnh, giá và số phòng (31/10–04/11/2026) | 5 |

## Đính chính: điều file cũ ghi nay không còn đúng

| File cũ ghi | Thực tế mới hơn | Căn cứ |
|---|---|---|
| Có 24 khách sạn (25/10) | 40 khách sạn (từ 31/10) | [Báo cáo loại phòng](../room-type-enrichment-2026-10-31.md) |
| Bảng `location` chưa có cột mã, migration `2026_10_23_000001` chưa chạy (25/10) | Đã chạy: `location.code` và `attraction.experience_category` đã có. Phú Quốc, Nha Trang, Hội An, Huế vẫn chưa có mã (16/11) | [Phân tích 16/11](../itinerary-analysis.md), mục R5 |
| Ngũ Hành Sơn (ID 56) và Sơn Trà (ID 57) chưa xác minh, chưa đăng (26/10) | Cả hai đã được xác minh và xuất bản (16/11) | [Phân tích 16/11](../itinerary-analysis.md), mục R1 |
| 417 phòng, 332 đang quản lý, 234 loại mới chưa có giá (31/10) | 1.119 phòng, 1.034 đang quản lý, 232/362 loại có giá (04/11) | [Báo cáo 04/11](../room-admin-update-2026-11-04.md) |
| Chưa đọc được database thật (24/10) | Đã đọc bằng tài khoản chỉ đọc (25/10) | [Báo cáo 25/10](../catalog-live-readonly-phase5c1.md) |
| Chưa có bản sao lưu (diễn tập 5C.2, 25/10) | Đã sao lưu cuối ngày 25/10, nhưng bản đó chưa được thử phục hồi | [Báo cáo sao lưu](../deployment/experience-backup-phase5e.md) |
| Trải nghiệm mới có 7 ảnh (vòng 1) | 15 ảnh, còn 6 mục chưa có ảnh (vòng 2) | [Báo cáo vòng 2](../experience-content-review-round2.md) |

## Việc còn dở

- **Kế hoạch sửa 21 địa điểm gắn sai thành phố chưa được chạy.** Ngày 11/12, Dinh Độc Lập, Chợ Bến Thành và vài địa điểm TP.HCM khác vẫn nằm ở Đà Nẵng.
- **130 loại phòng chưa có giá** (11/12).

## catalog/

Báo cáo: [giai đoạn 4](../catalog-integration-phase4.md) · [5A](../deployment-readiness-phase5a.md) · [5B](../catalog-data-safety-phase5b.md) · [5C.1 không kết nối](../catalog-readonly-phase5c1.md) · [5C.1 đọc database thật](../catalog-live-readonly-phase5c1.md)

| File | Ngày | Nội dung chính |
|---|---|---|
| [catalog-mysql-b9bfb9f66452.json](catalog/catalog-mysql-b9bfb9f66452.json) | 23/10 | Kiểm thử tích hợp trên MySQL tách riêng: đạt 8/8 |
| [catalog-readiness-phase5a.json](catalog/catalog-readiness-phase5a.json) | 23/10 | Rà trước triển khai: chưa được triển khai |
| [attraction-seed-review-phase5a.csv](catalog/attraction-seed-review-phase5a.csv) | 23/10 | 47 địa điểm mẫu: Hà Nội 9, TP.HCM 9, Đà Lạt 9, Phú Quốc 20. Có bộ test đọc file này |
| [attraction-data-quality-phase5b.csv](catalog/attraction-data-quality-phase5b.csv) | 24/10 | Cả 47 địa điểm mẫu thiếu địa chỉ và tọa độ; 8 mục giá 0 chưa xác nhận là miễn phí |
| [image-rights-review-phase5b.csv](catalog/image-rights-review-phase5b.csv) | 24/10 | 9 ảnh chưa xác minh quyền sử dụng |
| [catalog-safety-phase5b.json](catalog/catalog-safety-phase5b.json) | 24/10 | An toàn dữ liệu trên dữ liệu giả: đạt 24/24 trên MySQL; chưa được triển khai |
| [catalog-readonly-phase5c1.json](catalog/catalog-readonly-phase5c1.json) | 24/10 | Rà không kết nối database. Đã được thay bằng bản 25/10 |
| [catalog-live-readonly-phase5c1-2026-10-25.json](catalog/catalog-live-readonly-phase5c1-2026-10-25.json) | 25/10 | Đọc database thật (chỉ đọc): 8 địa phương, 47 địa điểm, 24 khách sạn, 142 ảnh |
| [attraction-live-location-review-phase5c1.csv](catalog/attraction-live-location-review-phase5c1.csv) | 25/10 | 47 địa điểm: 20 đúng thành phố, 27 sai |
| [hotel-image-readonly-review-phase5c1.csv](catalog/hotel-image-readonly-review-phase5c1.csv) | 25/10 | 142 ảnh khách sạn: 122 hợp lệ, 20 mất file |
| [catalog-rehearsal-phase5c2.json](catalog/catalog-rehearsal-phase5c2.json) | 25/10 | Diễn tập sửa dữ liệu: dừng vì thiếu bản sao lưu được duyệt và database bản sao |
| [attraction-clone-mapping-plan-phase5c2.csv](catalog/attraction-clone-mapping-plan-phase5c2.csv) | 25/10 | Đề xuất sửa 27 dòng, chưa thực hiện. Phạm vi sau đó thu còn 21 dòng |

## experiences/

Báo cáo: [thêm/sửa/xóa](../experience-crud-completion.md) · [kế hoạch tích hợp](../experience-integration-plan.md) · [sao lưu](../deployment/experience-backup-phase5e.md) · [nội dung vòng 1](../experience-content-review.md) · [vòng 2](../experience-content-review-round2.md) · [xuất ảnh](../experience-commons-export.md)

| File | Ngày | Nội dung chính |
|---|---|---|
| [experience-crud-completion.json](experiences/experience-crud-completion.json) | 25/10 | Thêm/sửa/xóa Trải nghiệm hoàn tất, đã kiểm thử trên môi trường tách riêng |
| [experience-integration-scope21.json](experiences/experience-integration-scope21.json) | 25/10 | Chốt sửa 21 địa điểm sai thành phố, giữ 6 dòng loại khách sạn cũ. Chưa được phép ghi database |
| [experience-mapping-21-plan.csv](experiences/experience-mapping-21-plan.csv) | 25/10 | Danh sách 21 dòng cần sửa, chưa thực hiện |
| [experience-backup-phase5e.json](experiences/experience-backup-phase5e.json) | 25/10 | Sao lưu database (29 bảng) và 447 file ảnh; chưa thử phục hồi |
| [experience-content-review.json](experiences/experience-content-review.json) | 25/10 | Vòng 1: 21 bản nháp, 7 ảnh |
| [experience-content-review-round2.json](experiences/experience-content-review-round2.json) | 25/10 | Vòng 2: 15 ảnh; 14 mục sẵn sàng để chủ dự án duyệt, 7 mục cần bổ sung |
| [experience-content-review.csv](experiences/experience-content-review.csv) | 25/10 | Bảng 21 mục theo số liệu **vòng 2** (dù tên file không ghi vòng 2) |
| [experience-content-editorial-review.json](experiences/experience-content-editorial-review.json) | 25/10 | Nội dung biên tập từng mục |
| [experience-content-publication-gaps.csv](experiences/experience-content-publication-gaps.csv) | 25/10 | 7 mục còn thiếu tư liệu để đăng |
| [experience-commons-export.json](experiences/experience-commons-export.json) | 25/10 | Xuất 14 ảnh Wikimedia Commons, chờ duyệt |
| [experience-publication-review-2026-10-26.csv](experiences/experience-publication-review-2026-10-26.csv) | 26/10 | 10 địa điểm mới (ID 48–57), lúc đó chưa xác minh, chưa đăng |

## rooms/

**Số liệu mới nhất (04/11):** 40 khách sạn · 362 loại phòng · 1.119 phòng (1.034 đang quản lý) · 232 loại có giá, 130 loại chưa có.

Báo cáo: [thêm loại phòng](../room-type-enrichment-2026-10-31.md) · [ảnh](../room-type-photos-2026-10-31.md) · [sức chứa và tiện ích](../room-catalog-update-2026-11-01.md) · [giá và số phòng](../room-admin-update-2026-11-04.md)

| File | Ngày | Nội dung chính |
|---|---|---|
| [room-type-enrichment-2026-10-31.csv](rooms/room-type-enrichment-2026-10-31.csv) | 31/10 | Theo khách sạn: loại phòng tăng từ 128 lên 362 |
| [room-type-photos-2026-10-31.csv](rooms/room-type-photos-2026-10-31.csv) | 31/10 | 125 ảnh bổ sung ở 27 khách sạn; cả 362 loại đều có ảnh |
| [room-catalog-update-2026-11-01.csv](rooms/room-catalog-update-2026-11-01.csv) | 01/11 | Bật 234 loại; điền 133 sức chứa (4 từ nguồn chính thức, 129 là số DEMO) |
| [room-admin-hotels-2026-11-04.csv](rooms/room-admin-hotels-2026-11-04.csv) | 04/11 | Theo khách sạn: giá bổ sung và số phòng sau cập nhật |
| [room-admin-prices-inventory-2026-11-04.csv](rooms/room-admin-prices-inventory-2026-11-04.csv) | 04/11 | Theo loại phòng: 128 giá giữ nguyên, 104 giá mới điền, 130 còn thiếu |

## Khi thêm file mới

- Đặt vào đúng thư mục con và thêm một dòng vào bảng tương ứng.
- Không sửa file JSON cũ, vì chúng là bằng chứng. Đường dẫn ghi bên trong chúng vẫn theo cách xếp cũ (`docs/validation/<tên file>`), và mã SHA-256 của báo cáo `.md` ghi trong đó là của bản trước khi cập nhật đường dẫn.
