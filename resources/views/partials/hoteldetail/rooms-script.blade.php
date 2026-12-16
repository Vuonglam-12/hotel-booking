<script>
(() => {
    const types = new Map(DETAIL_ROOM_TYPES.map(type => [Number(type.id), type]));
    const stock = { status: 'idle', counts: new Map() };
    const bedLabels = { Double: 'Giường đôi', King: 'Giường king', Twin: 'Giường twin' };
    let viewedType = null;
    let gallery;
    const money = value => new Intl.NumberFormat('vi-VN', {maximumFractionDigits:0}).format(Number(value)) + ' VND';

    // Chỉ hiện một giá mỗi đêm; tổng tiền theo số phòng/số đêm xem ở khung Chi tiết giá.
    function paintPrice(type, priceNode, modal = false) {
        const pricing = window.HolidayVietDetailPricing;
        const quote = pricing?.getQuote(type.id);
        const dated = pricing?.hasDates();
        const amount = quote ? money(quote.average_nightly_price) : dated ? 'Đang kiểm tra giá…' : type.price > 0 ? money(type.price) : 'Chưa có thông tin giá';
        const unit = quote || (!dated && type.price > 0) ? '/đêm' : '';
        if (modal) {
            priceNode.textContent = amount;
            document.getElementById('room-modal-price-label').textContent = unit;
        } else {
            const value = document.createElement('strong');
            const label = document.createElement('span');
            value.textContent = amount;
            label.textContent = unit;
            priceNode.replaceChildren(value, label);
        }
        const failure = pricing?.errors.get(type.id);
        if (dated && failure) priceNode.textContent = 'Chưa lấy được giá. Vui lòng thử lại.';
    }

    function availabilityLabel(id) {
        if (stock.status === 'loading') return 'Đang kiểm tra phòng trống…';
        if (stock.status === 'error') return 'Chưa xác định được phòng trống. Vui lòng thử lại.';
        if (stock.status !== 'ready') return 'Chọn ngày để kiểm tra phòng trống';
        const count = stock.counts.get(id);
        if (count === undefined) return 'Chọn loại phòng để kiểm tra phòng trống';
        return count > 0 ? 'Còn ' + count + ' phòng' : 'Hết phòng trong khoảng lưu trú này';
    }

    // Ô chọn phòng trong khung đặt phòng: bấm là xổ danh sách ngay tại chỗ, giá rẻ xếp trước.
    const pickerButton = document.getElementById('room-type-display');
    const pickerList = document.getElementById('room-picker-list');
    const options = [...types.values()].sort((a, b) => (a.price || Infinity) - (b.price || Infinity)).map(type => {
        const option = document.createElement('button');
        option.type = 'button';
        option.className = 'hv-room-option';
        option.dataset.pickRoom = type.id;
        option.innerHTML = '<strong></strong><span class="hv-room-option-line"><span data-option-price></span><span class="hv-room-option-stock"></span></span>';
        option.querySelector('strong').textContent = type.name;
        pickerList.append(option);
        return option;
    });
    if (types.size === 0) {
        pickerButton.disabled = true;
        document.getElementById('room-type-display-text').textContent = 'Chưa có loại phòng';
    }

    function paintNightly(node, type) {
        const pricing = window.HolidayVietDetailPricing;
        const quote = pricing?.getQuote(type.id);
        const dated = pricing?.hasDates();
        const amount = quote ? quote.average_nightly_price : !dated && type.price > 0 ? type.price : null;
        const value = document.createElement('b');
        const unit = document.createElement('span');
        value.textContent = amount !== null ? money(amount) : !dated ? 'Chưa có thông tin giá' : pricing.errors.has(type.id) ? 'Chưa lấy được giá' : 'Đang kiểm tra giá…';
        unit.textContent = amount !== null ? '/đêm' : '';
        node.replaceChildren(value, unit);
    }

    function paintPicker(selected) {
        options.forEach(option => {
            const id = Number(option.dataset.pickRoom), type = types.get(id);
            const count = stock.status === 'ready' ? stock.counts.get(id) : undefined;
            paintNightly(option.querySelector('[data-option-price]'), type);
            option.querySelector('.hv-room-option-stock').textContent = count === undefined ? '' : count > 0 ? 'Còn ' + count + ' phòng' : 'Hết phòng';
            option.setAttribute('aria-pressed', String(id === selected));
            option.disabled = count === 0 || !(type.price > 0 || window.HolidayVietDetailPricing?.getQuote(id));
        });
        const price = document.getElementById('room-type-display-price');
        price.hidden = !types.has(selected);
        if (types.has(selected)) paintNightly(price, types.get(selected));
    }

    function showPicker(open) {
        pickerList.hidden = !open;
        pickerButton.setAttribute('aria-expanded', String(open));
    }

    function openPicker() {
        showPicker(true);
        pickerButton.focus({preventScroll: true});
        pickerButton.scrollIntoView({block: 'center', behavior: 'smooth'});
    }

    pickerButton.addEventListener('click', () => showPicker(pickerList.hidden));
    pickerList.addEventListener('click', event => {
        const option = event.target.closest('[data-pick-room]');
        if (!option || option.disabled) return;
        showPicker(false);
        select(types.get(Number(option.dataset.pickRoom)));
        pickerButton.focus({preventScroll: true});
    });
    // Bấm ra ngoài hoặc Esc thì đóng. Nút đặt phòng được trừ ra vì chính nó mở danh sách khi chưa chọn phòng.
    document.addEventListener('click', event => {
        if (!pickerList.hidden && !event.target.closest('.hv-room-picker-field, #submit-booking-btn')) showPicker(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !pickerList.hidden) { showPicker(false); pickerButton.focus(); }
    });

    function sync() {
        const selected = Number(document.getElementById('room-select').value);
        paintPicker(selected);
        document.querySelectorAll('article[data-room-type-id]').forEach(card => {
            const id = Number(card.dataset.roomTypeId);
            card.dataset.roomSelected = String(id === selected);
            card.querySelector('[data-room-selection-label]').hidden = id !== selected;
            paintAvailability(card.querySelector('[data-room-availability]'),id);
            paintPrice(types.get(id), card.querySelector('[data-room-price]'));
            const button = card.querySelector('[data-select-room]');
            const soldOut = stock.status === 'ready' && stock.counts.get(id) === 0;
            button.disabled = soldOut || !(types.get(id).price > 0 || window.HolidayVietDetailPricing?.getQuote(id));
            button.textContent = soldOut ? 'Hết phòng' : 'Chọn phòng này';
        });
        if (viewedType) {
            paintAvailability(document.getElementById('room-modal-availability'),viewedType.id);
            paintPrice(viewedType, document.getElementById('room-modal-price'), true);
            document.getElementById('room-modal-select').disabled = !(viewedType.price > 0 || window.HolidayVietDetailPricing?.getQuote(viewedType.id))
                || (stock.status === 'ready' && stock.counts.has(viewedType.id) && stock.counts.get(viewedType.id) === 0);
        }
    }

    function paintAvailability(element,id) {
        element.textContent = availabilityLabel(id);
        const count=stock.counts.get(id);
        element.dataset.availability=stock.status==='error'?'danger':stock.status==='ready'&&count!==undefined?(count>0?'success':'danger'):stock.status==='loading'?'loading':'idle';
    }

    // Tiện nghi chia nhóm cho dễ đọc: [tên nhóm, từ khóa, nét vẽ biểu tượng].
    // Xét lần lượt từ trên xuống, nên "Tủ lạnh" vào Ăn uống trước khi chữ "tủ" đưa nó vào Trong phòng.
    const AMENITY_GROUPS = [
        ['Ban công & tầm nhìn', /ban công|sân hiên|hồ bơi|bể bơi|tầm nhìn|^hướng|view|vườn|ngoài trời/, '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m21 16-5-5-9 9"/>'],
        ['Phòng tắm', /tắm|vòi sen|sấy tóc|khăn(?! trải)|dép|vệ sinh|bồn|nước nóng|choàng|dầu gội|bàn chải|gương/, '<path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4zM6 12V6a2 2 0 0 1 4 0M7 19l-1 2M17 19l1 2"/>'],
        ['Ăn uống', /(^|\s)ấm(\s|$)|trà(?!ng)|cà phê|hoa quả|nước khoáng|bar|tủ lạnh|nước uống|đóng chai|nước suối|rượu|bếp|vi sóng|bàn ăn|đồ uống|trái cây/, '<path d="M5 8h11v5a5 5 0 0 1-5 5h-1a5 5 0 0 1-5-5zM16 9h2a2.5 2.5 0 0 1 0 5h-2M8 3v2M12 3v2M4 21h14"/>'],
        ['Giải trí & Internet', /(^|\s)tv(\s|$)|truyền hình|ti ?vi|wi-?fi|internet|điện thoại|loa |dvd|netflix|cáp|ipod|radio/, '<rect x="3" y="7" width="18" height="12" rx="2"/><path d="m8 3 4 4 4-4M8 22h8"/>'],
        ['Trong phòng', /điều hòa|giường|tủ|bàn|két|ổ cắm|rèm|ủi|đèn|quạt|sofa|tiếp khách|báo thức|móc|cách âm|gối|nệm|chăn|cửa sổ|làm việc|máy lạnh|treo|sưởi|phòng khách|nhiệt độ|thoáng/, '<path d="M3 18V6M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="1.8"/>'],
        ['Khác', /./, '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>'],
    ];

    function amenityList(items) {
        const list = document.createElement('ul');
        for (const text of items) {
            const item = document.createElement('li');
            item.textContent = text;
            list.append(item);
        }
        return list;
    }

    function renderAmenities(amenities) {
        const box = document.getElementById('room-modal-amenities');
        const seen = new Set(), grouped = new Map(), sentences = [];
        for (const raw of amenities || []) {
            const text = String(raw).normalize('NFC').trim(), key = text.toLowerCase();
            // Dữ liệu nguồn có lẫn chữ thừa ("tooltip") và dòng tiêu đề ("Tiện nghi phòng"): không hiện.
            if (!text || seen.has(key) || key === 'tooltip' || /^(tiện nghi( trong)?( phòng( tắm)?)?|tiện nghi cơ bản|về phòng này|các tính năng phòng bạn có thể thích)$/.test(key)) continue;
            seen.add(key);
            if (text.length > 45) { sentences.push(text); continue; }
            const group = AMENITY_GROUPS.find(([, pattern]) => pattern.test(key));
            grouped.set(group, [...(grouped.get(group) || []), text.charAt(0).toUpperCase() + text.slice(1)]);
        }
        box.replaceChildren();
        if (!seen.size) { box.textContent = 'Chưa có thông tin tiện nghi riêng theo loại phòng.'; return; }
        for (const group of AMENITY_GROUPS.filter(item => grouped.has(item))) {
            const section = document.createElement('div');
            section.className = 'hv-amenity-group';
            const heading = document.createElement('h4');
            heading.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + group[2] + '</svg>';
            const title = document.createElement('span');
            title.textContent = group[0];
            heading.append(title);
            section.append(heading, amenityList(grouped.get(group)));
            box.append(section);
        }
        // Câu mô tả dài gập lại để không lấn át danh sách.
        if (sentences.length) {
            const more = document.createElement('details');
            more.className = 'hv-amenity-more';
            const summary = document.createElement('summary');
            summary.textContent = 'Xem mô tả chi tiết';
            more.append(summary, amenityList(sentences));
            box.append(more);
        }
    }

    function open(id, opener = document.activeElement) {
        viewedType = types.get(Number(id));
        if (!viewedType) return;
        document.getElementById('room-modal-title').textContent = viewedType.name;
        document.getElementById('room-modal-description').textContent = viewedType.description || 'Chưa có mô tả cho loại phòng này.';
        renderAmenities(viewedType.amenities);
        const facts = document.getElementById('room-modal-facts');
        facts.replaceChildren();
        [['Sức chứa', viewedType.capacity ? 'Tối đa ' + viewedType.capacity + ' khách/phòng' : null],
            ['Loại giường', bedLabels[viewedType.bed_type] || viewedType.bed_type],
            ['Diện tích', viewedType.area ? viewedType.area + ' m²' : null]].forEach(([label, value]) => {
            if (!value) return;
            const row = document.createElement('div');
            const term = document.createElement('dt');
            const description = document.createElement('dd');
            term.textContent = label;
            description.textContent = value;
            row.append(term, description);
            facts.append(row);
        });
        document.getElementById('room-modal-price').textContent = viewedType.price > 0 ? money(viewedType.price) : 'Chưa có thông tin giá';
        gallery = HolidayVietDetailDialogs.photos('room', viewedType.images, viewedType.name);
        gallery.show(0);
        sync();
        HolidayVietDetailDialogs.open('room-detail-modal', opener);
    }

    document.querySelector('.hv-room-list').addEventListener('click', event => {
        const card = event.target.closest('article[data-room-type-id]');
        if (!card) return;
        // Nút trên thẻ chọn phòng luôn; bấm ảnh, tên hay chỗ khác trên thẻ thì xem chi tiết.
        if (event.target.closest('[data-select-room]')) { choose(types.get(Number(card.dataset.roomTypeId))); return; }
        open(card.dataset.roomTypeId, event.target.closest('[data-open-room]') || card.querySelector('[data-open-room]'));
    });
    function choose(type) {
        select(type);
        // Màn hình hẹp: khung đặt phòng nằm bên dưới nên cuộn tới đó để khách thấy đã chọn.
        if (window.matchMedia('(max-width: 1023px)').matches) {
            document.getElementById('hotel-booking-panel').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
    function select(type) {
        if (!type || !types.has(Number(type.id))) return;
        const quantity = Number(document.getElementById('room-quantity').value);
        // Exactly one type is selected. Quantity only changes through the customer's input.
        selectedRoomTypes = { [type.id]: { ...type, quantity } };
        document.getElementById('room-select').value = type.id;
        document.getElementById('room-select-price').value = type.price;
        document.getElementById('room-select-name').value = type.name;
        document.getElementById('room-type-display-text').textContent = type.name;
        document.getElementById('selected-room-id').value = '';
        sync();
        window.calcPrice?.();
        window.refreshHotelAvailability?.();
    }
    document.getElementById('room-modal-select').addEventListener('click', () => {
        if (!viewedType || document.getElementById('room-modal-select').disabled) return;
        const type = viewedType;
        HolidayVietDetailDialogs.close('room-detail-modal');
        choose(type);
    });
    window.HolidayVietDetailRooms = { types, stock, sync, availabilityLabel, paintAvailability, open, select, openPicker };
    sync();
})();
</script>
