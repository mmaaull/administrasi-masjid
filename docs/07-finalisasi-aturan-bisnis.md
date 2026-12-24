# BAB 7 — Finalisasi Aturan Bisnis dan Roadmap Implementasi

> Draft v0.1. Dokumen ini berfungsi sebagai decision log. Jangan menganggap aturan yang belum dikonfirmasi sebagai keputusan final.

## 7.1 Keputusan dan fakta yang sudah diketahui

| ID | Keputusan/fakta | Status |
|---|---|---|
| D-01 | Website untuk pekerjaan PJ Administrasi Masjid. | Dikonfirmasi melalui penjelasan pengguna |
| D-02 | Pemasukan meliputi infaq dan uang peminjaman masjid. | Dikonfirmasi; pengelompokan belum pasti |
| D-03 | Laporan dibuat setiap Jumat. | Dikonfirmasi |
| D-04 | Pemasukan/pengeluaran dicatat melalui website, rekap dihitung otomatis. | Dikonfirmasi |
| D-05 | Google Sheets API dikeluarkan dari scope. | Disepakati |
| D-06 | Rumus saldo aktual, saldo tulis dan plus/minus cocok dengan laporan 11 dan 18 Des. | Terverifikasi secara aritmetika |
| D-07 | PHP/Laravel, Livewire, Tailwind CSS dan MySQL. | Rekomendasi teknologi yang dipakai sebagai acuan rancangan |
| D-08 | Export Excel/PDF, cetak, format WhatsApp. | Usulan fitur |
| D-09 | Satu role administrator, tanpa registrasi publik. | Usulan desain |
| D-10 | Draft/final/revisi, snapshot, audit dan backup. | Usulan desain untuk integritas data |

## 7.2 Pertanyaan konfirmasi

Catatan isian formulir yang belum dikirim secara lengkap mengarah bahwa uang cash merupakan akumulasi semua uang dan uang luar adalah bagian dari cash. Dua jawaban tersebut dicatat sebagai petunjuk awal, bukan konfirmasi final. Isian lainnya yang terpotong tidak ditafsirkan sebagai jawaban.

### Q-01 — Uang infaq cash Jumat kemarin

Apakah kelompok pecahan tersebut merupakan akumulasi seluruh uang cash yang tersimpan, atau hanya infaq Jumat sebelumnya?

- Petunjuk awal: akumulasi semua.
- Status: perlu konfirmasi eksplisit.
- Dampak: BR-018–021, FR-038–044, cash_counts.
- Jawaban final: akumulasi seluruh uang cash yang tersimpan

### Q-02 — Uang luar

Apa yang dimaksud uang luar? Di mana uang itu disimpan dan apakah sudah termasuk dalam kelompok pecahan lain?

- Petunjuk awal: bagian dari akumulasi seluruh uang cash.
- Status: definisi dan pencegahan penghitungan ganda perlu dikonfirmasi.
- Dampak: outside_cash, rumus cash_total.
- Jawaban final: Jadi setiap nominal uang cash itu kan dikelompokkan masing masing 10 lembar setiap nominal uang. Nah uang luar ini merupakan uang yang tidak ada kelompokknya

### Q-03 — Penyesuaian rekening

Apa arti pengurangan Rp220.572 dan penambahan Rp222.000 pada 11 Desember, serta pengurangan Rp152.375 pada 18 Desember? Apakah itu uang nonmasjid, QRIS, biaya, transaksi beda periode, atau hal lain?

- Status: belum dikonfirmasi.
- Dampak: BR-022–027, bank_adjustments, pengakuan transaksi dan saldo aktual.
- Jawaban final: Itu merupakan pengeluaran dan pemasukan yang terjadi di Saldo Rekening / QRIS

### Q-04 — Infaq baru Jumat

Apakah infaq baru Jumat pada laporan 18 Desember berasal dari 18 Desember atau 11 Desember? Pada tanggal berapa infaq QRIS dan kegiatan dimasukkan?

- Status: belum dikonfirmasi.
- Dampak: batas periode, tanggal pengakuan pemasukan, agregasi.
- Jawaban final: Infaq Baru Jumat itu merupakan infaq berasal dari jumat sebelumnya jadi berasal dari 11 Desember. Dan seluruh infaq itu dihitung pemasukan di hari kamis 17 Desember, dan dilaporkan dihari 18 Desember

### Q-05 — Waktu pemeriksaan dan cutoff

Apakah pemeriksaan uang aktual dilakukan sebelum atau setelah salat Jumat? Pukul berapa batas transaksi yang masuk laporan? Apakah pemeriksaan aktual dan pembukuan merujuk waktu yang sama?

- Status: belum dikonfirmasi.
- Usulan teknis: interval setengah terbuka dengan cutoff WIB; jika waktu hitung aktual berbeda, tentukan rekonsiliasi timing yang benar.
- Dampak: FR-037/082, BR-001–006, counted_at dan periode.
- Jawaban final: Hari Kamis 23.59

### Q-06 — Uang peminjaman masjid

Apakah uang peminjaman masjid termasuk infaq kegiatan, infaq Jumat, atau pemasukan tersendiri? Apakah ada uang titipan/jaminan yang bukan pemasukan milik masjid?

- Status: belum dikonfirmasi.
- Dampak: kategori dan report_group, total infaq, total pemasukan; uang titipan bila ada perlu aturan khusus.
- Jawaban final: Uang Peminjaman merupakan Infaq Kegiatan juga

### Q-07 — Pengeluaran

Apakah setiap pengeluaran dicatat satu per satu dengan tanggal, keperluan, nominal, dan sumber pembayaran? Apakah satu transaksi dapat dibayar sebagian cash dan sebagian rekening?

- Status: belum dikonfirmasi.
- Dampak: struktur transactions, kategori, sumber dana, potensi kebutuhan split payment.
- Jawaban final: Iya dicatat satu per satau. Bisa

### Q-08 — Selisih plus/minus

Apakah plus/minus hanya dicatat sebagai riwayat atau ada koreksi pembukuan untuk menyamakan saldo? Jika ada, bagaimana cara menentukan dan menyetujui penyesuaian?

- Status: belum dikonfirmasi.
- Usulan: selisih bukan transaksi otomatis; koreksi dilakukan dengan alasan dan audit.
- Dampak: BR-041–046, catatan selisih dan koreksi saldo.
- Jawaban final: Itu nanti saja biar testing dulu soalnya perlu implementasi dulu

### Q-09 — Transfer internal dan QRIS

Apakah cash disetorkan ke rekening? Apakah QRIS masuk rekening langsung atau melalui pencairan? Bagaimana biaya layanan diakui? Apakah dana belum cair masuk saldo aktual?

- Status: belum dikonfirmasi.
- Dampak: transaksi transfer, clearing account, pengakuan pemasukan, rekening disesuaikan.
- Jawaban final: Iya cash pasti akan disetorkan ke rekening. QRIS melalui pencairan dulu. Dan pertanyaan 2 terakhir nunggu testing dulu

### Q-10 — Revisi laporan

Apakah laporan Jumat yang telah disampaikan dapat direvisi? Apakah harus dibuat laporan revisi dan disampaikan ulang, atau koreksi dibukukan pada periode berjalan?

- Status: belum dikonfirmasi.
- Usulan: pertahankan versi asli, buat draft revisi, finalisasi ulang secara kronologis dan tandai dampak ke periode berikutnya.
- Dampak: snapshot, status laporan, audit, logika koreksi.
- Jawaban final: pertahankan versi asli, buat draft revisi, finalisasi ulang secara kronologis dan tandai dampak ke periode berikutnya.

## 7.3 Keputusan teknis tambahan sebelum implementasi produksi

| ID | Hal yang perlu ditetapkan | Usulan awal |
|---|---|---|
| T-01 | Identitas masjid | Nama, alamat, logo melalui pengaturan. |
| T-02 | Saldo awal dan waktu mulai | Satu saldo tulis dasar dengan waktu efektif yang jelas. |
| T-03 | Migrasi data lama | Impor hanya data yang tersedia; riwayat plus/minus saja masuk legacy_reconciliations. |
| T-04 | Tanggal historis 23 Juli | Verifikasi, karena bukan Jumat apabila tahun 2026. |
| T-05 | Format laporan | Ikuti catatan manual dan sesuaikan pemasukan lainnya bila diperlukan. |
| T-06 | Hosting | PHP/MySQL, HTTPS, backup, dukungan cron sesuai kebutuhan. |
| T-07 | Versi dan package | Verifikasi versi Laravel/PHP/Livewire dan kompatibilitas Composer/NPM. |
| T-08 | Pencadangan | Frekuensi, retensi, lokasi privat terpisah, prosedur restore; belum disepakati. |
| T-09 | Performa | Tentukan volume data uji dan perangkat/jaringan untuk target NFR. |
| T-10 | Akses | Tetapkan akun admin awal serta prosedur pemulihan akses. |

## 7.4 Roadmap

| Tahap | Pekerjaan | Output / kriteria selesai | Status |
|---|---|---|---|
| 1 | Analisis kebutuhan | FR-001–092, NFR-001–024 | Draft tersedia (BAB 1) |
| 2 | Aturan bisnis | BR-001–060 dan keputusan Q-01–10 | Draft tersedia (BAB 2), konfirmasi belum selesai |
| 3 | Business Flow | Enam diagram dan alur koreksi | Draft tersedia (BAB 3) |
| 4 | Use Case | 25 UC dan PlantUML | Draft tersedia (BAB 4) |
| 5 | Database | ERD dan 15 tabel inti, 2 opsional | Draft tersedia (BAB 5) |
| 6 | Validasi | Fixture, expected result, rencana test | Draft tersedia (BAB 6) |
| 7 | Finalisasi SRS | Keputusan bisnis disetujui, dokumen konsisten | Belum final |
| 8 | UI/UX | Wireframe dan desain form, laporan, dashboard | Belum dimulai |
| 9 | Inisialisasi | Laravel, Livewire, DB, env, auth, test environment | Belum dimulai |
| 10 | Implementasi inti | Master, transaksi, saldo awal, perhitungan Jumat, revisi | Belum dimulai |
| 11 | Pelaporan dan keamanan data | Export, dashboard, audit, backup/restore | Belum dimulai |
| 12 | Testing/UAT | Unit, feature, integrasi, keamanan, acceptance | Belum dimulai |
| 13 | Deployment | Hosting, konfigurasi, backup, pemulihan | Belum dimulai |

## 7.5 Urutan implementasi setelah persetujuan

1. Inisialisasi repository, environment dan autentikasi administrator.
2. Migration, model, factory dan seeder master data.
3. Saldo awal dan validasi periode.
4. CRUD pemasukan/pengeluaran, audit dan pencarian riwayat.
5. FinancialService dan unit test perhitungan.
6. Input pemeriksaan aktual, bank adjustments dan ReconciliationService.
7. Draft/final/revisi serta snapshot laporan Jumat.
8. Riwayat plus/minus, dashboard dan laporan bulanan/tahunan.
9. Export Excel/PDF/cetak/format WhatsApp.
10. Backup/restore, pengamanan produksi, pengujian integrasi dan UAT.

## 7.6 Definition of Ready (sebelum mengunci logika)

- [ ] Q-01–10 dijawab dan disetujui.
- [ ] Cutoff mingguan dan waktu pengakuan infaq ditetapkan.
- [ ] Uang luar, penyesuaian rekening dan QRIS didefinisikan.
- [ ] Pemetaan kategori pemasukan dan pengeluaran disepakati.
- [ ] Mekanisme perubahan transaksi dan revisi laporan disepakati.
- [ ] Saldo awal serta data migrasi dipastikan.
- [ ] BAB 1–6 diperbarui agar konsisten dengan keputusan.
- [ ] Rancangan ditetapkan sebagai SRS v1.0.

## 7.7 Panduan penggunaan dokumentasi

Simpan ketujuh file Markdown di folder `docs/` pada repository. Gunakan FR/BR/UC sebagai referensi saat membuat issue, migration, service, komponen Livewire, dan test. Ketika keputusan bisnis berubah, revisi file terkait secara bersamaan dan simpan perubahan dalam Git.

Dokumen ini bukan kode Laravel yang sudah berjalan. Diagram tersedia dalam source Mermaid/PlantUML; render dan verifikasi pada editor pilihan saat pengembangan. Jangan menambahkan Google Sheets API atau fitur di luar scope tanpa keputusan baru.
