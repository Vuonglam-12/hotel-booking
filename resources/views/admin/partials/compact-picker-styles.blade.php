@once
<style>
/* Ô nhập ngày/giờ. Độ ưu tiên để thấp cho từng trang tự chỉnh viền, cỡ chữ theo giao diện của nó. */
.acp-fields{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:8px;min-width:0;width:100%}
.acp-fields.acp-single{grid-template-columns:minmax(0,1fr)}
.acp-control{position:relative;min-width:0}
.acp-input{box-sizing:border-box;width:100%;min-width:0;min-height:40px;padding:8px 12px;border:1px solid #CBD5E1;border-radius:8px;background:#fff;color:#142B49;font-size:13px;font-variant-numeric:tabular-nums}
.acp-control .acp-input{padding-right:40px!important}
.acp-input::placeholder{color:#64748B;font-weight:400}
.acp-input[aria-invalid=true]{border-color:#DC2626}
.acp-input:disabled{background:#F1F5F9;cursor:not-allowed}
.acp-trigger{position:absolute;right:4px;top:50%;transform:translateY(-50%);width:30px;height:30px;padding:0;border:0;border-radius:6px;background:transparent;color:#475569;display:grid;place-items:center;cursor:pointer}
.acp-trigger:hover:not(:disabled){background:#EAF0F8;color:#142B49}
.acp-trigger:disabled{cursor:not-allowed;opacity:.5}
.acp-trigger svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.7}

/* Bảng lịch: giống lịch bên trang khách, 2 tháng khi đủ chỗ. */
.acp-panel{position:fixed;inset:auto;margin:0;box-sizing:border-box;width:308px;max-width:calc(100vw - 16px);padding:14px 16px 12px;border:1px solid #DCE4EE;border-radius:18px;background:#fff;color:#111827;box-shadow:0 16px 40px #142B4929;z-index:1000;overflow:auto;overscroll-behavior:contain;font-family:inherit;font-size:14px;font-weight:500;line-height:1.5;text-align:left}
.acp-panel[hidden]{display:none!important}
.acp-panel *{box-sizing:border-box}
.acp-panel button{font:inherit;margin:0;border:0;background:transparent;color:inherit;cursor:pointer}
.acp-panel button:focus-visible{outline:2px solid var(--admin-primary,#2563EB);outline-offset:-2px}
.acp-panel button:disabled{color:#C5C8CE;cursor:not-allowed}
.acp-months{display:grid;grid-template-columns:minmax(0,1fr);gap:32px;align-items:start}
.acp-panel--two .acp-months{grid-template-columns:repeat(2,minmax(0,1fr))}
.acp-heading{display:grid;grid-template-columns:32px minmax(0,1fr) 32px;align-items:center;margin-bottom:8px;text-align:center}
.acp-title{font-size:15px;font-weight:700;text-transform:capitalize}
.acp-panel .acp-nav{display:grid;place-items:center;width:32px;height:32px;padding:0 0 3px;border-radius:50%;font-size:24px;line-height:1}
.acp-panel .acp-nav:hover:not(:disabled){background:#F0F4F9}
.acp-week,.acp-days{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));justify-items:center;text-align:center}
.acp-week{margin-bottom:2px;color:#4B5563;font-size:12px;line-height:28px}
.acp-days{row-gap:2px}
.acp-panel .acp-day{width:34px;max-width:100%;height:34px;padding:0;border-radius:50%;font-variant-numeric:tabular-nums}
.acp-panel .acp-day:hover:not(:disabled){box-shadow:inset 0 0 0 1px #111827}
.acp-panel .acp-day[aria-current=date]{text-decoration:underline;text-underline-offset:4px;font-weight:700}
.acp-panel .acp-day[aria-pressed=true]{background:var(--admin-primary,#2563EB);color:#fff}
.acp-footer{display:flex;align-items:center;gap:8px;border-top:1px solid #E7EDF4;padding-top:10px;margin-top:10px}
.acp-panel .acp-footer button{padding:6px 12px;border-radius:8px;background:#F0F5FF;color:var(--admin-primary,#2563EB);font-size:12px;font-weight:600;white-space:nowrap}
.acp-panel:not(.acp-panel--two) .acp-footer small{display:none}
.acp-panel .acp-footer .acp-clear{background:transparent;color:#475569}
.acp-panel .acp-footer button:disabled{opacity:.45}
.acp-footer small{margin-left:auto;color:#64748B;font-size:11px}
.acp-panel[data-kind=time]{font-size:13px}
.acp-panel[data-kind=time] .acp-footer{justify-content:flex-end}
.acp-panel[data-kind=time] .acp-footer .acp-clear{margin-right:auto}
.acp-time-title{margin-bottom:10px;font-weight:700}
.acp-time-columns{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.acp-time-label{font-size:11px;color:#60738D;text-align:center;margin-bottom:5px}
.acp-time-list{height:152px;overflow:auto;overscroll-behavior:contain;scrollbar-width:thin;border:1px solid #E5EAF2;border-radius:8px;padding:4px;display:flex;flex-direction:column;gap:3px}
.acp-panel .acp-time-option{min-height:32px;flex-shrink:0;border-radius:6px;font-variant-numeric:tabular-nums}
.acp-panel .acp-time-option:hover{background:#F0F4F9}
.acp-panel .acp-time-option[aria-selected=true]{background:var(--admin-primary,#2563EB);color:#fff}
/* Bảng lịch nổi ở lớp trên cùng nên chế độ tối phải đảo màu riêng. */
html.admin-dark .acp-panel:popover-open{filter:invert(.92) hue-rotate(180deg) brightness(1.3)}
@media(prefers-reduced-motion:no-preference){.acp-panel:popover-open{animation:acp-enter .12s ease-out}@keyframes acp-enter{from{opacity:.3}to{opacity:1}}}

/* Bề rộng vừa phải khi ô ngày nằm trên thanh lọc. */
.admin-main .toolbar .acp-fields{flex:0 0 170px;width:170px}
@media(max-width:767px){.admin-main .toolbar .acp-fields{flex:1 1 150px;width:auto}}
.revenue-dashboard .report-dates .acp-fields{width:180px;max-width:100%}
.fa .fa-inline .acp-fields{width:170px}
</style>
@endonce
