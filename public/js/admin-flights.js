(() => {
    'use strict';
    const root=document.getElementById('flight-admin'); if(!root) return;
    const $=selector=>document.querySelector(selector);
    const escape=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
    const airlineBrand=airline=>window.AngelFlightAirline?.html(airline)||escape(airline?.name||airline?.code||'Hãng bay');
    const money=value=>new Intl.NumberFormat('vi-VN').format(value)+' ₫';
    const day=value=>String(value).slice(0,10).split('-').reverse().join('/');
    const clock=value=>value.slice(11,16)+' '+value.slice(8,10)+'/'+value.slice(5,7);
    const localInput=date=>new Date(date.getTime()-date.getTimezoneOffset()*60000).toISOString().slice(0,16);
    const nextDay=value=>new Date(Date.parse(value.slice(0,16)+':00Z')+86400000).toISOString().slice(0,16);
    const statuses={held:['Chờ xác nhận','badge-pending'],confirmed:['Đã thanh toán','badge-confirmed'],cancelled:['Đã hủy','badge-cancelled'],expired:['Hết hạn','badge-expired']};
    const badge=status=>{const [label,style]=statuses[status]||[status,'badge-expired'];return `<span class="badge ${style}">${escape(label)}</span>`;};
    const emptyRow=(columns,title,text)=>`<tr><td colspan="${columns}" class="fa-empty"><strong>${title}</strong>${text}</td></tr>`;
    let data=null,bookings=[],currentPage=1,bookingPage=1,bookingStatus='',working=false,loadSerial=0,bookingSerial=0,tabChosen=false;

    async function request(path,options={}) {
        const response=await adminApi('/flights'+path,options); const body=await response.json().catch(()=>({}));
        if(!response.ok) { const error=new Error(Object.values(body.errors||{}).flat()[0]||body.message||'Chưa xử lý được dữ liệu chuyến bay.'); error.fields=body.errors||{}; throw error; }
        return body;
    }
    const say=message=>{$('#fa-state').textContent=message;};
    const toast=(message,tone)=>window.adminToast?.(message,6000,tone);

    function clearErrors(form) { form.querySelectorAll('[aria-invalid]').forEach(input=>input.removeAttribute('aria-invalid')); form.querySelectorAll('.fa-field-error').forEach(item=>item.remove()); }
    function fieldErrors(form,error) {
        for(const [name,messages] of Object.entries(error.fields||{})) {
            const input=form.elements.namedItem(name); if(!input?.tagName) continue;
            input.setAttribute('aria-invalid','true'); const note=document.createElement('small'); note.className='fa-field-error'; note.textContent=messages[0]; input.after(note);
        }
        form.querySelector('[aria-invalid]')?.focus();
    }
    async function mutate(form,action,success) {
        if(working) return; working=true; clearErrors(form); const buttons=[...form.querySelectorAll('[type=submit]')]; buttons.forEach(button=>button.disabled=true);
        // So sánh với chính phần tử: form có ô ẩn tên "id" nên form.id trả về ô đó chứ không phải id của form.
        const inDialog=form===$('#fa-segment-form'); if(inDialog) $('#fa-segment-errors').textContent='';
        say(''); let saved=false;
        try { const result=await action(); saved=true; toast(typeof success==='function'?success(result):success,'success'); }
        catch(error) { if(inDialog) $('#fa-segment-errors').textContent=error.message; else { say(error.message); toast(error.message,'error'); } fieldErrors(form,error); }
        finally { working=false; buttons.forEach(button=>button.disabled=false); }
        // Mở khóa form ngay khi lưu xong rồi mới tải lại danh sách, để lần bấm Lưu kế tiếp không bị bỏ qua.
        if(saved) { await load(currentPage); await loadBookings(bookingPage); }
    }

    function showTab(name) {
        root.querySelectorAll('[data-fa-tab]').forEach(item=>item.setAttribute('aria-pressed',String(item.dataset.faTab===name)));
        root.querySelectorAll('[data-fa-panel]').forEach(panel=>panel.hidden=panel.dataset.faPanel!==name);
    }
    function renderStats(stats) {
        for(const [name,value] of Object.entries(stats)) { const node=root.querySelector(`[data-fa-stat="${name}"]`); if(node) node.textContent=name==='revenue'?money(value):value; }
        root.querySelector('.fa-stat--wait').dataset.active=String(stats.held>0);
    }

    // ── Đơn đặt vé ──
    function bookingRow(b) {
        const flights=b.legs.map(leg=>`<div><strong>${escape(leg.snapshot.origin.code)} → ${escape(leg.snapshot.destination.code)}</strong> · ${escape(leg.snapshot.flight_number)}<small>${leg.direction==='outbound'?'Đi':'Về'} ${clock(leg.snapshot.departure_local)}</small></div>`).join('');
        const minutes=Math.max(0,Math.ceil((new Date(b.expires_at)-new Date())/60000));
        return `<tr><td><strong>${escape(b.reference)}</strong></td>
            <td>${escape(b.customer_name)}<small>${escape(b.contact_phone)}</small><small>${escape(b.contact_email)}</small></td>
            <td>${flights}<small>${b.seat_count} khách: ${b.passengers.map(p=>escape(p.name)).join(', ')}</small></td>
            <td><strong>${money(b.total)}</strong></td>
            <td>${badge(b.status)}${b.status==='held'?`<small>Còn ${minutes} phút</small>`:''}${b.schedule_affected?'<small>⚠ Lịch bay đã đổi</small>':''}</td>
            <td>${b.status==='held'?`<div class="fa-actions"><button type="button" class="fa-button fa-success" data-fa-confirm="${b.id}">Đã nhận tiền</button><button type="button" class="fa-button fa-danger" data-fa-cancel="${b.id}">Hủy đơn</button></div>`:'—'}</td></tr>`;
    }
    function pager(target,page,last,go) {
        target.replaceChildren();
        for(const [label,next] of [['Trang trước',page-1],['Trang sau',page+1]]) if(next>=1&&next<=last) { const button=document.createElement('button');button.type='button';button.className='fa-button';button.textContent=label;button.addEventListener('click',()=>go(next));target.append(button); }
    }
    async function loadBookings(page=1) {
        const token=++bookingSerial; bookingPage=page;
        try {
            const params=new URLSearchParams({page}); if(bookingStatus) params.set('status',bookingStatus);
            const result=await request('/bookings?'+params); if(token!==bookingSerial) return;
            bookings=result.bookings.data; renderStats(result.stats);
            if(!tabChosen) { tabChosen=true; showTab(result.stats.held||result.stats.confirmed?'bookings':'schedule'); }
            $('#fa-bookings').innerHTML=bookings.length?bookings.map(bookingRow).join(''):emptyRow(6,'Chưa có đơn nào','Khi khách giữ chỗ, đơn sẽ hiện ở đây để bạn xác nhận tiền.');
            pager($('#fa-booking-pages'),page,result.bookings.last_page,loadBookings);
        } catch(error) { if(token===bookingSerial) say(error.message); }
    }
    async function decide(id,confirmPayment) {
        const booking=bookings.find(item=>Number(item.id)===Number(id)); if(!booking||working) return;
        const accepted=await window.adminConfirm(confirmPayment
            ?{title:'Xác nhận đã nhận tiền',message:`Bạn đã thấy ${money(booking.total)} vào tài khoản, nội dung ${booking.reference}?\nSau khi xác nhận, đơn chuyển sang Đã thanh toán và khách được báo.`,confirmText:'Đã nhận tiền',tone:'success'}
            :{title:'Hủy đơn vé',message:`Hủy đơn ${booking.reference} và trả lại ${booking.seat_count} ghế?`,confirmText:'Hủy đơn',tone:'danger'});
        if(!accepted) return;
        working=true;
        try { await request(`/bookings/${id}/${confirmPayment?'confirm-payment':'cancel'}`,{method:'POST',body:'{}'}); toast(confirmPayment?`Đã xác nhận thanh toán đơn ${booking.reference}.`:`Đã hủy đơn ${booking.reference}.`,'success'); say(''); }
        catch(error) { say(error.message); toast(error.message,'error'); }
        finally { working=false; await loadBookings(bookingPage); await load(currentPage); }
    }

    // ── Lịch bay, danh mục ──
    function fillOptions() {
        document.querySelectorAll('[data-airlines],[data-airports],[data-segments]').forEach(select=>{
            const previous=select.value;
            const values=select.hasAttribute('data-airlines')?data.meta.airlines:select.hasAttribute('data-airports')?data.meta.airports:data.segment_options;
            select.innerHTML='<option value="">Chọn…</option>'+values.map(row=>`<option value="${row.id}">${escape(row.flight_number?`${row.flight_number} · ${row.origin.code}–${row.destination.code} · ${clock(row.departure_local)}`:select.hasAttribute('data-airports')?`${row.code} · ${row.city}`:`${row.code} · ${row.name}`)}</option>`).join('');
            if([...select.options].some(option=>option.value===previous)) select.value=previous;
        });
    }
    // Bảng tra số của hãng, sân bay để điền vào file nhập.
    const importIds=(title,rows,name)=>`<div><strong>${title}</strong><ul>${rows.map(row=>`<li><b>${row.id}</b> ${escape(name(row))}</li>`).join('')}</ul></div>`;
    function segmentRow({record:r,detail:d}) {
        const full=r.demo_capacity?Math.min(100,Math.round(r.demo_reserved/r.demo_capacity*100)):0;
        return `<tr><td>${airlineBrand(d.airline)}<small><strong>${escape(r.flight_number)}</strong>${r.status==='cancelled'?' · Hãng đã hủy':''}</small></td>
            <td><strong>${escape(d.origin.code)} → ${escape(d.destination.code)}</strong><small>${clock(d.departure_local)} → ${clock(d.arrival_local)}</small></td>
            <td>${r.demo_price===null?'<small>Chỉ hiện lịch</small>':money(r.demo_price)}</td>
            <td>${r.demo_reserved}/${r.demo_capacity}<span class="fa-seats"><i style="width:${full}%"></i></span></td>
            <td><a href="${escape(r.source_url)}" target="_blank" rel="noopener noreferrer">Trang hãng</a><small>Tra ngày ${day(r.checked_at)}</small></td>
            <td><div class="fa-actions"><button type="button" class="fa-button" data-fa-edit="${r.id}">Sửa</button><button type="button" class="fa-button" data-fa-copy="${r.id}">Sao chép</button><button type="button" class="fa-button" data-fa-affected="${r.id}">Đơn</button></div></td></tr>`;
    }
    async function load(page=1) {
        const token=++loadSerial; currentPage=page;
        try {
            const params=new URLSearchParams({page}); const date=$('#fa-filter').elements.date.value; if(date) params.set('date',date);
            const result=await request('/?'+params); if(token!==loadSerial) return; data=result; fillOptions(); renderStats(data.stats);
            $('#fa-segments').innerHTML=data.segments.data.length?data.segments.data.map(segmentRow).join(''):emptyRow(6,date?'Không có chuyến ngày này':'Chưa có chuyến bay nào',date?'Chọn ngày khác hoặc thêm chuyến mới.':'Bấm “Thêm chuyến bay” để nhập chuyến đầu tiên từ lịch của hãng.');
            pager($('#fa-pages'),page,data.segments.last_page,load);
            $('#fa-import-ids').innerHTML=importIds('Số của hãng',data.meta.airlines,row=>row.name)+importIds('Số của sân bay',data.meta.airports,row=>`${row.code} · ${row.city}`);
            $('#fa-airlines-list').innerHTML=data.meta.airlines.map(row=>`<div class="fa-record">${airlineBrand(row)}<button type="button" class="fa-button" data-fa-edit-catalog="airlines:${row.id}">Sửa</button></div>`).join('');
            $('#fa-airports-list').innerHTML=data.meta.airports.map(row=>`<div class="fa-record"><span><strong>${escape(row.code)}</strong> · ${escape(row.city)} · ${escape(row.name)}</span><button type="button" class="fa-button" data-fa-edit-catalog="airports:${row.id}">Sửa</button></div>`).join('');
            const lookup=(items,id)=>items.find(item=>Number(item.id)===Number(id))?.code||id;
            $('#fa-checks').innerHTML=data.checks.length?data.checks.map(row=>`<tr><td>${escape(lookup(data.meta.airlines,row.airline_id))} · ${escape(lookup(data.meta.airports,row.origin_id))} → ${escape(lookup(data.meta.airports,row.destination_id))}</td><td>${day(row.flight_date)}</td><td>${row.status==='no_flights'?'Không có chuyến':'Có chuyến'}</td><td><a href="${escape(row.source_url)}" target="_blank" rel="noopener noreferrer">Trang hãng</a><small>Tra ngày ${day(row.checked_at)}</small></td></tr>`).join(''):emptyRow(4,'Chưa tra ngày nào','');
            const flightName=id=>{const found=data.segment_options.find(item=>Number(item.id)===Number(id));return found?`${found.flight_number} ${found.origin.code}–${found.destination.code}`:'Chuyến #'+id;};
            $('#fa-itineraries-list').innerHTML=data.itineraries.map(row=>`<div class="fa-record"><span><strong>${escape(row.name)}</strong> · ${row.segment_ids.map(id=>escape(flightName(id))).join(' → ')}</span>${row.active?`<button type="button" class="fa-button fa-danger" data-fa-deactivate="${row.id}">Ngừng bán</button>`:'<span>Đã ngừng bán</span>'}</div>`).join('');
            renderWeek();
        } catch(error) { say(error.message+' Bấm Tải lại sau khi kiểm tra kết nối.'); }
    }

    function timezoneNote() {
        if(!data)return; const form=$('#fa-segment-form');
        const from=data.meta.airports.find(row=>row.id==form.elements.origin_id.value),to=data.meta.airports.find(row=>row.id==form.elements.destination_id.value);
        $('#fa-timezones').textContent=from&&to?`Nhập giờ địa phương: cất cánh theo giờ ${from.city}, hạ cánh theo giờ ${to.city}. Bay qua đêm nhớ chọn ngày hôm sau.`:'Nhập giờ địa phương của từng sân bay.';
        const airline=data.meta.airlines.find(row=>row.id==form.elements.airline_id.value),link=$('#fa-airline-link');
        link.hidden=!airline?.booking_url; if(airline?.booking_url) link.href=airline.booking_url;
    }
    function openSegment(id=null,copy=false) {
        if(!data) return;
        const form=$('#fa-segment-form'); form.reset(); clearErrors(form); $('#fa-segment-errors').textContent=''; fillOptions();
        const row=id?data.segments.data.find(item=>Number(item.record.id)===Number(id)):null;
        if(row) {
            Object.entries(row.record).forEach(([key,value])=>{if(form.elements.namedItem(key))form.elements.namedItem(key).value=value??'';});
            form.elements.departure_local.value=row.detail.departure_local.slice(0,16); form.elements.arrival_local.value=row.detail.arrival_local.slice(0,16);
        }
        // Sao chép sang ngày kế tiếp: vẫn phải dán lại link và đánh dấu đã đối chiếu cho đúng ngày mới.
        if(copy&&row) { form.elements.departure_local.value=nextDay(row.detail.departure_local); form.elements.arrival_local.value=nextDay(row.detail.arrival_local); form.elements.source_url.value=''; }
        form.elements.id.value=row&&!copy?row.record.id:'';
        form.elements.checked_at.value=localInput(new Date());
        $('#fa-segment-title').textContent=!row?'Thêm chuyến bay':copy?`Thêm chuyến (sao chép ${row.record.flight_number} sang ngày sau)`:`Sửa chuyến ${row.record.flight_number}`;
        timezoneNote(); $('#fa-segment-dialog').showModal();
    }

    root.querySelectorAll('[data-fa-tab]').forEach(button=>button.addEventListener('click',()=>{tabChosen=true;showTab(button.dataset.faTab);}));
    function filterBookings(status) {
        bookingStatus=status; tabChosen=true; showTab('bookings');
        root.querySelectorAll('[data-fa-status]').forEach(item=>item.setAttribute('aria-pressed',String(item.dataset.faStatus===status)));
        loadBookings(1);
    }
    root.querySelectorAll('[data-fa-status]').forEach(button=>button.addEventListener('click',()=>filterBookings(button.dataset.faStatus)));
    root.querySelectorAll('[data-fa-jump]').forEach(button=>button.addEventListener('click',()=>filterBookings(button.dataset.faJump)));
    $('#fa-refresh').addEventListener('click',()=>load(currentPage));
    $('#fa-filter').addEventListener('submit',event=>{event.preventDefault();load(1);});
    $('#fa-filter').addEventListener('change',()=>load(1));
    $('#fa-create').addEventListener('click',()=>openSegment());
    document.querySelectorAll('[data-fa-close]').forEach(button=>button.addEventListener('click',()=>$('#fa-segment-dialog').close()));
    $('[data-fa-affected-close]').addEventListener('click',()=>$('#fa-affected-dialog').close());
    $('#fa-segment-form').addEventListener('change',timezoneNote);
    $('#fa-segment-form').addEventListener('submit',event=>{
        event.preventDefault(); const form=event.target,values=Object.fromEntries(new FormData(form)),id=values.id;delete values.id;delete values.verified;
        values.checked_at=new Date(values.checked_at).toISOString(); values.demo_price=values.demo_price===''?null:Number(values.demo_price);values.demo_capacity=Number(values.demo_capacity);
        mutate(form,()=>request('/segments'+(id?'/'+id:''),{method:id?'PUT':'POST',body:JSON.stringify(values)}),result=>{ $('#fa-segment-dialog').close(); if(!id)showTab('schedule'); return 'Đã lưu chuyến bay.'+(result.affected_bookings.length?' Đơn bị ảnh hưởng: '+result.affected_bookings.join(', ')+'. Đơn chưa trả tiền đã được hủy.':''); });
    });
    root.addEventListener('click',async event=>{
        const find=name=>event.target.closest(`[data-fa-${name}]`);
        const edit=find('edit'),copy=find('copy'),affected=find('affected'),catalog=find('edit-catalog'),deactivate=find('deactivate'),accept=find('confirm'),cancel=find('cancel');
        if(accept)decide(accept.dataset.faConfirm,true);
        if(cancel)decide(cancel.dataset.faCancel,false);
        if(edit)openSegment(edit.dataset.faEdit);
        if(copy)openSegment(copy.dataset.faCopy,true);
        if(catalog) { const [kind,id]=catalog.dataset.faEditCatalog.split(':'),row=data.meta[kind].find(item=>item.id==id),form=$(kind==='airlines'?'#fa-airline':'#fa-airport'); clearErrors(form);Object.entries(row).forEach(([key,value])=>{if(form.elements.namedItem(key))form.elements.namedItem(key).value=value??'';});form.scrollIntoView({block:'center'}); }
        if(deactivate) mutate($('#fa-itinerary'),()=>request('/itineraries/'+deactivate.dataset.faDeactivate,{method:'DELETE'}),'Đã ngừng bán chuyến nối; đơn cũ vẫn được giữ.');
        if(affected) {
            $('#fa-affected-dialog').showModal();$('#fa-affected-content').textContent='Đang tải…';
            try {
                const result=await request('/segments/'+affected.dataset.faAffected+'/affected');
                $('#fa-affected-content').innerHTML=result.bookings.map(booking=>`<div class="fa-record"><strong>${escape(booking.reference)}</strong>${badge(booking.status)}<p>${escape(booking.contact_phone)} · ${escape(booking.contact_email)}</p>${booking.schedule_affected?booking.legs.map(leg=>`<p>${escape(leg.snapshot.flight_number)}: lúc đặt ${clock(leg.snapshot.departure_local)}, hiện tại ${clock(leg.current.departure_local)}${leg.current.status==='cancelled'?' (đã hủy)':''}</p>`).join(''):''}</div>`).join('')||'<p class="fa-note">Chưa có đơn nào đặt chuyến này.</p>';
                if(result.changes.length) $('#fa-affected-content').insertAdjacentHTML('beforeend',`<p class="fa-note">Chuyến này đã được đổi giờ, nhà ga hoặc trạng thái ${result.changes.length} lần.</p>`);
            } catch(error){$('#fa-affected-content').textContent=error.message;}
        }
    });
    for(const [selector,kind] of [['#fa-airline','airlines'],['#fa-airport','airports']]) {
        $(selector).addEventListener('submit',event=>{event.preventDefault();const form=event.target,values=Object.fromEntries(new FormData(form)),id=values.id;delete values.id;values.code=values.code.trim().toUpperCase();mutate(form,()=>request('/catalog/'+kind+(id?'/'+id:''),{method:id?'PUT':'POST',body:JSON.stringify(values)}),()=>{form.reset();form.elements.id.value='';return 'Đã lưu.';});});
        $(selector).addEventListener('reset',event=>{event.target.elements.id.value='';clearErrors(event.target);});
    }
    $('#fa-check').elements.checked_at.value=localInput(new Date());
    $('#fa-check').addEventListener('submit',event=>{event.preventDefault();const values=Object.fromEntries(new FormData(event.target));values.status='no_flights';values.checked_at=new Date(values.checked_at).toISOString();mutate(event.target,()=>request('/checks',{method:'POST',body:JSON.stringify(values)}),'Đã lưu ngày không có chuyến.');});
    $('#fa-itinerary').addEventListener('submit',event=>{event.preventDefault();const form=event.target;const payload={name:form.elements.name.value,segment_ids:[1,2,3,4].map(number=>form.elements['leg_'+number].value).filter(Boolean).map(Number)};mutate(form,()=>request('/itineraries',{method:'POST',body:JSON.stringify(payload)}),'Đã ghép chặng.');});

    function parseCsv(text) {
        const rows=[];let row=[],cell='',quoted=false; text=text.replace(/^﻿/,'');
        for(let i=0;i<text.length;i++) {const char=text[i];if(char==='"'){if(quoted&&text[i+1]==='"'){cell+='"';i++;}else quoted=!quoted;}else if(char===','&&!quoted){row.push(cell);cell='';}else if((char==='\n'||char==='\r')&&!quoted){if(char==='\r'&&text[i+1]==='\n')i++;row.push(cell);if(row.some(value=>value.trim()))rows.push(row);row=[];cell='';}else cell+=char;}
        if(quoted)throw new Error('CSV có dấu ngoặc kép chưa đóng.'); row.push(cell);if(row.some(value=>value.trim()))rows.push(row);const headers=rows.shift()?.map(value=>value.trim());if(!headers?.length)throw new Error('CSV thiếu hàng tiêu đề.');
        return rows.map((values,index)=>{if(values.length!==headers.length)throw new Error('CSV sai số cột ở dòng '+(index+2));return Object.fromEntries(headers.map((header,i)=>[header,values[i].trim()]));});
    }
    $('#fa-import').addEventListener('submit',event=>{event.preventDefault();const form=event.target;mutate(form,async()=>{const file=form.elements.file.files[0];if(file.size>1048576)throw new Error('Chọn file không quá 1 MB.');const text=await file.text(),rows=file.name.toLowerCase().endsWith('.json')?JSON.parse(text):parseCsv(text);for(const row of rows){if(row.demo_price==='')row.demo_price=null;if(row.record_type==='no_flights')row.status='no_flights';}return request('/import',{method:'POST',body:JSON.stringify({rows})});},result=>'Đã nhập '+result.imported+' dòng.');});
    $('#fa-import').elements.file.addEventListener('change',event=>{$('#fa-file-name').textContent=event.target.files[0]?.name||'Chưa chọn file';});
    $('#fa-template').addEventListener('click',()=>{const blob=new Blob(['record_type,airline_id,origin_id,destination_id,flight_number,departure_local,arrival_local,departure_terminal,arrival_terminal,source_url,checked_at,status,demo_price,demo_capacity,flight_date\r\n'],{type:'text/csv;charset=utf-8'});const url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download='flight-import-template.csv';link.click();URL.revokeObjectURL(url);});

    $('#fa-week').elements.start_date.value=new Intl.DateTimeFormat('en-CA').format(new Date());
    $('#fa-week').addEventListener('submit',event=>{event.preventDefault();renderWeek();});
    function renderWeek(){
        if(!data)return;const form=$('#fa-week'),airline=form.elements.airline_id.value,origin=form.elements.origin_id.value,destination=form.elements.destination_id.value,start=form.elements.start_date.value;
        if(!airline||!origin||!destination||!start){$('#fa-week-grid').textContent='';return;}
        if(origin===destination){$('#fa-week-grid').textContent='Sân bay đi và đến cần khác nhau.';return;}
        $('#fa-week-grid').innerHTML=Array.from({length:7},(_,offset)=>{const date=new Date(start+'T00:00:00Z');date.setUTCDate(date.getUTCDate()+offset);const iso=date.toISOString().slice(0,10);return `<div class="fa-week-day"><strong>${day(iso)}</strong>${[[origin,destination],[destination,origin]].map(([from,to])=>{const check=data.checks.find(row=>row.airline_id==airline&&row.origin_id==from&&row.destination_id==to&&row.flight_date===iso),a=data.meta.airports.find(row=>row.id==from),b=data.meta.airports.find(row=>row.id==to);return `<div>${escape(a?.code)} → ${escape(b?.code)}: ${check?check.status==='no_flights'?'không có chuyến':'đã có lịch':'chưa tra'}</div>`;}).join('')}</div>`;}).join('');
    }

    window.adminAuthReady.then(async verified=>{if(!verified)return;await load();await loadBookings();});
    // Đơn mới của khách tự hiện, không cần bấm tải lại.
    setInterval(()=>{if(data&&!working&&!document.hidden&&!document.querySelector('dialog[open]'))loadBookings(bookingPage);},30000);
})();
