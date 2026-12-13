{{-- Light/dark switching for the Angel logo. Dark is any of: html[data-theme="dark"], html.dark, or html.admin-dark (Admin → Cài đặt → Giao diện: Tối). --}}
<style>
    .brand-logo-on-dark { display: none !important; }
    :is(html[data-theme="dark"], html.dark, html.admin-dark) .brand-logo-on-light { display: none !important; }
    :is(html[data-theme="dark"], html.dark, html.admin-dark) .brand-logo-on-dark { display: block !important; }
    /* Icon-only mark: used where the full logo would be unreadable (customer header collapsed on phones). */
    .hv-brand-logo .brand-logo-mark { display: none; }
    @media (max-width: 639px) {
        .hv-header--explore.is-compact .hv-brand .hv-brand-logo { width: 34px !important; aspect-ratio: 1 / 1 !important; }
        .hv-header--explore.is-compact .hv-brand .hv-brand-logo > img:not(.brand-logo-mark) { display: none !important; }
        .hv-header--explore.is-compact .hv-brand .hv-brand-logo > .brand-logo-mark { display: block; width: 100%; height: auto; }
    }
</style>
