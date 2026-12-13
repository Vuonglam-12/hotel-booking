@extends('admin.layouts.admin')
@section('title', 'Chuyến bay')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/flight-airline-brand.css') }}?v={{ filemtime(public_path('css/flight-airline-brand.css')) }}">
<link rel="stylesheet" href="{{ asset('css/admin-flights.css') }}?v={{ filemtime(public_path('css/admin-flights.css')) }}">
@endpush
@section('content')
<div class="fa" id="flight-admin">
    <div class="fa-head">
        <div><h1>Chuyến bay</h1><p>Xác nhận tiền vé, quản lý lịch bay và giá.</p></div>
        <div class="fa-actions">
            <a href="{{ route('flights.index') }}" class="fa-button" target="_blank" rel="noopener">Xem trang khách</a>
            <button type="button" class="fa-button fa-primary" id="fa-create">+ Thêm chuyến bay</button>
        </div>
    </div>

    <div class="fa-stats">
        <button type="button" class="fa-stat fa-stat--wait" data-fa-jump="held"><span>Chờ xác nhận tiền</span><strong data-fa-stat="held">–</strong></button>
        <button type="button" class="fa-stat" data-fa-jump="confirmed"><span>Đơn đã thanh toán</span><strong data-fa-stat="confirmed">–</strong></button>
        <div class="fa-stat"><span>Tiền vé đã thu</span><strong data-fa-stat="revenue">–</strong></div>
        <div class="fa-stat"><span>Chuyến sắp bay</span><strong data-fa-stat="upcoming">–</strong></div>
    </div>

    <p id="fa-state" class="fa-state" role="status"></p>

    <div class="fa-tabs" role="group" aria-label="Phần quản lý">
        <button type="button" data-fa-tab="bookings" aria-pressed="true">Đơn đặt vé</button>
        <button type="button" data-fa-tab="schedule" aria-pressed="false">Chuyến bay</button>
        <button type="button" data-fa-tab="catalog" aria-pressed="false">Hãng &amp; sân bay</button>
        <button type="button" data-fa-tab="checks" aria-pressed="false">Ngày đã tra</button>
        <button type="button" data-fa-tab="itineraries" aria-pressed="false">Ghép chặng</button>
    </div>

    <section data-fa-panel="bookings">
        <div class="fa-chips" role="group" aria-label="Lọc đơn">
            <button type="button" data-fa-status="" aria-pressed="true">Tất cả</button>
            <button type="button" data-fa-status="held" aria-pressed="false">Chờ xác nhận</button>
            <button type="button" data-fa-status="confirmed" aria-pressed="false">Đã thanh toán</button>
            <button type="button" data-fa-status="closed" aria-pressed="false">Đã hủy / hết hạn</button>
        </div>
        <div class="fa-table"><table><thead><tr><th>Mã đơn</th><th>Khách</th><th>Chuyến bay</th><th>Số tiền</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody id="fa-bookings"></tbody></table></div>
        <div class="fa-pages" id="fa-booking-pages"></div>
    </section>

    <section data-fa-panel="schedule" hidden>
        <div class="fa-toolbar">
            <form id="fa-filter"><label class="fa-inline">Ngày bay <input name="date" type="date"></label></form>
            <button type="button" class="fa-button" id="fa-refresh">Tải lại</button>
        </div>
        <div class="fa-table"><table><thead><tr><th>Chuyến</th><th>Hành trình</th><th>Giá vé</th><th>Ghế đã giữ</th><th>Nguồn</th><th>Thao tác</th></tr></thead><tbody id="fa-segments"></tbody></table></div>
        <div class="fa-pages" id="fa-pages"></div>
        <details class="fa-box fa-import">
            <summary>Thêm nhiều chuyến một lần bằng file Excel (CSV/JSON)</summary>
            <form id="fa-import">
                <ol class="fa-steps">
                    <li>
                        <strong>Tải file mẫu</strong>
                        <span>Mở bằng Excel, mỗi chuyến điền một dòng theo lịch trên trang hãng.</span>
                        <button type="button" class="fa-button" id="fa-template">Tải file mẫu</button>
                    </li>
                    <li>
                        <strong>Chọn file đã điền</strong>
                        <span>File CSV hoặc JSON, tối đa 1 MB.</span>
                        <label class="fa-file"><input name="file" type="file" accept=".csv,.json" required aria-label="Chọn file CSV hoặc JSON"><span class="fa-button" aria-hidden="true">Chọn file</span><span class="fa-file-name" id="fa-file-name">Chưa chọn file</span></label>
                    </li>
                    <li>
                        <strong>Nhập vào hệ thống</strong>
                        <span>Chỉ cần một dòng sai hoặc trùng là cả file không được lưu.</span>
                        <label class="fa-consent"><input type="checkbox" required> Tôi đã tra đúng từng ngày trên trang chính thức của hãng.</label>
                        <button type="submit" class="fa-button fa-primary">Kiểm tra và nhập</button>
                    </li>
                </ol>
            </form>
            <details class="fa-help">
                <summary>Xem cách điền từng cột</summary>
                <div class="fa-table"><table>
                    <thead><tr><th>Cột trong file</th><th>Điền gì</th><th>Ví dụ</th></tr></thead>
                    <tbody>
                        <tr><td><code>airline_id</code></td><td>Số của hãng (xem danh sách bên dưới)</td><td>1</td></tr>
                        <tr><td><code>flight_number</code></td><td>Số hiệu, bắt đầu bằng mã hãng</td><td>VN201</td></tr>
                        <tr><td><code>origin_id</code></td><td>Số của sân bay đi</td><td>1</td></tr>
                        <tr><td><code>destination_id</code></td><td>Số của sân bay đến</td><td>2</td></tr>
                        <tr><td><code>departure_local</code></td><td>Ngày giờ cất cánh (giờ tại sân bay đi)</td><td>2026-12-20T08:00</td></tr>
                        <tr><td><code>arrival_local</code></td><td>Ngày giờ hạ cánh (giờ tại sân bay đến)</td><td>2026-12-20T10:10</td></tr>
                        <tr><td><code>source_url</code></td><td>Link trang chính thức của hãng bạn đã tra</td><td>https://www.vietnamairlines.com/…</td></tr>
                        <tr><td><code>checked_at</code></td><td>Lúc bạn tra, nhớ kèm <code>+07:00</code> ở cuối</td><td>2026-12-11T09:30+07:00</td></tr>
                        <tr><td><code>status</code></td><td><code>scheduled</code> là bay theo lịch, <code>cancelled</code> là hãng đã hủy</td><td>scheduled</td></tr>
                        <tr><td><code>demo_price</code></td><td>Giá vé mỗi khách (₫). Để trống nếu không bán trên web</td><td>1200000</td></tr>
                        <tr><td><code>demo_capacity</code></td><td>Số ghế mở bán, không bán thì ghi 0</td><td>20</td></tr>
                        <tr><td><code>departure_terminal</code>, <code>arrival_terminal</code></td><td>Nhà ga, bỏ trống được</td><td>T1</td></tr>
                        <tr><td><code>record_type</code>, <code>flight_date</code></td><td>Chỉ dùng cho ngày hãng không có chuyến: ghi <code>no_flights</code> và ngày đã tra, kèm hãng, hai sân bay, link, giờ tra</td><td>no_flights, 2026-12-20</td></tr>
                    </tbody>
                </table></div>
                <div id="fa-import-ids" class="fa-ids"></div>
            </details>
        </details>
    </section>

    <section data-fa-panel="catalog" hidden>
        <div class="fa-grid">
            <section class="fa-box">
                <h2>Hãng bay</h2>
                <div id="fa-airlines-list" class="fa-list"></div>
                <form id="fa-airline">
                    <h3>Thêm hoặc sửa hãng</h3>
                    <input name="id" type="hidden">
                    <div class="fa-form-grid">
                        <label>Mã hãng<input name="code" maxlength="3" required placeholder="VN"></label>
                        <label>Tên hãng<input name="name" required maxlength="150"></label>
                        <label>Website chính thức<input name="website_url" type="url" required placeholder="https://www.vietnamairlines.com"></label>
                        <label>Trang đặt vé<input name="booking_url" type="url" required></label>
                    </div>
                    <div class="fa-actions"><button class="fa-button fa-primary" type="submit">Lưu hãng</button><button class="fa-button" type="reset">Xóa ô nhập</button></div>
                </form>
            </section>
            <section class="fa-box">
                <h2>Sân bay</h2>
                <div id="fa-airports-list" class="fa-list fa-list--scroll"></div>
                <form id="fa-airport">
                    <h3>Thêm hoặc sửa sân bay</h3>
                    <input name="id" type="hidden">
                    <div class="fa-form-grid">
                        <label>Mã IATA<input name="code" maxlength="3" required placeholder="HAN"></label>
                        <label>Thành phố<input name="city" required maxlength="100"></label>
                        <label>Tên sân bay<input name="name" required maxlength="180"></label>
                        <label>Múi giờ<input name="timezone" required placeholder="Asia/Ho_Chi_Minh"></label>
                    </div>
                    <div class="fa-actions"><button class="fa-button fa-primary" type="submit">Lưu sân bay</button><button class="fa-button" type="reset">Xóa ô nhập</button></div>
                </form>
            </section>
        </div>
    </section>

    <section data-fa-panel="checks" hidden>
        <section class="fa-box">
            <h2>Xem lịch đã tra trong 7 ngày</h2>
            <form id="fa-week" class="fa-form-grid">
                <label>Hãng<select name="airline_id" data-airlines required></select></label>
                <label>Sân bay đi<select name="origin_id" data-airports required></select></label>
                <label>Sân bay đến<select name="destination_id" data-airports required></select></label>
                <label>Từ ngày<input type="date" name="start_date" required></label>
                <div class="fa-actions"><button class="fa-button" type="submit">Xem 7 ngày</button></div>
            </form>
            <div id="fa-week-grid" class="fa-week"></div>
        </section>
        <section class="fa-box">
            <h2>Đánh dấu ngày hãng không có chuyến</h2>
            <p class="fa-note">Chỉ áp dụng đúng hãng, tuyến và ngày bạn đã tra.</p>
            <form id="fa-check" class="fa-form-grid">
                <label>Hãng<select name="airline_id" data-airlines required></select></label>
                <label>Ngày bay<input name="flight_date" type="date" required></label>
                <label>Sân bay đi<select name="origin_id" data-airports required></select></label>
                <label>Sân bay đến<select name="destination_id" data-airports required></select></label>
                <label>Link kết quả trên trang hãng<input name="source_url" type="url" required></label>
                <label>Bạn tra lúc nào<input name="checked_at" type="datetime-local" required></label>
                <label class="fa-consent fa-wide"><input type="checkbox" required> Tôi đã tra và hãng không có chuyến trong ngày này.</label>
                <div class="fa-actions fa-wide"><button class="fa-button fa-primary" type="submit">Lưu</button></div>
            </form>
        </section>
        <div class="fa-table"><table><thead><tr><th>Hãng và tuyến</th><th>Ngày</th><th>Kết quả</th><th>Nguồn</th></tr></thead><tbody id="fa-checks"></tbody></table></div>
    </section>

    <section data-fa-panel="itineraries" hidden>
        <section class="fa-box">
            <h2>Ghép chặng thành chuyến nối</h2>
            <p class="fa-note">Chọn các chặng theo thứ tự. Sân bay nối tiếp phải trùng nhau, giờ bay sau phải sau giờ đáp, và chặng nào cũng cần có giá, số ghế. Khách sẽ được báo đây là các chặng ghép, không phải một vé liền của hãng.</p>
            <form id="fa-itinerary" class="fa-form-grid">
                <label class="fa-wide">Tên chuyến nối<input name="name" maxlength="180" required></label>
                @for($leg=1;$leg<=4;$leg++)<label>Chặng {{ $leg }}{{ $leg > 2 ? ' (không bắt buộc)' : '' }}<select name="leg_{{ $leg }}" data-segments @required($leg<=2)></select></label>@endfor
                <div class="fa-actions fa-wide"><button type="submit" class="fa-button fa-primary">Ghép chặng</button></div>
            </form>
        </section>
        <div id="fa-itineraries-list" class="fa-list"></div>
    </section>
</div>

<dialog id="fa-segment-dialog" class="fa-dialog" aria-labelledby="fa-segment-title">
    <div class="fa-dialog-head"><h2 id="fa-segment-title">Thêm chuyến bay</h2><button type="button" class="fa-close" data-fa-close aria-label="Đóng">×</button></div>
    <form id="fa-segment-form">
        <input name="id" type="hidden">
        <fieldset>
            <legend>1. Chuyến bay</legend>
            <div class="fa-form-grid">
                <label>Hãng<select name="airline_id" data-airlines required></select></label>
                <label>Số hiệu<input name="flight_number" required maxlength="12" placeholder="VN201"></label>
                <label>Bay từ<select name="origin_id" data-airports required></select></label>
                <label>Bay đến<select name="destination_id" data-airports required></select></label>
            </div>
        </fieldset>
        <fieldset>
            <legend>2. Giờ bay</legend>
            <div class="fa-form-grid">
                <label>Cất cánh<input name="departure_local" type="datetime-local" required></label>
                <label>Hạ cánh<input name="arrival_local" type="datetime-local" required></label>
            </div>
            <p class="fa-note" id="fa-timezones"></p>
        </fieldset>
        <fieldset>
            <legend>3. Giá và ghế</legend>
            <div class="fa-form-grid">
                <label>Giá mỗi khách (₫)<input name="demo_price" type="number" min="0" max="1000000000" step="1" placeholder="1200000"></label>
                <label>Số ghế mở bán<input name="demo_capacity" type="number" min="0" max="1000" value="0" required></label>
            </div>
            <p class="fa-note">Để trống giá nếu chỉ muốn hiện lịch, khách sẽ được chuyển sang trang hãng để đặt.</p>
        </fieldset>
        <fieldset>
            <legend>4. Nguồn lịch của hãng</legend>
            <div class="fa-form-grid">
                <label>Link trang hãng bạn đã tra<input name="source_url" type="url" required placeholder="https://…"></label>
                <label>Bạn tra lúc nào<input name="checked_at" type="datetime-local" required></label>
            </div>
            <a class="fa-link" id="fa-airline-link" target="_blank" rel="noopener noreferrer" hidden>Mở trang hãng để tra lịch ↗</a>
            <label class="fa-consent"><input type="checkbox" name="verified" required> Tôi đã đối chiếu đúng ngày, giờ này trên trang của hãng.</label>
        </fieldset>
        <details>
            <summary>Nhà ga và trạng thái (không bắt buộc)</summary>
            <div class="fa-form-grid">
                <label>Nhà ga đi<input name="departure_terminal" maxlength="30"></label>
                <label>Nhà ga đến<input name="arrival_terminal" maxlength="30"></label>
                <label>Trạng thái<select name="status"><option value="scheduled">Bay theo lịch</option><option value="cancelled">Hãng đã hủy</option></select></label>
            </div>
        </details>
        <div class="fa-dialog-foot">
            <p id="fa-segment-errors" class="fa-error" role="alert"></p>
            <div class="fa-dialog-actions"><button type="button" class="fa-button" data-fa-close>Hủy</button><button class="fa-button fa-primary" type="submit">Lưu chuyến bay</button></div>
        </div>
    </form>
</dialog>

<dialog class="fa-dialog" id="fa-affected-dialog" aria-labelledby="fa-affected-title">
    <div class="fa-dialog-head"><h2 id="fa-affected-title">Đơn đặt chuyến này</h2><button type="button" class="fa-close" data-fa-affected-close aria-label="Đóng">×</button></div>
    <div id="fa-affected-content" class="fa-list"></div>
</dialog>
@endsection
@push('scripts')
<script src="{{ asset('js/flight-airline-brand.js') }}?v={{ filemtime(public_path('js/flight-airline-brand.js')) }}" defer></script>
<script src="{{ asset('js/admin-flights.js') }}?v={{ filemtime(public_path('js/admin-flights.js')) }}" defer></script>
@endpush
