<section class="flight-popular" data-flight-popular aria-labelledby="flight-popular-title" hidden>
    <div class="flight-popular-heading"><div><span class="flight-popular-eyebrow">GỢI Ý CHO CHUYẾN ĐI TIẾP THEO</span><h2 id="flight-popular-title">Phổ biến tại Việt Nam</h2></div><span class="flight-popular-count" data-flight-popular-count></span></div>
    <p>Chọn một điểm đến hoặc hành trình để điền nhanh thông tin. Chọn ngày bay để tra lịch phù hợp.</p>
    <div class="flight-popular-tabs" role="tablist" aria-label="Gợi ý hành trình Việt Nam">
        @foreach(['destinations' => 'Các điểm đến', 'HAN' => 'Từ Hà Nội', 'SGN' => 'Từ TP.HCM'] as $tab => $label)
            <button type="button" id="flight-popular-tab-{{ $tab }}" role="tab" data-popular-tab="{{ $tab }}" aria-controls="flight-popular-panel" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}">{{ $label }}</button>
        @endforeach
    </div>
    <div id="flight-popular-panel" role="tabpanel" aria-labelledby="flight-popular-tab-destinations" tabindex="0"><div class="flight-popular-grid" data-popular-items></div></div>
    <p class="flight-popular-status sr-only" data-popular-status role="status" aria-live="polite"></p>
</section>
