{{-- Use the complete Angel artwork at its original 3:1 proportions.
     Default: navy logo on light backgrounds, white logo automatically when <html> has data-theme="dark" or class "dark".
     Pass ['brandLogoVariant' => 'white'] for backgrounds that are always dark (e.g. Admin login panel). --}}
@php($brandLogoAlwaysWhite = ($brandLogoVariant ?? null) === 'white')
@once
    @include('partials.brand-logo-theme-styles')
@endonce
<span class="hv-brand-logo" style="display: inline-flex; align-items: center; width: var(--brand-logo-width, 120px); max-width: 100%; aspect-ratio: 3 / 1; flex-shrink: 0; vertical-align: middle;">
    @if($brandLogoAlwaysWhite)
        <img src="{{ asset(config('brand.logo_white_web_url')) }}" alt="{{ config('brand.name') }}" width="640" height="213" decoding="async"
             style="display: block; width: 100%; max-width: 100%; height: auto;">
    @else
        <img class="brand-logo-on-light" src="{{ asset(config('brand.logo_web_url')) }}" alt="{{ config('brand.name') }}" width="640" height="213" decoding="async"
             style="display: block; width: 100%; max-width: 100%; height: auto;">
        <img class="brand-logo-on-dark" src="{{ asset(config('brand.logo_white_web_url')) }}" alt="{{ config('brand.name') }}" width="640" height="213" decoding="async" loading="lazy"
             style="width: 100%; max-width: 100%; height: auto;">
        <img class="brand-logo-mark" src="{{ asset(config('brand.mark_url')) }}" alt="" aria-hidden="true" width="512" height="512" decoding="async" loading="lazy">
    @endif
</span>
