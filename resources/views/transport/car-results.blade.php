{{-- Kết quả tìm xe + hộp thoại đặt xe. Dữ liệu từ /api/cars/search, đặt xe qua /api/cars/orders (xem public/js/customer-cars.js). --}}
<section class="car-results" id="car-results" aria-labelledby="car-results-title" hidden>
    <div class="car-results-head">
        <div><h2 id="car-results-title">Xe có thể thuê</h2><p id="car-results-sub" role="status" aria-live="polite"></p></div>
        <div class="car-sort"><label for="car-sort">Sắp xếp</label><select id="car-sort"><option value="price">Giá thấp đến cao</option><option value="seats">Số chỗ nhiều nhất</option></select></div>
    </div>
    <div class="car-list" id="car-list"></div>
    <p class="car-empty" id="car-empty" hidden></p>
</section>

<dialog class="car-dialog" id="car-book-dialog" aria-labelledby="car-book-title">
    <form id="car-book-form" method="dialog" novalidate>
        <div class="car-dialog-head"><h2 id="car-book-title">Đặt xe</h2><button type="button" class="car-dialog-close" id="car-book-close" aria-label="Đóng">×</button></div>
        <div class="car-dialog-summary" id="car-book-summary"></div>
        <div class="car-dialog-grid">
            <div class="transport-field"><label for="cb-name">Họ tên người thuê</label><input id="cb-name" name="contact_name" maxlength="120" required autocomplete="name"><span class="transport-field-error" data-err="contact_name" hidden></span></div>
            <div class="transport-field"><label for="cb-phone">Số điện thoại</label><input id="cb-phone" name="contact_phone" type="tel" maxlength="24" required autocomplete="tel"><span class="transport-field-error" data-err="contact_phone" hidden></span></div>
            <div class="transport-field"><label for="cb-email">Email (không bắt buộc)</label><input id="cb-email" name="contact_email" type="email" maxlength="100" autocomplete="email"><span class="transport-field-error" data-err="contact_email" hidden></span></div>
            <div class="transport-field"><label for="cb-pickup">Địa điểm nhận xe</label><input id="cb-pickup" name="pickup_location" maxlength="160" required><span class="transport-field-error" data-err="pickup_location" hidden></span></div>
            <div class="transport-field"><label for="cb-dropoff">Địa điểm trả xe</label><input id="cb-dropoff" name="dropoff_location" maxlength="160"><span class="transport-field-hint">Để trống nếu trả tại nơi nhận.</span></div>
            <div class="transport-field car-dialog-wide"><label for="cb-note">Ghi chú (không bắt buộc)</label><textarea id="cb-note" name="note" rows="2" maxlength="300"></textarea></div>
        </div>
        <p class="car-dialog-error" id="car-book-error" role="alert" hidden></p>
        <p class="car-dialog-note">Xe được giữ cho bạn <b>15 phút</b> sau khi đặt. Tự lái cần mang theo giấy phép lái xe và CCCD/hộ chiếu khi nhận xe.</p>
        <div class="car-dialog-actions"><button type="button" class="transport-secondary" id="car-book-cancel">Hủy</button><button type="submit" class="transport-primary" id="car-book-submit">Đặt xe và giữ chỗ</button></div>
    </form>
</dialog>
