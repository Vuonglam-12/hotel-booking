{{-- Use the complete Angel artwork at its original 3:1 proportions. Pass ['brandLogoVariant' => 'white'] on dark backgrounds. --}}
<span class="hv-brand-logo" style="display: inline-flex; align-items: center; width: var(--brand-logo-width, 120px); max-width: 100%; aspect-ratio: 3 / 1; flex-shrink: 0; vertical-align: middle;">
    <img src="{{ asset(config(($brandLogoVariant ?? null) === 'white' ? 'brand.logo_white_url' : 'brand.logo_url')) }}" alt="{{ config('brand.name') }}" width="2172" height="724" decoding="async"
         style="display: block; width: 100%; max-width: 100%; height: auto;">
</span>
