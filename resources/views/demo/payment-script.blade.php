<script>
(() => {
    const id=@json($bookingId),admin=@json($adminMode),localPayment=@json($localPayment ?? false),base=admin?'/api/admin/demo/bookings/':'/api/demo/bookings/';
    const $=id=>document.getElementById(id),labels={success:'Thành công',failed:'Thất bại',cancelled:'Đã hủy',expired:'Hết hạn',pending:'Chờ thanh toán',confirmed:'Đã xác nhận',completed:'Hoàn tất',reconciliation:'Đã nhận tiền · Cần đối soát',late_reconciliation:'Tiền đến sau khi đơn kết thúc · Đối soát',amount_mismatch_reconciliation:'Số tiền không khớp · Đối soát'};
    const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money=v=>new Intl.NumberFormat('vi-VN',{style:'currency',currency:'VND',minimumFractionDigits:Number.isInteger(Number(v))?0:2,maximumFractionDigits:2}).format(Number(v));
    const reference=v=>String(v??'').replace(/^DEMO_LOCAL_/,'ANGEL-PAY-').replace(/^DEMO_/,'ANGEL-PAY-');
    let busy=false,state=null,expiredPosted=false;
    function syncActions(){
        if(!state)return;
        const b=state.booking,p=state.payment,released=['cancelled','expired'].includes(b.status);
        const lateRecorded=state.transactions.some(event=>event.outcome==='late_reconciliation');
        document.querySelectorAll('[data-demo-action]').forEach(button=>{
            const lateSuccess=localPayment&&admin&&released&&button.dataset.demoAction==='success'&&p.payment_status!=='success'&&!lateRecorded;
            button.disabled=busy||(!(b.status==='pending'&&p.payment_status==='pending')&&!lateSuccess);
        });
    }
    async function request(url,options={}) {
        const token=localStorage.getItem(admin?'admin_token':'token');if(!token){location.assign(admin?'/admin/login':'/login');throw new Error('Vui lòng đăng nhập.');}
        const r=await fetch(url,{...options,headers:{Accept:'application/json','Content-Type':'application/json',Authorization:'Bearer '+token,...options.headers}});
        const data=await r.json();if(!r.ok){const error=new Error(Object.values(data.errors||{}).flat().join(' ')||data.message||'Chưa thể xử lý. Vui lòng cập nhật trạng thái.');error.detail=data.detail;error.status=r.status;throw error;}return data;
    }
    function feedback(text,error=false,tone='info'){const node=$('demo-feedback');node.textContent=text;node.dataset.error=String(error);node.dataset.tone=error?'danger':tone;node.setAttribute('role',error?'alert':'status');}
    // QR chuyển khoản theo đơn: gắn sẵn số tiền và nội dung (VietQR/NAPAS). Chỉ dùng cho ngân hàng có mã BIN đã biết;
    // ngân hàng khác hoặc số tiền lẻ thì giữ ảnh QR tĩnh Admin đã tải lên.
    const BANK_BIN={mb:'970422',mbbank:'970422',vietcombank:'970436',vcb:'970436',techcombank:'970407',tcb:'970407',vietinbank:'970415',ctg:'970415',bidv:'970418',agribank:'970405',acb:'970416',sacombank:'970403',stb:'970403',vpbank:'970432',tpbank:'970423'};
    const tlv=(tag,value)=>tag+String(value.length).padStart(2,'0')+value;
    function crc16(text){let crc=0xFFFF;for(const byte of new TextEncoder().encode(text)){crc^=byte<<8;for(let i=0;i<8;i++)crc=(crc&0x8000)?((crc<<1)^0x1021)&0xFFFF:(crc<<1)&0xFFFF;}return crc.toString(16).toUpperCase().padStart(4,'0');}
    function vietQrPayload(bin,account,amount,content){
        const merchant=tlv('00','A000000727')+tlv('01',tlv('00',bin)+tlv('01',account))+tlv('02','QRIBFTTA');
        const body=tlv('00','01')+tlv('01',amount?'12':'11')+tlv('38',merchant)+tlv('53','704')+(amount?tlv('54',String(amount)):'')+tlv('58','VN')+(content?tlv('62',tlv('08',content)):'')+'6304';
        return body+crc16(body);
    }
    window.__vietQrPayload=vietQrPayload;
    function staticQr(b){
        const box=$('static-qr');if(!box||!window.qrcode)return;
        const bin=BANK_BIN[String(box.dataset.bank||'').normalize('NFD').replace(/[̀-ͯ]/g,'').toLowerCase().replace(/[^a-z0-9]/g,'')];
        const account=String(box.dataset.account||'').replace(/\D/g,'');
        if(!bin||account.length<6||account.length>19||b.status!=='pending')return;
        const total=Number(b.total_price),amount=Number.isInteger(total)&&total>=1000&&total<1e10?total:0,content='AG'+id;
        const code=window.qrcode(0,'M');code.addData(vietQrPayload(bin,account,amount,content));code.make();
        box.innerHTML=code.createSvgTag({cellSize:4,margin:2,scalable:true,alt:'Mã QR chuyển khoản có sẵn số tiền'});
        const svg=box.querySelector('svg');if(svg){svg.classList.add('demo-qr');svg.removeAttribute('width');svg.removeAttribute('height');svg.setAttribute('role','img');}
        const note=$('static-transfer');note.hidden=false;
        note.textContent=amount?'Quét bằng app ngân hàng: số tiền và nội dung đã điền sẵn ('+money(amount)+' · '+content+').':'Nội dung chuyển khoản: '+content+'.';
    }
    function qr(ref){const group=$('demo-qr-cells');if(!group)return;group.replaceChildren();let hash=0;for(const c of ref)hash=(hash*31+c.charCodeAt(0))>>>0;for(let y=2;y<23;y++)for(let x=2;x<23;x++){const f=[[2,2],[16,2],[2,16]].find(([a,b])=>x>=a&&x<a+7&&y>=b&&y<b+7);const on=f?(()=>{const a=x-f[0],b=y-f[1];return a===0||b===0||a===6||b===6||(a>=2&&a<=4&&b>=2&&b<=4);})():((hash=Math.imul(hash,1664525)+1013904223>>>0)&4);if(on){const r=document.createElementNS('http://www.w3.org/2000/svg','rect');r.setAttribute('x',x);r.setAttribute('y',y);r.setAttribute('width',1);r.setAttribute('height',1);group.append(r);}}}
    async function load(){
        state=await request(base+id);const b=state.booking,p=state.payment,s=b.summary;
        const tone=v=>['success','confirmed','completed'].includes(v)?'success':['failed','expired'].includes(v)?'danger':v==='pending'||String(v).includes('reconciliation')?'warning':'neutral';
        const paymentDisplayStatus=p?.display_status||p?.payment_status;
        const nightly=Array.isArray(b.nightly_rates)?b.nightly_rates:s.lines.flatMap(line=>line.nightly_rates||[]);
        $('demo-summary').innerHTML=`<dt>Khách sạn</dt><dd>${esc(s.hotel)}</dd><dt>Lưu trú</dt><dd>${esc(b.check_in).slice(0,10)} → ${esc(b.check_out).slice(0,10)}</dd>`+s.lines.map(l=>`<dt>Loại phòng</dt><dd>${esc(l.name)} × ${Number(l.quantity)} phòng × ${Number(l.nights)} đêm<br>${nightly.length?'Xem giá từng đêm đã lưu bên dưới':money(l.unit_price)+'/phòng/đêm tại thời điểm đặt'}</dd>`).join('')+`<dt>Khách</dt><dd>${Number(b.num_guests)}</dd><dt>Đặt phòng</dt><dd><span class="demo-state" data-tone="${tone(b.status)}">${esc(labels[b.status]||b.status)}</span></dd><dt>Thanh toán</dt><dd><span class="demo-state" data-tone="${tone(paymentDisplayStatus)}">${esc(labels[paymentDisplayStatus]||'Chờ thanh toán')}</span></dd>`;
        if(b.promotion)$('demo-summary').insertAdjacentHTML('beforeend',`<dt>Tiền phòng</dt><dd>${money(b.promotion.subtotal)}</dd><dt>Mã giảm giá</dt><dd>${esc(b.promotion.code)} · −${money(b.promotion.discount_amount)}</dd>`);
        $('demo-nightly').hidden=!nightly.length;
        $('demo-nightly-rows').innerHTML=nightly.map(night=>{const quantity=Number(night.quantity||s.lines[0]?.quantity||1);const parts=night.source==='sale'&&night.label?`<small style="display:block;color:#b91c1c">${esc(night.label)}</small>`:night.base_price!=null&&night.surcharge!=null?`<small style="display:block">Giá cơ bản ${money(night.base_price)}<br>Phụ thu +${money(night.surcharge)}</small>`:'';return `<tr><td>${esc(night.date||night.night_date)}</td><td>${parts}${money(night.unit_price)} × ${quantity} phòng<br><strong>${money(Math.round(Number(night.unit_price)*100)*quantity/100)}</strong></td><td>${quantity}</td></tr>`;}).join('');
        $('demo-details').hidden=false;$('demo-amount').textContent=money(b.total_price);$('demo-transaction').textContent=reference(p.transaction_id);qr(p.transaction_id);staticQr(b);renderPaid(b);
        syncActions();
        if($('demo-retry'))$('demo-retry').hidden=b.status!=='pending'||p.payment_status!=='failed';
        if($('demo-invoice'))$('demo-invoice').hidden=!state.invoice;
        $('demo-delivery').textContent=state.invoice?'Hóa đơn đã sẵn sàng. Bạn có thể xem lịch sử đặt phòng hoặc tải hóa đơn.':'Hóa đơn được tạo sau khi hệ thống xử lý thanh toán thành công.';
        const emailStatus=state.confirmation_email?.status;
        if(emailStatus==='sent')$('demo-delivery').textContent+=' Email xác nhận kèm hóa đơn đã được gửi.';
        else if(admin&&['uncertain','preparation_failed'].includes(emailStatus))$('demo-delivery').textContent+=' Email chưa được xác nhận gửi thành công; cần kiểm tra trước khi gửi lại.';
        else if(admin&&emailStatus==='sending')$('demo-delivery').textContent+=' Đang gửi email xác nhận.';
        $('demo-history').innerHTML=state.transactions.length?state.transactions.map(t=>`<tr><td>${esc(reference(t.merchant_ref))}</td><td><span class="demo-state" data-tone="${tone(t.outcome)}">${esc(labels[t.outcome]||t.outcome)}</span></td><td>${money(t.amount)}</td></tr>`).join(''):'<tr><td colspan="3">Chưa có kết quả thanh toán.</td></tr>';
        feedback(b.status==='confirmed'?'Đặt phòng đã được xác nhận.':b.status==='completed'?'Kỳ lưu trú đã hoàn tất.':b.status==='cancelled'?'Đặt phòng đã hủy; phòng đã được giải phóng.':b.status==='expired'?'Đặt phòng đã hết hạn; phòng đã được giải phóng.':p.payment_status==='failed'?'Thanh toán thất bại. Có thể thử lại trong thời hạn giữ phòng.':'Đang chờ xác nhận thanh toán.',false,['cancelled','expired'].includes(b.status)?tone(b.status):tone(p.payment_status));
        if(state.transactions.some(event=>String(event.outcome).includes('reconciliation')))feedback('Có giao dịch được ghi nhận để đối soát. Đơn giữ nguyên trạng thái; hãy liên hệ hỗ trợ để kiểm tra kết quả xử lý.',false,'warning');
        tick();
    }
    async function action(value){if(busy||(localPayment&&!admin))return;busy=true;document.querySelectorAll('[data-demo-action]').forEach(b=>b.disabled=true);try{await request(base+id+'/simulate',{method:'POST',body:JSON.stringify({action:value,payment_id:state?.payment?.id})});await load();}catch(e){feedback(e.message,true);try{await load();feedback(e.message,true);}catch{}}finally{busy=false;if(value==='expired'&&state?.booking.status==='pending')expiredPosted=false;syncActions();}}
    function tick(){if(!state)return;const seconds=Math.max(0,Math.ceil((Date.parse(state.expires_at_utc)-Date.now())/1000));$('demo-deadline').textContent=state.booking.status==='pending'?'Giữ phòng còn '+Math.floor(seconds/60)+':'+String(seconds%60).padStart(2,'0'):'Đã kết thúc lượt thanh toán';if(seconds===0&&state.booking.status==='pending'&&!busy&&!expiredPosted){expiredPosted=true;if(localPayment){load().catch(e=>{expiredPosted=false;feedback(e.message,true);});}else action('expired');}}
    document.querySelectorAll('[data-demo-action]').forEach(b=>b.addEventListener('click',()=>action(b.dataset.demoAction)));
    $('demo-refresh')?.addEventListener('click',()=>load().catch(e=>feedback(e.message,true)));
    if(!admin)window.addEventListener('aurel:notification',event=>{if(Number(event.detail?.data?.booking_id)===Number(id))load().catch(e=>feedback(e.message,true));});
    $('demo-retry')?.addEventListener('click',async()=>{if(busy)return;busy=true;try{await request(base+id+'/retry',{method:'POST',body:'{}'});await load();}catch(e){feedback(e.message,true);}finally{busy=false;await load().catch(()=>{});}});
    $('demo-invoice')?.addEventListener('click',async()=>{try{const token=localStorage.getItem('token');const r=await fetch('/api/invoices/'+id+'/pdf',{headers:{Authorization:'Bearer '+token}});if(!r.ok)throw new Error('Chưa tải được hóa đơn.');const url=URL.createObjectURL(await r.blob());const a=document.createElement('a');a.href=url;a.download='ANGEL-hoa-don-'+id+'.pdf';a.click();setTimeout(()=>URL.revokeObjectURL(url),10000);}catch(e){feedback(e.message,true);}});
    // ---- Thanh toán payOS ngay trong trang + màn hình thành công --------------------------------------------------
    const payosBox=!admin&&localPayment?$('payos-box'):null;let payosLink=null,payosBusy=false,payosFailed=false,paidHandled=false;
    const params=new URLSearchParams(location.search),returning=params.get('payos')==='return',returnUntil=Date.now()+90000;
    const BANKS={'970422':'MB Bank','970436':'Vietcombank','970407':'Techcombank','970415':'VietinBank','970418':'BIDV','970405':'Agribank','970416':'ACB','970403':'Sacombank','970432':'VPBank','970423':'TPBank'};
    const openLink=l=>!!l&&['PENDING','PROCESSING','UNDERPAID'].includes(l.status)&&Date.parse(l.expires_at_utc)>Date.now();
    function payosRender(link){
        payosLink=link;if(!payosBox)return;const open=openLink(link),box=$('payos-qr');
        if(open&&window.qrcode){const q=window.qrcode(0,'M');q.addData(link.qr_code);q.make();box.innerHTML=q.createSvgTag({cellSize:4,margin:2,scalable:true,alt:'Mã QR thanh toán'});}
        else box.innerHTML='<span class="payos-qr-placeholder">'+(link?.status==='PAID'?'Đã nhận thanh toán':'Chưa có mã QR đang mở')+'</span>';
        $('payos-live').hidden=!open;$('payos-checkout').hidden=!open;if(open)$('payos-checkout').href=link.checkout_url;
        const info=$('payos-info'),show=open&&!!link.account_number;info.hidden=!show;
        if(show){$('pi-bank').textContent=BANKS[link.bank_bin]||('Ngân hàng '+(link.bank_bin||''));$('pi-account').textContent=link.account_number;$('pi-name').textContent=link.account_name||'—';
            $('pi-amount').textContent=money(link.amount);$('pi-amount').dataset.raw=String(link.amount);$('pi-content').textContent=link.description;}
        const pending=state&&state.booking.status==='pending'&&state.payment.payment_status==='pending';
        $('payos-new').hidden=!(pending&&!open&&link?.status!=='PAID');
    }
    function payosShowError(text,tone){const node=$('payos-error');if(!node)return;node.textContent=text;node.hidden=!text;node.dataset.tone=tone||'error';}
    async function payosEnsure(force=false,early=false){
        if(!payosBox||payosBusy||paidHandled)return;
        if(!early){if(!state)return;const pending=state.booking.status==='pending'&&state.payment.payment_status==='pending';if(!pending){payosRender(payosLink);return;}}
        if(!force&&(payosFailed||openLink(payosLink)))return;
        if(!force&&payosLink&&['CANCELLED','EXPIRED','FAILED'].includes(payosLink.status)){payosRender(payosLink);return;}
        payosBusy=true;
        try{payosRender(await request(base+id+'/payos',{method:'POST',body:'{}'}));payosFailed=false;if($('payos-error')?.dataset.tone!=='info')payosShowError('');}
        catch(e){
            if(!(early&&e.status===409)){payosFailed=true;payosShowError(e.message+(e.detail?' ('+e.detail+')':''));}  // 409: đơn không còn chờ thanh toán, load() sẽ giải thích
            payosRender(payosLink);
        }finally{payosBusy=false;}
    }
    function showMail(status,to){
        const line=$('ps-mail');if(!line)return;line.dataset.tone='ok';line.hidden=false;
        if(status==='sent')line.textContent='Đã gửi email xác nhận kèm hóa đơn tới '+to+'.';
        else if(status==='disabled'||!status){line.hidden=true;}
        else if(['sending','not_sent'].includes(status))line.textContent='Đang gửi email xác nhận tới '+to+'…';
        else{line.dataset.tone='warn';line.textContent='Chưa gửi được email xác nhận tới '+to+'. Bạn vẫn tải được hóa đơn ở nút bên dưới; hệ thống sẽ tự thử lại.';}
    }
    async function mailBeat(info){
        if(!$('ps-mail'))return;showMail(info?.status||'not_sent',info?.to||'email của bạn');
        if(['sent','disabled','sending'].includes(info?.status))return;
        try{const r=await request(base+id+'/confirmation-email',{method:'POST',body:'{}'});showMail(r.status,r.to);}catch{showMail('failed',info?.to||'email của bạn');}
    }
    function renderPaid(b){
        if(admin||!$('pay-success'))return;const paid=['confirmed','completed'].includes(b.status);
        document.querySelector('.demo-pay').classList.toggle('is-paid',paid);$('pay-success').hidden=!paid;
        if(paid)$('pay-returning').hidden=true;else if(returning&&!paidHandled&&Date.now()<returnUntil)$('pay-returning').hidden=false;
        if(!paid)return;
        const s=state.booking.summary;$('ps-lead').textContent='Đơn đặt phòng #'+b.id+' đã được xác nhận. Cảm ơn bạn đã tin chọn Angel.';
        $('ps-amount').textContent=money(b.total_price);$('ps-hotel').textContent=s.hotel||'—';$('ps-stay').textContent=String(b.check_in).slice(0,10)+' → '+String(b.check_out).slice(0,10);$('ps-code').textContent='#'+b.id;
        if(!payosBox&&state.confirmation_email?.status==='sent'){const l=$('ps-mail');l.hidden=false;l.dataset.tone='ok';l.textContent='Email xác nhận kèm hóa đơn đã được gửi.';}
    }
    async function payosPoll(){
        if(!payosBox||payosBusy||paidHandled)return;
        if(document.hidden&&!returning)return;
        try{
            const r=await request(base+id+'/payos'+(returning?'?fresh=1':''));const before=payosLink?.status;if(r.link)payosRender(r.link);
            if(['confirmed','completed'].includes(r.booking_status)){paidHandled=true;await load();mailBeat(r.email);return;}
            if(r.link&&r.link.status!==before&&state?.booking.status==='pending')await load();
            if(returning&&Date.now()>=returnUntil&&$('pay-returning')){$('pay-returning-title').textContent='Chưa thấy tiền về';$('pay-returning-text').textContent='Nếu bạn đã chuyển khoản, hệ thống sẽ tự cập nhật trong ít phút, bạn có thể đóng trang. Nếu chưa, hãy quét lại mã QR bên dưới.';}
        }catch{}
    }
    if(payosBox){
        if(params.get('payos')==='cancel')payosShowError('Bạn đã hủy thanh toán trên trang payOS. Quét mã QR bên dưới hoặc bấm "Tạo mã QR mới" nếu muốn trả tiếp.','info');
        if(returning)$('pay-returning').hidden=false;
        $('payos-new').addEventListener('click',()=>{payosFailed=false;payosEnsure(true);});
        document.querySelectorAll('[data-copy]').forEach(button=>button.addEventListener('click',async()=>{
            const node=$(button.dataset.copy),text=node.dataset.raw||node.textContent;
            try{await navigator.clipboard.writeText(text);}catch{const area=document.createElement('textarea');area.value=text;document.body.append(area);area.select();document.execCommand('copy');area.remove();}
            const label=button.textContent;button.textContent='Đã chép';setTimeout(()=>button.textContent=label,1500);
        }));
        const original=load;load=async function(){await original();await payosEnsure();};
        setTimeout(()=>payosEnsure(false,true),0); // tạo mã QR song song với việc tải chi tiết đơn, không đợi nhau
        const loop=()=>{payosPoll().finally(()=>setTimeout(loop,returning&&Date.now()<returnUntil?1200:2000));};setTimeout(loop,returning?700:1500);
    }
    // ---- Admin: thông tin payOS (chỉ xem) + hỏi lại payOS ------------------------------------------------------------
    if(admin&&$('admin-payos')){
        const stLabel={PENDING:'Chờ thanh toán',PROCESSING:'Đang xử lý',PAID:'Đã thanh toán',CANCELLED:'Đã hủy',EXPIRED:'Hết hạn',UNDERPAID:'Thiếu tiền',FAILED:'Lỗi'};
        const paint=info=>{
            if(!info.enabled&&!info.links.length)return;$('admin-payos').hidden=false;
            $('admin-payos-rows').innerHTML=info.links.length?info.links.map(l=>`<tr><td>${esc(l.order_code)}</td><td><span class="demo-state" data-tone="${l.status==='PAID'?'success':['CANCELLED','EXPIRED','FAILED'].includes(l.status)?'danger':'warning'}">${esc(stLabel[l.status]||l.status)}</span></td><td>${money(l.amount)}</td><td>${money(l.amount_paid)}</td><td>${esc(l.last_synced_at||l.created_at||'—')}</td></tr>`).join(''):'<tr><td colspan="5">Đơn này chưa có mã payOS.</td></tr>';
            $('admin-payos-warn').hidden=!info.open_reconciliation;$('admin-payos-sync').hidden=!info.enabled||!info.links.length;
        };
        const lo=()=>request(base+id+'/payos').then(paint).catch(()=>{});lo();
        $('admin-payos-sync').addEventListener('click',async()=>{const b=$('admin-payos-sync'),m=$('admin-payos-msg');b.disabled=true;m.textContent='Đang hỏi payOS…';
            try{paint(await request(base+id+'/payos-sync',{method:'POST',body:'{}'}));await load();m.textContent='Đã cập nhật theo payOS lúc '+new Date().toLocaleTimeString('vi-VN')+'.';}
            catch(e){m.textContent=e.message;}finally{b.disabled=false;}});
    }
    $('ps-invoice')?.addEventListener('click',()=>$('demo-invoice')?.click());
    load().catch(e=>feedback(e.message,true));setInterval(tick,1000);setInterval(()=>{if(!busy&&!document.hidden)load().catch(()=>{});},10000);
})();
</script>
