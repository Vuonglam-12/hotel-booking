@extends('user.layouts.user')
@section('title', 'Cài đặt')

@section('content')
<div class="page-header">
    <div>
        <p class="eyebrow">TRẢI NGHIỆM Angel</p>
        <h1>Cài đặt</h1>
        <p class="page-description">Xem cấu hình hệ thống và điều chỉnh trải nghiệm trên thiết bị này.</p>
    </div>
</div>

<div id="settingsLoadState" class="loading-state" role="status">
    @include('user.partials.icon', ['name'=>'spinner']) <span>Đang tải cài đặt…</span>
</div>

<div id="settingsContent" class="settings-content" hidden>
    <div class="inline-alert error" id="settingsLoadError" role="alert"><span id="settingsLoadErrorMsg"></span></div>

    <div class="settings-grid">
        <div class="settings-main">
            <section class="card" aria-labelledby="displaySettingsTitle">
                <div class="card-header">
                    <div><h2 id="displaySettingsTitle">Giao diện và ngôn ngữ</h2><p>Lưu theo tài khoản, đổi thiết bị vẫn giữ.</p></div>
                    @include('user.partials.icon', ['name'=>'motion'])
                </div>
                <div class="card-body">
                    <div class="settings-row">
                        <div><h3><label for="accountLanguage">Ngôn ngữ</label></h3><p>Tiếng Việt hoặc English (US).</p></div>
                        <select class="form-select" id="accountLanguage" data-setting="language"><option value="vi">Tiếng Việt</option><option value="en">English (US)</option></select>
                    </div>
                    <div class="settings-row">
                        <div><h3><label for="accountMotion">Hiệu ứng chuyển động</label></h3><p id="motionHint">Giảm hiệu ứng chuyển cảnh trong khu vực tài khoản.</p></div>
                        <select class="form-select" id="accountMotion" data-setting="motion" aria-describedby="motionHint"><option value="system">Theo thiết bị</option><option value="reduced">Giảm chuyển động</option></select>
                    </div>
                    <p class="settings-save-status" data-status="display" role="status" aria-live="polite"></p>
                </div>
            </section>

            <section class="card section-gap" aria-labelledby="notificationSettingsTitle">
                <div class="card-header">
                    <div><h2 id="notificationSettingsTitle">Thông báo</h2><p>Chọn thư bạn muốn nhận qua email.</p></div>
                    @include('user.partials.icon', ['name'=>'mail'])
                </div>
                <div class="card-body settings-notification-body">
                    <div class="settings-notification-row">
                        <span class="settings-notification-icon">@include('user.partials.icon', ['name'=>'shield'])</span>
                        <div><h3>Giao dịch và bảo mật</h3><p>Xác nhận đặt phòng, thanh toán, hóa đơn và cảnh báo bảo mật quan trọng.</p></div>
                        <span class="settings-required-badge">Luôn bật</span>
                    </div>
                    <label class="settings-toggle"><input type="checkbox" data-notify="trip_reminders"><span><strong>Nhắc lịch trình và chuyến đi</strong><small>Nhắc trước ngày nhận phòng và khi lịch trình sắp đến.</small></span></label>
                    <label class="settings-toggle"><input type="checkbox" data-notify="offers"><span><strong>Ưu đãi và mã giảm giá</strong><small>Thông tin khuyến mãi từ Angel.</small></span></label>
                    <label class="settings-toggle"><input type="checkbox" data-notify="product_news"><span><strong>Tin tính năng mới</strong><small>Cập nhật khi Angel có dịch vụ mới.</small></span></label>
                    <p class="settings-hint">Thư nhắc lịch gửi lúc 8h sáng hôm trước ngày nhận phòng/nhận xe; thư ưu đãi gửi mỗi tuần một lần. Thư xác nhận/thanh toán đặt chỗ luôn được gửi.</p>
                    <p class="settings-save-status" data-status="notifications" role="status" aria-live="polite"></p>
                </div>
            </section>

            <section class="card section-gap" aria-labelledby="defaultsTitle">
                <div class="card-header">
                    <div><h2 id="defaultsTitle">Mặc định khi lập lịch trình</h2><p>Tự điền sẵn vào form Lịch trình AI.</p></div>
                    @include('user.partials.icon', ['name'=>'sliders'])
                </div>
                <div class="card-body">
                    <div class="settings-row">
                        <div><h3><label for="defGuests">Số khách thường đi</label></h3><p>Từ 1 đến 8 người.</p></div>
                        <input class="form-input" id="defGuests" type="number" min="1" max="8" inputmode="numeric" style="max-width:110px">
                    </div>
                    <div class="settings-row">
                        <div><h3><label for="defPace">Nhịp độ lịch trình</label></h3><p>Số điểm tham quan mỗi ngày.</p></div>
                        <select class="form-select" id="defPace"><option value="relaxed">Thong thả</option><option value="moderate">Vừa phải</option><option value="packed">Dày</option></select>
                    </div>
                    <div class="settings-row">
                        <div><h3><label for="defFood">Kiêng ăn / sở thích ăn uống</label></h3><p>Cách nhau bằng dấu phẩy, ví dụ: chay, không hải sản.</p></div>
                        <input class="form-input" id="defFood" type="text" maxlength="300" placeholder="chay, không hải sản" style="min-width:220px">
                    </div>
                    <button type="button" class="button" id="defSave">Lưu mặc định</button>
                    <p class="settings-save-status" data-status="defaults" role="status" aria-live="polite"></p>
                </div>
            </section>

            <section class="card section-gap" aria-labelledby="privacyTitle">
                <div class="card-header">
                    <div><h2 id="privacyTitle">Quyền riêng tư và dữ liệu</h2><p>Quản lý dữ liệu và phiên đăng nhập của bạn.</p></div>
                    @include('user.partials.icon', ['name'=>'shield'])
                </div>
                <div class="card-body">
                    <div class="settings-row">
                        <div><h3>Tải dữ liệu của tôi</h3><p>Hồ sơ, đặt phòng, thanh toán, đánh giá, lịch trình ở dạng tệp JSON. Không gồm mật khẩu.</p></div>
                        <button type="button" class="button secondary" id="exportData">Tải xuống</button>
                    </div>
                    <div class="settings-row settings-row--stack">
                        <div><h3>Đăng xuất các thiết bị khác</h3><p>Giữ phiên này, thu hồi mọi phiên đăng nhập còn lại. Cần nhập mật khẩu.</p></div>
                        <div class="settings-inline"><input class="form-input" id="revokePassword" type="password" autocomplete="current-password" placeholder="Mật khẩu hiện tại"><button type="button" class="button secondary" id="revokeOthers">Đăng xuất thiết bị khác</button></div>
                    </div>
                    <div class="settings-row settings-row--stack" id="deleteBox">
                        <div><h3>Xóa tài khoản</h3><p id="deleteHint">Gửi yêu cầu xóa tài khoản. Đơn đặt phòng còn hiệu lực hoặc hóa đơn cần lưu theo quy định sẽ được xử lý thủ công, nên tài khoản chưa bị xóa ngay và bạn có thể hủy yêu cầu.</p></div>
                        <div class="settings-inline"><input class="form-input" id="deletePassword" type="password" autocomplete="current-password" placeholder="Mật khẩu hiện tại"><button type="button" class="button danger" id="deleteRequest">Gửi yêu cầu xóa</button><button type="button" class="button secondary" id="deleteCancel" hidden>Hủy yêu cầu</button></div>
                    </div>
                    <p class="settings-save-status" data-status="privacy" role="status" aria-live="polite"></p>
                </div>
            </section>
        </div>

        <aside class="account-aside" aria-label="Thông tin hệ thống">
            <section class="card settings-system-card">
                <div class="card-header">
                    <div><h2>Thông tin hệ thống</h2><p>Cấu hình hiện hành của Angel.</p></div>
                    @include('user.partials.icon', ['name'=>'settings-2'])
                </div>
                <div class="settings-system-list">
                    <div><span>Ngôn ngữ</span><strong data-lang-current>Tiếng Việt</strong></div>
                    <div><span>Tiền tệ</span><strong>VND · ₫</strong></div>
                    <div><span>Giao diện</span><strong>Sáng</strong></div>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection

@section('scripts')
<style>
.settings-toggle{display:flex;gap:12px;align-items:flex-start;padding:12px 0;border-top:1px solid #EEF2F7;cursor:pointer}.settings-toggle input{width:18px;height:18px;margin-top:3px;accent-color:#2563EB}
.settings-toggle strong{display:block;font-size:14px}.settings-toggle small{display:block;color:#64748B;font-size:12px}
.settings-hint{margin:10px 0 0;font-size:12px;color:#64748B}.settings-inline{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.settings-row--stack{flex-wrap:wrap;gap:10px}
</style>
<script>
let settings = null;
const $ = (id) => document.getElementById(id);
function status(name, message, type = '') { const n = document.querySelector('[data-status="' + name + '"]'); if (n) { n.textContent = message; n.className = 'settings-save-status' + (type ? ' ' + type : ''); } }
async function call(path, options) {
    const r = await api(path, options); const data = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Chưa thực hiện được. Vui lòng thử lại.');
    return data;
}
function paint() {
    $('accountLanguage').value = settings.language; $('accountMotion').value = settings.motion;
    document.querySelectorAll('[data-notify]').forEach((b) => { b.checked = !!settings.notifications[b.dataset.notify]; });
    $('defGuests').value = settings.defaults.guests; $('defPace').value = settings.defaults.pace; $('defFood').value = (settings.defaults.food_restrictions || []).join(', ');
    applyAccountMotion(settings.motion);
    try { localStorage.setItem('aurel_account_motion', settings.motion); } catch {}
}
function paintDeletion(req) {
    $('deleteRequest').hidden = !!req; $('deleteCancel').hidden = !req; $('deletePassword').hidden = !!req;
    if (req) $('deleteHint').textContent = 'Yêu cầu xóa tài khoản đã được gửi ngày ' + String(req.requested_at).slice(0, 10) + '. Tài khoản vẫn hoạt động cho đến khi được xử lý; bạn có thể hủy yêu cầu bất cứ lúc nào.';
}
async function save(patch, area) {
    status(area, 'Đang lưu…');
    try { settings = (await call('/me/settings', {method: 'PUT', body: JSON.stringify(patch)})).data; paint(); status(area, 'Đã lưu.', 'success'); return true; }
    catch (e) { status(area, e.message, 'error'); return false; }
}
document.addEventListener('DOMContentLoaded', async () => {
    try {
        const r = await call('/me/settings'); settings = r.data; paint(); paintDeletion(r.deletion_request);
    } catch (e) { $('settingsLoadErrorMsg').textContent = e.message; $('settingsLoadError').classList.add('show'); }
    finally { $('settingsLoadState').hidden = true; $('settingsContent').hidden = false; }
    if (!settings) return;
    $('accountMotion').addEventListener('change', () => save({motion: $('accountMotion').value}, 'display'));
    $('accountLanguage').addEventListener('change', async () => {
        const value = $('accountLanguage').value;
        if (await save({language: value}, 'display') && window.AngelI18n) window.AngelI18n.select(value);
    });
    document.querySelectorAll('[data-notify]').forEach((b) => b.addEventListener('change', () => save({notifications: {[b.dataset.notify]: b.checked}}, 'notifications')));
    $('defSave').addEventListener('click', () => save({defaults: {guests: Number($('defGuests').value) || 2, pace: $('defPace').value,
        food_restrictions: $('defFood').value.split(',').map((v) => v.trim()).filter(Boolean)}}, 'defaults'));
    $('exportData').addEventListener('click', async () => {
        status('privacy', 'Đang chuẩn bị dữ liệu…');
        try {
            const r = await api('/me/export'); if (!r.ok) throw new Error('Chưa tải được dữ liệu.');
            const url = URL.createObjectURL(await r.blob()), a = document.createElement('a'); a.href = url; a.download = 'angel-du-lieu-cua-toi.json'; a.click(); setTimeout(() => URL.revokeObjectURL(url), 10000);
            status('privacy', 'Đã tải dữ liệu của bạn.', 'success');
        } catch (e) { status('privacy', e.message, 'error'); }
    });
    $('revokeOthers').addEventListener('click', async () => {
        try { const r = await call('/me/sessions/revoke-others', {method: 'POST', body: JSON.stringify({password: $('revokePassword').value})}); $('revokePassword').value = '';
            status('privacy', r.revoked ? 'Đã đăng xuất ' + r.revoked + ' phiên khác.' : 'Không có phiên đăng nhập nào khác.', 'success'); }
        catch (e) { status('privacy', e.message, 'error'); }
    });
    $('deleteRequest').addEventListener('click', async () => {
        try { const r = await call('/me/deletion-request', {method: 'POST', body: JSON.stringify({password: $('deletePassword').value})}); $('deletePassword').value = ''; paintDeletion(r.deletion_request); status('privacy', 'Đã gửi yêu cầu xóa tài khoản.', 'success'); }
        catch (e) { status('privacy', e.message, 'error'); }
    });
    $('deleteCancel').addEventListener('click', async () => {
        try { await call('/me/deletion-request', {method: 'DELETE'}); paintDeletion(null); $('deleteHint').textContent = 'Đã hủy yêu cầu xóa tài khoản.'; status('privacy', 'Đã hủy yêu cầu.', 'success'); }
        catch (e) { status('privacy', e.message, 'error'); }
    });
});
</script>
@endsection
