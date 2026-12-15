{{-- Kết quả tìm xe. Dữ liệu từ /api/cars/search; "Chọn xe" mở trang chi tiết /car-rentals/vehicle (xem public/js/customer-cars.js). --}}
<section class="car-results" id="car-results" aria-labelledby="car-results-title" hidden>
    <div class="car-results-head">
        <div><h2 id="car-results-title">Xe có thể thuê</h2><p id="car-results-sub" role="status" aria-live="polite"></p></div>
        <div class="car-sort"><label for="car-sort">Sắp xếp</label><select id="car-sort"><option value="price">Giá thấp đến cao</option><option value="price_desc">Giá cao đến thấp</option><option value="seats">Số chỗ nhiều nhất</option><option value="rating">Đánh giá cao nhất</option></select></div>
    </div>
    <div class="car-filters" id="car-filters" role="group" aria-label="Lọc kết quả">
        <div class="car-chipset" data-filter="transmission"><span>Hộp số</span><button type="button" data-v="" aria-pressed="true">Tất cả</button><button type="button" data-v="automatic" aria-pressed="false">Số tự động</button><button type="button" data-v="manual" aria-pressed="false">Số sàn</button></div>
        <div class="car-chipset" data-filter="fuel"><span>Nhiên liệu</span><button type="button" data-v="" aria-pressed="true">Tất cả</button><button type="button" data-v="electric" aria-pressed="false">Xe điện</button><button type="button" data-v="petrol" aria-pressed="false">Xăng</button><button type="button" data-v="diesel" aria-pressed="false">Dầu</button></div>
        <div class="car-chipset" data-filter="price"><span>Giá/ngày</span><button type="button" data-v="" aria-pressed="true">Tất cả</button><button type="button" data-v="700000" aria-pressed="false">Dưới 700K</button><button type="button" data-v="1200000" aria-pressed="false">Dưới 1,2 triệu</button><button type="button" data-v="2000000" aria-pressed="false">Dưới 2 triệu</button></div>
        <label class="car-avail-only"><input type="checkbox" id="car-only-free"> Chỉ xe còn trống</label>
    </div>
    <div class="car-list" id="car-list"></div>
    <p class="car-empty" id="car-empty" hidden></p>
</section>
