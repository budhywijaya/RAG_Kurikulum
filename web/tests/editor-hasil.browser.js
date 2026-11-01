/* Execute with a same-origin browser page. No real form is submitted. */
globalThis.runEditorHasilTests = (editorSource, modelSource = '', selected = null) => {
    const results = [];
    const assert = (condition, message) => { if (!condition) throw new Error(message); };
    const equal = (actual, expected, message) => assert(JSON.stringify(actual) === JSON.stringify(expected), `${message}: ${JSON.stringify(actual)}`);
    const fixture = data => {
        const frame = document.createElement('iframe');
        document.body.append(frame);
        const w = frame.contentWindow, d = w.document;
        d.body.innerHTML = '<form id="form-edit"><button type="button" id="mode-editor"></button><span id="editor-help"></span><div id="form-fields" hidden></div><div id="raw-editor"><textarea id="isi"></textarea></div><span id="cek-json"></span><button type="submit">Simpan revisi</button></form>';
        d.getElementById('isi').value = JSON.stringify(data);
        w.eval(modelSource); w.eval(editorSource);
        const click = name => {
            const target = [...d.querySelectorAll('button')].find(el => el.textContent === name);
            assert(target, `Tombol ${name} tersedia`); target.click();
        };
        const input = (path, value) => {
            const el = d.querySelector(`[data-path='${JSON.stringify(path)}']`);
            assert(el, `Field ${JSON.stringify(path)} tersedia`);
            el.value = value; el.dispatchEvent(new w.Event('input', {bubbles:true}));
            return el;
        };
        return {w, d, click, input, data: () => JSON.parse(d.getElementById('isi').value), close: () => frame.remove()};
    };
    const test = (name, run) => {
        if (selected && !selected.includes(name)) return;
        let f;
        try { run(data => (f = fixture(data))); results.push({name, passed:true}); }
        catch (error) { results.push({name, passed:false, error:error.message}); }
        finally { f?.close(); }
    };
    test('CPL kosong dapat ditambah, diedit, dihapus, lalu ditambah lagi', setup => {
        const f = setup({cpl:[]});
        f.click('Tambah CPL');
        equal(Object.keys(f.data().cpl[0]), ['kode','ranah','rumusan','profil_lulusan','alasan'], 'Template sesuai schema CPL');
        f.input(['cpl',0,'kode'], 'CPL01');
        equal(f.data().cpl[0].kode, 'CPL01', 'Isian tersinkron ke JSON');
        f.click('Hapus CPL 1'); equal(f.data().cpl, [], 'Item dihapus');
        f.click('Tambah CPL'); equal(f.data().cpl[0].kode, '', 'Item baru tidak menduplikasi data sebelumnya');
    });
    test('Bloom dan ranah memakai pilihan schema tanpa menghilangkan nilai lama', setup => {
        const f=setup({cpl:[{ranah:'Ranah lokal'}],cpmk:[{level_bloom:'C4'}]});
        const ranah=f.d.querySelector('[data-path=\'["cpl",0,"ranah"]\']');
        const bloom=f.d.querySelector('[data-path=\'["cpmk",0,"level_bloom"]\']');
        equal(ranah.tagName,'SELECT','Ranah berupa dropdown');
        equal(bloom.tagName,'SELECT','Bloom berupa dropdown');
        assert([...ranah.options].some(o=>o.value==='Keterampilan Khusus'),'Pilihan ranah schema tersedia');
        equal(ranah.value,'Ranah lokal','Nilai lama tetap utuh');
        equal([...bloom.options].map(o=>o.value),['','C1','C2','C3','C4','C5','C6','A','P'],'Pilihan Bloom schema');
        f.input(['cpmk',0,'level_bloom'],'C6');
        f.input(['cpl',0,'ranah'],'Sikap');
        equal(f.data().cpmk[0].level_bloom,'C6','Bloom tersinkron');
        equal(f.data().cpl[0].ranah,'Sikap','Ranah tersinkron');
    });
    test('Field null dapat diisi tanpa mengubah null lain yang belum disentuh', setup => {
        const f=setup({catatan:null,sks:null,semester:null,opsional:null,level_bloom:null});
        const note=f.input(['catatan'],'Catatan baru');
        assert(!note.disabled,'Field null aktif');
        const sks=f.input(['sks'],'3');
        equal(sks.type,'number','Null numerik mengenali schema');
        f.input(['level_bloom'],'A');
        equal(f.data(),{catatan:'Catatan baru',sks:3,semester:null,opsional:null,level_bloom:'A'},'Tipe null hanya berubah ketika diisi');
    });
    test('Panel CPL CPMK dan pertemuan bisa dilipat dan tetap terlipat saat daftar lain berubah', setup => {
        const f=setup({cpl:[{kode:'CPL01'}],cpmk:[{kode:'CPMK-1'}],pertemuan:[],referensi:[]});
        for (const key of ['cpl','cpmk','pertemuan']) {
            const panel=f.d.querySelector(`details[data-group='${JSON.stringify([key])}']`);
            assert(panel,`Panel ${key} memiliki disclosure native`);
            assert(panel.querySelector('summary'),`Panel ${key} bisa diakses dengan keyboard`);
            panel.open=false;
        }
        f.click('Tambah Referensi');
        for (const key of ['cpl','cpmk','pertemuan']) assert(!f.d.querySelector(`details[data-group='${JSON.stringify([key])}']`).open,`Status lipat ${key} tidak hilang`);
        equal(f.data().cpl[0].kode,'CPL01','Melipat tidak mengubah data');
    });
    test('Angka invalid tidak tersimpan dan menghalangi perpindahan mode maupun submit', setup => {
        const f=setup({sks:3,semester:2,pertemuan:[{minggu:1,bobot_persen:12.5}],angka_bebas:2});
        for (const [path,bad,good] of [[['sks'],'2.5','4'],[['semester'],'0','3'],[['pertemuan',0,'minggu'],'17','16'],[['pertemuan',0,'bobot_persen'],'101','25.5'],[['angka_bebas'],'','2.75']]) {
            const previous=JSON.stringify(f.data());
            const control=f.input(path,bad);
            assert(!control.checkValidity(),`Angka ${path.join('.')} ditolak`);
            equal(JSON.stringify(f.data()),previous,'Nilai valid terakhir dipertahankan');
            f.click('Editor JSON lanjutan');
            assert(!f.d.getElementById('form-fields').hidden,'Mode tidak berubah saat angka invalid');
            const event=new f.w.Event('submit',{cancelable:true});
            f.d.getElementById('form-edit').dispatchEvent(event);
            assert(event.defaultPrevented,'Submit programatik invalid juga ditolak');
            f.input(path,good); assert(control.checkValidity(),'Angka yang diperbaiki valid');
        }
        equal(f.data().pertemuan[0].bobot_persen,25.5,'Desimal valid tetap bertipe number');
        f.click('Editor JSON lanjutan'); assert(f.d.getElementById('form-fields').hidden,'Bisa pindah setelah koreksi');
    });
    test('Semua daftar kurikulum mendukung tambah hapus tanpa kehilangan item lain', setup => {
        const f=setup({pemetaan:[],cpmk:[],sub_cpmk:[],pertemuan:[],referensi:[]});
        for (const [key,title,field] of [['pemetaan','MK','mata_kuliah'],['cpmk','CPMK','kode'],['sub_cpmk','Sub-CPMK','kode'],['pertemuan','Pertemuan','materi'],['referensi','Referensi',null]]) {
            f.click(`Tambah ${title}`);
            f.input(field ? [key,0,field] : [key,0],'Item pertama');
            f.click(`Tambah ${title}`);
            f.input(field ? [key,1,field] : [key,1],'Item kedua');
            f.click(`Hapus ${title} 1`);
            equal(field ? f.data()[key][0][field] : f.data()[key][0],'Item kedua',`${title} tidak salah hapus`);
            f.input(field ? [key,0,field] : [key,0],'Item tersisa');
            f.click(`Hapus ${title} 1`); equal(f.data()[key],[],`${title} bisa dikosongkan`);
        }
        f.click('Tambah Sub-CPMK'); f.click('Tambah Indikator');
        f.input(['sub_cpmk',0,'indikator',0],'Terukur');
        equal(f.data().sub_cpmk[0].indikator,['Terukur'],'Indikator string tersinkron');
        f.click('Hapus Indikator 1'); equal(f.data().sub_cpmk[0].indikator,[],'Indikator bisa dikosongkan');
    });
    test('Mode JSON round-trip menjaga perubahan formulir dan menerapkan struktur baru', setup => {
        const f=setup({cpmk:[{kode:'CPMK-1'}],tambahan:{aktif:true}});
        f.input(['cpmk',0,'kode'],'CPMK-2'); f.click('Editor JSON lanjutan');
        equal(f.data().cpmk[0].kode,'CPMK-2','Formulir tersinkron sebelum JSON dibuka');
        const raw=f.d.getElementById('isi');
        raw.value=JSON.stringify({cpmk:[],referensi:['Buku'],tambahan:{aktif:false}});
        raw.dispatchEvent(new f.w.Event('input',{bubbles:true}));
        f.click('Gunakan formulir'); f.click('Tambah CPMK');
        f.input(['cpmk',0,'kode'],'CPMK-3');
        equal(f.data().referensi,['Buku'],'Properti dari JSON tidak hilang');
        equal(f.data().tambahan.aktif,false,'Boolean tetap bertipe boolean');
        f.click('Editor JSON lanjutan');
        raw.value='{ invalid <img src=x onerror=alert(1)> }'; raw.dispatchEvent(new f.w.Event('input'));
        f.click('Gunakan formulir');
        assert(!f.d.getElementById('raw-editor').hidden,'JSON invalid tetap terbuka untuk koreksi');
        assert(f.d.getElementById('cek-json').textContent.startsWith('Periksa data:'),'Error parse terbaca');
        const event=new f.w.Event('submit',{cancelable:true}); f.d.getElementById('form-edit').dispatchEvent(event);
        assert(event.defaultPrevented,'JSON invalid tidak dapat disubmit');
        assert(!f.d.querySelector('img'),'Pesan error tidak menginterpretasikan HTML');
    });
    test('Dirty warning aktif untuk tambah hapus dan input invalid tetapi tidak untuk melipat panel', setup => {
        const f=setup({cpl:[],sks:3});
        const warned=()=>{const event=new f.w.Event('beforeunload',{cancelable:true});f.w.dispatchEvent(event);return event.defaultPrevented;};
        assert(!warned(),'Halaman awal tidak kotor');
        f.d.querySelector('details').open=false; assert(!warned(),'Lipat tidak menandai perubahan');
        f.click('Tambah CPL'); assert(warned(),'Tambah menandai perubahan');
        f.click('Hapus CPL 1'); assert(warned(),'Hapus menandai perubahan');
        f.input(['sks'],''); assert(warned(),'Input invalid tetap melindungi draft');
        const invalid=new f.w.Event('submit',{cancelable:true}); f.d.getElementById('form-edit').dispatchEvent(invalid);
        assert(warned(),'Submit invalid tidak membersihkan dirty');
        f.input(['sks'],'4');
        const valid=new f.w.Event('submit',{cancelable:true}); f.d.getElementById('form-edit').dispatchEvent(valid);
        assert(!valid.defaultPrevented,'Payload valid diterima handler tanpa request jaringan');
        assert(!warned(),'Submit valid membersihkan dirty');
    });
    test('Nilai dan nama field berisi HTML dirender sebagai teks aman', setup => {
        const attack='<img src=x onerror="globalThis.attacked=true">';
        const f=setup({[attack]:attack,cpl:[{kode:attack,ranah:attack}],referensi:[attack]});
        assert(!f.d.querySelector('img'),'Tidak ada elemen HTML dari data');
        equal(f.d.querySelector('label').textContent,attack,'Nama field literal');
        equal(f.d.querySelector('input').value,attack,'Nilai field literal');
        f.click('Tambah Referensi'); assert(!f.w.attacked,'Tidak ada handler dari string pengguna');
        equal(f.data().referensi[0],attack,'String berbahaya tetap data saja');
    });
    test('Tambah dan hapus mempertahankan fokus keyboard pada item yang relevan', setup => {
        const f=setup({cpl:[]});
        f.click('Tambah CPL');
        equal(f.d.activeElement.dataset.path,JSON.stringify(['cpl',0,'kode']),'Fokus ke isian baru');
        f.click('Tambah CPL');
        equal(f.d.activeElement.dataset.path,JSON.stringify(['cpl',1,'kode']),'Fokus ke item kedua');
        f.click('Hapus CPL 1');
        equal(f.d.activeElement.dataset.path,JSON.stringify(['cpl',0,'kode']),'Fokus ke item pengganti setelah hapus');
        f.click('Hapus CPL 1');
        equal(f.d.activeElement.textContent,'Tambah CPL','Daftar kosong memfokuskan tombol tambah');
    });
    test('Editor ekstraksi membuat objek sumber untuk daftar kosong dan menjaga relasi sebagai string', setup => {
        const f=setup({sumber:'kurikulum.pdf',profil_lulusan:[],cpl:[],bahan_kajian:[],mata_kuliah:[],cpmk:[]});
        f.click('Tambah Profil lulusan');
        f.input(['profil_lulusan',0,'kode'],'PL1');
        f.input(['profil_lulusan',0,'deskripsi'],'Analis');
        f.click('Tambah Mata kuliah');
        f.input(['mata_kuliah',0,'nama'],'Basis Data');
        f.click('Tambah CPL');
        f.input(['cpl',0,'kode'],'CPL1');
        f.input(['cpl',0,'halaman'],'2');
        equal(f.data().profil_lulusan[0].deskripsi,'Analis','Profil lulusan berupa objek');
        equal(f.data().mata_kuliah[0].nama,'Basis Data','MK ekstraksi memakai nama, bukan mata_kuliah');
        equal(f.data().cpl[0].halaman,2,'Nomor halaman numerik tersimpan');
    });
    return {total:results.length, passed:results.filter(r => r.passed).length, results};
};
