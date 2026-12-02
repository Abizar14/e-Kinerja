#!/usr/bin/env python3
"""
Menyalin angka SPM dan indikator mutu dari file Excel puskesmas ke
database/seed/data_awal.json, supaya isi aplikasi sama dengan Excel.

Pemakaian:

    python3 tools/excel_ke_data_awal.py \
        --spm  "SPM_TC_2026.xlsx" \
        --mutu "REKAP_Indikator_Mutu_2026.xlsx" \
        [--berkas database/seed/data_awal.json]

Yang diubah hanya bagian "spm" dan "mutu". Bagian lain (pegawai, alias,
posyandu, belum_cocok) dibiarkan apa adanya. Untuk indikator mutu yang
kodenya sudah ada, daftar PJ (nama pegawai yang sudah dicocokkan) tetap
dipakai; yang diperbarui hanya nama, target, dan angka bulanan.

Angka di Excel ditulis dengan banyak gaya (0,85 / "86,67 %" / "0%%" /
100 / 52). Semuanya diubah menjadi angka persen (0-100). Angka yang
meragukan tetap diimpor, tetapi dicetak di akhir supaya bisa dicek.

Butuh paket openpyxl:  pip install openpyxl
"""

import argparse
import json
import re
import sys
from pathlib import Path

try:
    import openpyxl
except ImportError:
    sys.exit("Paket openpyxl belum terpasang. Jalankan: pip install openpyxl")

# Nama sheet di file mutu -> kode kelompok di aplikasi.
SHEET_MUTU = {
    "KLASTER 1": "K1",
    "KLASTER 2": "K2",
    "KLASTER 3": "K3",
    "KLASTER 4": "K4",
    "KLASTER 5": "K5",
    "PPI": "PPI",
    "KESELAMATAN PASIEN": "KP",
    "K3": "K3L",
}

# Kolom bulan pada sheet mutu: G-L (Jan-Jun), N-S (Jul-Des).
KOLOM_BULAN_MUTU = list(range(7, 13)) + list(range(14, 20))

# Kolom pada sheet SPM.
KOLOM_BULAN_SPM = list(range(5, 17))  # E-P
KOLOM_SASARAN_RIIL = 17  # Q
KOLOM_SASARAN_DKK = 18  # R

catatan = []


def teks(nilai):
    return "" if nilai is None else str(nilai).strip()


def ke_angka_biasa(nilai):
    """Angka mentah (untuk SPM): spasi/kosong menjadi None."""
    if nilai is None:
        return None
    if isinstance(nilai, bool):
        return None
    if isinstance(nilai, (int, float)):
        return float(nilai)
    t = teks(nilai).replace(".", "").replace(",", ".")
    if t == "":
        return None
    try:
        return float(t)
    except ValueError:
        return None


def ke_persen(nilai, tempat):
    """
    Ubah isi sel menjadi angka persen 0-100.

    - Teks berisi tanda % ("86,67 %", "0%%", "78.57%") dibaca apa adanya.
    - Angka <= 2 dianggap pecahan (format persen Excel): 0,85 -> 85.
    - Angka > 2 dianggap sudah persen: 52 -> 52.
    """
    if nilai is None or isinstance(nilai, bool):
        return None

    if isinstance(nilai, (int, float)):
        angka = float(nilai)
        hasil = angka * 100 if abs(angka) <= 2 else angka
    else:
        t = teks(nilai)
        if t == "":
            return None
        bersih = t.replace("%", "").replace(" ", "").replace(",", ".")
        try:
            angka = float(bersih)
        except ValueError:
            catatan.append(f"{tempat}: '{t}' bukan angka, dianggap kosong.")
            return None
        # Teks tanpa tanda % diperlakukan seperti angka biasa.
        hasil = angka if "%" in t or abs(angka) > 2 else angka * 100

    hasil = round(hasil, 2)
    if hasil < 0 or hasil > 100:
        catatan.append(f"{tempat}: tertulis {nilai!r}, terbaca {hasil}% (di luar 0-100).")
    return hasil


def baca_spm(berkas):
    wb = openpyxl.load_workbook(berkas, data_only=True)
    hasil = []

    for ws in wb.worksheets:
        cocok = re.search(r"(20\d\d)", ws.title)
        if not cocok:
            continue
        tahun = int(cocok.group(1))

        for r in range(1, ws.max_row + 1):
            kode = teks(ws.cell(r, 3).value)
            if not re.fullmatch(r"SPM\s*\d+", kode, re.I):
                continue
            # Tabel ringkas di bawah tabel utama memakai kode yang sama;
            # yang diambil hanya baris yang punya angka bulanan.
            if any(h["tahun"] == tahun and h["kode_spm"] == kode for h in hasil):
                continue

            target = ke_angka_biasa(ws.cell(r, 4).value)
            if target is not None and target <= 1:
                target *= 100  # Excel menulis 100% sebagai 1

            hasil.append({
                "tahun": tahun,
                "kode_spm": kode,
                "nama": teks(ws.cell(r, 2).value),
                "target": target if target is not None else 100,
                "sasaran_riil": ke_angka_biasa(ws.cell(r, KOLOM_SASARAN_RIIL).value),
                "sasaran_dkk": ke_angka_biasa(ws.cell(r, KOLOM_SASARAN_DKK).value),
                "bulanan": [ke_angka_biasa(ws.cell(r, k).value) for k in KOLOM_BULAN_SPM],
            })

    return hasil


def baca_mutu(berkas):
    wb = openpyxl.load_workbook(berkas, data_only=True)
    hasil = []

    for ws in wb.worksheets:
        kelompok = SHEET_MUTU.get(ws.title.strip().upper())
        if kelompok is None:
            print(f"  Sheet '{ws.title}' dilewati (tidak dikenal).")
            continue

        nomor = 0
        jenis_terakhir = ""

        for r in range(7, ws.max_row + 1):
            nama = teks(ws.cell(r, 3).value)
            jenis = teks(ws.cell(r, 2).value)
            if jenis:
                jenis_terakhir = jenis
            if nama.lower() == "mengetahui" or jenis.lower() == "mengetahui":
                break  # mulai blok tanda tangan, tabel indikator sudah selesai
            if nama == "":
                continue

            nomor += 1
            kode = f"MUT-{kelompok}-{nomor:02d}"
            tempat = f"{ws.title} baris {r} ({kode})"

            target_mentah = ws.cell(r, 6).value
            operator = ">="
            if isinstance(target_mentah, str) and target_mentah.strip().startswith("<"):
                operator = "<="
                target_mentah = target_mentah.strip().lstrip("<").strip()
            target = ke_persen(target_mentah, tempat + " target")

            hasil.append({
                "kode": kode,
                "kelompok": kelompok,
                "jenis_pelayanan": jenis_terakhir or None,
                "nama": nama,
                "pj_teks": re.sub(r"\s*\n\s*", " / ", teks(ws.cell(r, 4).value)),
                "profil": ws.cell(r, 5).value is True,
                "target": target,
                "operator": operator,
                "bulanan": [
                    ke_persen(ws.cell(r, k).value, f"{tempat} bulan {i + 1}")
                    for i, k in enumerate(KOLOM_BULAN_MUTU)
                ],
                "analisa": teks(ws.cell(r, 21).value) or None,
                "rtl": teks(ws.cell(r, 22).value) or None,
            })

    return hasil


def main():
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--spm", help="file Excel SPM (sheet 'SPM 2026', 'SPM 2025', ...)")
    p.add_argument("--mutu", help="file Excel REKAP Indikator Mutu")
    p.add_argument("--berkas", default="database/seed/data_awal.json")
    a = p.parse_args()

    if not a.spm and not a.mutu:
        p.error("isi --spm dan/atau --mutu")

    berkas = Path(a.berkas)
    data = json.loads(berkas.read_text(encoding="utf-8")) if berkas.is_file() else {}

    if a.spm:
        data["spm"] = baca_spm(a.spm)
        print(f"SPM: {len(data['spm'])} baris dari {a.spm}")

    if a.mutu:
        lama = {m.get("kode"): m for m in data.get("mutu", [])}
        baru = baca_mutu(a.mutu)
        for m in baru:
            sebelumnya = lama.get(m["kode"])
            # PJ yang sudah dicocokkan dengan nama pegawai tetap dipakai.
            m["pj"] = sebelumnya.get("pj", []) if sebelumnya else []
            if sebelumnya and sebelumnya.get("pj_teks"):
                m["pj_teks"] = sebelumnya["pj_teks"]
        hilang = sorted(set(lama) - {m["kode"] for m in baru})
        data["mutu"] = baru
        print(f"Mutu: {len(baru)} indikator dari {a.mutu}")
        if hilang:
            print("  Kode lama yang tidak ada lagi di Excel: " + ", ".join(hilang))
        tanpa_pj = [m["kode"] for m in baru if not m["pj"]]
        if tanpa_pj:
            print(f"  {len(tanpa_pj)} indikator belum punya PJ yang cocok dengan pegawai.")

    berkas.parent.mkdir(parents=True, exist_ok=True)
    berkas.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"Tersimpan: {berkas}")

    if catatan:
        print(f"\nAngka yang perlu dicek di Excel ({len(catatan)}):")
        for c in catatan:
            print("  - " + c)


if __name__ == "__main__":
    main()
