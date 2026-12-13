<?php

return [
    'name' => 'Angel',
    // Logo "Gối đôi" chốt ngày 13/12/2026: icon cánh mềm/gối + chữ ANGEL, tỷ lệ 3:1.
    // File cũ "image/Logo thương hiệu.png" vẫn được giữ lại trong public/image.
    'logo' => 'image/brand/angel-logo.png',
    'logo_url' => 'image/brand/angel-logo.png',
    'logo_svg_url' => 'image/brand/angel-logo.svg',
    'logo_white_url' => 'image/brand/angel-logo-white.png',
    // Bản 640px (~20 KB) cho giao diện web; bản gốc 2172px vẫn dùng cho email, PDF và og:image.
    'logo_web_url' => 'image/brand/angel-logo-640.png',
    'logo_white_web_url' => 'image/brand/angel-logo-white-640.png',
    // Icon vuông (không chữ) cho chỗ nhỏ như sidebar thu gọn.
    // Bản *_white tự dùng khi <html> có data-theme="dark" hoặc class "dark" (xem partials/brand-logo-theme-styles).
    'mark_url' => 'image/brand/angel-mark.png',
    'mark_white_url' => 'image/brand/angel-mark-white.png',
];
