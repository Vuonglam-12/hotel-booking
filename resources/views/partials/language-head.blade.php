{{-- Ngôn ngữ VIE / US cho giao diện khách. Nạp trong <head> để trang không nháy chữ khi chọn US. --}}
<link rel="stylesheet" href="{{ asset('css/language-switch.css') }}?v={{ filemtime(public_path('css/language-switch.css')) }}">
{{-- Từ điển phải đứng trước angel-i18n.js. --}}
@foreach (['en-amenities', 'en-shell', 'en-hotel', 'en-account', 'en-travel', 'en-offers', 'angel-i18n'] as $script)
    <script src="{{ asset("js/i18n/{$script}.js") }}?v={{ filemtime(public_path("js/i18n/{$script}.js")) }}"></script>
@endforeach
