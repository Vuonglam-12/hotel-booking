// In-process checks of the actual picker script; no browser, child processes, network or application DB writes.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.resolve(__dirname, '../..');
const source = fs.readFileSync(path.join(root, 'public/js/flight-airport-picker.js'), 'utf8');
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'docs/data/flight-airports-2026-11-27.json'), 'utf8'));
const fixture = [
    { id:1, code:'HAN', name:'Sân bay quốc tế Nội Bài', city:'Hà Nội', timezone:'Asia/Bangkok', country_code:'VN',country_name:'Việt Nam' },
    { id:2, code:'SGN', name:'Sân bay quốc tế Tân Sơn Nhất', city:'TP.HCM', timezone:'Asia/Ho_Chi_Minh', country_code:'VN',country_name:'Việt Nam' },
    ...manifest.airports.map((row,index) => ({ ...row.data, id:index+3, country_code:'VN',country_name:'Việt Nam' }))
];
const international = JSON.parse(fs.readFileSync(path.join(root,'docs/data/flight-airports-international-2026-11-27.json'),'utf8')).airports
    .map((row,index)=>({...row.data,id:index+23,country_code:row.country_code,country_name:row.country_name}));
let checks = 0;
function check(name, run) { run(); checks++; process.stdout.write('PASS '+name+'\n'); }
const plain = value => JSON.parse(JSON.stringify(value));
const modelWindow = {};
vm.runInNewContext(source, { window:modelWindow });
const model = modelWindow.AngelFlightAirportData, airports = model.prepare(fixture);
check('Vietnamese accents, punctuation and D/d normalize consistently', () => assert.equal(model.normalize('  Đà-NẴNG  '), 'da nang'));
for (const [query,code] of [['da nang','DAD'],['danang','DAD'],['DAD','DAD'],['sài gòn','SGN'],['SGN','SGN'],['TP HCM','SGN'],['tan son nhat','SGN'],['hanoi','HAN'],['noi bai','HAN'],['nha trang','CXR'],['lien khuong','DLI'],['quang ninh','VDO'],['dien bien','DIN'],['condao','VCS'],['donghoi','VDH'],['buonmathuot','BMV']]) {
    check('Search '+query+' resolves '+code, () => assert.equal(model.match(airports,query)[0].code,code));
}
check('Multiple query words may include both airport code and city', () => assert.equal(model.match(airports,'Đà Nẵng DAD')[0].code,'DAD'));
check('No results remain empty without accepting a free-text airport', () => assert.equal(model.match(airports,'a city that is not in the catalog').length,0));
check('Malformed and duplicate airport metadata cannot add selectable options', () => assert.equal(model.prepare([...fixture,null,{ id:999, code:'?X', name:'bad',city:'bad' },fixture[0]]).length,22));
check('History excludes removed airports, duplicates and invalid entries', () => assert.deepEqual(plain(model.recentCodes(['XXX','SGN','SGN',{},'HAN'],airports)),['SGN','HAN']));
check('History has a six-airport limit and preserves actual selection order', () => assert.deepEqual(plain(model.recentCodes(airports.map(row=>row.code),airports)),airports.slice(0,6).map(row=>row.code)));
check('Non-array history cannot break the picker', () => assert.deepEqual(plain(model.recentCodes('SGN',airports)),[]));
check('22 catalog airports produce 42 distinct hub suggestions with no same-airport route', () => {
    const routes = [...model.routeItems(airports,'HAN'),...model.routeItems(airports,'SGN')];
    assert.equal(routes.length,42);
    assert.equal(new Set(routes.map(row=>row.origin.code+'-'+row.destination.code)).size,42);
    assert.ok(routes.every(row=>row.origin.id!==row.destination.id && fixture.some(airport=>airport.id===row.destination.id)));
    assert.equal(model.routeItems(airports,'XXX').length,0);
});
check('Choosing a destination equal to the origin clears the origin for an explicit new selection', () => assert.deepEqual(plain(model.destinationValues('1','2',1)),{ origin:'',destination:'1' }));

function screen(privateStorage = false, withTransport = false, rows = fixture) {
    const nodes = new Map(), stored = new Map([['unrelated-preference','keep']]);
    const document = { activeElement:null, handlers:{} };
    class Node {
        constructor() { this.children=[]; this.dataset={}; this.attrs={}; this.handlers={}; this.value=''; this.hidden=false; this.disabled=false; this.classes=new Set(); this.classList={ toggle:(name,on)=>on?this.classes.add(name):this.classes.delete(name) }; }
        set textContent(text) { this.text=String(text); this.children=[]; }
        get textContent() { return (this.text || '')+this.children.map(child=>child.textContent).join(''); }
        append(...children) { children.forEach(child=>{ child.parentElement=this; this.children.push(child); }); }
        replaceChildren(...children) { this.children=[]; this.append(...children); }
        setAttribute(key,value) { this.attrs[key]=String(value); }
        getAttribute(key) { return this.attrs[key] ?? null; }
        removeAttribute(key) { delete this.attrs[key]; }
        addEventListener(type,handler) { (this.handlers[type] ||= []).push(handler); }
        dispatchEvent(event) {
            event.target ||= this;
            event.preventDefault ||= ()=>{ event.defaultPrevented=true; };
            event.stopPropagation ||= ()=>{ event.stopped=true; };
            (this.handlers[event.type] || []).forEach(handler=>handler(event));
            if (event.bubbles && !event.stopped && this.parentElement) this.parentElement.dispatchEvent(event);
        }
        emit(type, props={}) { this.dispatchEvent({ type,bubbles:true,...props }); }
        click() { if (!this.disabled) this.emit('click'); }
        focus() { document.activeElement=this; }
        scrollIntoView() {}
        contains(node) { return node===this || this.children.some(child=>child.contains(node)); }
        matches(selector) {
            const key = selector.includes('popular-destination') ? 'popularDestination' : selector.includes('popular-tab') ? 'popularTab' : 'airportId';
            return this.dataset[key]!==undefined && (!selector.includes(':not(:disabled)') || !this.disabled);
        }
        closest(selector) { return this.matches(selector) ? this : this.parentElement?.closest(selector); }
        querySelectorAll(selector) { return this.children.flatMap(child=>[...(child.matches(selector)?[child]:[]),...child.querySelectorAll(selector)]); }
        querySelector(selector) { return get(selector); }
    }
    function get(selector) { if (!nodes.has(selector)) nodes.set(selector,new Node()); return nodes.get(selector); }
    document.createElement=()=>new Node();
    document.getElementById=id=>get('#'+id);
    document.addEventListener=(type,handler)=>{ (document.handlers[type] ||= []).push(handler); };
    document.emit=(type,event)=>{ (document.handlers[type] || []).forEach(handler=>handler({preventDefault(){},...event})); };
    const page=new Node(),form=new Node(),native={ origin:new Node(), destination:new Node() };
    document.querySelector=()=>page;
    page.dataset.transport='flights'; nodes.set('[data-transport-form]',form);
    for (const [name,value] of Object.entries({ adults:'2',children:'1',infants:'0',passengers:'3',journey_type:'round-trip',departure:'2030-12-10',return_date:'2030-12-15',cabin:'Phổ thông' })) {
        native[name]=new Node(); native[name].value=value; native[name].id='flight-'+name;
    }
    for (const side of ['origin','destination']) {
        native[side].id='flight-'+side;
        Object.defineProperty(native[side],'selectedOptions',{ get:()=>[{dataset:{timezone:rows.find(row=>String(row.id)===native[side].value)?.timezone || 'Asia/Ho_Chi_Minh'}}] });
    }
    get('#flight-guests-panel').hidden=true;
    const host=get('[data-airport-route]'), panel=get('[data-airport-panel]');
    form.elements={ namedItem:name=>native[name] };
    page.append(form); form.append(host); host.append(native.origin,native.destination,get('[data-airport-side="origin"]'),get('[data-airport-side="destination"]'),panel);
    panel.hidden=true;
    panel.append(get('#flight-airport-query'),get('#flight-airport-options'));
    const popular=get('[data-flight-popular]'); popular.append(get('[data-popular-items]'));
    for (const tab of ['destinations','HAN','SGN']) { const button=get('tab-'+tab); button.dataset.popularTab=tab; popular.append(button); }
    let changes=0, beforeOpen=0;
    form.addEventListener('change',()=>{ changes++; });
    let calendarOptions;
    const window={ matchMedia:()=>({matches:false}),createAngelTransportDatePicker:options=>{calendarOptions=options;return {sync(){},close(){}};} };
    const context=vm.createContext({ window,document,localStorage:{
        getItem:key=>{ if(privateStorage)throw Error('Storage unavailable'); return stored.get(key)??null; },
        setItem:(key,value)=>{ if(privateStorage)throw Error('Storage unavailable'); stored.set(key,value); }, removeItem:key=>stored.delete(key)
    }, Event:class { constructor(type,options) { this.type=type; Object.assign(this,options); } },CustomEvent:class {constructor(type,options){this.type=type;Object.assign(this,options);}},setTimeout });
    vm.runInContext(source,context);
    let picker;
    if (withTransport) {
        vm.runInContext(fs.readFileSync(path.join(root,'public/js/customer-transport.js'),'utf8'),context);
        picker=page.angelAirportPicker;
    } else picker=window.createAngelFlightAirportPicker({ page,form,beforeOpen:()=>{ beforeOpen++; } });
    picker.setAirports(rows);
    const search=text=>{ const input=get('#flight-airport-query'); input.value=text; input.emit('input'); };
    const key=value=>get('#flight-airport-query').emit('keydown',{key:value});
    return { get,native,picker,search,key,stored,document,panel,form,calendarOptions:()=>calendarOptions,changes:()=>changes, beforeOpen:()=>beforeOpen };
}
const ui=screen();
check('Metadata enables both controls and renders 22 popular destinations',()=>{
    assert.equal(ui.get('[data-airport-side="origin"]').disabled,false);
    assert.equal(ui.get('[data-popular-items]').children.length,22);
});
check('Selecting by keyboard commits the catalog ID and updates the route label',()=>{
    ui.get('[data-airport-side="origin"]').click(); ui.search('sai gon'); ui.key('Enter');
    assert.equal(ui.native.origin.value,'2'); assert.equal(ui.get('#flight-origin-city').textContent,'TP.HCM');
    assert.equal(ui.panel.hidden,true); assert.equal(ui.changes(),1); assert.equal(ui.beforeOpen(),1);
});
check('Typing a query leaves the committed route and previous form state alone',()=>{
    ui.get('[data-airport-side="destination"]').click(); ui.search('SGN');
    assert.equal(ui.changes(),1); assert.equal(ui.native.origin.value,'2');
});
check('The selected opposite airport is disabled and Enter cannot commit it',()=>{
    ui.key('Enter'); assert.equal(ui.native.destination.value,''); assert.equal(ui.panel.hidden,false);
    const rows=ui.get('#flight-airport-options').querySelectorAll('[data-airport-id]');
    assert.equal(rows.length,1); assert.equal(rows[0].disabled,true);
});
check('Another valid destination can be chosen without replacing the origin',()=>{
    ui.search('Da Nang'); ui.key('Enter');
    assert.equal(ui.native.origin.value,'2'); assert.equal(ui.native.destination.value,String(fixture.find(row=>row.code==='DAD').id));
});
check('Empty results do not submit and Escape restores the opener',()=>{
    ui.get('[data-airport-side="origin"]').click(); ui.search('nowhere'); ui.key('Enter');
    assert.equal(ui.get('[data-airport-empty]').hidden,false); assert.equal(ui.native.origin.value,'2');
    ui.key('Escape'); assert.equal(ui.panel.hidden,true); assert.equal(ui.document.activeElement,ui.get('[data-airport-side="origin"]'));
});
check('Clicking outside closes the airport panel',()=>{
    ui.get('[data-airport-side="origin"]').click(); ui.document.emit('click',{target:{}}); assert.equal(ui.panel.hidden,true);
});
check('Hub tabs render 21 actionable routes and set both real airport IDs',()=>{
    ui.get('tab-HAN').click(); const items=ui.get('[data-popular-items]').children; assert.equal(items.length,21);
    items[0].click(); assert.equal(ui.native.origin.value,'1'); assert.equal(ui.native.destination.value,'2');
    assert.equal(ui.document.activeElement,ui.get('#flight-departure-toggle'));
});
check('Popular destination equal to the origin requires a different origin',()=>{
    ui.get('tab-destinations').click(); ui.get('[data-popular-items]').children.find(item=>item.dataset.popularDestination==='HAN').click();
    assert.equal(ui.native.origin.value,''); assert.equal(ui.native.destination.value,'1');
    assert.equal(ui.document.activeElement,ui.get('[data-airport-side="origin"]'));
});
check('History is real selection history and clearing it preserves unrelated storage',()=>{
    assert.ok(JSON.parse(ui.stored.get('angel.flight.airports.v1')).includes('HAN'));
    ui.get('[data-airport-side="origin"]').click(); ui.get('[data-airport-clear-history]').click();
    assert.equal(ui.stored.has('angel.flight.airports.v1'),false); assert.equal(ui.stored.get('unrelated-preference'),'keep');
});
check('Storage restrictions do not stop selection or rendering',()=>{
    const privateUi=screen(true); privateUi.get('[data-airport-side="origin"]').click(); privateUi.search('HAN'); privateUi.key('Enter');
    assert.equal(privateUi.native.origin.value,'1');
});
const flow=screen(false,true);
check('The existing swap handler updates visible airports and preserves dates, cabin and guest groups',()=>{
    flow.native.origin.value='1'; flow.native.destination.value='2'; flow.form.emit('change');
    const values=()=>['departure','return_date','adults','children','infants','cabin','journey_type'].map(name=>flow.native[name].value);
    const before=values(); flow.get('[data-swap-route]').click();
    assert.equal(flow.native.origin.value,'2'); assert.equal(flow.native.destination.value,'1');
    assert.equal(flow.get('#flight-origin-city').textContent,'TP.HCM'); assert.equal(flow.get('#flight-destination-city').textContent,'Hà Nội');
    assert.deepEqual(values(),before);
});
check('Airport and guest pickers close each other through the real transport integration',()=>{
    flow.get('[data-airport-side="origin"]').click(); assert.equal(flow.panel.hidden,false);
    flow.get('#flight-guests').click(); assert.equal(flow.panel.hidden,true); assert.equal(flow.get('#flight-guests-panel').hidden,false);
    flow.get('[data-airport-side="origin"]').click(); assert.equal(flow.get('#flight-guests-panel').hidden,true); assert.equal(flow.panel.hidden,false);
});
check('Opening the existing calendar closes the airport picker through its beforeOpen hook',()=>{
    flow.calendarOptions().beforeOpen(); assert.equal(flow.panel.hidden,true);
});
const world=model.prepare([...fixture,...international]);
for(const [query,codes] of [['tokyo',['HND','NRT']],['nhat ban',['HND','NRT']],['han quoc',['ICN']],['seoul',['ICN']],['thuong hai',['PVG']],['shanghai',['PVG']],['pudong',['PVG']],['NRT',['NRT']]]) {
    check('International query '+query+' finds the correct catalog airports',()=>assert.deepEqual(plain(model.match(world,query).map(row=>row.code).sort()),codes));
}
check('Country captions identify Japan, Korea and China without defaulting to Vietnam',()=>{
    for(const airport of international) { assert.ok(model.locationLabel(airport).endsWith(airport.country_name)); assert.ok(!model.locationLabel(airport).includes('Việt Nam')); }
    assert.equal(model.locationLabel({city:'Unknown city'}),'Unknown city');
});
const internationalUi=screen(false,false,[...fixture,...international]);
check('Foreign airports appear in a separate international group while domestic popular suggestions remain 22 and 42',()=>{
    internationalUi.get('[data-airport-side="origin"]').click();
    assert.match(internationalUi.get('#flight-airport-options').textContent,/Điểm đến quốc tế/);
    assert.equal(internationalUi.get('[data-popular-items]').children.length,22);
    for(const hub of ['HAN','SGN']) {
        internationalUi.get('tab-'+hub).click();
        const items=internationalUi.get('[data-popular-items]').children; assert.equal(items.length,21);
        assert.ok(items.every(item=>!international.some(airport=>airport.code===item.dataset.popularDestination)));
    }
    assert.equal(model.domesticAirports(world).length,22);
});
check('Tokyo airport choices display the right country and select distinct real airport IDs',()=>{
    internationalUi.search('NRT'); assert.match(internationalUi.get('#flight-airport-options').textContent,/Tokyo, Nhật Bản/);
    assert.doesNotMatch(internationalUi.get('#flight-airport-options').textContent,/Việt Nam/);
    internationalUi.key('Enter'); assert.equal(internationalUi.native.origin.value,'23');
    internationalUi.get('[data-airport-side="destination"]').click(); internationalUi.search('HND'); internationalUi.key('Enter');
    assert.equal(internationalUi.native.destination.value,'24'); assert.equal(internationalUi.native.origin.value,'23');
});
process.stdout.write('Completed '+checks+' airport picker checks.\n');
