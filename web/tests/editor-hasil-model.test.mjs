import {test} from 'node:test';
import assert from 'node:assert/strict';
import '../public/js/editor-hasil-model.js';
const model = globalThis.EditorHasilModel;
const templates = {
    cpl:{kode:'',ranah:'',rumusan:'',profil_lulusan:[],alasan:''},
    pemetaan:{mata_kuliah:'',sks:0,semester:1,cpl_dibebankan:[],bahan_kajian:[],alasan:''},
    cpmk:{kode:'',rumusan:'',cpl_terkait:[],level_bloom:'',kata_kerja:''},
    sub_cpmk:{kode:'',rumusan:'',cpmk_terkait:'',level_bloom:'',indikator:[]},
    pertemuan:{minggu:1,sub_cpmk:'',materi:'',metode_pembelajaran:'',pengalaman_belajar:'',bentuk_penilaian:'',bobot_persen:0},
    indikator:'',referensi:'',cpl_terkait:'',cpl_dibebankan:'',profil_lulusan:'',bahan_kajian:'',
};
for (const [key,expected] of Object.entries(templates)) {
    test(`template schema untuk ${key} kosong`, () => assert.deepEqual(model.createItem(key,[]),expected));
}
test('template CPL selalu independen dan tidak menyalin data pengguna', () => {
    const first=model.createItem('cpl'); first.profil_lulusan.push('PL01'); first.kode='CPL01';
    assert.deepEqual(model.createItem('cpl',[first]),templates.cpl);
});
test('daftar ekstraksi kosong memakai objek sumber, bukan schema hasil generasi atau string', () => {
    assert.deepEqual(model.createItem('profil_lulusan', [], true), {kode:'',deskripsi:'',halaman:0});
    assert.deepEqual(model.createItem('mata_kuliah', [], true), {kode:'',nama:'',sks:0,semester:1,cpl:[],bahan_kajian:[],halaman:0});
    assert.equal(model.createItem('cpl', [], true).halaman, 0);
    assert.equal(model.createItem('cpmk', [], true).mata_kuliah, '');
});
