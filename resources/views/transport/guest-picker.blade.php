<div class="transport-field transport-guest-field" data-flight-guest-field>
    <span class="transport-field-label" id="flight-guests-label">Số khách</span>
    <button type="button" class="transport-guest-toggle" id="flight-guests" aria-labelledby="flight-guests-label flight-guests-value" aria-expanded="false" aria-controls="flight-guests-panel" aria-haspopup="dialog" aria-describedby="flight-guests-breakdown flight-guests-error">
        <span id="flight-guests-value" data-flight-guest-total>1 khách</span>
        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><path d="m6 8 4 4 4-4" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
    <span class="transport-field-hint" id="flight-guests-breakdown" data-flight-guest-breakdown>1 người lớn</span>
    <span class="transport-field-error" id="flight-guests-error" hidden></span>
    <input id="flight-passengers" name="passengers" type="hidden" value="1">
    <input name="adults" type="hidden" value="1">
    <input name="children" type="hidden" value="0">
    <input name="infants" type="hidden" value="0">

    <section class="transport-guest-picker" id="flight-guests-panel" role="dialog" aria-labelledby="flight-guests-title" aria-describedby="flight-guests-note" hidden>
        <div class="hv-picker-heading">
            <h2 id="flight-guests-title">Số khách</h2>
            <button type="button" class="hv-picker-close" data-flight-guest-close aria-label="Đóng số khách">×</button>
        </div>
        @foreach(['adults' => ['Người lớn', 'Ít nhất 1 người lớn'], 'children' => ['Trẻ em', 'Đi cùng người lớn'], 'infants' => ['Em bé', 'Mỗi em bé đi cùng 1 người lớn']] as $kind => $labels)
            <div class="hv-guest-row">
                <div><h3>{{ $labels[0] }}</h3><p>{{ $labels[1] }}</p></div>
                <div class="hv-guest-counter" role="group" aria-label="Số {{ mb_strtolower($labels[0]) }}">
                    <button type="button" data-flight-guest-kind="{{ $kind }}" data-flight-guest-step="-1" aria-label="Giảm số {{ mb_strtolower($labels[0]) }}" disabled>−</button>
                    <output data-flight-guest-count="{{ $kind }}" aria-live="polite">{{ $kind === 'adults' ? 1 : 0 }}</output>
                    <button type="button" data-flight-guest-kind="{{ $kind }}" data-flight-guest-step="1" aria-label="Tăng số {{ mb_strtolower($labels[0]) }}">+</button>
                </div>
            </div>
        @endforeach
        <p class="hv-guest-note" id="flight-guests-note">Chọn tối đa 9 khách, gồm cả em bé. Cần ít nhất 1 người lớn và số em bé không vượt số người lớn. Độ tuổi và điều kiện vé tùy hãng hàng không.</p>
        <div class="hv-picker-actions"><button type="button" class="hv-button hv-button--primary" data-flight-guest-close>Xong</button></div>
    </section>
</div>
