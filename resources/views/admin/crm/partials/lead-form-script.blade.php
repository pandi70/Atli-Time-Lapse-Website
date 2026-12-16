<script>
(function () {
    // Repeatable model rows: renumber names so items[0], items[1]… stay contiguous.
    const rows = document.getElementById('itemRows');
    const renumber = () => rows.querySelectorAll('[data-item-row]').forEach((row, i) => {
        row.querySelectorAll('[name^="items["]').forEach((el) => { el.name = el.name.replace(/^items\[\d+\]/, `items[${i}]`); });
    });
    document.querySelector('[data-add-item]')?.addEventListener('click', () => {
        const first = rows.querySelector('[data-item-row]');
        const copy = first.cloneNode(true);
        copy.querySelectorAll('select').forEach((s) => { s.value = ''; });
        copy.querySelectorAll('input[type=number]').forEach((n) => { n.value = 1; });
        copy.querySelectorAll('input[type=checkbox]').forEach((c) => { c.checked = false; });
        rows.appendChild(copy);
        renumber();
    });
    rows.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-remove-item]');
        if (!btn) return;
        if (rows.querySelectorAll('[data-item-row]').length > 1) { btn.closest('[data-item-row]').remove(); renumber(); }
    });

    // Contact name: suggest existing customers; picking one fills the form with their saved details,
    // so the new lead is linked to that customer. Anything else is treated as a new customer.
    (function () {
        const wrap = document.querySelector('[data-customer-lookup]');
        if (!wrap) return;
        const input = document.getElementById('c_name');
        const list = document.getElementById('customerList');
        const note = document.getElementById('customerNote');
        const defaultNote = note.textContent;
        const fields = {
            designation: 'c_designation', mobile: 'c_mobile', email: 'c_email', company: 'co_name',
            gstin: 'co_gstin', pincode: 'pincode', state_id: 'state_id', city: 'city',
        };
        let results = [], active = -1, timer = null, controller = null, picked = null;

        const close = () => { list.hidden = true; list.innerHTML = ''; active = -1; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); };
        const setNote = (html, ok) => { note.innerHTML = html; note.classList.toggle('ac-picked', !!ok); };
        const escapeHtml = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function render(term) {
            list.innerHTML = '';
            results.forEach((r, i) => {
                const item = document.createElement('div');
                item.className = 'ac-item'; item.id = 'customer-opt-' + i; item.setAttribute('role', 'option');
                const main = document.createElement('div'); main.className = 'ac-main';
                main.innerHTML = `<strong>${escapeHtml(r.name)}</strong> <span class="muted">· ${escapeHtml(r.company)}</span>`;
                const sub = document.createElement('div'); sub.className = 'ac-sub';
                sub.textContent = [r.mobile, r.email, [r.city, r.state].filter(Boolean).join(', '), r.status].filter(Boolean).join(' · ');
                item.append(main, sub);
                item.addEventListener('mousedown', (e) => { e.preventDefault(); choose(i); });
                list.appendChild(item);
            });
            const add = document.createElement('div');
            add.className = 'ac-item ac-new'; add.id = 'customer-opt-new'; add.setAttribute('role', 'option');
            add.innerHTML = `<i class="fas fa-user-plus" aria-hidden="true"></i> New customer: <strong>${escapeHtml(term)}</strong>`;
            add.addEventListener('mousedown', (e) => { e.preventDefault(); chooseNew(); });
            list.appendChild(add);
            list.style.top = (input.offsetTop + input.offsetHeight + 4) + 'px';
            list.hidden = false; input.setAttribute('aria-expanded', 'true'); highlight(-1);
        }

        function highlight(i) {
            const items = [...list.querySelectorAll('.ac-item')];
            active = Math.max(-1, Math.min(i, items.length - 1));
            items.forEach((el, n) => el.setAttribute('aria-selected', String(n === active)));
            if (active >= 0) { items[active].scrollIntoView({ block: 'nearest' }); input.setAttribute('aria-activedescendant', items[active].id); }
            else input.removeAttribute('aria-activedescendant');
        }

        function choose(i) {
            const r = results[i];
            picked = r;
            input.value = r.name;
            for (const [key, id] of Object.entries(fields)) {
                const el = document.getElementById(id);
                if (el && r[key] !== null && r[key] !== undefined && r[key] !== '') el.value = r[key];
            }
            close();
            setNote(`<i class="fas fa-circle-check" aria-hidden="true"></i> Existing customer: <strong>${escapeHtml(r.company)}</strong> (${escapeHtml(r.status)}). Details filled in; check them before saving. <button type="button" class="ac-clear">Clear</button>`, true);
            note.querySelector('.ac-clear').addEventListener('click', clearPicked);
        }

        function chooseNew() {
            picked = null; close();
            setNote('<i class="fas fa-user-plus" aria-hidden="true"></i> New customer: fill in the contact and company details below.', false);
            document.getElementById('c_designation')?.focus();
        }

        function clearPicked() {
            for (const id of Object.values(fields)) { const el = document.getElementById(id); if (el) el.value = ''; }
            picked = null; input.value = ''; setNote(escapeHtml(defaultNote), false); input.focus();
        }

        async function search() {
            const term = input.value.trim();
            if (term.length < 2) { close(); return; }
            controller?.abort(); controller = new AbortController();
            try {
                const res = await fetch(`${wrap.dataset.customerLookup}?q=${encodeURIComponent(term)}`, { headers: { Accept: 'application/json' }, signal: controller.signal });
                if (!res.ok) return;
                results = (await res.json()).results || [];
                if (input.value.trim() === term && document.activeElement === input) render(term);
            } catch (e) { /* aborted or offline: the user can still type a new customer */ }
        }

        input.addEventListener('input', () => {
            if (picked) { picked = null; setNote(escapeHtml(defaultNote), false); }
            clearTimeout(timer); timer = setTimeout(search, 250);
        });
        input.addEventListener('keydown', (e) => {
            if (list.hidden) { if (e.key === 'ArrowDown') search(); return; }
            const count = list.querySelectorAll('.ac-item').length;
            if (e.key === 'ArrowDown') { e.preventDefault(); highlight(active + 1 >= count ? 0 : active + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(active <= 0 ? count - 1 : active - 1); }
            else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); active < results.length ? choose(active) : chooseNew(); }
            else if (e.key === 'Escape') { close(); }
        });
        input.addEventListener('blur', () => setTimeout(close, 120));
    })();

    // Pincode → state & city (Appendix A.3 reference endpoint).
    const pin = document.querySelector('[data-pincode-lookup]');
    const hint = document.getElementById('pincodeHint');
    const state = document.getElementById('state_id');
    const city = document.getElementById('city');
    pin?.addEventListener('input', async () => {
        const value = pin.value.replace(/\D/g, '').slice(0, 6);
        pin.value = value;
        if (value.length !== 6) return;
        try {
            const res = await fetch(`{{ url('api/v1/reference/pincodes') }}/${value}`, { headers: { Accept: 'application/json' } });
            if (!res.ok) { hint.textContent = 'Not a valid Indian pincode.'; hint.style.color = '#dc2626'; return; }
            const data = await res.json();
            hint.style.color = '';
            if (data.state_id) {
                state.value = data.state_id;
                hint.textContent = `${data.city ? data.city + ', ' : ''}${data.state_name}`;
            } else {
                hint.textContent = 'Possible states: ' + data.possible_states.map((s) => s.name).join(' / ');
            }
            if (data.city && !city.value) city.value = data.city;
        } catch (e) { /* offline: server-side validation still applies */ }
    });
})();
</script>
