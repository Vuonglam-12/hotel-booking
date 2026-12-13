<section class="flight-results" id="flight-results" aria-labelledby="flight-results-title" hidden>
    <div class="fl-results-head">
        <h2 id="flight-results-title">Chọn chuyến bay</h2>
        <p id="flight-search-state" role="status"></p>
    </div>
    <div id="flight-date-strip" class="flight-date-strip" aria-label="Tìm lại theo ngày"></div>
    <p class="fl-muted" id="flight-date-strip-note"></p>
    <form id="flight-filters" class="fl-filters">
        <label><span>Hãng bay</span><select name="airline_id"><option value="">Tất cả hãng</option></select></label>
        <label><span>Điểm dừng</span><select name="stops"><option value="">Tất cả</option><option value="0">Bay thẳng</option><option value="1">Có quá cảnh</option></select></label>
        <label><span>Sắp xếp</span><select name="sort"><option value="departure">Giờ khởi hành</option><option value="price">Giá thấp đến cao</option><option value="duration">Thời gian ngắn nhất</option></select></label>
    </form>
    <div id="flight-directions"></div>
</section>
<p class="flight-inline-state" id="flight-module-state" role="status"></p>
<section class="flight-airline-catalog" id="flight-airline-catalog" aria-label="Hãng bay" hidden><p>Hãng bay</p><div data-flight-airline-logos></div></section>
<dialog id="flight-checkout" class="flight-dialog" aria-labelledby="flight-checkout-title">
    <div class="flight-dialog-heading"><h2 id="flight-checkout-title">Thông tin hành khách</h2><button type="button" class="fl-close" data-flight-close aria-label="Đóng">×</button></div>
    <div id="flight-checkout-quote"></div>
    <form id="flight-passenger-form">
        <div id="flight-passenger-list"></div>
        <section class="flight-passenger">
            <h3>Thông tin liên hệ</h3>
            <div class="flight-form-grid"><label>Email<input name="contact_email" type="email" maxlength="150" required autocomplete="email"></label><label>Số điện thoại<input name="contact_phone" type="tel" maxlength="25" required autocomplete="tel"></label></div>
        </section>
        <label class="flight-consent"><input type="checkbox" name="name_checked" required> Tôi đã kiểm tra họ tên đúng như trên giấy tờ tùy thân.</label>
        <p id="flight-checkout-message" role="status"></p>
        <button type="submit" class="fl-btn fl-btn--primary fl-btn--block" id="flight-hold-submit">Giữ chỗ và thanh toán</button>
    </form>
</dialog>
