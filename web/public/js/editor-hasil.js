(() => {
    const form = document.getElementById('form-edit');
    const raw = document.getElementById('isi');
    const fields = document.getElementById('form-fields');
    const mode = document.getElementById('mode-editor');
    const info = document.getElementById('cek-json');
    let structured = false, data, dirty = false, serial = 0;
    const labels = {pemetaan:'MK', cpl:'CPL', cpmk:'CPMK', sub_cpmk:'Sub-CPMK', cpl_terkait:'CPL terkait', cpmk_terkait:'CPMK terkait', level_bloom:'Level Bloom', sks:'SKS', bobot_persen:'Bobot (%)', pertemuan:'Pertemuan'};
    const label = key => labels[key] || key.replaceAll('_', ' ').replace(/^./, c => c.toUpperCase());
    const parse = () => {
        try {
            const value = JSON.parse(raw.value);
            if (!value || Array.isArray(value) || typeof value !== 'object') throw new Error('Data utama harus berupa objek.');
            info.textContent = ''; return value;
        } catch (e) { info.textContent = 'Periksa data: ' + e.message; return null; }
    };
    const sync = () => { raw.value = JSON.stringify(data, null, 2); dirty = true; };
    const button = (text, action) => {
        const el = document.createElement('button'); el.type = 'button'; el.className = 'btn kecil'; el.textContent = text;
        el.addEventListener('click', action); return el;
    };
    let panelStates = new Map();
    const draw = () => {
        panelStates = new Map([...fields.querySelectorAll('details')].map(panel => [panel.dataset.group, panel.open]));
        fields.replaceChildren();
        Object.entries(data).forEach(([key,value]) => render(value, data, key, fields, label(key), [key]));
    };
    const focusItem = (path, index) => {
        const group = [...fields.querySelectorAll('[data-group]')].find(el => el.dataset.group === JSON.stringify(path));
        const row = [...group.children].filter(el => el.classList.contains('editor-item'))[index];
        const target = row?.querySelector('input, textarea, select') || [...group.children].find(el => el.tagName === 'BUTTON');
        if (target) {
            for (let ancestor = target.parentElement; ancestor && ancestor !== fields; ancestor = ancestor.parentElement) {
                if (ancestor.tagName === 'DETAILS') ancestor.open = true;
            }
            target.focus();
        }
    };
    const render = (value, parent, key, host, title, path) => {
        if (value !== null && typeof value === 'object') {
            const group = document.createElement('details'); group.className = 'editor-group';
            group.dataset.group = JSON.stringify(path); group.open = panelStates.get(group.dataset.group) ?? true;
            const heading = document.createElement('summary'); heading.textContent = title + (Array.isArray(value) ? ` (${value.length} item)` : ''); group.append(heading);
            if (Array.isArray(value)) {
                value.forEach((item,index) => {
                    const row = document.createElement('div'); row.className = 'editor-item';
                    render(item, value, index, row, `${title} ${index+1}`, [...path,index]);
                    row.append(button(`Hapus ${title} ${index+1}`, () => {
                        if (!form.reportValidity()) return;
                        value.splice(index,1); sync(); draw(); focusItem(path, Math.min(index, value.length-1));
                    }));
                    group.append(row);
                });
                if (!value.length) { const note = document.createElement('p'); note.className='muted kecil'; note.textContent='Belum ada item. Tambahkan isian di bawah.'; group.append(note); }
                group.append(button(`Tambah ${title}`, () => {
                    if (!form.reportValidity()) return;
                    value.push(globalThis.EditorHasilModel.createItem(String(key), value, path.length === 1 && Array.isArray(data.mata_kuliah))); sync(); draw(); focusItem(path, value.length-1);
                }));
            } else Object.entries(value).forEach(([k,v]) => render(v, value, k, group, label(k), [...path,k]));
            host.append(group); return;
        }
        const wrapper = document.createElement('div'); wrapper.className = 'medan';
        const caption = document.createElement('label'); const id = `field-${++serial}`; caption.htmlFor = id; caption.textContent = title;
        const choices = key === 'level_bloom' ? ['C1','C2','C3','C4','C5','C6','A','P'] : key === 'ranah' ? ['Sikap','Pengetahuan','Keterampilan Umum','Keterampilan Khusus'] : null;
        const input = document.createElement(choices ? 'select' : typeof value === 'string' && (value.length > 80 || /rumusan|alasan|deskripsi|indikator|catatan/.test(String(key))) ? 'textarea' : 'input');
        if (choices) {
            ['', ...choices, ...(value && !choices.includes(value) ? [value] : [])].forEach(choice => {
                const option = document.createElement('option'); option.value = choice; option.textContent = choice || 'Pilih…'; input.append(option);
            });
        }
        input.id = id; input.dataset.path = JSON.stringify(path);
        const numeric = typeof value === 'number' || (value === null && ['sks','semester','minggu','bobot_persen'].includes(key));
        if (input.tagName === 'TEXTAREA') input.rows = 3;
        else if (input.tagName === 'INPUT') input.type = typeof value === 'boolean' ? 'checkbox' : numeric ? 'number' : 'text';
        if (numeric) {
            input.step = ['sks','semester','minggu'].includes(key) ? '1' : 'any';
            if (['sks','bobot_persen'].includes(key)) input.min = '0';
            if (['semester','minggu'].includes(key)) input.min = '1';
            if (key === 'minggu') input.max = '16';
            if (key === 'bobot_persen') input.max = '100';
            input.required = value !== null;
        }
        if (typeof value === 'boolean') input.checked = value; else input.value = value ?? '';
        if (value === null) input.placeholder = 'Belum diisi';
        input.addEventListener('input', () => {
            dirty = true;
            if (numeric && (input.value === '' || !Number.isFinite(Number(input.value)))) { input.setCustomValidity('Masukkan angka yang valid.'); return; }
            input.setCustomValidity('');
            if (numeric && !input.validity.valid) return;
            parent[key] = typeof value === 'boolean' ? input.checked : numeric ? Number(input.value) : input.value;
            sync();
        });
        wrapper.append(caption, input); host.append(wrapper);
    };
    const toggle = () => {
        if (!structured) {
            data = parse(); if (!data) return;
            draw();
        } else if (!form.reportValidity()) return;
        structured = !structured; fields.hidden = !structured;
        document.getElementById('raw-editor').hidden = structured;
        mode.textContent = structured ? 'Editor JSON lanjutan' : 'Gunakan formulir';
        document.getElementById('editor-help').textContent = structured ? 'Edit isian langsung. Perubahan tersimpan setelah menekan Simpan revisi.' : 'Perubahan JSON akan diterapkan saat kembali ke formulir.';
    };
    mode.addEventListener('click', toggle);
    raw.addEventListener('input', () => { dirty = true; });
    form.addEventListener('submit', e => { if ((structured && !form.reportValidity()) || !parse()) e.preventDefault(); else dirty = false; });
    window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    toggle();
})();

