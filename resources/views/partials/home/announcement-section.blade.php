{{-- Banner do Admin bật/tắt và sửa chữ ở trang Cài đặt. --}}
@php($site = \App\Support\SiteSettings::all())
@if($site['banner_enabled'] === '1')
<style>
    .hv-announce { margin-top:20px; margin-bottom:4px; }
    .hv-announce-box { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:16px; padding:22px 26px; border-radius:18px; background:linear-gradient(120deg,#1E3A5F,#2563EB); color:#fff; }
    .hv-announce-box > div { min-width:0; overflow-wrap:anywhere; }
    .hv-announce-box h2 { margin:0; font-size:20px; font-weight:700; color:#fff; }
    .hv-announce-box p { margin:6px 0 0; font-size:14px; line-height:1.6; color:#DBEAFE; }
    .hv-announce-box a { display:inline-block; padding:10px 20px; border-radius:99px; background:#fff; color:#1E3A5F; font-size:13px; font-weight:700; text-decoration:none; }
</style>
<section class="hv-shell-container hv-announce" aria-label="Thông báo ưu đãi">
    <div class="hv-announce-box">
        <div>
            <h2>{{ $site['banner_title'] }}</h2>
            @if($site['banner_text'] !== '')<p>{{ $site['banner_text'] }}</p>@endif
        </div>
        <a href="{{ route('offers.index') }}">{{ $site['banner_button'] }}</a>
    </div>
</section>
@endif
