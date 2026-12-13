<div class="transport-route-fields flight-airport-route" data-airport-route>
    @foreach(['origin' => 'Sân bay đi', 'destination' => 'Sân bay đến'] as $side => $label)
        <div class="transport-field flight-airport-field">
            <span class="transport-field-label" id="flight-{{ $side }}-label">{{ $label }}</span>
            <button type="button" class="flight-airport-toggle" data-airport-for="flight-{{ $side }}" data-airport-side="{{ $side }}" aria-labelledby="flight-{{ $side }}-label flight-{{ $side }}-city flight-{{ $side }}-caption" aria-describedby="flight-{{ $side }}-error" aria-haspopup="dialog" aria-expanded="false" aria-controls="flight-airport-panel" disabled>
                <span class="flight-airport-toggle-icon">@include('partials.layout.service-icon', ['serviceIcon' => 'plane'])</span>
                <span class="flight-airport-selection"><strong id="flight-{{ $side }}-city">{{ $side === 'origin' ? 'Bạn bay từ đâu?' : 'Bạn muốn đến đâu?' }}</strong><span id="flight-{{ $side }}-caption">Thành phố hoặc sân bay</span></span>
                <span class="flight-airport-selected-code" data-airport-code="{{ $side }}" hidden></span>
            </button>
            <select id="flight-{{ $side }}" name="{{ $side }}" required data-required="{{ $side === 'origin' ? 'Chọn sân bay khởi hành.' : 'Chọn sân bay đến.' }}" tabindex="-1" aria-hidden="true" aria-describedby="flight-{{ $side }}-error" hidden><option value="">Chọn sân bay</option></select>
            <span class="transport-field-error" id="flight-{{ $side }}-error" hidden></span>
        </div>
        @if($side === 'origin')
            <button type="button" class="transport-swap" data-swap-route aria-label="Đổi sân bay đi và sân bay đến">@include('partials.layout.service-icon', ['serviceIcon' => 'swap'])</button>
        @endif
    @endforeach
    <section class="flight-airport-panel" id="flight-airport-panel" data-airport-panel role="dialog" aria-labelledby="flight-airport-panel-title" hidden>
        <div class="flight-airport-panel-heading"><h3 id="flight-airport-panel-title">Chọn sân bay</h3><button type="button" class="hv-picker-close" data-airport-close aria-label="Đóng chọn sân bay">×</button></div>
        <div class="flight-airport-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg>
            <input id="flight-airport-query" type="search" role="combobox" aria-label="Tìm thành phố, tên sân bay hoặc mã IATA" aria-autocomplete="list" aria-expanded="false" aria-controls="flight-airport-options" autocomplete="off" spellcheck="false" placeholder="Thành phố, sân bay hoặc mã IATA">
        </div>
        <div class="flight-airport-list" id="flight-airport-options" role="listbox" aria-label="Sân bay phù hợp"></div>
        <p class="flight-airport-empty" data-airport-empty hidden>Không tìm thấy sân bay. Thử tên thành phố hoặc mã như DAD, SGN.</p>
        <div class="flight-airport-panel-footer"><button type="button" data-airport-clear>Xóa lựa chọn</button><button type="button" data-airport-clear-history hidden>Xóa các lựa chọn gần đây</button><span data-airport-count role="status" aria-live="polite"></span></div>
    </section>
</div>
