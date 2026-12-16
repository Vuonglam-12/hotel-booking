<section>
    <div class="mb-6">
        <h2 class="section-title">📦 Gợi ý kỳ nghỉ</h2>
        <p class="section-sub">Giá hiển thị là giá phòng; dịch vụ kèm theo cần hỏi khách sạn</p>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @php
            $comboLabels = [
                ['icon'=>'🌅', 'tag'=>'Gợi ý', 'title'=>'Nghỉ dưỡng + Ăn sáng', 'desc'=>'Bữa sáng hàng ngày cho 2 người'],
                ['icon'=>'🗺️', 'tag'=>'Gợi ý', 'title'=>'Khám phá điểm đến', 'desc'=>'Bao gồm vé tham quan nổi tiếng'],
                ['icon'=>'🚗', 'tag'=>'Gợi ý', 'title'=>'Thoải mái di chuyển', 'desc'=>'Đón sân bay 2 chiều'],
            ];
        @endphp
        @foreach($combos as $i => $hotel)
        @php $label = $comboLabels[$i] ?? $comboLabels[0]; @endphp
        <div class="combo-card" onclick="window.location.href='/hotels/{{ $hotel->id }}'">
            <div class="relative h-48 overflow-hidden">
                <img src="{{ $hotel->cover_image_url }}" alt="{{ $hotel->name }}"
                    class="w-full h-full object-cover transition duration-500 hover:scale-105">
                <div style="position:absolute;top:12px;left:12px;background:linear-gradient(135deg,#1E3A5F,#0F3460);color:#FCD34D;font-size:11px;font-weight:700;padding:4px 10px;border-radius:12px;">
                    {{ $label['icon'] }} {{ $label['tag'] }}
                </div>
            </div>
            <div class="p-5">
                <h3 class="font-bold text-[#1E3A5F] text-base mb-1">{{ $label['title'] }}</h3>
                <p class="text-[#C9D3DD] text-xs mb-1">{{ $label['desc'] }}</p>
                <p class="text-[#87CEFA] text-xs font-semibold mb-3">🏨 {{ $hotel->name }} — {{ $hotel->location->name }}</p>
                <div class="flex items-center justify-between border-t border-[#EAF3FF] pt-3">
                    <div>
                        <p class="text-[#C9D3DD] text-xs">Từ</p>
                        <p class="text-[#1E3A5F] text-lg font-black">{{ number_format($hotel->rooms_min_price ?? 0) }}<span class="text-xs font-normal text-[#C9D3DD]">đ/đêm</span></p>
                    </div>
                    <button class="bg-[#87CEFA] text-[#1E3A5F] text-xs font-bold px-4 py-2 rounded-xl hover:bg-[#7BC4F5] transition">
                        Xem khách sạn
                    </button>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</section>