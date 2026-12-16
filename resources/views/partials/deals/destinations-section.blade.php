<section>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="section-title">📍 Khám phá theo điểm đến</h2>
            <p class="section-sub">Chọn điểm đến yêu thích để xem khách sạn</p>
        </div>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        @foreach($destinations as $dest)
        <a href="{{ route('home') }}?city={{ urlencode($dest->name) }}" class="dest-card block">
            <img src="https://picsum.photos/seed/dest{{ $dest->id }}/300/200" alt="{{ $dest->name }}">
            <div class="dest-overlay"></div>
            <div class="dest-info">
                <p class="text-white text-sm font-bold">{{ $dest->name }}</p>
                <p class="text-white/70 text-xs">{{ $dest->hotels_count }} khách sạn</p>
            </div>
        </a>
        @endforeach
    </div>
</section>