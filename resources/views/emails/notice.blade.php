<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: 'Nunito Sans', Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
    .container { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
    .header { background: #1E3A5F; padding: 24px; text-align: center; }
    .body { padding: 28px 32px; color: #374151; font-size: 14px; line-height: 1.7; }
    .body h2 { color: #1E3A5F; font-size: 19px; margin: 0 0 10px; }
    .item { background: #EFF6FF; border-left: 4px solid #87CEFA; border-radius: 8px; padding: 12px 14px; margin: 10px 0; }
    .item b { color: #1E3A5F; display: block; }
    .cta { display: inline-block; margin-top: 16px; padding: 11px 22px; background: #2563EB; color: #fff !important; text-decoration: none; border-radius: 9px; font-weight: bold; }
    .footer { background: #f8fafc; padding: 16px 24px; text-align: center; font-size: 12px; color: #9ca3af; line-height: 1.6; }
    .footer a { color: #2563EB; }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <img src="{{ isset($message) ? $message->embed(public_path(config('brand.logo_white_url'))) : asset(config('brand.logo_white_url')) }}" alt="Angel" width="120" style="display:block;margin:0 auto;height:auto">
    </div>
    <div class="body">
      <h2>{{ $heading }}</h2>
      @foreach($paragraphs as $paragraph)<p>{{ $paragraph }}</p>@endforeach
      @foreach($items as $item)<div class="item"><b>{{ $item['title'] }}</b>{{ $item['detail'] }}</div>@endforeach
      @if($ctaLabel && $ctaUrl)<a class="cta" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>@endif
    </div>
    <div class="footer">
      Bạn nhận thư này vì đã bật
      {{ ['trip_reminders' => 'nhắc lịch trình và chuyến đi', 'offers' => 'ưu đãi và mã giảm giá', 'product_news' => 'tin tính năng mới'][$kind] ?? 'thông báo' }} trong Cài đặt tài khoản.<br>
      <a href="{{ url('/settings') }}">Thay đổi hoặc tắt trong Cài đặt</a> · Angel
    </div>
  </div>
</body>
</html>
