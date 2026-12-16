@once
<script>
(() => {
    // Lịch chọn ngày/giờ dùng chung cho Admin. Tự gắn vào mọi ô date, datetime-local và ô có data-aurel-picker.
    // Ô gốc vẫn giữ nguyên giá trị (yyyy-mm-dd) và sự kiện change nên code của từng trang không phải đổi.
    const pad=n=>String(n).padStart(2,'0'),dateKey=d=>`${d.getUTCFullYear()}-${pad(d.getUTCMonth()+1)}-${pad(d.getUTCDate())}`;
    const today=()=>{const d=new Date();return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;};
    const parseDate=value=>{const m=/^(\d{4})-(\d{2})-(\d{2})$/.exec(value);if(!m||+m[1]<1000||+m[1]>9999)return null;const d=new Date(Date.UTC(+m[1],+m[2]-1,+m[3]));return dateKey(d)===value?d:null;};
    const displayDate=value=>{const p=value.split('-');return p.length===3?`${p[2]}/${p[1]}/${p[0]}`:'';};
    const typedDate=value=>{const p=/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(value.trim());if(!p)return '';const key=`${p[3]}-${pad(+p[2])}-${pad(+p[1])}`;return parseDate(key)?key:'';};
    const validTime=value=>/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/.test(value);
    const el=(tag,cls,text)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(text!==undefined)n.textContent=text;return n;};
    const nativeValue=Object.getOwnPropertyDescriptor(HTMLInputElement.prototype,'value');
    const SELECTOR='input[data-aurel-picker],input[type="date"],input[type="datetime-local"]';
    const TWO_MONTHS=580;
    let active=null,serial=0;

    function labelText(source){
        const own=[...(source.labels?.[0]?.childNodes||[])].filter(n=>n.nodeType===3).map(n=>n.textContent).join(' ').trim();
        return source.dataset.pickerLabel||source.getAttribute('aria-label')||own||'Thời gian';
    }

    function mount(source){
        if(source.dataset.pickerMounted||source.hasAttribute('data-native-date'))return;source.dataset.pickerMounted='true';
        // Ô khai báo data-aurel-picker giữ cách cũ: chỉ chọn ngày thì giờ mặc định 00:00.
        const explicit=Boolean(source.dataset.aurelPicker);
        const mode=source.dataset.aurelPicker||(source.type==='datetime-local'?'datetime':'date');
        const hasDate=mode!=='time',hasTime=mode!=='date',label=labelText(source),labels=[...(source.labels||[])],originalId=source.id;
        const id=originalId||`acp-field-${++serial}`;
        const owner=source.closest('dialog'),fields=el('div','acp-fields'+(mode==='datetime'?'':' acp-single'));
        let dateField,timeField,dateTrigger,timeTrigger,viewYear,viewMonth,months=1,kind='',opener=null,committing=false,stagedHour=0,stagedMinute=0,stagedSeconds='';
        const panel=el('div','acp-panel');panel.id=id+'-picker';panel.hidden=true;panel.setAttribute('role','dialog');panel.setAttribute('popover','manual');
        (owner||document.body).append(panel);
        function control(type){
            const wrap=el('div','acp-control'),input=el('input','acp-input'),button=el('button','acp-trigger');input.type='text';input.inputMode='numeric';input.autocomplete='off';input.id=id+'-'+type;
            input.placeholder=type==='date'?(source.dataset.pickerPlaceholder||'dd/mm/yyyy'):'--:--';input.setAttribute('aria-label',label+(type==='date'?' – ngày':' – giờ (24 giờ)'));input.setAttribute('aria-haspopup','dialog');input.setAttribute('aria-controls',panel.id);input.setAttribute('aria-expanded','false');
            button.type='button';button.setAttribute('aria-label',type==='date'?'Mở lịch chọn ngày':'Mở bảng chọn giờ');button.setAttribute('aria-controls',panel.id);button.setAttribute('aria-expanded','false');
            // Static local icons; no user input is inserted as HTML.
            button.innerHTML=type==='date'?'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 11h18"/></svg>':'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
            button.addEventListener('click',()=>toggle(type,button));
            input.addEventListener('click',()=>{if(kind!==type)show(type,input,false);});
            input.addEventListener('keydown',event=>{if(event.key==='ArrowDown'){event.preventDefault();show(type,input);}if(event.key==='Enter'){event.preventDefault();commit();close(false);}});
            // Chặn sự kiện của ô hiển thị; trang chỉ nhận sự kiện từ ô gốc sau khi giá trị đã hợp lệ.
            input.addEventListener('input',event=>{event.stopPropagation();input.setCustomValidity('');close(false);});
            input.addEventListener('change',event=>{event.stopPropagation();commit();});
            wrap.append(input,button);fields.append(wrap);return [input,button];
        }
        if(hasDate)[dateField,dateTrigger]=control('date');if(hasTime)[timeField,timeTrigger]=control('time');
        const inputs=[dateField,timeField].filter(Boolean),triggers=[dateTrigger,timeTrigger].filter(Boolean);
        source.before(fields);source.hidden=true;source.style.setProperty('display','none','important');source.tabIndex=-1;
        // Ô chỉ đọc không tham gia kiểm tra form, để ô hiển thị đảm nhận việc đó.
        source.readOnly=true;
        labels.forEach(item=>{if(originalId&&item.htmlFor===originalId)item.htmlFor=inputs[0].id;});
        if(!originalId)source.id=id;

        const limit=name=>hasDate?(source.getAttribute(name)||'').slice(0,10):'';
        const inRange=key=>(!limit('min')||key>=limit('min'))&&(!limit('max')||key<=limit('max'));
        const rangeMessage=key=>limit('min')&&key<limit('min')?`Chọn ngày từ ${displayDate(limit('min'))} trở đi.`:`Chọn ngày không sau ${displayDate(limit('max'))}.`;
        function sync(){
            const value=nativeValue.get.call(source),parts=value.split('T');
            if(dateField){dateField.value=displayDate(parts[0]||'');dateField.setCustomValidity('');}
            if(timeField){timeField.value=(mode==='time'?value:parts[1])||'';timeField.setCustomValidity('');}
        }
        function write(next){
            if(next===nativeValue.get.call(source))return;
            nativeValue.set.call(source,next);committing=true;
            source.dispatchEvent(new Event('input',{bubbles:true}));source.dispatchEvent(new Event('change',{bubbles:true}));
            committing=false;
        }
        function commit(){
            const date=hasDate?typedDate(dateField.value):'';let time=hasTime?timeField.value.trim():'';
            if(dateField)dateField.setCustomValidity(dateField.value&&!date?'Nhập ngày hợp lệ theo dd/mm/yyyy.':date&&!inRange(date)?rangeMessage(date):'');
            if(timeField)timeField.setCustomValidity(time&&!validTime(time)?'Nhập giờ từ 00:00 đến 23:59.':'');
            if(inputs.some(input=>input.validity.customError))return false;
            if(date)dateField.value=displayDate(date);
            if(mode==='datetime'&&explicit){
                if(!date&&time){dateField.setCustomValidity('Chọn ngày trước khi lưu giờ xuất bản.');return false;}
                if(date&&!time){time='00:00';timeField.value=time;}
            }
            write(mode==='datetime'?(date&&time?date+'T'+time:''):mode==='date'?date:time);
            return true;
        }
        // Chép trạng thái của ô gốc (bắt buộc, khóa, báo lỗi, giới hạn ngày) sang ô hiển thị.
        function mirror(){
            for(const input of inputs){
                input.required=source.required;input.disabled=source.disabled;
                for(const name of ['aria-invalid','aria-describedby']){const value=source.getAttribute(name);if(value===null)input.removeAttribute(name);else input.setAttribute(name,value);}
            }
            triggers.forEach(button=>button.disabled=source.disabled);
            const key=dateField&&typedDate(dateField.value);if(key)dateField.setCustomValidity(inRange(key)?'':rangeMessage(key));
            if(source.disabled)close(false);
        }

        function close(focus=true){
            if(!kind)return;kind='';if(typeof panel.hidePopover==='function'&&panel.matches(':popover-open'))panel.hidePopover();panel.hidden=true;
            [...inputs,...triggers].forEach(n=>n.setAttribute('aria-expanded','false'));
            if(active===controller)active=null;if(focus&&opener?.isConnected)opener.focus({preventScroll:true});
        }
        function bounds(){const vv=window.visualViewport;let left=vv?.offsetLeft||0,top=vv?.offsetTop||0,right=left+(vv?.width||innerWidth),bottom=top+(vv?.height||innerHeight);
            if(owner){const r=owner.getBoundingClientRect();left=Math.max(left,r.left);right=Math.min(right,r.right);top=Math.max(top,r.top);bottom=Math.min(bottom,r.bottom);}return {left:left+8,right:right-8,top:top+8,bottom:bottom-8};}
        // Đủ chỗ thì hiện 2 tháng, màn hình hoặc hộp thoại hẹp thì 1 tháng.
        const fit=()=>{const b=bounds();return b.right-b.left>=TWO_MONTHS?2:1;};
        function position(){if(!kind)return;const b=bounds(),anchor=(kind==='date'?dateField:timeField).getBoundingClientRect();
            if(anchor.bottom<b.top||anchor.top>b.bottom){close(false);return;}
            const width=Math.max(0,Math.min(kind!=='date'?252:months===2?TWO_MONTHS:308,b.right-b.left));panel.style.width=width+'px';panel.style.maxHeight='none';
            const natural=panel.scrollHeight+2,below=b.bottom-anchor.bottom-6,above=anchor.top-b.top-6,useBelow=below>=natural||below>=above;
            // Không đủ chỗ ở cả trên lẫn dưới thì cho lịch đè lên ô nhập, để thấy trọn tháng.
            const height=Math.max(0,Math.min(natural,b.bottom-b.top));panel.style.maxHeight=height+'px';
            const left=Math.max(b.left,Math.min(anchor.left,b.right-width)),top=useBelow?anchor.bottom+6:anchor.top-6-height;
            panel.style.left=left+'px';panel.style.top=Math.max(b.top,Math.min(top,b.bottom-height))+'px';
        }
        function refit(){if(!kind)return;if(kind==='date'&&fit()!==months)calendar();else position();}
        function focusDay(key){panel.querySelectorAll('[data-date]').forEach(n=>n.tabIndex=n.dataset.date===key?0:-1);panel.querySelector(`[data-date="${key}"]`)?.focus({preventScroll:true});}
        function chooseDay(key){
            dateField.value=displayDate(key);if(!commit())return;
            // Chọn ngày xong mà chưa có giờ thì mở luôn bảng chọn giờ.
            if(mode==='datetime'&&!timeField.value){close(false);show('time',timeTrigger);}else close();
        }
        function arrow(step){
            const button=el('button','acp-nav',step<0?'‹':'›');button.type='button';button.dataset.nav=String(step);button.setAttribute('aria-label',step<0?'Tháng trước':'Tháng sau');
            const edge=dateKey(new Date(Date.UTC(viewYear,viewMonth+(step<0?0:months),step<0?0:1)));
            button.disabled=step<0?Boolean(limit('min'))&&edge<limit('min'):Boolean(limit('max'))&&edge>limit('max');
            button.addEventListener('click',()=>{const d=new Date(Date.UTC(viewYear,viewMonth+step,1));viewYear=d.getUTCFullYear();viewMonth=d.getUTCMonth();calendar(null,step);});
            return button;
        }
        function moveFocus(event,key){
            const deltas={ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7};const d=parseDate(key);
            if(event.key in deltas)d.setUTCDate(d.getUTCDate()+deltas[event.key]);else if(event.key==='Home')d.setUTCDate(d.getUTCDate()-d.getUTCDay());else if(event.key==='End')d.setUTCDate(d.getUTCDate()+6-d.getUTCDay());else return;
            event.preventDefault();const next=dateKey(d);if(d.getUTCFullYear()<1000||d.getUTCFullYear()>9999||!inRange(next))return;
            if(panel.querySelector(`[data-date="${next}"]`)){focusDay(next);return;}
            const back=next>key?months-1:0,view=new Date(Date.UTC(d.getUTCFullYear(),d.getUTCMonth()-back,1));viewYear=view.getUTCFullYear();viewMonth=view.getUTCMonth();calendar(next);
        }
        function calendar(focusKey=null,nav=null){
            months=fit();panel.replaceChildren();panel.classList.toggle('acp-panel--two',months===2);
            const selected=typedDate(dateField.value),now=today(),grid=el('div','acp-months');
            for(let index=0;index<months;index++){
                const first=new Date(Date.UTC(viewYear,viewMonth+index,1)),year=first.getUTCFullYear(),month=first.getUTCMonth(),total=new Date(Date.UTC(year,month+1,0)).getUTCDate();
                const block=el('div','acp-month'),heading=el('div','acp-heading'),title=el('strong','acp-title',`Tháng ${month+1} năm ${year}`);
                heading.append(index===0?arrow(-1):el('span'),title,index===months-1?arrow(1):el('span'));
                const week=el('div','acp-week');week.setAttribute('aria-hidden','true');['CN','T2','T3','T4','T5','T6','T7'].forEach(day=>week.append(el('span','',day)));
                const days=el('div','acp-days');days.setAttribute('role','group');days.setAttribute('aria-label',title.textContent);
                for(let i=0;i<first.getUTCDay();i++)days.append(el('span'));
                for(let n=1;n<=total;n++){
                    const key=`${year}-${pad(month+1)}-${pad(n)}`,button=el('button','acp-day',String(n));button.type='button';button.dataset.date=key;button.disabled=!inRange(key);button.tabIndex=-1;
                    button.setAttribute('aria-label',displayDate(key));button.setAttribute('aria-pressed',String(key===selected));if(key===now)button.setAttribute('aria-current','date');
                    button.addEventListener('click',()=>chooseDay(key));button.addEventListener('keydown',event=>moveFocus(event,key));days.append(button);
                }
                block.append(heading,week,days);grid.append(block);
            }
            const enabled=[...grid.querySelectorAll('.acp-day:not(:disabled)')];
            const tabStop=[focusKey,selected,now].map(key=>enabled.find(n=>n.dataset.date===key)).find(Boolean)||enabled[0];if(tabStop)tabStop.tabIndex=0;
            const footer=el('div','acp-footer'),current=el('button','','Hôm nay');current.type='button';current.disabled=!inRange(now);current.addEventListener('click',()=>chooseDay(today()));footer.append(current);
            if(!source.required)footer.append(clearButton('Xóa ngày'));
            footer.append(el('small','','Có thể gõ dd/mm/yyyy'));
            panel.append(grid,footer);position();if(focusKey)focusDay(focusKey);if(nav)panel.querySelector(`[data-nav="${nav}"]`)?.focus({preventScroll:true});
        }
        function clearButton(text){
            const button=el('button','acp-clear',text);button.type='button';
            button.addEventListener('click',()=>{inputs.forEach(input=>{input.value='';input.setCustomValidity('');});write('');close();});
            return button;
        }
        function timeChoice(){
            panel.replaceChildren();panel.classList.remove('acp-panel--two');panel.append(el('div','acp-time-title',label+' · 24 giờ'));const columns=el('div','acp-time-columns');
            for(const [unit,count,title] of [['hour',24,'Giờ'],['minute',60,'Phút']]){const column=el('div'),list=el('div','acp-time-list');column.append(el('div','acp-time-label',title));list.dataset.unit=unit;list.setAttribute('role','listbox');list.setAttribute('aria-label',title);
                for(let value=0;value<count;value++){const button=el('button','acp-time-option',pad(value));button.type='button';button.dataset.value=String(value);button.setAttribute('role','option');const selected=value===(unit==='hour'?stagedHour:stagedMinute);button.setAttribute('aria-selected',String(selected));button.tabIndex=selected?0:-1;
                    button.addEventListener('click',()=>{if(unit==='hour'){stagedHour=value;list.querySelectorAll('button').forEach(n=>{const on=+n.dataset.value===value;n.setAttribute('aria-selected',String(on));n.tabIndex=on?0:-1;});}else{stagedMinute=value;applyTime();}});
                    button.addEventListener('keydown',event=>{let next;if(event.key==='ArrowDown')next=(value+1)%count;else if(event.key==='ArrowUp')next=(value+count-1)%count;else if(event.key==='Home')next=0;else if(event.key==='End')next=count-1;else if(['ArrowLeft','ArrowRight'].includes(event.key)){event.preventDefault();columns.querySelector(`[data-unit="${unit==='hour'?'minute':'hour'}"] [tabindex="0"]`).focus();return;}else return;event.preventDefault();list.querySelectorAll('button').forEach(n=>n.tabIndex=+n.dataset.value===next?0:-1);list.querySelector(`[data-value="${next}"]`).focus();});list.append(button);}
                column.append(list);columns.append(column);}
            const footer=el('div','acp-footer'),done=el('button','','Xong');done.type='button';done.addEventListener('click',applyTime);if(!source.required)footer.append(clearButton('Xóa giờ'));footer.append(done);panel.append(columns,footer);position();
        }
        function applyTime(){timeField.value=pad(stagedHour)+':'+pad(stagedMinute)+(stagedSeconds?':'+stagedSeconds:'');commit();close();}
        function show(type,trigger,takeFocus=true){
            if(source.disabled)return;
            if(active)active.close(false);kind=type;opener=trigger;active=controller;panel.dataset.kind=type;panel.setAttribute('aria-label',(type==='date'?'Chọn ngày – ':'Chọn giờ – ')+label);panel.hidden=false;
            if(typeof panel.showPopover==='function')panel.showPopover();
            [type==='date'?dateField:timeField,type==='date'?dateTrigger:timeTrigger].forEach(n=>n.setAttribute('aria-expanded','true'));
            if(type==='date'){
                let start=typedDate(dateField.value)||today();
                if(limit('min')&&start<limit('min'))start=limit('min');if(limit('max')&&start>limit('max'))start=limit('max');
                const d=parseDate(start)||parseDate(today());viewYear=d.getUTCFullYear();viewMonth=d.getUTCMonth();
                // Tháng bên phải nằm ngoài giới hạn thì lùi một tháng để không phí chỗ.
                if(fit()===2&&limit('max')&&dateKey(new Date(Date.UTC(viewYear,viewMonth+1,1)))>limit('max'))viewMonth-=1;
                const view=new Date(Date.UTC(viewYear,viewMonth,1));viewYear=view.getUTCFullYear();viewMonth=view.getUTCMonth();
                calendar();if(takeFocus)focusDay(start);
            }else{
                const values=(validTime(timeField.value)?timeField.value:'00:00').split(':');stagedHour=+values[0];stagedMinute=+values[1];stagedSeconds=values[2]||'';timeChoice();
                panel.querySelectorAll('[aria-selected="true"]').forEach(n=>n.scrollIntoView({block:'nearest'}));if(takeFocus)panel.querySelector('[data-unit="hour"] [tabindex="0"]').focus({preventScroll:true});position();
            }
        }
        function toggle(type,trigger){if(kind===type)close();else show(type,trigger);}
        const controller={close,refit,contains:node=>panel.contains(node)||fields.contains(node)};

        // Trang đặt giá trị bằng code (sửa bản ghi, xóa bộ lọc) thì ô hiển thị cập nhật theo.
        Object.defineProperty(source,'value',{configurable:true,enumerable:true,get(){return nativeValue.get.call(this);},set(next){nativeValue.set.call(this,next);sync();}});
        source.focus=options=>inputs[0].focus(options);
        source.checkValidity=()=>inputs.every(input=>input.checkValidity());
        source.reportValidity=()=>inputs.every(input=>input.reportValidity());
        source.addEventListener('change',()=>{if(!committing)sync();});
        source.form?.addEventListener('reset',()=>{close(false);setTimeout(()=>{sync();mirror();},0);});
        owner?.addEventListener('close',()=>close(false));
        new MutationObserver(mirror).observe(source,{attributes:true,attributeFilter:['required','disabled','min','max','aria-invalid','aria-describedby']});
        sync();mirror();
    }

    const scan=node=>{if(node.matches?.(SELECTOR))mount(node);node.querySelectorAll?.(SELECTOR).forEach(mount);};
    document.addEventListener('pointerdown',event=>{if(active&&!active.contains(event.target))active.close(false);},true);
    document.addEventListener('focusin',event=>{if(active&&!active.contains(event.target))active.close(false);},true);
    document.addEventListener('keydown',event=>{if(active&&event.key==='Escape'){event.preventDefault();event.stopPropagation();active.close();}},true);
    let frame=0;const reposition=event=>{if(!active||frame||event?.target?.closest?.('.acp-panel'))return;frame=requestAnimationFrame(()=>{frame=0;active?.refit();});};
    document.addEventListener('scroll',reposition,true);window.addEventListener('resize',reposition);window.visualViewport?.addEventListener('resize',reposition);
    scan(document);
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>scan(document));
    new MutationObserver(records=>records.forEach(record=>record.addedNodes.forEach(node=>{if(node.nodeType===1)scan(node);}))).observe(document.documentElement,{childList:true,subtree:true});
})();
</script>
@endonce
