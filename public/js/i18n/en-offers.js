/* English (US): mã giảm giá, trang Ưu đãi và trang deals. */
(() => {
    const money = value => `${value.replace(/\./g, ',')}₫`;

    (window.AngelEnUS = window.AngelEnUS || []).push({
        text: {
            // Banner trang chủ (chữ mặc định; chữ Admin tự sửa thì giữ nguyên)
            'Thông báo ưu đãi': 'Offer announcement',
            'Đặt phòng tiết kiệm hơn': 'Save more on your stay',
            'Nhập mã giảm giá khi đặt phòng để được trừ thẳng vào tổng tiền.': 'Enter a discount code when you book to take it straight off the total.',
            'Xem mã giảm giá': 'See discount codes',

            // Ô nhập mã khi đặt phòng
            'Mã giảm giá': 'Discount code',
            'Nhập mã giảm giá': 'Enter a discount code',
            'Xem các mã đang có': 'See available codes',
            'Giảm giá': 'Discount',
            'Chưa áp dụng giảm giá.': 'No discount applied.',
            'Đã áp dụng mã giảm giá.': 'Discount code applied.',
            'Yêu cầu thêm cần được khách sạn xác nhận.': 'Special requests must be confirmed by the hotel.',
            'Mã sẽ được kiểm tra khi bạn chọn xong ngày và loại phòng.': 'The code is checked once you choose dates and a room type.',
            'Đang kiểm tra mã giảm giá…': 'Checking your code…',
            'Bạn thử mã quá nhanh. Vui lòng chờ một lát rồi bấm Áp dụng lại.': 'Too many attempts. Wait a moment, then tap Apply again.',
            'Chưa kiểm tra được mã giảm giá. Vui lòng bấm Áp dụng lại.': "Couldn't check the code. Please tap Apply again.",
            'Không kết nối được để kiểm tra mã. Vui lòng bấm Áp dụng lại.': "Couldn't connect to check the code. Please tap Apply again.",
            'Mã giảm giá không còn áp dụng được.': 'This code no longer applies.',
            'Chức năng mã giảm giá chưa sẵn sàng.': 'Discount codes are not available yet.',
            'Mã giảm giá không tồn tại hoặc đã tạm dừng.': 'This code does not exist or is paused.',
            'Mã giảm giá đã hết hạn.': 'This code has expired.',
            'Mã giảm giá đã hết lượt sử dụng.': 'This code has been fully used.',
            'Bạn đã dùng mã này. Mỗi tài khoản dùng một lần.': "You've already used this code. One use per account.",
            'Mã này chỉ dành cho lần đặt phòng đầu tiên.': 'This code is only for your first booking.',
            'Mã này không áp dụng được cho giá trị đơn hiện tại.': "This code can't be applied to this order total.",
            'Mức giảm đã thay đổi. Vui lòng bấm Áp dụng lại mã giảm giá.': 'The discount has changed. Please apply the code again.',

            // Trang Ưu đãi
            'Mã giảm giá đang áp dụng': 'Active discount codes',
            'Mã giảm giá đặt phòng đang áp dụng trên Angel.': 'Booking discount codes currently available on Angel.',
            'Sao chép mã, chọn phòng rồi dán vào ô Mã giảm giá trước khi đặt.': 'Copy a code, choose a room, then paste it into the Discount code box before booking.',
            'Sao chép mã': 'Copy code',
            'Xem chi tiết': 'View details',
            'Điều kiện áp dụng': 'Terms and conditions',
            'Không yêu cầu đơn tối thiểu': 'No minimum spend',
            'Chỉ lần đặt phòng đầu tiên': 'First booking only',
            'Mỗi tài khoản dùng một lần': 'One use per account',
            'Chưa giới hạn thời gian': 'No expiry date',
            'Chào khách mới': 'New customer welcome',
            'Ưu đãi đón Tết 2027': 'Lunar New Year 2027',
            'Giảm thẳng cho đơn từ 1 triệu': 'Flat discount on orders over 1 million',

            // Trang Ưu đãi: banner, khách sạn giảm giá, voucher
            'Ưu đãi Angel': 'Angel deals',
            'Khách sạn chọn lọc đang giảm giá. Nhập thêm mã khi đặt phòng để tiết kiệm hơn.': 'Selected hotels are on sale. Add a code when you book to save even more.',
            'Mã giảm giá cho chuyến đi của bạn': 'Discount codes for your trip',
            'Xem khách sạn giảm giá': 'See hotel deals',
            'Lấy mã giảm giá': 'Get discount codes',
            'Khách sạn đang giảm giá': 'Hotels on sale',
            'Giá đã giảm cho các đêm nằm trong thời gian ưu đãi.': 'Reduced prices apply to nights within the offer dates.',
            'Giảm': 'Save',

            // Voucher riêng của khách sạn
            'Chọn hoặc nhập mã': 'Choose or enter a code',
            'Voucher dùng được ở khách sạn này': 'Vouchers for this hotel',
            'Riêng cho khách sạn này': 'Only for this hotel',
            'Dùng': 'Use',
            'Đang dùng': 'Applied',

            // Trang deals
            '⚡ Giá tốt hôm nay': "⚡ Today's best prices",
            'Những khách sạn có giá phòng thấp nhất hiện nay': 'Hotels with the lowest room rates right now',
            '☆ Được đánh giá cao': '☆ Highly rated',
            'Khách sạn có điểm đánh giá từ 4 trở lên': 'Hotels rated 4 and above',
            '🎟 Mã giảm giá đang áp dụng': '🎟 Active discount codes',
            'Hiện chưa có mã giảm giá nào. Bạn quay lại sau nhé.': 'No discount codes right now. Please check back later.',
            '📍 Khám phá theo điểm đến': '📍 Explore by destination',
            'Chọn điểm đến yêu thích để xem khách sạn': 'Pick a destination to see its hotels',
            '📦 Gợi ý kỳ nghỉ': '📦 Stay ideas',
            'Giá hiển thị là giá phòng; dịch vụ kèm theo cần hỏi khách sạn': 'Prices are for the room only; ask the hotel about extra services',
            'Xem khách sạn': 'View hotel',
            'ƯU ĐÃI ĐẶT PHÒNG': 'BOOKING DEALS',
            'CHO CHUYẾN ĐI CỦA BẠN': 'FOR YOUR NEXT TRIP',
            'Nhập mã khi đặt phòng để được trừ thẳng vào tổng tiền.': 'Enter a code when booking and it comes straight off your total.',
            'XEM MÃ GIẢM GIÁ': 'SEE DISCOUNT CODES'
        },
        patterns: [
            [/^Giảm ([\d.]+) ₫$/, m => `${money(m[1])} off`],
            [/^Chỉ dùng tại (.+)$/, 'Only at $1'],
            [/^Mã này chỉ dùng tại (.+)\.$/, 'This code only works at $1.'],
            [/^Thiếu ([\d.]+) ₫$/, m => `${money(m[1])} short`],
            [/^Giảm đến (\d+)% cho kỳ nghỉ của bạn$/, 'Up to $1% off your next stay'],
            [/^Đến hết (\d{2}\/\d{2}\/\d{4})$/, 'Until $1'],
            [/^Giảm (\d+)% cho các đêm từ (\S+) đến (\S+)\.$/, '$1% off nights from $2 to $3.'],
            [/^Giảm (\d+)% · giá gốc ([\d.]+) ₫$/, m => `${m[1]}% off · was ${money(m[2])}`],
            [/^Đã áp dụng mã (\S+): giảm ([\d.,]+) ₫\.$/, 'Code $1 applied: $2 ₫ off.'],
            [/^Mã giảm giá áp dụng từ ngày (.+)\.$/, 'This code starts on $1.'],
            [/^Đơn cần từ ([\d.]+)đ để dùng mã này\.$/, m => `Spend at least ${money(m[1])} to use this code.`],
            [/^Giảm ([\d,]+)%, tối đa ([\d.]+)đ$/, m => `${m[1]}% off, up to ${money(m[2])}`],
            [/^Giảm ([\d,]+)%$/, '$1% off'],
            [/^Giảm ([\d.]+)đ$/, m => `${money(m[1])} off`],
            [/^Đơn từ ([\d.]+)đ$/, m => `Orders from ${money(m[1])}`],
            [/^Hạn dùng: (.+)$/, 'Valid until $1'],
            [/^Đã giảm ([\d.,]+) VND bằng mã giảm giá\.$/, 'You saved $1 VND with a discount code.'],
            [/^(\S+) Gợi ý$/, '$1 Idea']
        ]
    });
})();
