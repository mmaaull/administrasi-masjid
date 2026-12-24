# BAB 4 — Use Case Diagram

> Draft v0.1. Satu aktor: PJ Administrasi Masjid (administrator). Kode UC di tabel dan diagram berikut diselaraskan untuk implementasi.

## 4.1 Aktor

Administrator mengelola transaksi, memeriksa saldo aktual, memfinalisasi laporan, mengakses rekap, dan mengelola data sistem. Jamaah, ketua takmir dan bendahara lain tidak menjadi aktor aplikasi pada scope awal.

## 4.2 Identifikasi use case

| ID | Use case | Referensi FR |
|---|---|---|
| UC-01 | Login | 001, 005 |
| UC-02 | Logout | 002 |
| UC-03 | Lihat dashboard | 006–015 |
| UC-04 | Kelola pemasukan | 016–022 |
| UC-05 | Kelola pengeluaran | 023–029 |
| UC-06 | Lihat riwayat transaksi | 030–036 |
| UC-07 | Perhitungan Keuangan Jumat | 037–056, 059 |
| UC-08 | Finalisasi laporan | 057, 059 |
| UC-09 | Revisi laporan | 058, 086 |
| UC-10 | Lihat riwayat plus/minus | 060–064 |
| UC-11 | Lihat laporan mingguan | 065, 068–069 |
| UC-12 | Lihat laporan bulanan | 066, 068–069 |
| UC-13 | Lihat laporan tahunan | 067, 068–069 |
| UC-14 | Export Excel | 070 |
| UC-15 | Export PDF | 071 |
| UC-16 | Cetak laporan | 072 |
| UC-17 | Salin laporan WhatsApp | 073 |
| UC-18 | Kelola kategori transaksi | 074–075, 079 |
| UC-19 | Kelola sumber dana | 076, 079 |
| UC-20 | Kelola master data lain | 077–079 |
| UC-21 | Kelola pengaturan | 080–082 |
| UC-22 | Backup data | 083 |
| UC-23 | Restore data | 084 |
| UC-24 | Lihat riwayat aktivitas | 085–087 |
| UC-25 | Kelola profil dan password | 003–004 |

Opsional FR-088–092 dapat ditambahkan dalam iterasi selanjutnya (lampiran dan impor, backup otomatis, pengingat). Audit pada transaksi/laporan adalah perilaku internal wajib, bukan hanya kegiatan melihat log. Autentikasi adalah precondition pada semua use case kecuali login; tidak perlu menggambar include login pada setiap use case.

## 4.3 Source PlantUML

Salin kode berikut ke editor PlantUML untuk merender diagram. Tiga use case kalkulasi tambahan merupakan subproses internal dari UC-07; bukan tambahan aktor.

```plantuml
@startuml
left to right direction
skinparam backgroundColor white
skinparam shadowing false
skinparam actorStyle stickman
skinparam actorBorderColor black
skinparam actorBackgroundColor black
skinparam usecaseBackgroundColor white
skinparam usecaseBorderColor black
skinparam ArrowColor black
skinparam rectangleBorderColor black

actor "PJ Administrasi Masjid\n(Administrator)" as A
rectangle "Sistem Informasi Administrasi dan Keuangan Masjid" {
  package "Autentikasi" {
    usecase "UC-01 Login" as UC01
    usecase "UC-02 Logout" as UC02
    usecase "UC-25 Kelola profil dan password" as UC25
  }
  package "Manajemen Keuangan" {
    usecase "UC-03 Lihat dashboard" as UC03
    usecase "UC-04 Kelola pemasukan" as UC04
    usecase "UC-05 Kelola pengeluaran" as UC05
    usecase "UC-06 Lihat riwayat transaksi" as UC06
  }
  package "Perhitungan Keuangan" {
    usecase "UC-07 Perhitungan Keuangan Jumat" as UC07
    usecase "Hitung saldo aktual" as CALCA
    usecase "Hitung saldo tulis" as CALCT
    usecase "Hitung plus/minus" as CALCD
    usecase "UC-08 Finalisasi laporan" as UC08
    usecase "UC-09 Revisi laporan" as UC09
    usecase "UC-10 Lihat riwayat plus/minus" as UC10
  }
  package "Pelaporan" {
    usecase "UC-11 Laporan mingguan" as UC11
    usecase "UC-12 Laporan bulanan" as UC12
    usecase "UC-13 Laporan tahunan" as UC13
    usecase "UC-14 Export Excel" as UC14
    usecase "UC-15 Export PDF" as UC15
    usecase "UC-16 Cetak laporan" as UC16
    usecase "UC-17 Salin laporan WhatsApp" as UC17
  }
  package "Master Data dan Sistem" {
    usecase "UC-18 Kelola kategori" as UC18
    usecase "UC-19 Kelola sumber dana" as UC19
    usecase "UC-20 Kelola master data lain" as UC20
    usecase "UC-21 Kelola pengaturan" as UC21
    usecase "UC-22 Backup data" as UC22
    usecase "UC-23 Restore data" as UC23
    usecase "UC-24 Lihat riwayat aktivitas" as UC24
  }
}
A -- UC01
A -- UC02
A -- UC03
A -- UC04
A -- UC05
A -- UC06
A -- UC07
A -- UC08
A -- UC09
A -- UC10
A -- UC11
A -- UC12
A -- UC13
A -- UC14
A -- UC15
A -- UC16
A -- UC17
A -- UC18
A -- UC19
A -- UC20
A -- UC21
A -- UC22
A -- UC23
A -- UC24
A -- UC25
UC07 ..> CALCA : <<include>>
UC07 ..> CALCT : <<include>>
UC07 ..> CALCD : <<include>>
UC08 ..> CALCA : <<include>>
UC08 ..> CALCT : <<include>>
UC08 ..> CALCD : <<include>>
@enduml
```

`include` menunjukkan kalkulasi wajib. Finalisasi menghitung ulang pada server, sedangkan revisi dapat berhenti pada draft; finalisasi revisi menggunakan UC-08 ketika disetujui. Diagram tidak mengharuskan draft selalu difinalisasi.

## 4.4 Use Case Specification utama

### UC-01 — Login

- Precondition: akun aktif tersedia.
- Trigger: administrator membuka halaman login.
- Main flow: input email dan password → validasi → autentikasi → regenerasi session → dashboard.
- Alternative: kredensial salah, akun tidak aktif, atau pembatasan percobaan login; tampilkan pesan aman.
- Postcondition: session valid.

### UC-04 — Kelola pemasukan

- Precondition: login, kategori dan tujuan dana tersedia.
- Trigger: membuka menu pemasukan.
- Main flow: isi data → validasi → simpan transaksi dan audit → hitung ulang ledger/rekap → tandai laporan terdampak.
- Alternative: data tidak valid ditolak; edit atau pembatalan membutuhkan alasan dan audit.
- Postcondition: transaksi aktif atau batal tercatat, saldo hidup konsisten.

### UC-05 — Kelola pengeluaran

- Precondition: login, kategori dan sumber dana tersedia.
- Main flow: isi waktu, keperluan, kategori, nominal, sumber dana → validasi → simpan dan audit → hitung ulang ledger/rekap.
- Alternative: data tidak valid ditolak; saldo negatif dapat memicu peringatan (usulan); edit atau batal mengikuti proses revisi.
- Postcondition: pengeluaran tercatat dan rekap konsisten.

### UC-07 — Perhitungan Keuangan Jumat

- Precondition: login, saldo awal dasar tersedia, periode terdefinisi.
- Trigger: pilih periode Jumat.
- Main flow:
  1. Buat atau buka draft untuk periode.
  2. Ambil saldo awal serta pemasukan dan pengeluaran periode.
  3. Input kelompok pecahan, uang luar, saldo rekening, penyesuaian dan waktu pemeriksaan.
  4. Hitung saldo aktual, infaq tulis, total pemasukan, saldo tulis dan plus/minus.
  5. Tampilkan hasil dan validasi kelengkapan.
  6. Simpan draft.
- Alternative: transaksi belum lengkap → kembali ke transaksi; laporan final telah ada → lihat versi atau gunakan UC-09; saldo awal atau cutoff belum valid → jangan finalisasi.
- Postcondition: draft perhitungan tersedia.

### UC-08 — Finalisasi laporan

- Precondition: draft lengkap, periode valid, kesinambungan saldo terverifikasi.
- Main flow: administrator meninjau dan menyetujui → sistem lock laporan → validasi ulang transaksi/input → hitung ulang → simpan snapshot transaksi, cash, rekening dan hasil → ubah status final secara atomik → audit.
- Alternative: data berubah sejak preview atau ada periode sebelumnya perlu revisi → hentikan dan minta review ulang; gagal database → rollback.
- Postcondition: satu versi final berlaku. Versi final sebelumnya (jika ada) tetap tersedia sebagai superseded.

### UC-09 — Revisi laporan

- Precondition: versi final tersedia.
- Main flow: masukkan alasan → buat draft versi baru → koreksi transaksi atau pemeriksaan aktual dengan alasan → hitung ulang → simpan draft → gunakan UC-08 saat siap disahkan.
- Alternative: administrator belum siap menyetujui → draft tetap tersedia; versi final lama tetap berlaku dengan indikator perlu revisi jika ledger berubah.
- Postcondition: riwayat versi tidak hilang dan dampak pada laporan berikutnya ditandai.

### UC-14 / UC-15 / UC-16 / UC-17 — Keluaran laporan

- Precondition: login dan data laporan tersedia.
- Main flow: pilih periode/versi → preview data → pilih Excel, PDF, cetak atau salin teks → hasil dibuat dari sumber yang sama.
- Alternative: data tidak tersedia atau export gagal → tampilkan pesan, tidak membuat file kosong seolah valid.
- Postcondition: laporan dapat digunakan; tidak mengubah saldo.

### UC-22 / UC-23 — Backup dan restore

- Precondition: login dan autentikasi ulang untuk operasi sensitif.
- Backup: pilih tindakan → cadangkan database dan lampiran yang relevan → validasi hasil → simpan di lokasi terlindungi.
- Restore: pilih backup terpercaya → validasi format/versi → buat backup sebelum restore → konfirmasi → pulihkan dalam mode pemeliharaan → verifikasi integritas dan catat aktivitas.
- Alternative: backup/restore gagal → tampilkan pesan dan jalankan prosedur pemulihan.
- Postcondition: backup tersedia atau data dipulihkan secara terverifikasi.

## 4.5 Use case lain — ringkasan kontrak

Semua memerlukan administrator terautentikasi.

| Use case | Main flow / hasil |
|---|---|
| UC-02 | Logout, invalidasi session dan token CSRF. |
| UC-03 | Pilih periode, tampilkan indikator saldo dan grafik dengan tanggal pemeriksaan. |
| UC-06 | Cari/filter transaksi, lihat detail, unduh riwayat. |
| UC-10 | Filter selisih, lihat grafik, simpan catatan melalui draft/revisi jika laporan final. |
| UC-11 | Pilih minggu, lihat draft atau versi final yang dilabeli. |
| UC-12 | Pilih bulan kalender, hitung rekap ledger. |
| UC-13 | Pilih tahun kalender, hitung rekap ledger. |
| UC-18 | Tambah/edit/nonaktifkan kategori; pertahankan pemetaan historis dan audit. |
| UC-19 | Tambah/edit/nonaktifkan sumber dana; jangan hapus data terpakai. |
| UC-20 | Kelola metode pembayaran dan kelompok pecahan. |
| UC-21 | Atur identitas, saldo awal dan periode dengan validasi. |
| UC-24 | Filter dan baca audit log tanpa fungsi edit/hapus. |
| UC-25 | Ubah profil/password dengan validasi dan konfirmasi kredensial bila relevan. |
