<script>
(() => {
    const $ = id => document.getElementById(id);
    const dashboard = $('revenueDashboard');
    const accentColor = () => getComputedStyle(document.body).getPropertyValue('--admin-primary').trim() || '#2563EB';
    if (!dashboard) return;
    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
    const money = value => new Intl.NumberFormat('vi-VN', {maximumFractionDigits:2}).format(Number(value || 0)) + ' ₫';
    const integer = value => Number(value || 0).toLocaleString('vi-VN');
    const methods = {demo:'Chuyển khoản QR',cash:'Tiền mặt',card:'Thẻ',banking:'Chuyển khoản ngân hàng',bank_transfer:'Chuyển khoản ngân hàng',
        manual_banking:'Chuyển khoản ngân hàng',sepay:'Chuyển khoản SePay',vnpay:'VNPay',momo:'MoMo',zalopay:'ZaloPay',unknown:'Chưa rõ phương thức'};
    const methodName = value => methods[value] || 'Phương thức khác';
    const empty = message => '<div class="empty-state">' + escape(message) + '</div>';
    const params = new URLSearchParams(location.search);
    const allowedPeriods = ['today','7days','30days','month','year','custom'];
    let filters = {period:allowedPeriods.includes(params.get('period')) ? params.get('period') : 'today'};
    if (filters.period === 'custom') {
        filters.date_from = params.get('date_from') || '';filters.date_to = params.get('date_to') || '';
        $('reportDateFrom').value = filters.date_from;$('reportDateTo').value = filters.date_to;
        $('reportDateForm').hidden = false;$('reportCustomToggle').setAttribute('aria-expanded','true');
    }
    let serial = 0, controller, page = 1, lastPage = 1, busy = false, lineChart, donutChart, reportData = null;

    function renderReport() {
        const group = $('reportGroup').value, rows = reportData ? reportData.report[group] : [];
        $('reportGroupLabel').textContent = group === 'by_hotel' ? 'Khách sạn' : reportData?.group_by === 'month' ? 'Tháng' : 'Ngày';
        const line = row => '<tr><td>' + escape(row.label) + '</td><td>' + integer(row.count) + '</td><td>' + escape(money(row.gross))
            + '</td><td>' + escape(money(row.discount)) + '</td><td><strong>' + escape(money(row.total)) + '</strong></td></tr>';
        $('reportTbody').innerHTML = rows.length ? rows.map(line).join('') : '<tr><td colspan="5" class="empty-state">Chưa có doanh thu trong kỳ đã chọn.</td></tr>';
        $('reportTfoot').innerHTML = rows.length ? line(reportData.report.totals) : '';
        $('reportExport').disabled = !rows.length;
    }

    function exportReport() {
        if (!reportData) return;
        const group = $('reportGroup').value, rows = reportData.report[group];
        // Không để tên chứa tab/xuống dòng hoặc bị Excel hiểu thành công thức.
        const text = value => String(value).replace(/[\t\r\n]+/g,' ').replace(/^(?=[=+\-@])/,"'");
        // Ngày xuất dạng năm-tháng-ngày để Excel không đảo ngày với tháng.
        const label = row => group === 'by_hotel' ? text(row.label) : reportData.group_by === 'day' ? row.key : 'Tháng ' + row.label;
        const line = (row, name) => [name, row.count, Number(row.gross), Number(row.discount), Number(row.total)];
        const table = [['BÁO CÁO DOANH THU'], ['Kỳ báo cáo: ' + reportData.period.label], [],
            [$('reportGroupLabel').textContent, 'Số giao dịch', 'Tiền trước giảm (VND)', 'Giảm giá (VND)', 'Thực thu (VND)'],
            ...rows.map(row => line(row, label(row))), line(reportData.report.totals, 'Tổng cộng')];
        const content = '﻿' + table.map(row => row.join('\t')).join('\r\n');
        // UTF-16 + tab: Excel mở đúng tiếng Việt và đúng cột mà không cần chọn gì thêm.
        const units = Uint16Array.from({length:content.length},(_,index) => content.charCodeAt(index));
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([units],{type:'text/csv;charset=utf-16le'}));
        link.download = 'bao-cao-doanh-thu_' + reportData.period.date_from + '_' + reportData.period.date_to + '.csv';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href),1000);
    }

    function clearCharts() {
        for (const chart of [lineChart,donutChart]) {try {chart?.destroy();} catch {}}
        lineChart = null;donutChart = null;
        $('revenueLineChart').replaceChildren();$('paymentDonutChart').replaceChildren();
    }

    function message(text, error = false) {
        $('revenueStatus').textContent = text;$('revenueStatus').hidden = !text;$('revenueStatus').dataset.error = String(error);
    }

    function placeholders(text) {
        clearCharts();
        reportData = null;$('reportTbody').innerHTML = '<tr><td colspan="5" class="empty-state">' + escape(text) + '</td></tr>';
        $('reportTfoot').innerHTML = '';$('reportExport').disabled = true;
        for (const id of ['kpi-total','kpi-monthly','kpi-tx','kpi-hotels']) $(id).textContent = '—';
        for (const id of ['revenueLineChart','topHotelsList','roomTypeList','upsellList','paymentMethodsList','monthSummaryGrid']) $(id).innerHTML = empty(text);
        $('transactionsTbody').innerHTML = '<tr><td colspan="6" class="empty-state">' + escape(text) + '</td></tr>';
        $('transactionsCount').textContent = text;$('transactionsPage').textContent = '';
        $('transactionsPrev').disabled = true;$('transactionsNext').disabled = true;
    }

    function markPeriod() {
        dashboard.querySelectorAll('[data-period]').forEach(button => {
            const active = button.dataset.period === filters.period;
            button.classList.toggle('active',active);button.setAttribute('aria-pressed',String(active));
        });
        $('reportCustomToggle').classList.toggle('active',filters.period === 'custom');
    }

    function renderChart(rows, version) {
        const target = $('revenueLineChart');target.replaceChildren();
        if (!rows.some(row => Number(row.total) > 0)) {target.innerHTML = empty('Chưa có doanh thu trong kỳ đã chọn.');return;}
        const fallback = () => {
            target.innerHTML = '<div class="report-series-data"><p>Chi tiết doanh thu theo thời gian</p><table><tbody>'
                + rows.map(row => '<tr><td>' + escape(row.label) + '</td><td>' + escape(money(row.total)) + '</td></tr>').join('') + '</tbody></table></div>';
        };
        if (typeof ApexCharts === 'undefined') {fallback();return;}
        try {
            const chart = new ApexCharts(target,{
                series:[{name:'Doanh thu',data:rows.map(row => Number(row.total))}],
                chart:{type:'area',height:224,fontFamily:'Be Vietnam Pro, sans-serif',toolbar:{show:false},animations:{enabled:false}},
                stroke:{curve:'straight',width:2.5},fill:{type:'gradient',gradient:{opacityFrom:.25,opacityTo:.02}},
                dataLabels:{enabled:false},colors:[accentColor()],
                xaxis:{categories:rows.map(row => row.label),tickAmount:Math.min(rows.length,8),labels:{style:{fontSize:'11px'},hideOverlappingLabels:true}},
                yaxis:{min:0,labels:{formatter:value => new Intl.NumberFormat('vi-VN',{notation:'compact',maximumFractionDigits:1}).format(value)}},
                tooltip:{y:{formatter:value => money(value)}},grid:{borderColor:'#e2e8f0',strokeDashArray:4},
            });
            lineChart = chart;
            Promise.resolve(chart.render()).catch(() => {if(version === serial)fallback();});
        } catch {fallback();}
    }

    function renderHotels(rows) {
        const max = Math.max(0,...rows.map(row => Number(row.revenue)));
        $('topHotelsList').innerHTML = rows.length ? rows.map(row => '<div class="hotel-list-item"><div class="hotel-name">' + escape(row.name)
            + '</div><div class="bar-wrapper"><div class="bar-fill" style="width:' + (max ? Math.min(100,Number(row.revenue)/max*100) : 0)
            + '%"></div></div><div class="hotel-amount">' + escape(money(row.revenue)) + '</div></div>').join('') : empty('Chưa có khách sạn phát sinh doanh thu trong kỳ.');
    }

    function renderRoomTypes(rows) {
        $('roomTypeList').innerHTML = rows.length ? rows.map(row => '<div class="report-row"><span>' + escape(row.name)
            + '<small>' + escape(row.hotel_name) + ' · ' + integer(row.bookings) + ' đơn</small></span><strong>' + escape(money(row.total)) + '</strong></div>').join('')
            : empty('Chưa có tiền phòng từ các đơn đủ điều kiện trong kỳ.');
    }

    function renderServices(data) {
        if (!data.available) {$('upsellList').innerHTML = empty('Dự án hiện chưa có dữ liệu dịch vụ thêm.');return;}
        $('upsellList').innerHTML = data.items.length ? '<div class="report-row"><span>Tổng tiền dịch vụ trong đơn</span><strong>' + escape(money(data.total)) + '</strong></div>'
            + data.items.map(row => '<div class="report-row"><span>' + escape(row.name) + '</span><strong>' + escape(money(row.total)) + '</strong></div>').join('')
            + '<p class="report-note">Top 8 dịch vụ theo giá đã lưu, chưa phân bổ giảm giá và thuế. Phụ thu ngày/mùa đã tính trong tiền phòng.</p>'
            : empty('Chưa có dịch vụ thêm trong các đơn đủ điều kiện của kỳ này.');
    }

    function renderMethods(rows) {
        $('paymentMethodsList').innerHTML = rows.length ? rows.map(row => '<div class="report-row"><span>' + escape(methodName(row.method))
            + '<small>' + integer(row.count) + ' giao dịch</small></span><strong>' + escape(money(row.total)) + '</strong></div>').join('') : empty('Chưa có thanh toán đủ điều kiện trong kỳ.');
        if (!rows.length || typeof ApexCharts === 'undefined') return;
        try {
            const chart = new ApexCharts($('paymentDonutChart'),{chart:{type:'donut',height:190,animations:{enabled:false}},
                series:rows.map(row => Number(row.total)),labels:rows.map(row => methodName(row.method)),
                legend:{show:false},dataLabels:{enabled:false},colors:[accentColor(),'#0d9488','#f59e0b','#8b5cf6','#64748b'],
                tooltip:{y:{formatter:value => money(value)}},plotOptions:{pie:{donut:{size:'68%'}}}});
            donutChart = chart;Promise.resolve(chart.render()).catch(()=>{});
        } catch {}
    }

    function renderTransactions(data) {
        page = data.current_page;lastPage = data.last_page;
        $('transactionsTbody').innerHTML = data.data.length ? data.data.map(row => {
            const [date,time] = String(row.paid_at || '').split(' ');
            return '<tr><td><strong>#' + Number(row.booking_id) + '</strong><small>' + escape(row.hotel_name) + ' · Giao dịch #' + Number(row.id)
                + '</small></td><td>' + escape(row.customer_name || 'Khách hàng đã lưu') + '</td><td><strong>' + escape(money(row.amount))
                + '</strong></td><td>' + escape(methodName(row.payment_method)) + '</td><td><span class="badge badge-paid">Đã thanh toán</span><small>'
                + (row.booking_status === 'completed' ? 'Đơn đã hoàn thành' : 'Đơn đã xác nhận') + '</small></td><td>' + escape(date?.split('-').reverse().join('/') || '—')
                + '<small>' + escape(time || '') + '</small></td></tr>';
        }).join('') : '<tr><td colspan="6" class="empty-state">Chưa có giao dịch đủ điều kiện trong kỳ đã chọn.</td></tr>';
        $('transactionsCount').textContent = data.total ? 'Giao dịch ' + (data.from || 0) + '–' + (data.to || 0) + ' / ' + integer(data.total) : '0 giao dịch trong kỳ';
        $('transactionsPage').textContent = 'Trang ' + page + ' / ' + lastPage;
        $('transactionsPrev').disabled = page <= 1;$('transactionsNext').disabled = page >= lastPage;
    }

    async function load(next = filters, requestedPage = 1) {
        filters = {...next};markPeriod();controller?.abort();controller = new AbortController();
        const activeController = controller, version = ++serial;
        busy = true;dashboard.setAttribute('aria-busy','true');$('revenueReload').disabled = true;
        placeholders('Đang tải dữ liệu…');message('');$('revenueRange').textContent = 'Đang tải báo cáo theo bộ lọc đã chọn…';
        let timedOut = false;const timeout = setTimeout(()=>{timedOut = true;activeController.abort();},30000);
        try {
            const query = new URLSearchParams({...filters,page:requestedPage});
            const response = await adminApi('/revenue?' + query,{signal:activeController.signal,cache:'no-store'});
            const data = await response.json().catch(()=>null);
            if (version !== serial) return;
            if (!response.ok) {
                if(response.status === 422 && data?.errors) {
                    const text = Object.values(data.errors).flat().join(' ');$('reportDateError').textContent = text;$('reportDateError').hidden = false;
                    if(filters.period === 'custom'){$('reportDateForm').hidden = false;$('reportCustomToggle').setAttribute('aria-expanded','true');}
                    throw new Error(text);
                }
                throw new Error(response.status === 401 || response.status === 403 ? 'Phiên Admin không còn hợp lệ. Vui lòng đăng nhập lại.' : 'Chưa tải được báo cáo. Bấm Cập nhật báo cáo để thử lại.');
            }
            if (!data?.period || !Array.isArray(data.series) || !Array.isArray(data.top_hotels) || !Array.isArray(data.transactions?.data)
                || !Array.isArray(data.room_types) || !Array.isArray(data.payment_methods) || !Array.isArray(data.monthly_revenue) || !Array.isArray(data.services?.items)
                || !Array.isArray(data.report?.by_period) || !Array.isArray(data.report?.by_hotel)) throw new Error('Dữ liệu báo cáo chưa đầy đủ. Vui lòng tải lại.');
            reportData = data;renderReport();
            $('kpi-total').textContent = money(data.total_revenue);$('kpi-monthly').textContent = money(data.last_month_revenue);
            $('kpi-month-label').textContent = 'Doanh thu tháng ' + data.last_month_label;
            $('kpi-tx').textContent = integer(data.total_transactions);$('kpi-hotels').textContent = integer(data.hotel_count);
            $('revenueRange').textContent = 'Kỳ báo cáo: ' + data.period.label;
            $('topHotelsPeriod').textContent = 'Top 5 trong kỳ ' + data.period.label;
            $('revenueChartUnit').textContent = 'VND · Theo ' + (data.group_by === 'day' ? 'ngày' : 'tháng');
            renderChart(data.series,version);renderHotels(data.top_hotels);renderRoomTypes(data.room_types);
            renderServices(data.services);renderMethods(data.payment_methods);renderTransactions(data.transactions);
            $('monthSummaryGrid').innerHTML = data.monthly_revenue.map(row => '<div class="month-card"><div class="month-name">' + escape(row.label)
                + '</div><div class="month-revenue">' + escape(money(row.total)) + '</div><div class="report-note">' + integer(row.count) + ' giao dịch</div></div>').join('');
            if (!$('reportDateFrom').value) $('reportDateFrom').value = data.period.date_from;
            if (!$('reportDateTo').value) $('reportDateTo').value = data.period.date_to;
            if (!data.total_transactions) message('Chưa có doanh thu trong kỳ này. Hãy đổi khoảng ngày.');
            if (!data.total_transactions && filters.period !== 'year') {
                const button = document.createElement('button');
                button.type = 'button';button.className = 'report-button';button.id = 'revenueShowYear';
                button.style.marginLeft = '10px';button.textContent = 'Xem cả năm';
                button.addEventListener('click',() => {
                    $('reportDateForm').hidden = true;$('reportCustomToggle').setAttribute('aria-expanded','false');
                    load({period:'year'});
                });
                $('revenueStatus').append(button);
            }
            const url = new URL(location.href);for(const key of ['period','payment_scope','date_from','date_to','page'])url.searchParams.delete(key);
            for(const [key,value]of Object.entries({...filters,page:data.transactions.current_page}))url.searchParams.set(key,value);
            history.replaceState(null,'',url);
        } catch (error) {
            if (version !== serial) return;
            placeholders('Chưa tải được dữ liệu.');$('revenueRange').textContent = 'Chưa tải được kỳ báo cáo đã chọn.';
            message(timedOut ? 'Tải báo cáo mất quá lâu. Bấm Cập nhật báo cáo để thử lại.' : error instanceof TypeError ? 'Không kết nối được máy chủ. Kiểm tra mạng rồi bấm Cập nhật báo cáo.' : error.message,true);
        } finally {
            clearTimeout(timeout);
            if (version === serial) {busy = false;dashboard.setAttribute('aria-busy','false');$('revenueReload').disabled = false;}
        }
    }

    dashboard.querySelectorAll('[data-period]').forEach(button=>button.addEventListener('click',()=>{
        $('reportDateForm').hidden = true;$('reportCustomToggle').setAttribute('aria-expanded','false');$('reportDateError').hidden = true;
        load({period:button.dataset.period});
    }));
    $('reportCustomToggle').addEventListener('click',()=>{
        const open = $('reportDateForm').hidden;$('reportDateForm').hidden = !open;$('reportCustomToggle').setAttribute('aria-expanded',String(open));if(open)$('reportDateFrom').focus();
    });
    $('reportDateForm').addEventListener('submit',event=>{
        event.preventDefault();
        const from = $('reportDateFrom'), to = $('reportDateTo');let error = '';
        from.setAttribute('aria-invalid','false');to.setAttribute('aria-invalid','false');
        if (!from.value || !from.checkValidity()) {error = 'Bạn chưa chọn ngày bắt đầu hợp lệ.';from.setAttribute('aria-invalid','true');}
        if (!to.value || !to.checkValidity()) {error += (error ? ' ' : '') + 'Bạn chưa chọn ngày kết thúc hợp lệ.';to.setAttribute('aria-invalid','true');}
        if (!error && to.value < from.value) {error = 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.';to.setAttribute('aria-invalid','true');}
        if (!error && (Date.parse(to.value+'T00:00:00Z')-Date.parse(from.value+'T00:00:00Z'))/86400000 > 365) {error = 'Mỗi báo cáo tối đa 366 ngày.';to.setAttribute('aria-invalid','true');}
        $('reportDateError').textContent = error;$('reportDateError').hidden = !error;
        if(error){(from.getAttribute('aria-invalid') === 'true' ? from : to).focus();return;}
        load({period:'custom',date_from:from.value,date_to:to.value});
    });
    $('revenueReload').addEventListener('click',()=>load(filters,page));
    $('reportGroup').addEventListener('change',renderReport);
    $('reportExport').addEventListener('click',exportReport);
    $('transactionsPrev').addEventListener('click',()=>{if(!busy&&page>1)load(filters,page-1);});
    $('transactionsNext').addEventListener('click',()=>{if(!busy&&page<lastPage)load(filters,page+1);});
    const initialPage = Number(params.get('page'));
    load(filters,Number.isSafeInteger(initialPage)&&initialPage>0?initialPage:1);
})();
</script>
