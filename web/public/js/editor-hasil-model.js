(() => {
    const templates = {
        cpl: {kode:'', ranah:'', rumusan:'', profil_lulusan:[], alasan:''},
        pemetaan: {mata_kuliah:'', sks:0, semester:1, cpl_dibebankan:[], bahan_kajian:[], alasan:''},
        cpmk: {kode:'', rumusan:'', cpl_terkait:[], level_bloom:'', kata_kerja:''},
        sub_cpmk: {kode:'', rumusan:'', cpmk_terkait:'', level_bloom:'', indikator:[]},
        pertemuan: {minggu:1, sub_cpmk:'', materi:'', metode_pembelajaran:'', pengalaman_belajar:'', bentuk_penilaian:'', bobot_persen:0},
    };
    const extractionTemplates = {
        profil_lulusan: {kode:'',deskripsi:'',halaman:0},
        cpl: {kode:'',ranah:'',rumusan:'',profil_lulusan:[],halaman:0},
        bahan_kajian: {kode:'',nama:'',cakupan:'',halaman:0},
        mata_kuliah: {kode:'',nama:'',sks:0,semester:1,cpl:[],bahan_kajian:[],halaman:0},
        cpmk: {mata_kuliah:'',kode:'',rumusan:'',cpl_terkait:[],halaman:0},
    };
    globalThis.EditorHasilModel = {
        createItem(key, items = [], extraction = false) {
            if (extraction && Object.hasOwn(extractionTemplates, key)) return structuredClone(extractionTemplates[key]);
            if (Object.hasOwn(templates, key)) return structuredClone(templates[key]);
            const sample = items.find(item => item !== null);
            if (Array.isArray(sample)) return [];
            if (sample && typeof sample === 'object') return Object.fromEntries(Object.entries(sample).map(([k,v]) => [k, Array.isArray(v) ? [] : typeof v === 'number' ? 0 : typeof v === 'boolean' ? false : '']));
            return typeof sample === 'number' ? 0 : typeof sample === 'boolean' ? false : '';
        },
    };
})();
