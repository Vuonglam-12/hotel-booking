<?php

return [
    // Thời gian giữ chỗ chờ chuyển khoản lấy từ trang Cài đặt Admin (dùng chung với đặt phòng).
    'max_guests' => 9,
    'quote_minutes' => 10,
    'demo_cabins' => ['Phổ thông'],
    // Provisional age grouping, evaluated on the outbound departure date, not airline fare policy.
    'passenger_age_min' => ['adults' => 12, 'children' => 2, 'infants' => 0],
    // Presentation metadata for verified catalog codes; unknown codes retain a neutral country label.
    'airport_countries' => [
        'VN' => ['name' => 'Việt Nam', 'airports' => ['HAN','SGN','DAD','CXR','PQC','HUI','HPH','VCA','DLI','UIH','BMV','PXU','VII','VDH','THD','VCL','VDO','DIN','VCS','VKG','CAH','TBB']],
        'JP' => ['name' => 'Nhật Bản', 'airports' => ['NRT','HND']],
        'KR' => ['name' => 'Hàn Quốc', 'airports' => ['ICN']],
        'CN' => ['name' => 'Trung Quốc', 'airports' => ['PVG']],
    ],
    'airline_logos' => [
        'VN' => [
            'name' => 'Vietnam Airlines',
            'path' => 'image/airlines/vietnam-airlines.svg',
            'variant' => 'on-dark',
            'source_url' => 'https://www.vietnamairlines.com/content/dam/vna/logos/vna-logo.svg',
            'source_page' => 'https://www.vietnamairlines.com/vn/vi/',
            'checked_on' => '2026-11-24',
        ],
        'VJ' => [
            'name' => 'Vietjet Air',
            'path' => 'image/airlines/vietjet-air.png',
            'variant' => 'on-light',
            'source_url' => 'https://upload.wikimedia.org/wikipedia/commons/8/8d/VietJet_Air_logo.png',
            'source_page' => 'https://commons.wikimedia.org/wiki/File:VietJet_Air_logo.png',
            'checked_on' => '2026-11-27',
        ],
        '9G' => [
            'name' => 'Sun PhuQuoc Airways',
            'path' => 'image/airlines/sun-phuquoc-airways.svg',
            'variant' => 'on-light',
            'source_url' => 'https://upload.wikimedia.org/wikipedia/commons/7/76/Sun_PhuQuoc_Airways_%28SPA%29_logo.svg',
            'source_page' => 'https://commons.wikimedia.org/wiki/File:Sun_PhuQuoc_Airways_(SPA)_logo.svg',
            'checked_on' => '2026-11-27',
        ],
        'VU' => [
            'name' => 'Vietravel Airlines',
            'path' => 'image/airlines/vietravel-airlines.png',
            'variant' => 'on-light',
            'source_url' => 'https://upload.wikimedia.org/wikipedia/commons/e/ee/Vietravel_Airlines_Logo.png',
            'source_page' => 'https://commons.wikimedia.org/wiki/File:Vietravel_Airlines_Logo.png',
            'checked_on' => '2026-11-27',
        ],
        'QH' => [
            'name' => 'Bamboo Airways',
            'path' => 'image/airlines/bamboo-airways.svg',
            'variant' => 'on-light',
            'source_url' => 'https://upload.wikimedia.org/wikipedia/commons/7/78/Bamboo_Airways_Logo.svg',
            'source_page' => 'https://commons.wikimedia.org/wiki/File:Bamboo_Airways_Logo.svg',
            'checked_on' => '2026-11-27',
        ],
        'BL' => [
            'name' => 'Pacific Airlines',
            'path' => 'image/airlines/pacific-airlines.svg',
            'variant' => 'on-light',
            'source_url' => 'https://upload.wikimedia.org/wikipedia/commons/f/f0/Pacific_Airlines_%28_BL_-_PIC_%29_Logo.svg',
            'source_page' => 'https://commons.wikimedia.org/wiki/File:Pacific_Airlines_(_BL_-_PIC_)_Logo.svg',
            'checked_on' => '2026-11-27',
        ],
    ],
    // No airline API has been provisioned. Only an installed, authenticated official adapter may sync.
    'official_adapter' => null,
];
