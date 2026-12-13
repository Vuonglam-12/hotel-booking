<style>
.demo-pay{max-width:960px;margin:auto;color:#142B49}.demo-tag{display:inline-flex;padding:5px 10px;background:#FFFBEB;border:1px solid #FDE68A;color:#92400E;border-radius:7px;font-size:12px;font-weight:700}.demo-pay h1{font-size:28px;font-weight:700;margin:12px 0}.demo-pay p{line-height:1.7}.demo-layout{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:20px;margin:22px 0}.demo-card{padding:22px;border:1px solid #E2E8F0;border-radius:14px;background:white;min-width:0}.demo-card dl{display:grid;grid-template-columns:120px minmax(0,1fr);gap:12px;font-size:14px}.demo-card dt{color:#64748B}.demo-card dd{margin:0;overflow-wrap:anywhere}.demo-qr{display:block;width:200px;height:200px;margin:10px auto}.demo-money{font-size:26px;font-weight:750;color:#2563EB}.demo-controls{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0}.demo-btn{min-height:40px;padding:10px 14px;border:1px solid #CBD5E1;border-radius:8px;background:#F1F5F9;color:#475569;font:inherit;font-size:13px;font-weight:600;cursor:pointer}.demo-btn--success{color:#15803D;background:#F0FDF4;border-color:#BBF7D0}.demo-btn--danger{color:#B91C1C;background:#FEF2F2;border-color:#FECACA}.demo-btn--warning{color:#92400E;background:#FFFBEB;border-color:#FDE68A}.demo-btn--primary{color:white;background:#2563EB;border-color:#2563EB}.demo-btn:focus-visible{outline:3px solid #2563EB;outline-offset:3px}.demo-btn:hover:not(:disabled){filter:brightness(.95)}.demo-btn:disabled{opacity:.5;cursor:not-allowed}.demo-feedback{padding:12px 14px;border:1px solid #BFDBFE;border-radius:9px;background:#EFF6FF;font-size:14px}.demo-feedback[data-error=true]{background:#FEF2F2;border-color:#FECACA;color:#B91C1C}.demo-events{overflow:auto}.demo-events table{border-collapse:collapse;width:100%;font-size:12px}.demo-events td,.demo-events th{padding:10px;text-align:left;border-bottom:1px solid #E2E8F0}.demo-pay [hidden]{display:none!important}@media(max-width:700px){.demo-layout{grid-template-columns:1fr}.demo-card{padding:16px}.demo-card dl{grid-template-columns:100px minmax(0,1fr)}.demo-pay h1{font-size:24px}}
</style>
<style>
.demo-feedback { border-left:4px solid #2563EB; font-weight:600; }
.demo-feedback::before { content:'i'; display:inline-flex; align-items:center; justify-content:center; width:20px; height:20px; margin-right:8px; border-radius:50%; background:#2563EB; color:white; font-size:13px; font-weight:700; }
.demo-feedback[data-tone="success"] { color:#166534; background:#F0FDF4; border-color:#86EFAC; border-left-color:#16A34A; }
.demo-feedback[data-tone="success"]::before { content:'✓'; background:#16A34A; }
.demo-feedback[data-tone="warning"] { color:#92400E; background:#FFFBEB; border-color:#FCD34D; border-left-color:#D97706; }
.demo-feedback[data-tone="warning"]::before { content:'!'; background:#D97706; }
.demo-feedback[data-tone="danger"] { color:#B91C1C; background:#FEF2F2; border-color:#FCA5A5; border-left-color:#DC2626; }
.demo-feedback[data-tone="danger"]::before { content:'!'; background:#DC2626; }
.demo-state { display:inline-flex; padding:4px 9px; border:1px solid #CBD5E1; border-radius:7px; background:#F1F5F9; color:#475569; font-size:12px; font-weight:600; }
.demo-state[data-tone="success"] { background:#DCFCE7; color:#166534; border-color:#86EFAC; }
.demo-state[data-tone="warning"] { background:#FFFBEB; color:#92400E; border-color:#FCD34D; }
.demo-state[data-tone="danger"] { background:#FEF2F2; color:#B91C1C; border-color:#FCA5A5; }
.demo-events td:first-child { overflow-wrap:anywhere; }
.payos-qr { display:flex; align-items:center; justify-content:center; padding:8px; border:1px solid #E2E8F0; border-radius:12px; background:#fff; box-sizing:border-box; }
.payos-qr svg { display:block; width:100%; height:100%; }
.payos-qr-placeholder { font-size:12px; color:#64748B; }
.demo-back { display:inline-block; margin-bottom:4px; color:#2563EB; font-size:13px; font-weight:600; text-decoration:none; }
.demo-back:hover { text-decoration:underline; }
.payos-hint { font-size:12px; color:#475569; line-height:1.6; margin:8px 0; }
.pay-spinner { display:inline-block; width:16px; height:16px; margin-right:8px; vertical-align:-3px; border:2px solid #BFDBFE; border-top-color:#2563EB; border-radius:50%; animation:pay-spin .8s linear infinite; }
.pay-spinner--lg { width:28px; height:28px; margin:0; flex:0 0 auto; border-width:3px; }
@keyframes pay-spin { to { transform:rotate(360deg); } }
.demo-layout:has(.pay2) { grid-template-columns:minmax(0,1fr) 360px; }
.pay2 { text-align:left; }
.pay2-steps { display:flex; gap:6px; list-style:none; margin:0 0 14px; padding:0; font-size:11px; color:#475569; }
.pay2-steps li { flex:1; display:flex; align-items:center; gap:6px; min-width:0; line-height:1.3; }
.pay2-steps span { flex:0 0 auto; width:20px; height:20px; border-radius:50%; background:#142B49; color:#fff; font-size:11px; font-weight:700; display:inline-flex; align-items:center; justify-content:center; }
.pay2-qrcard { text-align:center; padding:12px 12px 8px; border:1px solid #E2E8F0; border-radius:14px; background:linear-gradient(180deg,#F8FAFD,#fff); }
.pay2-qrcard .demo-qr { margin:0 auto; }
.pay2-live { display:flex; align-items:center; justify-content:center; gap:8px; margin:10px 0 2px; font-size:12px; color:#166534; line-height:1.4; text-align:left; }
.pay2-dot { flex:0 0 auto; width:9px; height:9px; border-radius:50%; background:#16A34A; box-shadow:0 0 0 0 rgb(22 163 74 / 45%); animation:pay-pulse 1.8s infinite; }
@keyframes pay-pulse { 70% { box-shadow:0 0 0 8px rgb(22 163 74 / 0%); } 100% { box-shadow:0 0 0 0 rgb(22 163 74 / 0%); } }
@media (prefers-reduced-motion: reduce) { .pay2-dot, .pay-spinner { animation:none; } }
.demo-card .pay2-info { display:block; grid-template-columns:none; gap:0; margin:14px 0 4px; font-size:13px; }
.demo-card .pay2-info > div { display:grid; grid-template-columns:96px minmax(0,1fr); gap:8px; align-items:center; padding:8px 0; border-top:1px solid #EEF2F7; }
.demo-card .pay2-info dt { color:#64748B; }
.demo-card .pay2-info dd { margin:0; display:flex; align-items:center; justify-content:space-between; gap:8px; font-weight:600; color:#142B49; overflow-wrap:anywhere; min-width:0; }
.pay2-copy { flex:0 0 auto; min-height:28px; padding:3px 9px; border:1px solid #CBD5E1; border-radius:7px; background:#fff; color:#2563EB; font:inherit; font-size:12px; font-weight:600; cursor:pointer; }
.pay2-copy:hover { background:#EFF6FF; }
.pay2-alt { display:block; margin-top:6px; color:#64748B; font-size:12px; text-decoration:underline; text-align:center; }
.pay2-alt:hover { color:#2563EB; }
.pay-returning { display:flex; align-items:center; gap:16px; margin:16px 0; padding:16px 18px; border:1px solid #BFDBFE; border-radius:14px; background:#EFF6FF; color:#1E3A8A; }
.pay-returning p { margin:2px 0 0; font-size:13px; color:#334155; }
.pay-success { margin:18px 0; padding:28px 22px; text-align:center; border:1px solid #86EFAC; border-radius:18px; background:linear-gradient(180deg,#F0FDF4,#fff); }
.pay-success-icon { width:60px; height:60px; margin:0 auto 12px; border-radius:50%; background:#16A34A; color:#fff; display:flex; align-items:center; justify-content:center; box-shadow:0 10px 24px -10px rgb(22 163 74 / 70%); }
.pay-success h2 { margin:0; font-size:24px; font-weight:750; color:#14532D; }
.pay-success > p { margin:6px 0 0; color:#475569; font-size:14px; }
.pay-success-facts { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:10px; margin:20px auto 0; max-width:640px; text-align:left; }
.pay-success-facts > div { padding:10px 12px; border:1px solid #DCFCE7; border-radius:11px; background:#fff; min-width:0; }
.pay-success-facts dt { font-size:11px; color:#64748B; } .pay-success-facts dd { margin:2px 0 0; font-size:14px; font-weight:650; color:#142B49; overflow-wrap:anywhere; }
.pay-success-mail { margin:14px 0 0; font-size:13px; color:#166534; } .pay-success-mail[data-tone="warn"] { color:#92400E; }
.pay-success-actions { display:flex; flex-wrap:wrap; justify-content:center; gap:10px; margin-top:20px; }
.pay-success-actions .demo-btn { display:inline-flex; align-items:center; text-decoration:none; }
.demo-pay.is-paid .demo-layout { grid-template-columns:minmax(0,1fr); }
.demo-pay.is-paid .demo-layout > .demo-card:last-child { display:none; }
@media (max-width:700px) { .demo-layout:has(.pay2) { grid-template-columns:1fr; } .pay-success { padding:22px 14px; } .pay-success h2 { font-size:21px; } }
.payos-error { padding:8px 10px; border:1px solid #FECACA; border-radius:8px; background:#FEF2F2; color:#B91C1C; text-align:left; overflow-wrap:anywhere; }
.payos-actions { display:flex; flex-direction:column; gap:8px; align-items:stretch; margin:8px 0 4px; }
.payos-actions .demo-btn { text-decoration:none; text-align:center; }
</style>
@php($localPayment = $localPayment ?? false)
<section class="demo-pay" data-demo-payment="{{ $bookingId }}">
    @unless($adminMode)<a class="demo-back" href="/payments">← Tất cả thanh toán</a>@endunless
    <h1>@if($adminMode)Chi tiết thanh toán đặt phòng #{{ $bookingId }}@else Thanh toán đặt phòng #{{ $bookingId }}@endif</h1>
    <p>@if($adminMode)@if($adminSimulate ?? true)Gửi kết quả xử lý cho lượt thanh toán hiện tại. Hệ thống sẽ kiểm tra và cập nhật đơn, giao dịch và bản xác nhận.@else Trang chỉ để xem: tiền thật được payOS tự xác nhận. Nếu nghi ngờ chưa cập nhật, bấm "Kiểm tra lại với payOS".@endif @else Kiểm tra thông tin đặt phòng và theo dõi kết quả xác nhận. Trạng thái được cập nhật tự động.@endif</p>
    <p id="demo-feedback" class="demo-feedback" role="status" aria-live="polite">Đang tải thông tin…</p>
    @unless($adminMode)
    <section id="pay-returning" class="pay-returning" role="status" aria-live="polite" hidden>
        <span class="pay-spinner pay-spinner--lg" aria-hidden="true"></span>
        <div><strong id="pay-returning-title">Đang xác nhận thanh toán…</strong><p id="pay-returning-text">Hệ thống đang kiểm tra với ngân hàng. Bạn không cần làm gì thêm, đừng đóng trang.</p></div>
    </section>
    <section id="pay-success" class="pay-success" aria-live="polite" hidden>
        <div class="pay-success-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.2 4.2L19 7"/></svg></div>
        <h2>Thanh toán thành công</h2>
        <p id="ps-lead"></p>
        <dl class="pay-success-facts">
            <div><dt>Số tiền</dt><dd id="ps-amount"></dd></div><div><dt>Khách sạn</dt><dd id="ps-hotel"></dd></div>
            <div><dt>Lưu trú</dt><dd id="ps-stay"></dd></div><div><dt>Mã đơn</dt><dd id="ps-code"></dd></div>
        </dl>
        <p id="ps-mail" class="pay-success-mail" hidden></p>
        <div class="pay-success-actions">
            <button type="button" class="demo-btn demo-btn--primary" id="ps-invoice">Tải hóa đơn</button>
            <a class="demo-btn" href="/bookings">Xem đặt phòng của tôi</a>
            <a class="demo-btn" href="/payments">Tất cả thanh toán</a>
        </div>
    </section>
    @endunless
    <div class="demo-layout" id="demo-details" hidden>
        <div class="demo-card"><dl id="demo-summary"></dl><details id="demo-nightly" class="demo-events" hidden><summary>Giá từng đêm đã lưu trong đơn</summary><table><thead><tr><th>Đêm lưu trú</th><th>Giá/phòng</th><th>Số phòng</th></tr></thead><tbody id="demo-nightly-rows"></tbody></table></details><div class="demo-controls">@if($adminMode)<button type="button" class="demo-btn" id="demo-refresh">Cập nhật</button>@else<button type="button" class="demo-btn demo-btn--primary" id="demo-invoice" hidden>Tải hóa đơn</button>@endif</div><p id="demo-delivery"></p></div>
        <div class="demo-card" style="text-align:center">
            @if($localPayment && ($payosEnabled ?? false) && !$adminMode)
                <div id="payos-box" class="pay2" data-payos-enabled="true">
                    <ol class="pay2-steps" aria-label="Các bước thanh toán">
                        <li><span>1</span>Mở app ngân hàng</li><li><span>2</span>Quét mã QR</li><li><span>3</span>Xác nhận chuyển</li>
                    </ol>
                    <div class="pay2-qrcard">
                        <div id="payos-qr" class="demo-qr payos-qr" role="img" aria-label="Mã QR thanh toán"><span class="payos-qr-placeholder"><span class="pay-spinner" aria-hidden="true"></span>Đang tạo mã QR…</span></div>
                        <p class="pay2-live" id="payos-live" hidden><span class="pay2-dot" aria-hidden="true"></span>Đang chờ thanh toán. Trang tự cập nhật ngay khi tiền về.</p>
                    </div>
                    <dl id="payos-info" class="pay2-info" hidden>
                        <div><dt>Ngân hàng</dt><dd id="pi-bank"></dd></div>
                        <div><dt>Số tài khoản</dt><dd><span id="pi-account"></span><button type="button" class="pay2-copy" data-copy="pi-account">Sao chép</button></dd></div>
                        <div><dt>Chủ tài khoản</dt><dd id="pi-name"></dd></div>
                        <div><dt>Số tiền</dt><dd><span id="pi-amount"></span><button type="button" class="pay2-copy" data-copy="pi-amount">Sao chép</button></dd></div>
                        <div><dt>Nội dung</dt><dd><span id="pi-content"></span><button type="button" class="pay2-copy" data-copy="pi-content">Sao chép</button></dd></div>
                    </dl>
                    <p id="payos-error" class="payos-hint payos-error" role="alert" hidden></p>
                    <div class="payos-actions">
                        <button type="button" class="demo-btn" id="payos-new" hidden>Tạo mã QR mới</button>
                        <a id="payos-checkout" class="pay2-alt" href="#" target="_blank" rel="noopener" hidden>Hoặc thanh toán trên trang payOS ↗</a>
                    </div>
                </div>
            @elseif($localPayment)
                @php($bank = \App\Support\SiteSettings::all())
                <div id="static-qr" data-bank="{{ $bank['bank_name'] }}" data-account="{{ $bank['bank_account_number'] }}">
                    <img class="demo-qr" src="{{ asset($bank['bank_qr']) }}" width="200" height="200" style="object-fit:contain" alt="QR chuyển khoản {{ $bank['bank_name'] }}">
                </div>
                <p id="static-transfer" class="payos-hint" hidden></p>
                <p style="font-size:12px;overflow-wrap:anywhere" data-no-translate><strong>{{ $bank['bank_name'] }}</strong><br>{{ $bank['bank_account_name'] }}<br>{{ $bank['bank_account_number'] }}</p>
            @else
                <svg class="demo-qr" viewBox="0 0 25 25" role="img" aria-label="Mã tham chiếu đặt phòng Angel"><rect width="25" height="25" fill="white"/><g id="demo-qr-cells" fill="#142B49"></g><rect x="4" y="10" width="17" height="5" fill="white"/><text x="12.5" y="13.5" text-anchor="middle" font-size="3" font-family="sans-serif" font-weight="bold" fill="#142B49">Angel</text></svg>
            @endif
            <p style="font-size:13px;color:#64748B">Mã thanh toán</p><p id="demo-transaction" style="overflow-wrap:anywhere;font-size:12px"></p><strong class="demo-money" id="demo-amount"></strong><p id="demo-deadline"></p>
        </div>
    </div>
    <div class="demo-controls" aria-label="Thao tác thanh toán">@if(($adminMode && ($adminSimulate ?? true)) || (!$adminMode && !$localPayment))<button type="button" class="demo-btn demo-btn--success" data-demo-action="success" disabled>Thông báo thành công</button><button type="button" class="demo-btn demo-btn--danger" data-demo-action="failed" disabled>Thông báo thất bại</button><button type="button" class="demo-btn" data-demo-action="cancelled" disabled>Hủy thanh toán</button><button type="button" class="demo-btn demo-btn--warning" data-demo-action="expired" disabled>Kết thúc thời hạn</button>@endif @unless($adminMode)<button type="button" class="demo-btn demo-btn--primary" id="demo-retry" hidden>Thử thanh toán lại</button>@endunless</div>
    @if($adminMode)
    <div class="demo-card demo-events" id="admin-payos" hidden>
        <h2 style="font-size:18px;font-weight:650">Thanh toán payOS</h2>
        <p id="admin-payos-warn" class="payos-hint payos-error" hidden>Có khoản tiền đã nhận nhưng đơn không còn chờ thanh toán. Vui lòng vào <a href="/admin/payment-reconciliation">Giao dịch cần đối soát</a> để xử lý.</p>
        <table><thead><tr><th>Mã payOS</th><th>Trạng thái</th><th>Số tiền</th><th>Đã nhận</th><th>Cập nhật</th></tr></thead><tbody id="admin-payos-rows"></tbody></table>
        <div class="demo-controls"><button type="button" class="demo-btn demo-btn--primary" id="admin-payos-sync">Kiểm tra lại với payOS</button></div>
        <p id="admin-payos-msg" class="payos-hint" role="status"></p>
    </div>
    @endif
    <div class="demo-card demo-events"><h2 style="font-size:18px;font-weight:650">Lịch sử thanh toán</h2><table><thead><tr><th>Mã giao dịch</th><th>Kết quả</th><th>Số tiền</th></tr></thead><tbody id="demo-history"></tbody></table></div>
</section>
