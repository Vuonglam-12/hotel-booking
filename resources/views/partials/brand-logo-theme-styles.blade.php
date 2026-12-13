{{-- Light/dark switching for the Angel logo. A theme feature only needs to set data-theme="dark" or class "dark" on <html>. --}}
<style>
    .brand-logo-on-dark { display: none !important; }
    :is(html[data-theme="dark"], html.dark) .brand-logo-on-light { display: none !important; }
    :is(html[data-theme="dark"], html.dark) .brand-logo-on-dark { display: block !important; }
</style>
