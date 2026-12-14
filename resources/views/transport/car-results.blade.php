{{-- Kết quả tìm xe. Dữ liệu từ /api/cars/search; nút Đặt xe mở trang thanh toán /car-rentals/checkout (xem public/js/car-checkout.js). --}}
<section class="car-results" id="car-results" aria-labelledby="car-results-title" hidden>
    <div class="car-results-head">
        <div><h2 id="car-results-title">Xe có thể thuê</h2><p id="car-results-sub" role="status" aria-live="polite"></p></div>
        <div class="car-sort"><label for="car-sort">Sắp xếp</label><select id="car-sort"><option value="price">Giá thấp đến cao</option><option value="seats">Số chỗ nhiều nhất</option></select></div>
    </div>
    <div class="car-list" id="car-list"></div>
    <p class="car-empty" id="car-empty" hidden></p>
</section>

