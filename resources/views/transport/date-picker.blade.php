@php
    $datePrefix = $isFlight ? 'flight' : 'car';
    $dateFields = $isFlight
        ? ['start' => ['id' => 'flight-departure', 'name' => 'departure', 'label' => 'Ngày đi', 'required' => 'Chọn ngày khởi hành.'],
           'end' => ['id' => 'flight-return', 'name' => 'return_date', 'label' => 'Ngày về', 'required' => 'Chọn ngày về cho chuyến khứ hồi.']]
        : ['start' => ['id' => 'car-pickup-date', 'name' => 'pickup_date', 'label' => 'Ngày nhận xe', 'required' => 'Chọn ngày nhận xe.'],
           'end' => ['id' => 'car-return-date', 'name' => 'return_date', 'label' => 'Ngày trả xe', 'required' => 'Chọn ngày trả xe.']];
@endphp
<div class="transport-date-range" data-transport-date-range>
    <div class="transport-field-grid">
        @foreach($dateFields as $boundary => $dateField)
            <div class="transport-field" @if($isFlight && $boundary === 'end') data-return-field @endif>
                <span class="transport-field-label" id="{{ $dateField['id'] }}-label">{{ $dateField['label'] }}</span>
                <button type="button" class="transport-date-toggle" id="{{ $dateField['id'] }}-toggle" data-transport-date-for="{{ $dateField['id'] }}" data-transport-date-boundary="{{ $boundary }}" aria-labelledby="{{ $dateField['id'] }}-label {{ $dateField['id'] }}-value" aria-expanded="false" aria-controls="{{ $datePrefix }}-dates-panel" aria-haspopup="dialog" aria-describedby="{{ $dateField['id'] }}-error">
                    <span id="{{ $dateField['id'] }}-value" data-transport-date-label="{{ $boundary }}">Chọn ngày</span>
                    @include('partials.layout.service-icon', ['serviceIcon' => 'calendar'])
                </button>
                <input class="transport-native-date" id="{{ $dateField['id'] }}" name="{{ $dateField['name'] }}" type="date" min="{{ \Carbon\CarbonImmutable::today('Asia/Ho_Chi_Minh')->toDateString() }}" required data-required="{{ $dateField['required'] }}" tabindex="-1" aria-hidden="true" aria-describedby="{{ $dateField['id'] }}-error">
                <span class="transport-field-error" id="{{ $dateField['id'] }}-error" hidden></span>
            </div>
            @unless($isFlight)
                @php($timeId = $boundary === 'start' ? 'car-pickup-time' : 'car-return-time')
                <div class="transport-field">
                    <label for="{{ $timeId }}">{{ $boundary === 'start' ? 'Giờ nhận xe' : 'Giờ trả xe' }}</label>
                    <input id="{{ $timeId }}" name="{{ $boundary === 'start' ? 'pickup_time' : 'return_time' }}" type="time" value="09:00" required data-required="{{ $boundary === 'start' ? 'Chọn giờ nhận xe.' : 'Chọn giờ trả xe.' }}" aria-describedby="{{ $timeId }}-error">
                    <span class="transport-field-error" id="{{ $timeId }}-error" hidden></span>
                </div>
            @endunless
        @endforeach
    </div>
    <section class="transport-date-picker" id="{{ $datePrefix }}-dates-panel" role="dialog" aria-labelledby="{{ $datePrefix }}-calendar-title" aria-describedby="{{ $datePrefix }}-calendar-hint" hidden>
        <div class="hv-picker-heading">
            <h2 id="{{ $datePrefix }}-calendar-title" data-transport-calendar-title>{{ $isFlight ? 'Chọn ngày đi và về' : 'Chọn ngày nhận và trả xe' }}</h2>
            <button type="button" class="hv-picker-close" data-transport-calendar-close aria-label="Đóng lịch">×</button>
        </div>
        <p class="hv-calendar-hint" id="{{ $datePrefix }}-calendar-hint" data-transport-calendar-hint aria-live="polite">{{ $isFlight ? 'Chọn ngày đi, sau đó chọn ngày về.' : 'Chọn ngày nhận xe, sau đó chọn ngày trả xe.' }}</p>
        <div class="hv-calendar-navigation">
            <button type="button" class="hv-calendar-arrow" data-transport-calendar-prev aria-label="Tháng trước">‹</button>
            <button type="button" class="hv-calendar-arrow" data-transport-calendar-next aria-label="Tháng sau">›</button>
        </div>
        <div class="hv-calendar-months" data-transport-calendar-months></div>
        <div class="hv-calendar-selection">
            @foreach($dateFields as $boundary => $dateField)
                <button type="button" data-transport-calendar-boundary="{{ $boundary }}"><span>{{ $dateField['label'] }}</span><strong data-transport-calendar-value="{{ $boundary }}">Chọn ngày</strong></button>
            @endforeach
        </div>
        <p class="transport-calendar-error" data-transport-calendar-error role="alert" hidden></p>
        <div class="hv-picker-actions">
            <button type="button" class="hv-picker-clear" data-transport-calendar-clear>Xóa ngày</button>
            <button type="button" class="hv-button hv-button--primary" data-transport-calendar-done>Xong</button>
        </div>
    </section>
</div>
