(() => {
    'use strict';
    const priority = ['HAN','SGN','DAD','PQC','CXR','DLI','HUI','HPH','VCA','UIH','VII','BMV','VCS','VDH','THD','VCL','PXU','TBB','VDO','DIN','VKG','CAH'];
    const aliases = {
        HAN:'ha noi hanoi noi bai', SGN:'sai gon saigon ho chi minh hochiminh hcm tphcm tp hcm tan son nhat',
        DAD:'da nang danang', CXR:'nha trang nhatrang cam ranh khanh hoa', PQC:'phu quoc phuquoc',
        DLI:'da lat dalat lien khuong lam dong', HUI:'hue phu bai', HPH:'hai phong haiphong cat bi',
        VCA:'can tho cantho tra noc', UIH:'quy nhon quinhon quynhon phu cat', BMV:'buon ma thuot ban me thuot dak lak',
        VCS:'con dao condao', VDO:'van don quang ninh ha long halong', THD:'tho xuan thanh hoa', DIN:'dien bien dien bien phu',
        VCL:'chu lai chulai quang nam', TBB:'tuy hoa phu yen', PXU:'pleiku gia lai', VKG:'rach gia kien giang',
        NRT:'tokyo narita nhat ban japan', HND:'tokyo haneda nhat ban japan',
        ICN:'seoul incheon inchon han quoc south korea', PVG:'thuong hai shanghai pudong pho dong trung quoc china'
    };
    const normalize = value => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g,'d').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
    const prepare = rows => {
        const seen = new Set();
        return (Array.isArray(rows) ? rows : []).filter(row => {
            if (!row || !Number.isSafeInteger(Number(row.id)) || Number(row.id) < 1 || !/^[A-Z]{3}$/.test(row.code) || typeof row.name !== 'string' || typeof row.city !== 'string' || seen.has(row.code)) return false;
            seen.add(row.code); return true;
        }).map(row => ({ ...row, id:Number(row.id) })).sort((a,b) => {
            const rank = airport => priority.includes(airport.code) ? priority.indexOf(airport.code) : priority.length;
            return rank(a) - rank(b) || a.city.localeCompare(b.city,'vi') || a.code.localeCompare(b.code);
        });
    };
    const match = (airports, query) => {
        const text = normalize(query), words = text.split(' ').filter(Boolean);
        const countryMatches = text ? airports.filter(airport => normalize(airport.country_name).replace(/ /g,'') === text.replace(/ /g,'')) : [];
        if (countryMatches.length) return countryMatches;
        return airports.filter(airport => {
            const index = normalize(`${airport.code} ${airport.city} ${airport.name} ${airport.country_name || ''} ${aliases[airport.code] || ''}`);
            return words.every(word => index.includes(word) || index.replace(/ /g,'').includes(word));
        })
            .sort((a,b) => Number(b.code.toLowerCase() === text) - Number(a.code.toLowerCase() === text));
    };
    const recentCodes = (stored, airports) => {
        const valid = new Set(airports.map(airport => airport.code));
        return [...new Set((Array.isArray(stored) ? stored : []).filter(code => typeof code === 'string' && valid.has(code)))].slice(0,6);
    };
    const routeItems = (airports, hub) => {
        const origin = airports.find(airport => airport.code === hub);
        return origin ? airports.filter(airport => airport.code !== hub).map(destination => ({ origin, destination })) : [];
    };
    const destinationValues = (origin, destination, next) => ({ origin:String(origin) === String(next) ? '' : String(origin || ''), destination:String(next) });
    const domesticAirports = airports => airports.filter(airport => airport.country_code === 'VN');
    const locationLabel = airport => [airport.city,airport.country_name].filter(Boolean).join(', ');
    window.AngelFlightAirportData = { normalize, prepare, match, recentCodes, routeItems, destinationValues, domesticAirports, locationLabel };

    window.createAngelFlightAirportPicker = ({ page, form, beforeOpen }) => {
        const $ = selector => page.querySelector(selector);
        const host = $('[data-airport-route]'), panel = $('[data-airport-panel]');
        const query = $('#flight-airport-query'), list = $('#flight-airport-options');
        const native = { origin:form.elements.namedItem('origin'), destination:form.elements.namedItem('destination') };
        const toggles = Object.fromEntries(Object.keys(native).map(side => [side,$(`[data-airport-side="${side}"]`)]));
        const popular = $('[data-flight-popular]'), popularItems = $('[data-popular-items]');
        const storageKey = 'angel.flight.airports.v1';
        const plane = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m17 21-5-9-9-5 1-2 9 2 4-4a2.8 2.8 0 0 1 4 4l-4 4 2 9-2 1Z"/></svg>';
        let airports = [], recent = [], side = 'origin', active = -1, tab = 'destinations';
        const element = (tag, className, text) => {
            const node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== undefined) node.textContent = text;
            return node;
        };
        function readHistory() {
            try { recent = recentCodes(JSON.parse(localStorage.getItem(storageKey) || '[]'), airports); }
            catch { recent = []; }
        }
        function remember(code) {
            recent = recentCodes([code,...recent], airports);
            try { localStorage.setItem(storageKey,JSON.stringify(recent)); } catch {}
        }
        function sync() {
            for (const name of Object.keys(native)) {
                const airport = airports.find(item => String(item.id) === native[name].value);
                $(`#flight-${name}-city`).textContent = airport?.city || (name === 'origin' ? 'Bạn bay từ đâu?' : 'Bạn muốn đến đâu?');
                $(`#flight-${name}-caption`).textContent = airport?.name || 'Thành phố hoặc sân bay';
                const code = $(`[data-airport-code="${name}"]`);
                code.textContent = airport?.code || ''; code.hidden = !airport;
                toggles[name].title = airport ? `${airport.name} (${airport.code})` : 'Chọn sân bay';
                toggles[name].disabled = airports.length < 2;
            }
            if (!panel.hidden) render();
        }
        function close(restoreFocus = false) {
            if (panel.hidden) return;
            panel.hidden = true; query.setAttribute('aria-expanded','false'); query.removeAttribute('aria-activedescendant');
            Object.values(toggles).forEach(button => button.setAttribute('aria-expanded','false'));
            if (restoreFocus) { toggles[side].focus({ preventScroll:true }); toggles[side].scrollIntoView({ block:'nearest', behavior:'auto' }); }
        }
        function options() { return [...list.querySelectorAll('[data-airport-id]:not(:disabled)')]; }
        function activate(index, scroll = false) {
            const buttons = options();
            active = buttons.length ? Math.max(0, Math.min(index, buttons.length - 1)) : -1;
            list.querySelectorAll('[data-airport-id]').forEach(button => button.classList.toggle('is-active',button === buttons[active]));
            if (active < 0) query.removeAttribute('aria-activedescendant');
            else { query.setAttribute('aria-activedescendant',buttons[active].id); if (scroll) buttons[active].scrollIntoView({ block:'nearest' }); }
        }
        function render() {
            list.replaceChildren(); active = -1;
            const matches = match(airports,query.value), searching = Boolean(normalize(query.value));
            const remembered = !searching ? recent.map(code => airports.find(airport => airport.code === code)).filter(Boolean) : [];
            const remaining = matches.filter(airport => !recent.includes(airport.code));
            const groups = searching ? [['Kết quả tìm kiếm',matches]] : [
                ['Bạn vừa chọn',remembered], ['Các sân bay tại Việt Nam',domesticAirports(remaining)],
                ['Điểm đến quốc tế',remaining.filter(airport => airport.country_code && airport.country_code !== 'VN')],
                ['Các sân bay khác',remaining.filter(airport => !airport.country_code)]
            ];
            let count = 0;
            for (const [label,items] of groups) {
                if (!items.length) continue;
                const group = element('div'); group.setAttribute('role','group'); group.setAttribute('aria-label',label);
                const heading = element('p','flight-airport-group-title',label); heading.setAttribute('aria-hidden','true'); group.append(heading);
                for (const airport of items) {
                    const button = element('button','flight-airport-option'); button.type = 'button'; button.tabIndex = -1;
                    button.id = `flight-airport-option-${count++}`; button.dataset.airportId = String(airport.id); button.setAttribute('role','option');
                    button.disabled = String(airport.id) === native[side === 'origin' ? 'destination' : 'origin'].value;
                    button.setAttribute('aria-selected',String(String(airport.id) === native[side].value));
                    button.setAttribute('aria-disabled',String(button.disabled));
                    const icon = element('span'); icon.innerHTML = plane;
                    const copy = element('span','flight-airport-option-copy'), title = element('span','flight-airport-option-title',airport.name);
                    title.append(element('small','',airport.code)); copy.append(title,element('small','',`${locationLabel(airport)}${button.disabled ? ' · Đã chọn ở chiều đối diện' : ''}`));
                    button.append(icon,copy);
                    if (String(airport.id) === native[side].value) { const mark = element('span','flight-airport-option-check','✓'); mark.setAttribute('aria-hidden','true'); button.append(mark); }
                    group.append(button);
                }
                list.append(group);
            }
            $('[data-airport-empty]').hidden = matches.length > 0;
            $('[data-airport-count]').textContent = `${matches.length} sân bay`;
            $('[data-airport-clear-history]').hidden = recent.length === 0;
            activate(0);
        }
        function open(name) {
            if (toggles[name].disabled) return;
            beforeOpen(); side = name; query.value = ''; panel.hidden = false;
            $('#flight-airport-panel-title').textContent = name === 'origin' ? 'Bạn khởi hành từ đâu?' : 'Bạn muốn bay đến đâu?';
            list.setAttribute('aria-label',name === 'origin' ? 'Chọn sân bay đi' : 'Chọn sân bay đến');
            Object.entries(toggles).forEach(([key,button]) => button.setAttribute('aria-expanded',String(key === name)));
            query.setAttribute('aria-expanded','true'); render(); query.focus({ preventScroll:true });
            panel.scrollIntoView({ block:'nearest', behavior:'auto' });
        }
        function commit(values) {
            const changed = [];
            Object.entries(values).forEach(([key,value]) => {
                if (!Object.hasOwn(native,key)) return;
                if (value !== '' && !airports.some(airport => String(airport.id) === String(value))) return;
                if (native[key].value !== String(value)) { native[key].value = String(value); changed.push(native[key]); }
            });
            close();
            changed.forEach(control => control.dispatchEvent(new Event('change',{ bubbles:true })));
            sync();
        }
        Object.entries(toggles).forEach(([name,button]) => button.addEventListener('click',() => {
            if (!panel.hidden && side === name) close(true); else open(name);
        }));
        query.addEventListener('input',event => { event.stopPropagation(); render(); });
        query.addEventListener('keydown',event => {
            if (event.isComposing) return;
            if (['ArrowDown','ArrowUp','Home','End','Enter','Escape'].includes(event.key)) event.preventDefault();
            if (event.key === 'ArrowDown') activate(active + 1,true);
            else if (event.key === 'ArrowUp') activate(active - 1,true);
            else if (event.key === 'Home') activate(0,true);
            else if (event.key === 'End') activate(options().length - 1,true);
            else if (event.key === 'Enter') options()[active]?.click();
            else if (event.key === 'Escape') { event.stopPropagation(); close(true); }
        });
        list.addEventListener('click',event => {
            const button = event.target.closest('[data-airport-id]');
            if (!button || button.disabled) return;
            const airport = airports.find(item => item.id === Number(button.dataset.airportId));
            if (!airport) return;
            remember(airport.code); commit({ [side]:String(airport.id) }); toggles[side].focus({ preventScroll:true }); toggles[side].scrollIntoView({ block:'nearest', behavior:'auto' });
        });
        $('[data-airport-close]').addEventListener('click',() => close(true));
        $('[data-airport-clear]').addEventListener('click',() => { commit({ [side]:'' }); toggles[side].focus({ preventScroll:true }); });
        $('[data-airport-clear-history]').addEventListener('click',() => {
            recent = []; try { localStorage.removeItem(storageKey); } catch {}
            render(); query.focus({ preventScroll:true });
        });
        document.addEventListener('click',event => { if (!panel.hidden && !host.contains(event.target)) close(); });
        document.addEventListener('keydown',event => { if (event.key === 'Escape' && !panel.hidden) { event.preventDefault(); close(true); } });
        host.addEventListener('focusout',() => setTimeout(() => { if (!host.contains(document.activeElement)) close(); },0));
        form.addEventListener('change',sync);
        form.addEventListener('submit',() => close());

        function renderPopular() {
            popularItems.replaceChildren();
            const domestic = domesticAirports(airports);
            const items = tab === 'destinations' ? domestic.map(destination => ({ destination })) : routeItems(domestic,tab);
            items.forEach(({ origin,destination }) => {
                const button = element('button','flight-popular-item'); button.type = 'button';
                button.dataset.popularDestination = destination.code;
                if (origin) button.dataset.popularOrigin = origin.code;
                button.append(element('span','',origin ? `${origin.city} → ${destination.city}` : `Vé máy bay đi ${destination.city}`),
                    element('small','',origin ? `${origin.code}–${destination.code}` : destination.code));
                button.title = origin ? `Điền hành trình ${origin.code} → ${destination.code}` : destination.name;
                popularItems.append(button);
            });
            popular.querySelectorAll('[data-popular-tab]').forEach(button => {
                const selected = button.dataset.popularTab === tab;
                button.setAttribute('aria-selected',String(selected)); button.tabIndex = selected ? 0 : -1;
                button.disabled = button.dataset.popularTab !== 'destinations' && !airports.some(airport => airport.code === button.dataset.popularTab);
            });
            $('#flight-popular-panel').setAttribute('aria-labelledby',`flight-popular-tab-${tab}`);
            $('[data-flight-popular-count]').textContent = tab === 'destinations' ? `${items.length} điểm đến` : `${items.length} gợi ý hành trình`;
        }
        popular.querySelectorAll('[data-popular-tab]').forEach(button => {
            button.addEventListener('click',() => { tab = button.dataset.popularTab; renderPopular(); });
            button.addEventListener('keydown',event => {
                const tabs = [...popular.querySelectorAll('[data-popular-tab]')].filter(item => !item.disabled);
                let index = tabs.indexOf(button);
                if (event.key === 'ArrowRight') index = (index + 1) % tabs.length;
                else if (event.key === 'ArrowLeft') index = (index + tabs.length - 1) % tabs.length;
                else if (event.key === 'Home') index = 0;
                else if (event.key === 'End') index = tabs.length - 1;
                else return;
                event.preventDefault(); tabs[index].click(); tabs[index].focus({ preventScroll:true });
            });
        });
        popularItems.addEventListener('click',event => {
            const button = event.target.closest('[data-popular-destination]'); if (!button) return;
            const destination = airports.find(airport => airport.code === button.dataset.popularDestination);
            const origin = airports.find(airport => airport.code === button.dataset.popularOrigin);
            if (!destination) return;
            commit(origin ? { origin:String(origin.id), destination:String(destination.id) } : destinationValues(native.origin.value,native.destination.value,destination.id));
            if (origin) remember(origin.code); remember(destination.code);
            $('[data-popular-status]').textContent = `Đã chọn ${origin ? origin.city + ' đến ' : 'điểm đến '}${destination.city}. Chọn ngày và tìm chuyến bay.`;
            $('#transport-planner').scrollIntoView({ behavior:'auto', block:'start' });
            (native.origin.value ? $('#flight-departure-toggle') : toggles.origin).focus({ preventScroll:true });
        });
        return {
            close,
            setAirports(rows) {
                airports = prepare(rows); readHistory(); sync(); popular.hidden = domesticAirports(airports).length === 0; renderPopular();
            }
        };
    };
})();
