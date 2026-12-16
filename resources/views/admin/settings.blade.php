@extends('admin.layouts.admin')
@section('title', 'Cài đặt')

@push('styles')
<style>
    .st-header { margin-bottom:20px; }
    .st-title { font-size:22px; font-weight:700; color:var(--dark); }
    .st-sub { font-size:13px; color:var(--gray); margin-top:3px; }
    .st-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; align-items:start; }
    .st-column { display:grid; gap:16px; min-width:0; }
    .st-card { background:#fff; border:1px solid var(--border); border-radius:16px; min-width:0; }
    .st-card h2 { font-size:14px; font-weight:600; color:var(--dark); padding:16px 20px; margin:0; border-bottom:1px solid var(--border); }
    .st-body { display:grid; gap:14px; padding:18px 20px; margin:0; }
    .st-body fieldset { border:0; margin:0; padding:0; min-width:0; }
    .st-body legend, .st-body label { font-size:12px; font-weight:600; color:var(--gray); }
    .st-body legend { margin-bottom:8px; padding:0; }
    .st-field { display:grid; gap:6px; }
    .st-field :is(input, select) { width:100%; min-height:38px; padding:8px 12px; border:1px solid var(--border); border-radius:10px; font-size:13px; font-weight:400; color:var(--dark); background:#fff; }
    .st-themes { display:flex; gap:8px; flex-wrap:wrap; }
    .st-themes label { display:flex; align-items:center; gap:7px; padding:9px 14px; border:1px solid var(--border); border-radius:10px; cursor:pointer; color:var(--dark); }
    .st-themes label:has(input:checked) { border-color:var(--blue); background:var(--blue-soft); }
    .st-swatches { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
    .st-swatch { width:34px; height:34px; padding:0; border-radius:50%; border:3px solid #fff; box-shadow:0 0 0 1px var(--border); cursor:pointer; }
    .st-swatch[aria-pressed="true"] { box-shadow:0 0 0 2px var(--dark); }
    .st-custom { display:flex; align-items:center; gap:8px; margin-left:4px; }
    .st-custom input { width:42px; height:34px; padding:2px; border:1px solid var(--border); border-radius:8px; background:#fff; cursor:pointer; }
    .st-qr { display:flex; gap:14px; align-items:center; flex-wrap:wrap; }
    .st-qr img { width:110px; height:110px; object-fit:contain; border:1px solid var(--border); border-radius:10px; background:#fff; }
    .st-qr .st-field { flex:1; min-width:180px; }
    .st-check { display:flex; align-items:center; gap:8px; color:var(--dark) !important; }
    .st-note { font-size:12px; line-height:1.7; color:var(--gray); margin:0; }
    .st-error { font-size:13px; color:#B91C1C; margin:0; }
    .st-button { justify-self:start; padding:9px 18px; border:1px solid var(--admin-primary, #2563EB); border-radius:10px; background:var(--admin-primary, #2563EB); color:#fff; font-size:13px; font-weight:600; cursor:pointer; }
    .st-button:disabled { opacity:.5; cursor:wait; }
    @media(max-width:900px){ .st-grid { grid-template-columns:minmax(0,1fr); } }
</style>
@endpush

@section('content')
<div class="st-header">
    <h1 class="st-title">Cài đặt</h1>
    <p class="st-sub">Chỉnh giao diện quản trị, tài khoản nhận tiền, thời gian giữ phòng và banner trang chủ.</p>
</div>
<p class="st-error" id="st-load-error" role="alert" hidden></p>

<div class="st-grid">
<div class="st-column">
    <section class="st-card" aria-labelledby="st-look-title">
        <h2 id="st-look-title">Giao diện</h2>
        <div class="st-body">
            <fieldset>
                <legend>Chế độ</legend>
                <div class="st-themes">
                    <label><input type="radio" name="theme" value="light"> Sáng</label>
                    <label><input type="radio" name="theme" value="dark"> Tối</label>
                    <label><input type="radio" name="theme" value="system"> Theo máy</label>
                </div>
            </fieldset>
            <fieldset>
                <legend>Màu chủ đạo</legend>
                <div class="st-swatches">
                    @foreach(['' => ['Xanh dương', '#2563EB'], '#0F766E' => ['Xanh ngọc', '#0F766E'], '#15803D' => ['Xanh lá', '#15803D'], '#7C3AED' => ['Tím', '#7C3AED'], '#BE185D' => ['Hồng', '#BE185D'], '#C2410C' => ['Cam', '#C2410C'], '#334155' => ['Xám đen', '#334155']] as $value => [$label, $color])
                        <button type="button" class="st-swatch" data-accent="{{ $value }}" data-keep-color style="background:{{ $color }}" aria-label="{{ $label }}" title="{{ $label }}" aria-pressed="false"></button>
                    @endforeach
                    <label class="st-custom">Màu khác <input type="color" id="st-custom-color" data-keep-color value="#2563eb"></label>
                </div>
            </fieldset>
            <p class="st-note">Bấm là đổi ngay, lưu trên trình duyệt này. Chỉ đổi giao diện quản trị, không đổi trang của khách.</p>
        </div>
    </section>

    <section class="st-card" aria-labelledby="st-bank-title">
        <h2 id="st-bank-title">Tài khoản nhận tiền</h2>
        <form class="st-body" id="st-bank" novalidate>
            <label class="st-field">Ngân hàng<input name="bank_name" maxlength="60" required></label>
            <label class="st-field">Tên chủ tài khoản<input name="bank_account_name" maxlength="80" required></label>
            <label class="st-field">Số tài khoản<input name="bank_account_number" maxlength="30" autocomplete="off" required></label>
            <div class="st-qr">
                <img id="st-qr-preview" alt="Ảnh QR khách đang thấy">
                <label class="st-field">Ảnh QR mới (PNG, JPG, WEBP, tối đa 2 MB)<input name="qr" type="file" accept="image/png,image/jpeg,image/webp"></label>
            </div>
            <p class="st-note">Khách thấy thông tin này ở trang thanh toán. Đổi ngân hàng hoặc số tài khoản thì phải tải ảnh QR mới.</p>
            <p class="st-error" role="alert" hidden></p>
            <button type="submit" class="st-button" disabled>Lưu tài khoản</button>
        </form>
    </section>
</div>

<div class="st-column">
    <section class="st-card" aria-labelledby="st-hold-title">
        <h2 id="st-hold-title">Giữ phòng chờ thanh toán</h2>
        <form class="st-body" id="st-booking" novalidate>
            <label class="st-field">Thời gian giữ phòng
                <select name="hold_minutes">
                    @foreach(\App\Support\SiteSettings::HOLD_CHOICES as $minutes)
                        <option value="{{ $minutes }}">{{ $minutes < 60 ? $minutes . ' phút' : ($minutes / 60) . ' giờ' }}</option>
                    @endforeach
                </select>
            </label>
            <p class="st-note">Quá thời gian này mà chưa xác nhận thanh toán thì đơn tự hủy và phòng được mở lại. Dùng cho cả đơn phòng và vé máy bay đặt từ lúc lưu.</p>
            <p class="st-error" role="alert" hidden></p>
            <button type="submit" class="st-button" disabled>Lưu thời gian</button>
        </form>
    </section>

    <section class="st-card" aria-labelledby="st-banner-title">
        <h2 id="st-banner-title">Banner trang chủ</h2>
        <form class="st-body" id="st-banner" novalidate>
            <label class="st-check"><input type="checkbox" name="banner_enabled"> Hiện banner ở trang chủ</label>
            <label class="st-field">Tiêu đề<input name="banner_title" maxlength="80" required></label>
            <label class="st-field">Dòng mô tả (có thể bỏ trống)<input name="banner_text" maxlength="200"></label>
            <label class="st-field">Chữ trên nút (bấm vào sẽ sang trang Ưu đãi)<input name="banner_button" maxlength="30" required></label>
            <p class="st-error" role="alert" hidden></p>
            <button type="submit" class="st-button" disabled>Lưu banner</button>
        </form>
    </section>

    <section class="st-card" aria-labelledby="st-password-title">
        <h2 id="st-password-title">Đổi mật khẩu Admin</h2>
        <form class="st-body" id="st-password" novalidate>
            <label class="st-field">Mật khẩu hiện tại<input name="current_password" type="password" autocomplete="current-password" required></label>
            <label class="st-field">Mật khẩu mới (ít nhất 8 ký tự)<input name="new_password" type="password" autocomplete="new-password" required></label>
            <label class="st-field">Nhập lại mật khẩu mới<input name="new_password_confirmation" type="password" autocomplete="new-password" required></label>
            <p class="st-note">Đổi xong, các máy khác đang đăng nhập tài khoản này sẽ bị đăng xuất.</p>
            <p class="st-error" role="alert" hidden></p>
            <button type="submit" class="st-button">Đổi mật khẩu</button>
        </form>
    </section>
</div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const $ = id => document.getElementById(id);
    const bank = $('st-bank'), booking = $('st-booking'), banner = $('st-banner'), password = $('st-password');

    // Giao diện: áp dụng ngay, không cần gọi máy chủ.
    const swatches = [...document.querySelectorAll('[data-accent]')];
    const markAccent = () => {
        const current = AngelAppearance.read().accent.toLowerCase();
        swatches.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.accent.toLowerCase() === current)));
        if (current) $('st-custom-color').value = current;
    };
    document.querySelectorAll('[name="theme"]').forEach(input => {
        input.checked = input.value === AngelAppearance.read().theme;
        input.addEventListener('change', () => AngelAppearance.save('theme', input.value));
    });
    swatches.forEach(button => button.addEventListener('click', () => { AngelAppearance.save('accent', button.dataset.accent); markAccent(); }));
    $('st-custom-color').addEventListener('input', event => { AngelAppearance.save('accent', event.target.value); markAccent(); });
    markAccent();

    function onSave(form, request, done) {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = form.querySelector('[type="submit"]'), error = form.querySelector('.st-error');
            button.disabled = true;
            error.hidden = true;
            try {
                const response = await request();
                const data = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'Chưa lưu được. Vui lòng thử lại.');
                adminToast(data.message, 'success');
                done?.(data);
            } catch (problem) {
                error.textContent = problem.message;
                error.hidden = false;
            } finally {
                button.disabled = false;
            }
        });
    }

    onSave(bank, () => {
        const body = new FormData(bank);
        if (!bank.elements.qr.files.length) body.delete('qr');
        return adminApi('/settings/bank', {method: 'POST', body});
    }, data => { $('st-qr-preview').src = data.bank_qr_url; bank.elements.qr.value = ''; });
    onSave(booking, () => adminApi('/settings/booking', {method: 'PUT', body: JSON.stringify({hold_minutes: Number(booking.elements.hold_minutes.value)})}));
    onSave(banner, () => adminApi('/settings/banner', {method: 'PUT', body: JSON.stringify({
        banner_enabled: banner.elements.banner_enabled.checked,
        banner_title: banner.elements.banner_title.value,
        banner_text: banner.elements.banner_text.value,
        banner_button: banner.elements.banner_button.value,
    })}));
    onSave(password, () => adminApi('/settings/password', {method: 'PUT', body: JSON.stringify(Object.fromEntries(new FormData(password)))}), () => password.reset());

    // Nút lưu chỉ mở sau khi tải được giá trị hiện tại, để không ghi đè bằng ô trống.
    (async () => {
        try {
            const response = await adminApi('/settings');
            const data = await response.json();
            if (!response.ok) throw new Error(data.message);
            for (const name of ['bank_name', 'bank_account_name', 'bank_account_number']) bank.elements[name].value = data[name];
            $('st-qr-preview').src = data.bank_qr_url;
            booking.elements.hold_minutes.value = data.hold_minutes;
            banner.elements.banner_enabled.checked = data.banner_enabled === '1';
            for (const name of ['banner_title', 'banner_text', 'banner_button']) banner.elements[name].value = data[name];
            for (const form of [bank, booking, banner]) form.querySelector('[type="submit"]').disabled = false;
        } catch (_) {
            $('st-load-error').textContent = 'Chưa tải được cài đặt. Tải lại trang để thử lại.';
            $('st-load-error').hidden = false;
        }
    })();
})();
</script>
@endpush
