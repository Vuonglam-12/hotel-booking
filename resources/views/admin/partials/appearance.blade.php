{{-- Sáng/tối và màu chủ đạo của Admin, chỉnh ở trang Cài đặt, lưu trên từng trình duyệt. --}}
<style>
    html.admin-accent, html.admin-accent .admin-ui {
        --blue: var(--admin-accent); --sky: var(--admin-accent);
        --blue-dark: color-mix(in srgb, var(--admin-accent) 82%, black); --sky-dark: color-mix(in srgb, var(--admin-accent) 82%, black);
        --blue-soft: color-mix(in srgb, var(--admin-accent) 9%, white); --sb-active: color-mix(in srgb, var(--admin-accent) 9%, white);
        --admin-primary: var(--admin-accent); --admin-primary-text: color-mix(in srgb, var(--admin-accent) 82%, black);
        --admin-primary-soft: color-mix(in srgb, var(--admin-accent) 9%, white); --admin-primary-border: color-mix(in srgb, var(--admin-accent) 32%, white);
    }
    /* Chế độ tối: đảo sáng–tối cả trang rồi đảo lại ảnh để ảnh giữ đúng màu.
       brightness giúp chữ xám (nhãn, ghi chú, menu) đủ sáng để đọc trên nền tối. */
    html.admin-dark { filter: invert(.92) hue-rotate(180deg) brightness(1.3); background: #FFF; }
    /* Hộp thoại nằm ở lớp trên cùng, bộ lọc của trang không chạm tới nên phải đảo riêng. */
    html.admin-dark dialog:modal { filter: invert(.92) hue-rotate(180deg) brightness(1.3); }
    /* brightness(.82) bù lại phần làm sáng ở trên để ảnh không bị cháy. */
    html.admin-dark :is(img, video, iframe, [data-keep-color]) { filter: brightness(.82) invert(1) hue-rotate(180deg); }
</style>
<script>
(() => {
    const root = document.documentElement;
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const read = () => {
        let theme = 'light', accent = '';
        try {
            theme = localStorage.getItem('angel_admin_theme') || 'light';
            accent = localStorage.getItem('angel_admin_accent') || '';
        } catch (_) {}
        return {theme, accent: /^#[0-9a-f]{6}$/i.test(accent) ? accent : ''};
    };
    // Màu quá nhạt thì chữ trắng trên nút không đọc được: làm đậm dần cho đủ tương phản.
    const readable = hex => {
        let rgb = [1, 3, 5].map(start => parseInt(hex.slice(start, start + 2), 16));
        const luminance = () => rgb.reduce((sum, value, index) => {
            const channel = value / 255;
            return sum + [.2126, .7152, .0722][index] * (channel <= .03928 ? channel / 12.92 : ((channel + .055) / 1.055) ** 2.4);
        }, 0);
        while (1.05 / (luminance() + .05) < 4.5) rgb = rgb.map(value => Math.floor(value * .92));
        return '#' + rgb.map(value => value.toString(16).padStart(2, '0')).join('');
    };
    const apply = () => {
        const {theme, accent} = read();
        root.classList.toggle('admin-dark', theme === 'dark' || (theme === 'system' && media.matches));
        root.classList.toggle('admin-accent', accent !== '');
        if (accent) root.style.setProperty('--admin-accent', readable(accent));
        else root.style.removeProperty('--admin-accent');
    };
    window.AngelAppearance = {
        read,
        save(key, value) {
            try {
                if (value) localStorage.setItem('angel_admin_' + key, value);
                else localStorage.removeItem('angel_admin_' + key);
            } catch (_) {}
            apply();
        },
    };
    media.addEventListener('change', apply);
    window.addEventListener('storage', apply);
    apply();
})();
</script>
