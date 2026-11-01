"""
RAG untuk analisis kurikulum dan perancangan CPL, CPMK, Sub-CPMK, dan RPS.

Model : Gemini 3.8 Flash (generation) + Gemini Embedding 2 (retrieval)
Alur  : index -> cpl -> pemetaan -> cpmk -> subcpmk -> rps

Dua jenis dokumen:
  dokumen/landasan_kurikulum/   Regulasi, panduan OBE, profil lulusan, daftar MK.
                               Dimasukkan UTUH ke prompt sebagai dasar penyusunan.
  dokumen/referensi_pendukung/  RPS, kurikulum, dan contoh dokumen pembanding.
                               Dipecah jadi chunk dan diambil lewat RAG.

Setiap tahap menyimpan hasil ke output/ dalam dua format:
  *.json  dibaca tahap berikutnya. EDIT FILE INI untuk merevisi hasil sebelum lanjut.
  *.md    versi mudah dibaca untuk direview tim kurikulum.

Cara pakai:
  pip install -r requirements.txt
  export GEMINI_API_KEY=...            (Windows: set GEMINI_API_KEY=...)

  python rag_kurikulum.py index
  python rag_kurikulum.py cpl
  python rag_kurikulum.py pemetaan
  python rag_kurikulum.py cpmk    --mk "Basis Data"
  python rag_kurikulum.py subcpmk --mk "Basis Data"
  python rag_kurikulum.py rps     --mk "Basis Data"

Tambahkan --dry-run untuk mencoba alur tanpa API key (embedding tiruan, jawaban contoh,
dan prompt disimpan ke output/prompt_*.txt agar bisa dipelajari).

Pemecah dokumen kurikulum (mis. buku/draf kurikulum PDF di dokumen/arsip/):
  python rag_kurikulum.py pindai  --berkas "dokumen/arsip/kurikulum.pdf"
      memetakan halaman yang memuat kode PL/CPL/BK/MK/CPMK (tanpa Gemini, keluaran JSON)
  python rag_kurikulum.py ekstrak --berkas "dokumen/arsip/kurikulum.pdf" [--halaman "20-35,39-71"]
      mengirim HANYA halaman terpilih ke Gemini dan menyimpan profil lulusan, CPL, BK,
      susunan MK, dan CPMK ke output/ekstraksi/<nama berkas>.json untuk direview
"""

import argparse
import hashlib
import json
import os
import re
import sys
import time
from collections import Counter
from datetime import datetime
from pathlib import Path
from typing import List

import numpy as np
from pydantic import BaseModel, Field

# ---------------------------------------------------------------
# KONFIGURASI
# ---------------------------------------------------------------
BASE = Path(__file__).parent


def folder_dokumen(nama: str, nama_lama: str) -> Path:
    """Utamakan nama baru; instalasi lama tetap terbaca tanpa memindahkan isinya."""
    baru = BASE / "dokumen" / nama
    lama = BASE / "dokumen" / nama_lama
    return lama if not baru.is_dir() and lama.is_dir() else baru


DIR_ACUAN = folder_dokumen("landasan_kurikulum", "acuan")
DIR_RAG = folder_dokumen("referensi_pendukung", "rps_lama")
DIR_OUT = BASE / "output"
DIR_INDEX = BASE / "index"
DIR_EKSTRAK = DIR_OUT / "ekstraksi"

MODEL_LLM = os.environ.get("GEMINI_MODEL", "gemini-3.8-flash")
# dipakai otomatis jika model utama terus sibuk (error 503)
MODEL_CADANGAN = os.environ.get("GEMINI_MODEL_CADANGAN", "gemini-3.5-flash")
# tingkat "berpikir": low (cepat) | medium | high (paling teliti, paling lama)
THINKING = os.environ.get("GEMINI_THINKING", "low")

# Penyedia cadangan (API kompatibel OpenAI), dipakai berurutan jika Gemini sibuk atau kuotanya habis.
# Penyedia tanpa API key dilewati. Urutan: Gemini utama -> Gemini cadangan -> Groq -> Qwen.
CADANGAN = {
    "groq": {
        "key": os.environ.get("GROQ_API_KEY"),
        "model": os.environ.get("GROQ_MODEL", "llama-3.3-70b-versatile"),
        "base_url": os.environ.get("GROQ_BASE_URL", "https://api.groq.com/openai/v1"),
    },
    "qwen": {  # Alibaba Cloud Model Studio (DashScope), endpoint internasional
        "key": os.environ.get("QWEN_API_KEY") or os.environ.get("DASHSCOPE_API_KEY"),
        "model": os.environ.get("QWEN_MODEL", "qwen-plus"),
        "base_url": os.environ.get("QWEN_BASE_URL", "https://dashscope-intl.aliyuncs.com/compatible-mode/v1"),
    },
}

# Setiap panggilan API dicatat (satu baris JSON) untuk memantau pemakaian token, dari CLI maupun web.
# Batas opsional per penyedia: BATAS_TOKEN_GEMINI=1000000 dan PERIODE_TOKEN_GEMINI=harian|bulanan|total;
# penyedia yang pemakaiannya sudah mencapai batas dilewati.
FILE_TOKEN = DIR_OUT / "pemakaian_token.jsonl"
KONTEKS = {"tahap": None, "mk": None}  # diisi main(), ikut dicatat bersama pemakaian token

MODEL_EMBED = "gemini-embedding-2"
DIM_EMBED = 768
UKURAN_CHUNK = 1500   # karakter (~250 kata)
OVERLAP = 200
TOP_K = 6

DRY_RUN = False


# ---------------------------------------------------------------
# SKEMA OUTPUT (Gemini diminta menjawab dalam JSON sesuai skema ini)
# ---------------------------------------------------------------
class CPL(BaseModel):
    kode: str = Field(description="Contoh: CPL-01")
    ranah: str = Field(description="Sikap | Pengetahuan | Keterampilan Umum | Keterampilan Khusus")
    rumusan: str = Field(description="Diawali 'Mampu' + satu kata kerja operasional terukur")
    profil_lulusan: List[str] = Field(description="Kode profil lulusan terkait, contoh: ['PL1']")
    alasan: str = Field(description="Alasan singkat dan dokumen acuan yang mendasarinya")


class HasilCPL(BaseModel):
    cpl: List[CPL]


class PemetaanMK(BaseModel):
    mata_kuliah: str
    sks: int
    semester: int
    cpl_dibebankan: List[str] = Field(description="Kode CPL, contoh: ['CPL-03','CPL-05']")
    bahan_kajian: List[str] = Field(description="Kode bahan kajian, contoh: ['BK3']")
    alasan: str


class HasilPemetaan(BaseModel):
    pemetaan: List[PemetaanMK]


class CPMK(BaseModel):
    kode: str = Field(description="Contoh: CPMK-1")
    rumusan: str
    cpl_terkait: List[str]
    level_bloom: str = Field(description="C1 sampai C6, atau A/P untuk afektif/psikomotor")
    kata_kerja: str


class HasilCPMK(BaseModel):
    mata_kuliah: str
    cpmk: List[CPMK]
    catatan_revisi: str = Field(description="Perbaikan dibanding RPS lama, jika ada")


class SubCPMK(BaseModel):
    kode: str = Field(description="Contoh: Sub-CPMK-1")
    rumusan: str
    cpmk_terkait: str
    level_bloom: str
    indikator: List[str] = Field(description="Indikator penilaian yang dapat diamati")


class HasilSubCPMK(BaseModel):
    mata_kuliah: str
    sub_cpmk: List[SubCPMK]


class Pertemuan(BaseModel):
    minggu: int = Field(description="1 sampai 16")
    sub_cpmk: str = Field(description="Kode Sub-CPMK, atau 'UTS'/'UAS'")
    materi: str
    metode_pembelajaran: str
    pengalaman_belajar: str
    bentuk_penilaian: str
    bobot_persen: float = Field(description="Bobot penilaian minggu ini; total 16 minggu = 100")


class RPS(BaseModel):
    mata_kuliah: str
    sks: int
    semester: int
    deskripsi: str
    pertemuan: List[Pertemuan]
    referensi: List[str]


# --- skema pemecah dokumen kurikulum (data disalin apa adanya dari dokumen) ---
class PLEkstrak(BaseModel):
    kode: str = Field(description="Kode persis seperti di dokumen, contoh: PL01")
    deskripsi: str
    halaman: int = Field(description="Nomor halaman sumber, dari penanda [Halaman n]")


class CPLEkstrak(BaseModel):
    kode: str = Field(description="Kode persis seperti di dokumen, contoh: CPL01")
    ranah: str = Field(description="Sikap | Pengetahuan | Keterampilan Umum | Keterampilan Khusus")
    rumusan: str
    profil_lulusan: List[str] = Field(description="Kode profil lulusan terkait; kosong jika tidak disebutkan")
    halaman: int


class BKEkstrak(BaseModel):
    kode: str = Field(description="Contoh: BK01")
    nama: str
    cakupan: str = Field(description="Deskripsi/cakupan singkat; kosong jika tidak ada")
    halaman: int


class MKEkstrak(BaseModel):
    kode: str = Field(description="Kode mata kuliah; kosong jika tidak ada")
    nama: str
    sks: int = Field(description="0 jika tidak disebutkan")
    semester: int = Field(description="0 jika tidak disebutkan")
    cpl: List[str] = Field(description="Kode CPL yang dibebankan ke mata kuliah ini")
    bahan_kajian: List[str] = Field(description="Kode BK mata kuliah ini")
    halaman: int


class CPMKEkstrak(BaseModel):
    mata_kuliah: str = Field(description="Nama mata kuliah, sama persis dengan isian 'nama' di mata_kuliah")
    kode: str
    rumusan: str
    cpl_terkait: List[str]
    halaman: int


class HasilEkstraksi(BaseModel):
    profil_lulusan: List[PLEkstrak]
    cpl: List[CPLEkstrak]
    bahan_kajian: List[BKEkstrak]
    mata_kuliah: List[MKEkstrak]
    cpmk: List[CPMKEkstrak]
    catatan: List[str] = Field(description="Ketidakkonsistenan yang ditemukan (mis. dua versi tabel berbeda) "
                                           "dan versi mana yang dipakai")


class BerkasEkstraksi(HasilEkstraksi):
    """Hasil ekstraksi + asal datanya; ini yang disimpan ke output/ekstraksi/."""
    sumber: str
    halaman_dipakai: str


# ---------------------------------------------------------------
# UTILITAS FILE
# ---------------------------------------------------------------
def baca_dokumen(folder: Path) -> List[dict]:
    """Baca .md/.txt, dan .pdf jika pypdf terpasang."""
    hasil = []
    for f in sorted(folder.glob("*")):
        if f.suffix.lower() in (".md", ".txt"):
            teks = f.read_text(encoding="utf-8")
        elif f.suffix.lower() == ".pdf":
            try:
                from pypdf import PdfReader
            except ImportError:
                print(f"  lewati {f.name}: pip install pypdf untuk membaca PDF")
                continue
            teks = "\n".join(p.extract_text() or "" for p in PdfReader(f).pages)
        else:
            continue
        hasil.append({"sumber": f.name, "teks": teks})
    return hasil


def slug(teks: str) -> str:
    return re.sub(r"[^a-z0-9]+", "_", teks.lower()).strip("_")


def simpan(nama: str, obj: BaseModel, markdown: str):
    DIR_OUT.mkdir(exist_ok=True)
    (DIR_OUT / f"{nama}.json").write_text(
        obj.model_dump_json(indent=2), encoding="utf-8")
    (DIR_OUT / f"{nama}.md").write_text(markdown, encoding="utf-8")
    print(f"\nTersimpan: output/{nama}.json  dan  output/{nama}.md")
    print("Review dulu. Jika perlu revisi, edit file .json lalu jalankan tahap berikutnya.")


def muat(nama: str, skema):
    path = DIR_OUT / f"{nama}.json"
    if not path.exists():
        sys.exit(f"output/{nama}.json belum ada. Jalankan tahap sebelumnya dulu.")
    return skema.model_validate_json(path.read_text(encoding="utf-8"))


# ---------------------------------------------------------------
# GEMINI CLIENT
# ---------------------------------------------------------------
_client = None


def ada_kunci_gemini() -> bool:
    return bool(os.environ.get("GEMINI_API_KEY") or os.environ.get("GOOGLE_API_KEY"))


def client():
    global _client
    if _client is None:
        from google import genai
        if not ada_kunci_gemini():
            sys.exit("Set GEMINI_API_KEY dulu (ambil gratis di aistudio.google.com), "
                     "atau jalankan dengan --dry-run.")
        _client = genai.Client()
    return _client


class ServerSibuk(Exception):
    pass


class KuotaHabis(Exception):
    """Kuota harian/akun habis: percuma diulang, langsung pindah ke penyedia berikutnya."""


# penanda pesan error kuota harian/akun (Gemini, Groq, Qwen); kuota per menit tetap diulang
TANDA_KUOTA_HABIS = ("PerDay", "per day", "(TPD)", "(RPD)", "insufficient_quota", "FreeTierOnly", "Arrearage")


def dengan_retry(fungsi, percobaan=3):
    """Ulangi otomatis saat kuota per menit habis (429) atau server sibuk (503), maksimal 3 kali."""
    for i in range(percobaan):
        try:
            return fungsi()
        except Exception as e:
            pesan = str(e)
            if any(k in pesan for k in TANDA_KUOTA_HABIS):
                raise KuotaHabis(pesan[:300]) from None
            sibuk = any(k in pesan for k in ("429", "RESOURCE_EXHAUSTED", "503", "UNAVAILABLE", "overloaded", "rate_limit"))
            if not sibuk:
                raise
            if i == percobaan - 1:
                raise ServerSibuk(pesan[:200])
            jeda = 10 * (i + 1)
            print(f"  server sibuk/kuota per menit habis, coba lagi dalam {jeda} detik... (Ctrl+C untuk berhenti)")
            time.sleep(jeda)


# ---------------------------------------------------------------
# PEMAKAIAN TOKEN
# ---------------------------------------------------------------
def catat_token(penyedia: str, model: str, jenis: str, masuk: int, keluar: int = 0,
                berpikir: int = 0, total: int = None, perkiraan: bool = False):
    """Tambahkan satu baris ke output/pemakaian_token.jsonl dan tampilkan ringkasannya di log."""
    masuk, keluar, berpikir = int(masuk or 0), int(keluar or 0), int(berpikir or 0)
    total = int(total or masuk + keluar + berpikir)
    rekam = {
        "waktu": datetime.now().astimezone().isoformat(timespec="seconds"),
        "tahap": KONTEKS["tahap"], "mk": KONTEKS["mk"], "run_id": os.environ.get("RAG_RUN_ID"),
        "penyedia": penyedia, "model": model, "jenis": jenis,
        "input": masuk, "output": keluar, "berpikir": berpikir, "total": total, "perkiraan": perkiraan,
    }
    FILE_TOKEN.parent.mkdir(exist_ok=True)
    with FILE_TOKEN.open("a", encoding="utf-8") as f:
        f.write(json.dumps(rekam, ensure_ascii=False) + "\n")
    rincian = f"{masuk:,} masuk + {keluar:,} keluar" + (f" + {berpikir:,} berpikir" if berpikir else "")
    print(f"  Token {penyedia}/{model}: {rincian} = {total:,}" + (" (perkiraan)" if perkiraan else ""))


def terpakai(penyedia: str, periode: str) -> int:
    """Jumlah token penyedia ini pada periode berjalan (harian | bulanan | total), waktu lokal."""
    if not FILE_TOKEN.exists():
        return 0
    sekarang = datetime.now().astimezone()
    awalan = {"harian": sekarang.strftime("%Y-%m-%d"), "bulanan": sekarang.strftime("%Y-%m")}.get(periode, "")
    jumlah = 0
    for baris in FILE_TOKEN.read_text(encoding="utf-8").splitlines():
        try:
            r = json.loads(baris)
        except ValueError:
            continue
        if r.get("penyedia") == penyedia and str(r.get("waktu", "")).startswith(awalan):
            jumlah += int(r.get("total") or 0)
    return jumlah


def cek_batas(penyedia: str):
    """Pesan jika pemakaian sudah mencapai BATAS_TOKEN_<PENYEDIA>, atau None."""
    try:
        batas = int(os.environ.get(f"BATAS_TOKEN_{penyedia.upper()}") or 0)
    except ValueError:
        return None
    if batas <= 0:
        return None
    periode = os.environ.get(f"PERIODE_TOKEN_{penyedia.upper()}", "harian")
    dipakai = terpakai(penyedia, periode)
    if dipakai >= batas:
        return f"batas token {periode} tercapai ({dipakai:,} dari {batas:,})"
    return None


# ---------------------------------------------------------------
# 1. INDEXING (RAG untuk dokumen yang banyak)
# ---------------------------------------------------------------
def pecah_chunk(teks: str) -> List[str]:
    """Pecah per paragraf, gabungkan sampai sekitar UKURAN_CHUNK karakter, dengan overlap."""
    paragraf = [p.strip() for p in re.split(r"\n\s*\n", teks) if p.strip()]
    chunks, sekarang = [], ""
    for p in paragraf:
        if len(sekarang) + len(p) > UKURAN_CHUNK and sekarang:
            chunks.append(sekarang)
            sekarang = sekarang[-OVERLAP:] + "\n\n" + p
        else:
            sekarang = (sekarang + "\n\n" + p).strip()
    if sekarang:
        chunks.append(sekarang)
    return chunks


def embed_tiruan(teks: str) -> np.ndarray:
    """Embedding tiruan untuk --dry-run: hashing kata ke vektor. Hanya untuk uji alur."""
    v = np.zeros(DIM_EMBED)
    for kata in re.findall(r"\w+", teks.lower()):
        v[int(hashlib.md5(kata.encode()).hexdigest(), 16) % DIM_EMBED] += 1
    return v


def embed(teks_list: List[str], untuk_query=False) -> np.ndarray:
    if DRY_RUN:
        vek = np.array([embed_tiruan(t) for t in teks_list])
    else:
        from google.genai import types
        # gemini-embedding-2 tidak memakai task_type; tugasnya ditulis sebagai awalan teks
        if untuk_query:
            isi = [f"task: search result | query: {t}" for t in teks_list]
        else:
            isi = [f"title: none | text: {t}" for t in teks_list]
        vek = []
        for i in range(0, len(isi), 50):
            r = dengan_retry(lambda: client().models.embed_content(
                model=MODEL_EMBED, contents=isi[i:i + 50],
                config=types.EmbedContentConfig(output_dimensionality=DIM_EMBED)))
            vek.extend(e.values for e in r.embeddings)
        vek = np.array(vek)
        # API embedding tidak melaporkan jumlah token, jadi diperkirakan dari panjang teks
        catat_token("gemini", MODEL_EMBED, "embed", sum(len(t) for t in isi) // 4, perkiraan=True)
    # normalisasi supaya perkalian titik = cosine similarity
    norma = np.linalg.norm(vek, axis=1, keepdims=True)
    return vek / np.where(norma == 0, 1, norma)


def tahap_index(_args):
    data = []
    for d in baca_dokumen(DIR_RAG):
        for i, c in enumerate(pecah_chunk(d["teks"])):
            data.append({"sumber": d["sumber"], "chunk_ke": i, "teks": c})
    if not data:
        sys.exit(f"Tidak ada dokumen di {DIR_RAG}")
    print(f"{len(data)} chunk dari {len({d['sumber'] for d in data})} dokumen. Membuat embedding...")
    vektor = embed([d["teks"] for d in data])
    DIR_INDEX.mkdir(exist_ok=True)
    np.save(DIR_INDEX / "vektor.npy", vektor)
    (DIR_INDEX / "chunks.json").write_text(
        json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")
    print("Index tersimpan di folder index/")


# ---------------------------------------------------------------
# 2. RETRIEVAL
# ---------------------------------------------------------------
def skor_kata_kunci(query: str, chunks: List[dict]) -> np.ndarray:
    """Cadangan retrieval tanpa API: TF-IDF sederhana atas kata-kata query."""
    kata = lambda t: re.findall(r"\w{3,}", t.lower())
    dokumen = [Counter(kata(c["teks"])) for c in chunks]
    df = Counter(k for d in dokumen for k in d)
    n = len(dokumen)
    query_kata = set(kata(query))
    return np.array([sum((1 + np.log(d[k])) * np.log(1 + n / df[k]) for k in query_kata if k in d)
                     for d in dokumen])


def cari(query: str, top_k=TOP_K) -> str:
    if not (DIR_INDEX / "vektor.npy").exists():
        sys.exit("Index belum ada. Jalankan: python rag_kurikulum.py index")
    vektor = np.load(DIR_INDEX / "vektor.npy")
    chunks = json.loads((DIR_INDEX / "chunks.json").read_text(encoding="utf-8"))
    # Embedding query butuh Gemini. Jika Gemini tidak tersedia, tahap tetap bisa lanjut ke model
    # cadangan dengan pencarian kata kunci, supaya cadangan tidak ikut gagal di langkah retrieval.
    try:
        if not (DRY_RUN or ada_kunci_gemini()):
            raise KuotaHabis("API key Gemini tidak ada")
        skor = vektor @ embed([query], untuk_query=True)[0]
        cara = "embedding"
    except Exception as e:  # sibuk, kuota habis, jaringan, dsb.
        print(f"  Embedding Gemini tidak tersedia ({str(e)[:120]}); memakai pencarian kata kunci.")
        skor, cara = skor_kata_kunci(query, chunks), "kata kunci"
    teratas = skor.argsort()[::-1][:top_k]
    print(f"  Chunk yang diambil ({cara}):")
    for i in teratas:
        print(f"    [{skor[i]:.3f}] {chunks[i]['sumber']} #{chunks[i]['chunk_ke']}")
    return "\n\n".join(
        f"[{chunks[i]['sumber']} #{chunks[i]['chunk_ke']}]\n{chunks[i]['teks']}" for i in teratas)


# ---------------------------------------------------------------
# 3 & 4. AUGMENTASI + GENERATION
# ---------------------------------------------------------------
INSTRUKSI_SISTEM = """Anda adalah konsultan kurikulum pendidikan tinggi Indonesia yang ahli
Outcome-Based Education (OBE), SN-Dikti, dan KKNI.

Aturan:
1. Patuhi seluruh kaidah dalam LANDASAN KURIKULUM di bawah. Jika ada pertentangan, LANDASAN KURIKULUM menang.
2. Gunakan bahasa Indonesia akademik yang baku dan istilah resmi Dikti.
3. Setiap rumusan capaian memakai SATU kata kerja operasional yang terukur (taksonomi Bloom revisi).
   Jangan memakai "memahami", "mengetahui", atau "menyadari".
4. Jaga keselarasan: kode yang dirujuk harus benar-benar ada di data masukan.
5. Jika informasi tidak cukup, tulis asumsi Anda di kolom alasan/catatan, jangan mengarang fakta.

=== LANDASAN KURIKULUM ===
{acuan}
=== AKHIR LANDASAN KURIKULUM ==="""


def instruksi_sistem() -> str:
    acuan = "\n\n".join(f"--- {d['sumber']} ---\n{d['teks']}" for d in baca_dokumen(DIR_ACUAN))
    return INSTRUKSI_SISTEM.format(acuan=acuan)


def daftar_penyedia() -> List[tuple]:
    """(penyedia, model) berurutan; penyedia tanpa API key tidak diikutkan."""
    urutan = [("gemini", m) for m in dict.fromkeys([MODEL_LLM, MODEL_CADANGAN])] if ada_kunci_gemini() else []
    return urutan + [(nama, c["model"]) for nama, c in CADANGAN.items() if c["key"]]


def panggil_gemini(model: str, prompt: str, skema, sistem: str, thinking: str):
    from google.genai import types
    konfig = dict(
        system_instruction=sistem,
        response_mime_type="application/json",
        response_schema=skema,
        max_output_tokens=65536,
        temperature=0.4,
    )
    try:  # mode berpikir tinggi untuk tugas perancangan
        konfig["thinking_config"] = types.ThinkingConfig(thinking_level=thinking)
        cfg = types.GenerateContentConfig(**konfig)
    except Exception:  # versi SDK lama belum punya thinking_level
        konfig.pop("thinking_config")
        cfg = types.GenerateContentConfig(**konfig)

    resp = dengan_retry(lambda: client().models.generate_content(model=model, contents=prompt, config=cfg))
    u = resp.usage_metadata
    if u:  # token tetap tercatat walau jawabannya nanti gagal divalidasi
        catat_token("gemini", model, "generate", u.prompt_token_count, u.candidates_token_count,
                    u.thoughts_token_count, u.total_token_count)
    if isinstance(resp.parsed, skema):
        return resp.parsed
    return skema.model_validate_json(resp.text)


def ambil_json(teks: str) -> str:
    """Buang blok <think>, pagar ```json, dan teks lain di sekitar objek JSON."""
    teks = re.sub(r"<think>.*?</think>", "", teks or "", flags=re.S)
    awal, akhir = teks.find("{"), teks.rfind("}")
    if awal < 0 or akhir < awal:
        raise ValueError("jawaban tidak berisi objek JSON")
    return teks[awal:akhir + 1]


def panggil_openai(penyedia: str, model: str, prompt: str, skema, sistem: str):
    """Groq/Qwen lewat API kompatibel OpenAI. Mode JSON + JSON Schema di instruksi, lalu divalidasi pydantic."""
    import httpx
    c = CADANGAN[penyedia]
    instruksi = (f"{sistem}\n\nJawab HANYA dengan satu objek JSON yang valid dan sesuai JSON Schema berikut, "
                 f"tanpa teks lain:\n{json.dumps(skema.model_json_schema(), ensure_ascii=False)}")
    body = {
        "model": model,
        "messages": [{"role": "system", "content": instruksi}, {"role": "user", "content": prompt}],
        "temperature": 0.4,
        "response_format": {"type": "json_object"},
    }

    def kirim():
        r = httpx.post(f"{c['base_url'].rstrip('/')}/chat/completions", json=body, timeout=600,
                       headers={"Authorization": f"Bearer {c['key']}"})
        if r.status_code != 200:
            raise RuntimeError(f"HTTP {r.status_code}: {r.text[:300]}")
        return r.json()

    data = dengan_retry(kirim)
    u = data.get("usage") or {}
    catat_token(penyedia, model, "generate", u.get("prompt_tokens"), u.get("completion_tokens"),
                0, u.get("total_tokens"))
    pilihan = data["choices"][0]
    if pilihan.get("finish_reason") == "length":
        raise RuntimeError("jawaban terpotong karena batas token keluaran model")
    return skema.model_validate_json(ambil_json(pilihan["message"]["content"]))


def tanya_llm(nama_tahap: str, prompt: str, skema, sistem: str = None, thinking: str = None):
    """Kirim prompt ke penyedia pertama yang berhasil: Gemini utama -> Gemini cadangan -> Groq -> Qwen.
    sistem: instruksi sistem pengganti (bawaan: aturan + seluruh dokumen acuan).
    thinking: tingkat berpikir Gemini untuk tahap ini (bawaan: GEMINI_THINKING)."""
    sistem = sistem or instruksi_sistem()
    thinking = thinking or THINKING
    DIR_OUT.mkdir(exist_ok=True)
    (DIR_OUT / f"prompt_{nama_tahap}.txt").write_text(
        f"### SYSTEM ###\n{sistem}\n\n### USER ###\n{prompt}", encoding="utf-8")
    perkiraan_token = (len(sistem) + len(prompt)) // 4
    print(f"  Panjang prompt ~{perkiraan_token:,} token (batas Gemini 3.8 Flash: 1.048.576)")

    if DRY_RUN:
        print("  [dry-run] Gemini tidak dipanggil, memakai jawaban contoh.")
        return skema.model_validate(CONTOH_DRY_RUN[nama_tahap])

    penyedia = daftar_penyedia()
    if not penyedia:
        sys.exit("Belum ada API key. Isi GEMINI_API_KEY, GROQ_API_KEY, atau QWEN_API_KEY, "
                 "atau jalankan dengan --dry-run.")
    for nama, model in penyedia:
        if alasan := cek_batas(nama):
            print(f"  Lewati {nama}/{model}: {alasan}.")
            continue
        print(f"  Menunggu {nama}/{model}" + (f" (berpikir: {thinking})" if nama == "gemini" else "") + "...")
        mulai = time.time()
        try:
            if nama == "gemini":
                hasil = panggil_gemini(model, prompt, skema, sistem, thinking)
            else:
                hasil = panggil_openai(nama, model, prompt, skema, sistem)
            print(f"  Selesai dalam {time.time() - mulai:.0f} detik dengan {nama}/{model}.")
            return hasil
        except ServerSibuk:
            print(f"  {nama}/{model} masih sibuk, pindah ke cadangan berikutnya.")
        except KuotaHabis:
            print(f"  Kuota {nama}/{model} habis, pindah ke cadangan berikutnya.")
        except Exception as e:  # model tidak dikenal, prompt terlalu besar, JSON tidak valid, jaringan, ...
            print(f"  {nama}/{model} gagal: {' '.join(str(e).split())[:300]}")
    raise ServerSibuk("semua penyedia gagal")


# ---------------------------------------------------------------
# VALIDASI KESELARASAN (dicek oleh kode, bukan oleh LLM)
# ---------------------------------------------------------------
KATA_TERLARANG = ("memahami", "mengetahui", "menyadari", "mengerti")
RANAH = ("Sikap", "Pengetahuan", "Keterampilan Umum", "Keterampilan Khusus")


def periksa(peringatan: List[str]):
    if peringatan:
        print("\nPERINGATAN VALIDASI:")
        for p in peringatan:
            print("  -", p)
    else:
        print("\nValidasi: tidak ada masalah ditemukan.")


def cek_kata_kerja(kode, rumusan) -> List[str]:
    return [f"{kode}: memakai kata tidak terukur '{k}'"
            for k in KATA_TERLARANG if k in rumusan.lower()]


# ---------------------------------------------------------------
# TAHAP-TAHAP PERANCANGAN
# ---------------------------------------------------------------
def tahap_cpl(_args):
    print("TAHAP 1: Merumuskan CPL dari profil lulusan")
    konteks = cari("profil lulusan capaian pembelajaran lulusan evaluasi kurikulum")
    prompt = f"""Rumuskan CPL program studi berdasarkan profil lulusan di DOKUMEN ACUAN.

Ketentuan:
- Buat CPL untuk keempat ranah: Sikap, Pengetahuan, Keterampilan Umum, Keterampilan Khusus.
- Total 8 sampai 12 CPL. Setiap profil lulusan harus didukung minimal 2 CPL.
- Level kemampuan sesuai KKNI level 6 (sarjana).
- Manfaatkan catatan evaluasi dari kurikulum lama berikut sebagai masukan.

KONTEKS KURIKULUM LAMA (hasil retrieval):
{konteks}"""
    hasil = tanya_llm("cpl", prompt, HasilCPL)

    md = "# Capaian Pembelajaran Lulusan (CPL)\n\n| Kode | Ranah | Rumusan | Profil | Alasan |\n|---|---|---|---|---|\n"
    md += "".join(f"| {c.kode} | {c.ranah} | {c.rumusan} | {', '.join(c.profil_lulusan)} | {c.alasan} |\n"
                  for c in hasil.cpl)
    peringatan = [p for c in hasil.cpl for p in cek_kata_kerja(c.kode, c.rumusan)]
    ranah_ada = {c.ranah for c in hasil.cpl}
    for r in RANAH:
        if r not in ranah_ada:
            peringatan.append(f"Belum ada CPL ranah {r}")
    periksa(peringatan)
    simpan("1_cpl", hasil, md)


def tahap_pemetaan(_args):
    print("TAHAP 2: Memetakan CPL ke mata kuliah dan bahan kajian")
    cpl = muat("1_cpl", HasilCPL)
    konteks = cari("mata kuliah prasyarat bahan kajian deskripsi mata kuliah")
    prompt = f"""Petakan CPL berikut ke setiap mata kuliah dalam daftar mata kuliah di DOKUMEN ACUAN.

Ketentuan:
- Setiap mata kuliah dibebani 2 sampai 4 CPL yang paling relevan.
- Setiap CPL harus dibebankan minimal ke satu mata kuliah.
- Perhatikan urutan semester: mata kuliah awal mendukung CPL level dasar.
- Cantumkan bahan kajian (BK) yang sesuai.

CPL (hasil tahap 1, sudah direview tim):
{cpl.model_dump_json(indent=2)}

KONTEKS RPS LAMA (hasil retrieval):
{konteks}"""
    hasil = tanya_llm("pemetaan", prompt, HasilPemetaan)

    kode_cpl = [c.kode for c in cpl.cpl]
    md = "# Matriks CPL terhadap Mata Kuliah\n\n| Mata kuliah | SKS | Smt | " + " | ".join(kode_cpl) + " | BK |\n"
    md += "|---|---|---|" + "---|" * len(kode_cpl) + "---|\n"
    for m in hasil.pemetaan:
        sel = " | ".join("✓" if k in m.cpl_dibebankan else "" for k in kode_cpl)
        md += f"| {m.mata_kuliah} | {m.sks} | {m.semester} | {sel} | {', '.join(m.bahan_kajian)} |\n"

    peringatan = []
    terpakai = {k for m in hasil.pemetaan for k in m.cpl_dibebankan}
    for m in hasil.pemetaan:
        for k in m.cpl_dibebankan:
            if k not in kode_cpl:
                peringatan.append(f"{m.mata_kuliah}: kode {k} tidak ada di daftar CPL")
    for k in kode_cpl:
        if k not in terpakai:
            peringatan.append(f"{k} belum dibebankan ke mata kuliah mana pun")
    periksa(peringatan)
    simpan("2_pemetaan", hasil, md)


def ambil_pemetaan_mk(nama_mk: str) -> PemetaanMK:
    pemetaan = muat("2_pemetaan", HasilPemetaan)
    for m in pemetaan.pemetaan:
        if m.mata_kuliah.lower() == nama_mk.lower():
            return m
    daftar = ", ".join(m.mata_kuliah for m in pemetaan.pemetaan)
    sys.exit(f"Mata kuliah '{nama_mk}' tidak ada di pemetaan. Pilihan: {daftar}")


def tahap_cpmk(args):
    print(f"TAHAP 3: Merumuskan CPMK untuk {args.mk}")
    mk = ambil_pemetaan_mk(args.mk)
    cpl = muat("1_cpl", HasilCPL)
    cpl_mk = [c for c in cpl.cpl if c.kode in mk.cpl_dibebankan]
    konteks = cari(f"RPS {args.mk} CPMK deskripsi evaluasi")
    prompt = f"""Rumuskan CPMK untuk mata kuliah {mk.mata_kuliah} ({mk.sks} SKS, semester {mk.semester}).

Ketentuan:
- 3 sampai 5 CPMK, masing-masing menunjuk ke CPL yang dibebankan di bawah ini.
- Setiap CPL yang dibebankan harus didukung minimal satu CPMK.
- Perbaiki kelemahan RPS lama yang tercatat di konteks.

CPL YANG DIBEBANKAN:
{json.dumps([c.model_dump() for c in cpl_mk], ensure_ascii=False, indent=2)}

BAHAN KAJIAN: {', '.join(mk.bahan_kajian)}

KONTEKS RPS LAMA (hasil retrieval):
{konteks}"""
    hasil = tanya_llm("cpmk", prompt, HasilCPMK)

    md = f"# CPMK {hasil.mata_kuliah}\n\n| Kode | Rumusan | CPL | Bloom |\n|---|---|---|---|\n"
    md += "".join(f"| {c.kode} | {c.rumusan} | {', '.join(c.cpl_terkait)} | {c.level_bloom} |\n"
                  for c in hasil.cpmk)
    md += f"\n**Catatan revisi:** {hasil.catatan_revisi}\n"
    peringatan = [p for c in hasil.cpmk for p in cek_kata_kerja(c.kode, c.rumusan)]
    didukung = {k for c in hasil.cpmk for k in c.cpl_terkait}
    for c in hasil.cpmk:
        for k in c.cpl_terkait:
            if k not in mk.cpl_dibebankan:
                peringatan.append(f"{c.kode} merujuk {k} yang tidak dibebankan ke MK ini")
    for k in mk.cpl_dibebankan:
        if k not in didukung:
            peringatan.append(f"{k} dibebankan tapi tidak didukung CPMK mana pun")
    periksa(peringatan)
    simpan(f"3_cpmk_{slug(args.mk)}", hasil, md)


def tahap_subcpmk(args):
    print(f"TAHAP 4: Menjabarkan Sub-CPMK untuk {args.mk}")
    cpmk = muat(f"3_cpmk_{slug(args.mk)}", HasilCPMK)
    konteks = cari(f"RPS {args.mk} rencana mingguan topik materi")
    prompt = f"""Jabarkan setiap CPMK berikut menjadi Sub-CPMK untuk mata kuliah {cpmk.mata_kuliah}.

Ketentuan:
- Total 10 sampai 14 Sub-CPMK, cukup untuk mengisi 14 minggu pembelajaran (di luar UTS dan UAS).
- Level Bloom Sub-CPMK meningkat bertahap hingga mencapai level CPMK induknya.
- Setiap Sub-CPMK punya 2 sampai 3 indikator penilaian yang dapat diamati.

CPMK (hasil tahap 3, sudah direview):
{cpmk.model_dump_json(indent=2)}

KONTEKS RPS LAMA (hasil retrieval):
{konteks}"""
    hasil = tanya_llm("subcpmk", prompt, HasilSubCPMK)

    md = f"# Sub-CPMK {hasil.mata_kuliah}\n\n| Kode | Rumusan | CPMK | Bloom | Indikator |\n|---|---|---|---|---|\n"
    md += "".join(f"| {s.kode} | {s.rumusan} | {s.cpmk_terkait} | {s.level_bloom} | {'<br>'.join(s.indikator)} |\n"
                  for s in hasil.sub_cpmk)
    kode_cpmk = {c.kode for c in cpmk.cpmk}
    peringatan = [p for s in hasil.sub_cpmk for p in cek_kata_kerja(s.kode, s.rumusan)]
    peringatan += [f"{s.kode} merujuk {s.cpmk_terkait} yang tidak ada"
                   for s in hasil.sub_cpmk if s.cpmk_terkait not in kode_cpmk]
    tercakup = {s.cpmk_terkait for s in hasil.sub_cpmk}
    peringatan += [f"{k} belum dijabarkan ke Sub-CPMK" for k in kode_cpmk - tercakup]
    periksa(peringatan)
    simpan(f"4_subcpmk_{slug(args.mk)}", hasil, md)


def tahap_rps(args):
    print(f"TAHAP 5: Menyusun RPS {args.mk}")
    mk = ambil_pemetaan_mk(args.mk)
    cpmk = muat(f"3_cpmk_{slug(args.mk)}", HasilCPMK)
    sub = muat(f"4_subcpmk_{slug(args.mk)}", HasilSubCPMK)
    konteks = cari(f"RPS {args.mk} referensi metode penilaian rencana mingguan")
    prompt = f"""Susun RPS lengkap 16 minggu untuk mata kuliah {mk.mata_kuliah}
({mk.sks} SKS, semester {mk.semester}).

Ketentuan:
- Minggu 8 = UTS, minggu 16 = UAS. Minggu lain diisi Sub-CPMK secara berurutan.
- Bentuk penilaian sesuai level Bloom (C5-C6 dinilai dengan proyek/studi kasus).
- Total bobot_persen dari 16 minggu harus tepat 100.
- Pertahankan referensi yang masih relevan dari RPS lama dan tambahkan yang mutakhir.

CPMK:
{cpmk.model_dump_json(indent=2)}

SUB-CPMK:
{sub.model_dump_json(indent=2)}

KONTEKS RPS LAMA (hasil retrieval):
{konteks}"""
    hasil = tanya_llm("rps", prompt, RPS)

    md = (f"# Rencana Pembelajaran Semester\n\n"
          f"**Mata kuliah:** {hasil.mata_kuliah}  \n**SKS:** {hasil.sks}  \n**Semester:** {hasil.semester}\n\n"
          f"**CPL dibebankan:** {', '.join(mk.cpl_dibebankan)}\n\n**Deskripsi:** {hasil.deskripsi}\n\n"
          "## CPMK\n" + "".join(f"- **{c.kode}** {c.rumusan} ({c.level_bloom})\n" for c in cpmk.cpmk) +
          "\n## Rencana mingguan\n\n| Minggu | Sub-CPMK | Materi | Metode | Pengalaman belajar | Penilaian | Bobot |\n"
          "|---|---|---|---|---|---|---|\n")
    md += "".join(f"| {p.minggu} | {p.sub_cpmk} | {p.materi} | {p.metode_pembelajaran} | "
                  f"{p.pengalaman_belajar} | {p.bentuk_penilaian} | {p.bobot_persen:g}% |\n"
                  for p in sorted(hasil.pertemuan, key=lambda p: p.minggu))
    md += "\n## Referensi\n" + "".join(f"- {r}\n" for r in hasil.referensi)

    peringatan = []
    total = sum(p.bobot_persen for p in hasil.pertemuan)
    if abs(total - 100) > 0.01:
        peringatan.append(f"Total bobot {total:g}%, seharusnya 100%")
    minggu = sorted(p.minggu for p in hasil.pertemuan)
    if minggu != list(range(1, 17)):
        peringatan.append(f"Minggu tidak lengkap/berulang: {minggu}")
    kode_sub = {s.kode for s in sub.sub_cpmk}
    dipakai = {p.sub_cpmk for p in hasil.pertemuan}
    peringatan += [f"{k} tidak muncul di rencana mingguan" for k in kode_sub - dipakai]
    for p in hasil.pertemuan:
        if p.minggu in (8, 16) and p.sub_cpmk not in ("UTS", "UAS"):
            peringatan.append(f"Minggu {p.minggu} seharusnya UTS/UAS")
    periksa(peringatan)
    simpan(f"5_rps_{slug(args.mk)}", hasil, md)


# ---------------------------------------------------------------
# PEMECAH DOKUMEN KURIKULUM
# Halaman disaring dulu dengan kode (gratis), lalu hanya halaman terpilih yang
# dikirim ke Gemini sekali. Hasilnya direview, lalu dipakai sebagai acuan/RAG.
# ---------------------------------------------------------------
POLA_KODE = re.compile(r"\b(PL|CPL|BK|MK|CPMK)[-\s]?\d{1,3}\b")

INSTRUKSI_EKSTRAKSI = """Anda adalah asisten yang mengekstrak data kurikulum pendidikan tinggi Indonesia
dari dokumen secara teliti dan APA ADANYA. Anda tidak merancang, memperbaiki, atau menilai isi kurikulum."""


def berkas_sumber(nama: str) -> Path:
    """Path relatif dicari dari folder kerja, lalu dari folder skrip."""
    path = Path(nama)
    if not path.exists() and not path.is_absolute():
        path = BASE / nama
    if not path.is_file():
        sys.exit(f"Berkas tidak ditemukan: {nama}")
    if path.suffix.lower() not in (".pdf", ".md", ".txt"):
        sys.exit("Format yang didukung: .pdf, .md, .txt")
    return path


def baca_halaman(path: Path) -> List[str]:
    """Teks per halaman. Berkas .md/.txt dianggap satu halaman."""
    if path.suffix.lower() == ".pdf":
        from pypdf import PdfReader
        return [p.extract_text() or "" for p in PdfReader(path).pages]
    return [path.read_text(encoding="utf-8")]


def ringkas_rentang(nomor: List[int]) -> str:
    """[1, 2, 3, 5] -> '1-3, 5'"""
    bagian, nomor = [], sorted(set(nomor))
    for n in nomor:
        if bagian and n == bagian[-1][1] + 1:
            bagian[-1][1] = n
        else:
            bagian.append([n, n])
    return ", ".join(str(a) if a == b else f"{a}-{b}" for a, b in bagian)


def urai_rentang(teks: str, jumlah: int) -> List[int]:
    """'1-3, 5' -> [1, 2, 3, 5]; ValueError jika format salah atau di luar 1..jumlah."""
    hasil = set()
    for bagian in filter(None, (b.strip() for b in teks.split(","))):
        a, _, b = bagian.partition("-")
        try:
            a, b = int(a), int(b or a)
        except ValueError:
            raise ValueError(f"'{bagian}' bukan nomor/rentang halaman (contoh: 20-35, 39)") from None
        if not 1 <= a <= b <= jumlah:
            raise ValueError(f"rentang '{bagian}' di luar 1-{jumlah}")
        hasil.update(range(a, b + 1))
    if not hasil:
        raise ValueError("tidak ada halaman dipilih")
    return sorted(hasil)


def pindai(halaman: List[str]) -> dict:
    info = []
    for i, teks in enumerate(halaman, 1):
        kode = {}
        for m in POLA_KODE.finditer(teks):
            kode[m.group(1)] = kode.get(m.group(1), 0) + 1
        info.append({"hal": i, "karakter": len(teks.strip()), "kode": kode})
    otomatis = [x["hal"] for x in info if x["kode"]]
    return {
        "jumlah_halaman": len(halaman),
        "halaman": info,
        "otomatis": ringkas_rentang(otomatis or range(1, len(halaman) + 1)),
        "tanpa_teks": sum(1 for x in info if x["karakter"] < 20),
    }


def tahap_pindai(args):
    path = berkas_sumber(args.berkas)
    print(json.dumps({"berkas": path.name, **pindai(baca_halaman(path))}, ensure_ascii=False))


def validasi_ekstraksi(h: HasilEkstraksi) -> List[str]:
    p = []
    for nama, kode in (("profil lulusan", [x.kode for x in h.profil_lulusan]),
                       ("CPL", [x.kode for x in h.cpl]),
                       ("BK", [x.kode for x in h.bahan_kajian]),
                       ("MK", [x.kode for x in h.mata_kuliah if x.kode])):
        p += [f"Kode {nama} ganda: {k}" for k in sorted({k for k in kode if kode.count(k) > 1})]
    kode_pl = {x.kode for x in h.profil_lulusan}
    kode_cpl = {x.kode for x in h.cpl}
    kode_bk = {x.kode for x in h.bahan_kajian}
    nama_mk = {x.nama for x in h.mata_kuliah}
    for c in h.cpl:
        p += cek_kata_kerja(c.kode, c.rumusan)
        if c.ranah not in RANAH:
            p.append(f"{c.kode}: ranah '{c.ranah}' tidak dikenal")
        p += [f"{c.kode} merujuk {k} yang tidak ada di profil lulusan"
              for k in c.profil_lulusan if kode_pl and k not in kode_pl]
    for m in h.mata_kuliah:
        p += [f"{m.nama} merujuk {k} yang tidak ada di daftar CPL" for k in m.cpl if k not in kode_cpl]
        p += [f"{m.nama} merujuk {k} yang tidak ada di daftar BK"
              for k in m.bahan_kajian if kode_bk and k not in kode_bk]
    for c in h.cpmk:
        if nama_mk and c.mata_kuliah not in nama_mk:
            p.append(f"{c.kode} ({c.mata_kuliah}): mata kuliah tidak ada di susunan MK")
        p += [f"{c.kode} ({c.mata_kuliah}) merujuk {k} yang tidak ada di daftar CPL"
              for k in c.cpl_terkait if k not in kode_cpl]
    if h.mata_kuliah:
        dipakai = {k for m in h.mata_kuliah for k in m.cpl}
        p += [f"{k} belum dibebankan ke mata kuliah mana pun" for k in sorted(kode_cpl - dipakai)]
    return p


def markdown_ekstraksi(h: BerkasEkstraksi) -> str:
    sel = lambda t: str(t).replace("|", "/").replace("\n", " ")
    md = f"# Hasil ekstraksi: {h.sumber}\n\nHalaman yang dipakai: {h.halaman_dipakai}\n\n## Profil lulusan\n\n"
    md += "".join(f"- **{x.kode}** {sel(x.deskripsi)} (hal. {x.halaman})\n" for x in h.profil_lulusan)
    md += "\n## CPL\n\n| Kode | Ranah | Rumusan | PL | Hal. |\n|---|---|---|---|---|\n"
    md += "".join(f"| {x.kode} | {x.ranah} | {sel(x.rumusan)} | {', '.join(x.profil_lulusan)} | {x.halaman} |\n"
                  for x in h.cpl)
    md += "\n## Bahan kajian\n\n| Kode | Nama | Cakupan | Hal. |\n|---|---|---|---|\n"
    md += "".join(f"| {x.kode} | {sel(x.nama)} | {sel(x.cakupan)} | {x.halaman} |\n" for x in h.bahan_kajian)
    md += "\n## Mata kuliah\n\n| Kode | Nama | SKS | Smt | CPL | BK | Hal. |\n|---|---|---|---|---|---|---|\n"
    md += "".join(f"| {x.kode} | {sel(x.nama)} | {x.sks} | {x.semester} | {', '.join(x.cpl)} | "
                  f"{', '.join(x.bahan_kajian)} | {x.halaman} |\n" for x in h.mata_kuliah)
    md += "\n## CPMK\n\n| Mata kuliah | Kode | Rumusan | CPL | Hal. |\n|---|---|---|---|---|\n"
    md += "".join(f"| {sel(x.mata_kuliah)} | {x.kode} | {sel(x.rumusan)} | {', '.join(x.cpl_terkait)} | {x.halaman} |\n"
                  for x in h.cpmk)
    md += "\n## Catatan\n\n" + "".join(f"- {c}\n" for c in h.catatan)
    return md


def tahap_ekstrak(args):
    path = berkas_sumber(args.berkas)
    halaman = baca_halaman(path)
    try:
        pilih = urai_rentang(args.halaman or pindai(halaman)["otomatis"], len(halaman))
    except ValueError as e:
        sys.exit(f"--halaman tidak valid: {e}")
    if not any(halaman[i - 1].strip() for i in pilih):
        sys.exit("Halaman terpilih tidak berisi teks. Kemungkinan PDF hasil scan; jalankan OCR dulu.")

    print(f"PEMECAH DOKUMEN: {path.name}")
    print(f"  {len(pilih)} dari {len(halaman)} halaman dikirim: {ringkas_rentang(pilih)}")
    teks = "\n\n".join(f"[Halaman {i}]\n{halaman[i - 1].strip()}" for i in pilih)
    prompt = f"""Ekstrak data kurikulum dari potongan dokumen "{path.name}" berikut.

Ketentuan:
- Salin kode dan rumusan PERSIS seperti di dokumen. Jangan memparafrase, memperbaiki, atau melengkapi.
  Rapikan hanya pemenggalan kata/baris akibat konversi PDF.
- Ambil: profil lulusan (PL), CPL beserta ranah dan PL terkaitnya, bahan kajian (BK), susunan mata kuliah
  (kode, nama, SKS, semester, CPL yang dibebankan, BK), dan CPMK tiap mata kuliah beserta CPL terkaitnya.
- Ranah CPL hanya boleh: Sikap, Pengetahuan, Keterampilan Umum, Keterampilan Khusus.
- Hubungan CPL-MK dan BK-MK boleh berasal dari tabel/matriks terpisah; gabungkan ke data mata kuliah.
- Nama mata kuliah di CPMK harus sama persis dengan nama di susunan mata kuliah.
- Isi kolom halaman dengan nomor dari penanda [Halaman n] tempat data ditemukan.
- Jika ada beberapa versi tabel untuk data yang sama, pakai versi yang paling lengkap dan konsisten,
  lalu tulis di catatan versi mana yang dipakai dan apa bedanya.
- Data yang tidak ada di dokumen dibiarkan kosong (daftar kosong, teks kosong, atau angka 0). Jangan mengarang.

=== ISI DOKUMEN ===
{teks}
=== AKHIR ISI DOKUMEN ==="""
    # tugasnya menyalin dan menyusun, bukan merancang, jadi tingkat berpikir rendah sudah cukup
    hasil = tanya_llm("ekstrak", prompt, HasilEkstraksi, sistem=INSTRUKSI_EKSTRAKSI, thinking="low")
    berkas = BerkasEkstraksi(**hasil.model_dump(), sumber=path.name, halaman_dipakai=ringkas_rentang(pilih))

    print(f"  Ditemukan: {len(berkas.profil_lulusan)} PL, {len(berkas.cpl)} CPL, {len(berkas.bahan_kajian)} BK, "
          f"{len(berkas.mata_kuliah)} MK, {len(berkas.cpmk)} CPMK")
    periksa(validasi_ekstraksi(berkas))
    DIR_EKSTRAK.mkdir(parents=True, exist_ok=True)
    simpan(f"ekstraksi/{slug(path.stem)}", berkas, markdown_ekstraksi(berkas))


# ---------------------------------------------------------------
# JAWABAN CONTOH UNTUK --dry-run (agar alur bisa dicoba tanpa API key)
# ---------------------------------------------------------------
_SUB = [f"Sub-CPMK-{i}" for i in range(1, 15)]
CONTOH_DRY_RUN = {
    "cpl": {"cpl": [
        {"kode": "CPL-01", "ranah": "Sikap", "rumusan": "Mampu menunjukkan sikap bertanggung jawab atas pekerjaan di bidang keahliannya secara mandiri", "profil_lulusan": ["PL1", "PL2", "PL3"], "alasan": "[contoh dry-run]"},
        {"kode": "CPL-02", "ranah": "Pengetahuan", "rumusan": "Mampu menjelaskan konsep pemodelan dan manajemen data organisasi", "profil_lulusan": ["PL2"], "alasan": "[contoh dry-run]"},
        {"kode": "CPL-03", "ranah": "Keterampilan Umum", "rumusan": "Mampu mengkaji implikasi teknologi informasi dengan memperhatikan nilai etika", "profil_lulusan": ["PL1", "PL3"], "alasan": "[contoh dry-run]"},
        {"kode": "CPL-04", "ranah": "Keterampilan Khusus", "rumusan": "Mampu merancang basis data untuk kebutuhan organisasi", "profil_lulusan": ["PL1", "PL2"], "alasan": "[contoh dry-run]"},
        {"kode": "CPL-05", "ranah": "Keterampilan Khusus", "rumusan": "Mampu menganalisis kebutuhan sistem informasi organisasi", "profil_lulusan": ["PL1", "PL3"], "alasan": "[contoh dry-run]"},
    ]},
    "pemetaan": {"pemetaan": [
        {"mata_kuliah": "Basis Data", "sks": 3, "semester": 3, "cpl_dibebankan": ["CPL-02", "CPL-04"], "bahan_kajian": ["BK3"], "alasan": "[contoh dry-run]"},
        {"mata_kuliah": "Analisis dan Perancangan Sistem", "sks": 3, "semester": 4, "cpl_dibebankan": ["CPL-04", "CPL-05"], "bahan_kajian": ["BK4"], "alasan": "[contoh dry-run]"},
        {"mata_kuliah": "Etika Profesi", "sks": 2, "semester": 6, "cpl_dibebankan": ["CPL-01", "CPL-03"], "bahan_kajian": ["BK7"], "alasan": "[contoh dry-run]"},
    ]},
    "cpmk": {"mata_kuliah": "Basis Data", "catatan_revisi": "[contoh dry-run]", "cpmk": [
        {"kode": "CPMK-1", "rumusan": "Mampu menjelaskan konsep basis data relasional", "cpl_terkait": ["CPL-02"], "level_bloom": "C2", "kata_kerja": "menjelaskan"},
        {"kode": "CPMK-2", "rumusan": "Mampu menerapkan SQL untuk mengelola data", "cpl_terkait": ["CPL-04"], "level_bloom": "C3", "kata_kerja": "menerapkan"},
        {"kode": "CPMK-3", "rumusan": "Mampu merancang basis data untuk studi kasus organisasi", "cpl_terkait": ["CPL-04"], "level_bloom": "C6", "kata_kerja": "merancang"},
    ]},
    "subcpmk": {"mata_kuliah": "Basis Data", "sub_cpmk": [
        {"kode": k, "rumusan": f"Mampu menguraikan topik ke-{i + 1} [contoh dry-run]",
         "cpmk_terkait": ["CPMK-1", "CPMK-2", "CPMK-3"][i * 3 // 14], "level_bloom": "C3",
         "indikator": ["indikator 1", "indikator 2"]} for i, k in enumerate(_SUB)]},
    "rps": {"mata_kuliah": "Basis Data", "sks": 3, "semester": 3, "deskripsi": "[contoh dry-run]",
            "referensi": ["Elmasri dan Navathe, Fundamentals of Database Systems"],
            "pertemuan": [
                {"minggu": m, "sub_cpmk": "UTS" if m == 8 else "UAS" if m == 16 else _SUB[m - 1 - (m > 8)],
                 "materi": "-", "metode_pembelajaran": "-", "pengalaman_belajar": "-",
                 "bentuk_penilaian": "Ujian" if m in (8, 16) else "Tugas",
                 "bobot_persen": 30 if m in (8, 16) else round(40 / 14, 4)}
                for m in range(1, 17)]},
    "ekstrak": {
        "profil_lulusan": [{"kode": "PL01", "deskripsi": "Analis sistem informasi [contoh dry-run]", "halaman": 1}],
        "cpl": [
            {"kode": "CPL01", "ranah": "Sikap", "rumusan": "Mampu menunjukkan sikap bertanggung jawab [contoh dry-run]", "profil_lulusan": ["PL01"], "halaman": 1},
            {"kode": "CPL02", "ranah": "Keterampilan Khusus", "rumusan": "Mampu merancang basis data [contoh dry-run]", "profil_lulusan": ["PL01"], "halaman": 1},
        ],
        "bahan_kajian": [{"kode": "BK01", "nama": "Data Management", "cakupan": "[contoh dry-run]", "halaman": 1}],
        "mata_kuliah": [{"kode": "MK01", "nama": "Basis Data", "sks": 3, "semester": 3, "cpl": ["CPL01", "CPL02"], "bahan_kajian": ["BK01"], "halaman": 1}],
        "cpmk": [{"mata_kuliah": "Basis Data", "kode": "CPMK-1", "rumusan": "Mampu merancang skema basis data relasional [contoh dry-run]", "cpl_terkait": ["CPL02"], "halaman": 1}],
        "catatan": ["[contoh dry-run] jawaban contoh, bukan hasil ekstraksi dokumen"],
    },
}


# ---------------------------------------------------------------
def main():
    global DRY_RUN
    parser = argparse.ArgumentParser(description="RAG perancangan kurikulum OBE dengan Gemini")
    parser.add_argument("tahap", choices=["index", "cpl", "pemetaan", "cpmk", "subcpmk", "rps", "pindai", "ekstrak"])
    parser.add_argument("--mk", help="Nama mata kuliah (wajib untuk cpmk, subcpmk, rps)")
    parser.add_argument("--berkas", help="Dokumen kurikulum .pdf/.md/.txt (wajib untuk pindai, ekstrak)")
    parser.add_argument("--halaman", help="Halaman yang diekstrak, contoh: \"20-35, 39\" (bawaan: hasil pindai)")
    parser.add_argument("--dry-run", action="store_true", help="Uji alur tanpa memanggil API")
    args = parser.parse_args()
    DRY_RUN = args.dry_run
    if args.tahap in ("cpmk", "subcpmk", "rps") and not args.mk:
        parser.error("--mk wajib diisi, contoh: --mk \"Basis Data\"")
    if args.tahap in ("pindai", "ekstrak") and not args.berkas:
        parser.error("--berkas wajib diisi, contoh: --berkas \"dokumen/arsip/kurikulum.pdf\"")
    KONTEKS.update(tahap=args.tahap, mk=args.mk or (Path(args.berkas).name if args.berkas else None))

    try:
        {"index": tahap_index, "cpl": tahap_cpl, "pemetaan": tahap_pemetaan,
         "cpmk": tahap_cpmk, "subcpmk": tahap_subcpmk, "rps": tahap_rps,
         "pindai": tahap_pindai, "ekstrak": tahap_ekstrak}[args.tahap](args)
    except KeyboardInterrupt:
        sys.exit("\nDihentikan oleh pengguna. File hasil tahap sebelumnya tetap aman.")
    except ServerSibuk:
        sys.exit("\nSemua penyedia (Gemini" + "".join(f", {n}" for n, c in CADANGAN.items() if c["key"])
                 + ") sibuk atau gagal. Tidak ada file yang diubah. Coba lagi 10-30 menit lagi, "
                 "atau tambahkan/ganti model cadangan (GROQ_API_KEY, QWEN_API_KEY).")
    except KuotaHabis as e:  # hanya terjadi saat indexing: embedding tidak punya cadangan
        sys.exit(f"\nKuota Gemini habis: {e}\nIndexing membutuhkan embedding Gemini; coba lagi besok.")


if __name__ == "__main__":
    main()
