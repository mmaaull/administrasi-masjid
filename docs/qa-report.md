# Laporan QA Tahap 18 — 27 Desember 2026

**Status: blocked/partial untuk penerimaan produksi.** Pengujian teknis pada database terisolasi lulus, tetapi keputusan keuangan Q-04/05/08/09/10 dan T-02, sumber historis T-03/04, format T-05, hosting/backup T-06/08, volume uji T-09, serta UAT belum selesai. Finalisasi resmi dan restore produksi tetap dinonaktifkan. Dokumen ini tidak menyatakan aplikasi siap live.

## Lingkungan dan bukti eksekusi

| Pemeriksaan | Hasil |
|---|---|
| Runtime lokal | PHP 8.2.12, Laravel 12.78.0, Node 22.15.1, npm 11.21.3; MySQL 8.4.3 pada database uji. |
| Unit/feature | `php artisan test --compact`: **96 test, 1.363 assertion lulus**. `phpunit.xml` mengunci SQLite `:memory:` dan setiap test DB kritis memeriksa identitas koneksi sebelum migration. |
| Integrasi MySQL | `php artisan test tests/Integration --compact`: **9 test, 175 assertion lulus**. Test memakai schema uji yang bernama eksplisit, transaksi rollback/cleanup fixture sintetis, tanpa mengubah database aplikasi. FT-12 diliput guard/constraint/locking, tetapi finalisasi resmi masih ditolak kebijakan. |
| Benchmark terpisah | `php artisan test tests/Performance/FinanceBenchmarkMysqlTest.php --compact`: **1 test, 9 assertion lulus**. Pada `administrasi_masjid_stage17_test` dengan 1.000 transaksi sintetis, perhitungan `FinancialService::previewPeriod` **104,94 ms** dan respons dashboard **1.655,33 ms**, PHP CLI lokal server-side. Fixture dibersihkan. Angka tidak mencakup jaringan, rendering browser, perangkat HP, ataupun volume target T-09. |
| Dependency | `composer validate --no-check-publish` dan `composer check-platform-reqs` lulus. `npm audit --offline --json` melaporkan 0 vulnerability dari cache lokal (163 dependency), tetapi cache dapat usang. `composer audit --locked --no-interaction --format=summary` **tidak selesai**: koneksi ke Packagist gagal, sehingga status advisory Composer belum diketahui. |
| Aset dan format | `vendor/bin/pint --test`, `php artisan view:cache`, `npm.cmd run build` (Vite 7.3.8, 62 modul) dan `git diff --check` lulus. `php -m` tidak menampilkan Xdebug/PCOV; persentase code coverage tidak diukur. |

## Matriks kebutuhan fungsional

Status `teknis` berarti perilaku kode/test tersedia, bukan persetujuan pemakaian angka sebagai laporan resmi.

| ID | Hasil dan bukti | Status / celah |
|---|---|---|
| FR-001–005 | `AdministratorAuthTest`, `SecurityRegressionTest`; login, logout, profil, password, guest/admin aktif. | Teknis lulus; pemulihan akses T-10 belum diputuskan. |
| FR-006–015 | `DashboardTest`, `ReportOverviewTest`; ledger hidup, snapshot aktual bertanggal, arus/grafik/transaksi terbaru. | Partial: jadwal FR-014 dan angka resmi menunggu cutoff/baseline T-02/Q-04/05. |
| FR-016–022 | `IncomeManagerTest`, `IncomeMysqlTest`, `HistoryAndAuditTest`; validasi, idempotensi, audit, total. | Partial: QRIS/peminjaman belum diakui karena Q-06/09. |
| FR-023–029 | `ExpenseManagerTest`, `ExpenseMysqlTest`; CRUD, alokasi eksplisit, pembatalan, total. | Partial: kebijakan operasional split Q-07 belum disahkan. |
| FR-030–036 | `HistoryAndAuditTest`, `ExportTest`; filter, detail dan unduhan. | Teknis lulus untuk income/expense; transfer internal bersyarat belum dipilih. |
| FR-037–056 | `FridayDraftTest`, `FridayDraftMysqlTest`, `FinancialServiceTest`, `ReconciliationServiceTest`; input, draft dan rumus preview. | Partial: output draft/provisional, bukan laporan resmi. |
| FR-057–059 | `WeeklyReportReviewTest`, `ReportLockMysqlTest`; review fingerprint, snapshot/child guard, penanda revisi. | **Blocked**: finalisasi dan revisi final resmi sengaja menolak sampai Q/T disetujui. |
| FR-060–064 | `DifferenceHistoryTest`, `DifferenceHistoryMysqlTest`, `OptionalFeaturesTest`; selisih final/legacy parsial tanpa duplikasi tanggal. | Partial: final resmi belum diterbitkan; legacy nyata belum diimpor. |
| FR-065–073 | `ReportOverviewTest`, `ExportTest`; rekap WIB, XLSX/PDF/cetak/salin teks. | Partial: format resmi T-05 dan UAT file/clipboard belum disahkan. |
| FR-074–079 | `MasterDataTest`, `FinancialSchemaTest`; master aktif/nonaktif dan histori. | Teknis lulus; mapping provisional tetap dinonaktifkan. |
| FR-080–082 | `MosqueSettingsTest`, `FinancialServiceTest`; identitas, baseline dan usulan periode. | Partial: baseline/cutoff resmi T-02/Q-04/05 belum disahkan. |
| FR-083–084 | `BackupTest`, `BackupRestoreMysqlTest`, `OptionalFeaturesMysqlTest`; backup privat, checksum, SQL restore uji. | Partial: restore produksi dan restore file lampiran belum tersedia; T-06/08. |
| FR-085–087 | `HistoryAndAuditTest`, `WeeklyReportReviewTest`, `SecurityRegressionTest`; audit transaksi dan aktivitas. | Partial: FR-086 perubahan laporan resmi bergantung finalisasi yang terkunci. |
| FR-088–090 (dipilih) | `OptionalFeaturesTest`, `OptionalFeaturesMysqlTest`; bukti privat dan impor CSV dry run/idempoten. | Partial: migration aplikasi Pending; file sumber T-03/04 belum diberikan. |
| FR-091–092 (dipilih) | `OptionalFeaturesTest`, `OptionalFeaturesMysqlTest`; command/scheduler bersyarat dan pengingat cache internal. | **Inactive**: jam, retensi, cutoff serta hosting belum disetujui; `schedule:list` kosong. |

## Matriks aturan bisnis

| ID | Bukti dan status |
|---|---|
| BR-001–006 | `PeriodService`, `MosqueSettingsTest`, `FinancialServiceTest`: interval `[start,end)` dan satu baseline teknis; cutoff/final resmi masih blocked. |
| BR-007–016 | `TransactionService`, income/expense/history feature + MySQL: kode unik, jenis/nominal, pembatalan, audit dan hitung sekali; kategori provisional tetap diblokir. |
| BR-017 | Transfer internal bersyarat belum disetujui; tidak ada transaksi transfer atau test UT-16 aktif. |
| BR-018–030 | `ReconciliationServiceTest`, `FridayDraftTest`: cash/rekening/penyesuaian/aktual dan waktu; tidak membuat transaksi baru. Berlaku untuk preview/draft. |
| BR-031–034 | `FinancialServiceTest`, `IncomeManagerTest`: kelompok pemasukan dibaca dari transaksi; mapping QRIS/peminjaman Q-06/09 belum disahkan. |
| BR-035–040 | `FinancialServiceTest`, `WeeklyReportReviewTest`: saldo berantai ledger dan penanda revisi lintas periode; baseline resmi/finalisasi blocked. |
| BR-041–046 | `ReconciliationServiceTest`, `DifferenceHistoryTest`: selisih signed, nol, catatan, tanpa memutasi ledger; sumber final resmi blocked. |
| BR-047–055 | `WeeklyReportReviewTest`, `ReportLockMysqlTest`: draft/review/fingerprint, immutable child dan satu final pada fixture; alur final/revisi resmi blocked karena kebijakan. |
| BR-056–060 | `ReportOverviewTest`, `ExportTest`: bulan/tahun WIB, saldo dari batas ledger dan file snapshot; format resmi T-05 belum disetujui. |

## Matriks NFR-001–024

| ID | Bukti / status |
|---|---|
| NFR-001 | Route internal `auth`, test guest; lulus teknis. |
| NFR-002 | Hash password dan provisioning interaktif; `AdministratorAuthTest` lulus. |
| NFR-003 | Middleware admin aktif untuk semua route bernama internal, Livewire action dan unduhan; `SecurityRegressionTest` lulus. |
| NFR-004 | Web/CSRF Laravel, Blade escape, query parameter binding, validasi server; test XSS dan manifest rusak lulus. UAT keamanan browser masih perlu. |
| NFR-005 | HTTPS produksi menunggu hosting T-06; belum diverifikasi. |
| NFR-006 | Label, error, kosong/loading ada; UAT pengguna belum dilakukan. |
| NFR-007 | UI Bahasa Indonesia tersedia; review copy manual belum selesai. |
| NFR-008 | CSS responsif tersedia; uji visual desktop/tablet/HP belum dilakukan. |
| NFR-009 | Target halaman utama ≤3 detik belum diterima: benchmark CLI lokal 1.655,33 ms untuk 1.000 transaksi, tanpa jaringan/browser dan T-09. |
| NFR-010 | Target perhitungan ≤1 detik belum diterima: preview service CLI lokal 104,94 ms, bukan alur UI lengkap/hosting T-09. |
| NFR-011 | UT/FT BAB 6 pada fixture dan service lulus untuk mode provisional; aturan resmi belum disepakati. |
| NFR-012 | `Money`/BCMath/string decimal dan schema `DECIMAL(18,2)`; test overflow/desimal dan MySQL lulus. |
| NFR-013 | Koreksi ledger menandai laporan, snapshot tidak ditimpa; `WeeklyReportReviewTest` lulus untuk fixture. |
| NFR-014 | Database transaction dan rollback diuji; MySQL integration lulus. |
| NFR-015 | Validasi waktu, nominal, kategori, sumber dan kelengkapan diuji; mapping provisional diblokir. |
| NFR-016 | Unique final/locking/stale review diuji pada MySQL; penerbitan final resmi belum tersedia. |
| NFR-017 | Audit sebelum/sesudah, aktor/alasan dan redaksi; test tersedia. |
| NFR-018 | Backup SQL uji terisolasi + file berchecksum; lokasi/restore produksi T-08 belum disetujui. |
| NFR-019 | Controller/Livewire + Service Layer; review statis tersedia. |
| NFR-020 | Browser modern belum diuji manual. |
| NFR-021 | Rupiah signed/desimal diuji pada unit/feature. |
| NFR-022 | Batas periode WIB→UTC, bulan/tahun, cutoff diuji; jam resmi belum disetujui. |
| NFR-023 | Unit/feature/integration suite berjalan pada DB uji terpisah. |
| NFR-024 | Route privat untuk lampiran, backup dan export dengan `Cache-Control: no-store`; akses langsung web root/hosting belum diuji. |

## Matriks UT dan FT BAB 6

| ID | Hasil |
|---|---|
| UT-01–08 | Lulus pada `ReconciliationServiceTest` untuk fixture sintetis 11/18 Desember; nilai eksak tercatat di BAB 6. |
| UT-09–15 | Lulus pada test rekonsiliasi/keuangan: nol, minus, -0,99, pemasukan lain, beberapa penyesuaian, periode kosong. |
| UT-16 | Tidak berlaku sampai transfer internal BR-017 disetujui. |
| UT-17–19 | Lulus pada test transaksi/keuangan: cancelled, cutoff eksklusif, overflow ditolak. |

| ID | Hasil |
|---|---|
| FT-01–02 | Lulus auth/guest/admin; termasuk route baru Tahap 17. |
| FT-03–08 | Lulus CRUD, validasi, submit ganda, pembatalan, filter pada SQLite/MySQL untuk kategori yang aktif. |
| FT-09–10 | Lulus perhitungan fixture dan draft tidak lengkap; finalisasi tetap ditolak. |
| FT-11–12 | **Blocked sebagai acceptance final resmi**; constraint MySQL, lock dan stale preview guard diuji, tetapi tidak ada penerbitan final produksi. |
| FT-13 | Penanda periode terdampak dan snapshot lama diuji dengan fixture sintetis; final nyata belum ada. |
| FT-14 | Baca versi lama/guard immutable diuji; pembuatan versi final revisi blocked. |
| FT-15–16 | Lulus proteksi master histori serta bulan/tahun WIB. |
| FT-17 | XLSX dibuka ulang dalam test; PDF header/EOF, nilai sumber sama. Pembaca/print/clipboard manual pending. |
| FT-18 | Backup/restore SQL pada DB uji lulus; restore file/produksi blocked. |
| FT-19–21 | Rollback, audit redaksi dan riwayat signed/legacy diuji. |
| FT-22 | QRIS sengaja tidak aktif sampai Q-09 disetujui. |
| FT-23–25 | Master nonaktif, input aktual bukan transaksi, dashboard tanpa pemeriksaan diuji. |

## Temuan keamanan, kinerja dan prioritas

- **P0 — blocker produksi:** keputusan bisnis resmi Q/T belum selesai; finalisasi dan restore produksi sengaja dinonaktifkan. Migration Tahap 17 masih `Pending` pada database aplikasi; hanya `migrate --pretend` dilakukan di sana. Backup file lampiran belum mempunyai restore ke target file terisolasi. Jangan mengaktifkan cron/restore/finalisasi produksi sebelum prosedur dan migrasi aman ditinjau.
- **P1 — audit dependency & UAT:** advisory Composer belum dapat diperiksa akibat koneksi Packagist gagal; audit npm offline tidak membuktikan kondisi advisory terbaru. Uji perangkat/HTTPS/public URL/private storage, PDF/XLSX cetak dan clipboard belum dilakukan. T-09 harus menetapkan perangkat, jaringan, volume dan cara ukur sebelum NFR-009/010 dinilai.
- **Perbaikan Tahap 18:** manifest ZIP dengan tipe JSON salah kini ditolak sebagai arsip invalid, bukan error server; test regresi ditambahkan. Export preview/PDF/XLSX dibatasi maksimal 5.000 baris (konfigurasi `EXPORT_MAX_ROWS`) dan memberi pesan untuk mempersempit filter, sehingga render in-memory tidak berkembang tanpa batas. Respons export menambah `X-Content-Type-Options: nosniff`. Middleware `PreventPrivateCaching` memberi `no-store` pada semua route admin. Test 31 route internal yang tercatat memeriksa web/CSRF stack, auth/admin aktif/session guard/no-store; test XSS memastikan teks pengguna di-escape. Test tambahan menjalankan schema sebelum migration opsional dan membuktikan halaman baca lama tetap dapat dibuka, sementara route lampiran memberi 503 yang jelas.
- Review statis menemukan tidak ada konversi nominal ke float/JavaScript Number dalam logika finansial atau Blade HTML raw (`{!! !!}`). SQL dinamis pada backup hanya memilih nama tabel/kolom tetap; query filter memakai parameter binding. Query daftar utama berpagination/eager loading; rekap memakai chunk/cursor; indeks transaksi `(status, transaction_at)` dan `(type, status, transaction_at)` sudah ada. Export tetap melakukan agregasi ledger sebelum membatasi baris output, sehingga beban volume sangat besar perlu diuji ulang pada T-09.

## UAT manual yang masih diperlukan

1. Sahkan Q/T keuangan dan data historis, terapkan migration Tahap 17 hanya setelah review target/backup, lalu uji ulang seluruh alur dengan data sintetis pada environment staging yang setara hosting.
2. Pada desktop, tablet dan HP modern: login/logout, keyboard/focus, sidebar, validasi formulir, kosong/loading, layar kecil, kontras dan pesan kesalahan. Periksa HTML preview, PDF pada pembaca nyata, XLSX di Excel/LibreOffice, print preview, clipboard ditolak/diizinkan.
3. Uji URL langsung ke bukti/arsip tanpa login dan pastikan file privat tidak terlayani document root; periksa HTTPS, cookie sesi dan backup terpisah pada hosting T-06/08.
4. Ukur dashboard dan perhitungan pada volume, perangkat, jaringan serta metode T-09 yang disetujui. Uji failure backup, pemulihan database **dan** file pada target baru terisolasi sebelum prosedur produksi diajukan.

Tidak ada deployment, commit/push, data keuangan nyata, atau perubahan schema database aplikasi pada Tahap 18.
