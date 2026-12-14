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
