# Progres implementasi Administrasi Masjid

## Tahap 00 — Audit project dan dokumentasi

**Status: completed · 24 Desember 2026.** Aplikasi Laravel sudah tersedia dan koneksi aplikasi ke MySQL berhasil. Pada schema yang dipilih, akun aplikasi melihat **0 tabel**. Kode masih berupa kerangka Laravel. Dua pengujian contoh lulus pada SQLite dalam memori. Tahap 01–19 menunggu instruksi berikutnya.

Dasar audit adalah `AGENTS.md`, BAB 1–8, file project, runtime CLI dan metadata database. Hasil kerja tahap ini adalah `docs/implementation-progress.md`. Audit menggunakan konfigurasi yang sudah ada, tanpa memasang paket, menjalankan migration atau seeder, atau mengubah data pengguna. BAB 1–7 tetap berstatus draft v0.1.

### Inventaris teknis

| Area | Bukti dan kondisi aktual | Implikasi |
|---|---|---|
| Struktur dan Git | Ada `artisan`, `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `tests/`, `vendor/` dan delapan dokumen sumber. README masih bawaan Laravel. Git 2.49.0 tersedia, tetapi `git status --short` gagal karena folder ini dan induknya tidak dikenali sebagai working tree. | Lanjutkan dari project ini. Riwayat commit, branch, diff dan status file terlacak belum dapat diverifikasi. Jika repository lama ada, minta lokasinya sebelum pekerjaan yang memerlukan Git. |
| PHP dan Laravel | CLI dan Composer memakai PHP 8.2.12 dari XAMPP. Binary PHP Laragon 8.3.30 juga dapat dijalankan. `composer.json` mensyaratkan PHP ^8.2 dan Laravel ^12.0. Artisan melaporkan Laravel 12.78.0. | Basis yang teruji melalui CLI adalah Laravel 12/PHP 8.2. Versi PHP proses web belum diukur. Verifikasi runtime Laragon saat uji UI. |
| Composer | Composer 2.9.5. Sebanyak 112 nama dan versi paket di `composer.lock` cocok dengan `vendor/composer/installed.json` (termasuk dev). Tinker 2.11.1, PHPUnit 11.5.58 dan Pint 1.30.7 tersedia. Validasi manifest serta platform lulus. | Tidak perlu bootstrap ulang. Skrip `composer setup` menjalankan pembuatan key dan migration paksa sehingga tidak sesuai untuk audit project ini. |
| Presisi dan layanan | CLI memuat PDO MySQL, PDO SQLite dan BCMath. Ada `brick/math` 0.14.8 sebagai dependensi transitif. Belum ada Service Layer domain, cast nominal, transaksi atomik domain atau kalkulasi IDR. | Pada tahap 09 pilih dukungan desimal yang tersedia dan nyatakan dependensi langsung bila dipakai oleh aplikasi. Target NFR-011–016 dan NFR-019 masih perlu pembuktian. |
| Frontend | Node 22.15.1 dan npm 11.21.3. `package.json` mendeklarasikan Vite ^7.0.7, Tailwind CSS dan plugin Vite Tailwind ^4.0.0, laravel-vite-plugin ^2.0.0, Axios dan concurrently. Konfigurasi Vite memuat entry CSS/JS. Lockfile frontend, `node_modules/`, hot file dan manifest build belum ditemukan. | Versi terpasang dan hasil build frontend belum terverifikasi. Saat tahap 01, selesaikan instalasi yang diperlukan dengan Node yang kompatibel, simpan lockfile, lalu uji build. |
| UI dan route | `routes/web.php` menyajikan Blade `welcome` untuk GET/HEAD `/`. Bootstrap menyediakan GET/HEAD `/up`. Framework juga mendaftarkan GET/HEAD serta PUT `storage/{path}` untuk disk lokal. View memeriksa ketersediaan route login/register dan punya fallback saat aset belum dibangun. Belum ada layout admin, sidebar, komponen form atau dashboard. | `route:list` memuat empat entri. Penanganan file privat bawaan memakai signature. Otorisasi file keuangan per pengguna masih perlu dibuat saat fiturnya tersedia (NFR-003/024). |
| Auth dan model | Satu model aplikasi, `App\Models\User`, memakai `Authenticatable`, cast password `hashed` dan atribut sensitif tersembunyi. Guard aktif `web` memakai session dan provider Eloquent. Belum ada starter kit auth terintegrasi, route login/logout/profil/register, middleware admin aktif, policy domain ataupun provisioning. | Tidak ada endpoint registrasi publik saat audit. FR-001–005 belum selesai. Seeder contoh membuat user dari factory dengan password contoh tetap. Gunakan provisioning administratif terpisah pada tahap 02. |
| Paket fitur | Livewire, Flux, paket auth starter kit, Excel dan DomPDF tidak ditemukan di paket Composer terpasang. Alpine.js dan Chart.js tidak tercantum sebagai dependensi langsung frontend. | Pilih versi yang kompatibel pada tahap yang memerlukannya. Blade dan guard yang sudah ada dapat dipakai kembali. |
| Konfigurasi efektif | Pada CLI aplikasi berjalan dalam mode lokal, debug aktif, key tersedia, locale `en`, zona aplikasi UTC. Session, cache, dan queue memakai database. Root disk lokal mengarah ke `storage/app/private`. | Siapkan UI Bahasa Indonesia dan format IDR. Tentukan konversi UTC/WIB di batas periode (NFR-007/021/022). Debug dan akses file privat perlu ditinjau sebelum produksi. |

### Database, migration dan kesesuaian ERD

| Pemeriksaan baca-saja | Hasil |
|---|---|
| Koneksi efektif Laravel | Driver `mysql`. `SELECT 1` berhasil. `DATABASE()` terisi dan cocok dengan database pada koneksi. Versi server 8.4.3, default engine InnoDB, collation database `utf8mb4_0900_ai_ci`. |
| Zona waktu | Sesi MySQL memakai `SYSTEM` dengan offset +07:00 saat diperiksa. Aplikasi memakai UTC. Sebelum menyimpan waktu domain, sepakati konvensi penyimpanan dan uji baca/tulis serta batas periode WIB untuk DATETIME/TIMESTAMP. |
| Schema MySQL | Katalog `information_schema.tables` pada `DATABASE()` menunjukkan 0 tabel yang terlihat. `php artisan migrate:status` keluar dengan kode 1 dan pesan `Migration table not found.` Koneksi berhasil, riwayat migration belum tersedia pada target ini. |
| Tiga migration lokal | Migration users membuat `users`, `password_reset_tokens`, `sessions`. Migration cache membuat `cache`, `cache_locks`. Migration jobs membuat `jobs`, `job_batches`, `failed_jobs`. Ketiganya masih berupa file pada target MySQL yang diaudit. |
| SQLite lokal dan pengujian | `database/database.sqlite` merupakan file terpisah. Pembacaan katalog secara read-only menemukan sembilan tabel bawaan termasuk `migrations`. PHPUnit dikonfigurasi memakai SQLite `:memory:`. Ketiganya adalah target berbeda. |
| Dampak pada runtime | Session database membutuhkan `sessions` untuk request web, cache dan worker database membutuhkan tabelnya masing-masing. Hasil HTTP 200 dari pengujian dengan session array belum membuktikan halaman lokal dengan driver database dapat dilayani. |

**Selisih terhadap BAB 5.** Dari 15 tabel inti, hanya `users` memiliki migration dan model di kode. Migration tersebut sudah membuat email unik, menggunakan panjang string default untuk nama dan belum menambahkan `is_active`. Tabel `users` sendiri belum terlihat di MySQL. Pada tahap 02/03, gunakan kembali migration bawaan, tinjau perbedaan panjang nama dengan usulan 100 karakter, dan koordinasikan satu migration tambahan untuk perubahan yang diperlukan.

Empat belas tabel inti lainnya belum memiliki migration atau model: `transaction_categories`, `fund_accounts`, `payment_methods`, `cash_denominations`, `opening_balances`, `settings`, `transactions`, `weekly_reports`, `weekly_report_versions`, `weekly_report_items`, `cash_counts`, `bank_counts`, `bank_adjustments` dan `audit_logs`. Dua tabel opsional, `transaction_attachments` dan `legacy_reconciliations`, bergantung pada pilihan tahap 17.

**Risiko migration.** Hindari deklarasi kedua untuk tabel bawaan, terutama `users`. Periksa kembali target, daftar tabel dan riwayat sesaat sebelum eksekusi karena kondisi dapat berubah. Uji FK historis, indeks, nominal `DECIMAL(18,2)`, satu final aktif dan locking pada MySQL uji terpisah. Konflik antara satu sumber dana per pengeluaran pada ERD dan jawaban split payment Q-07 harus diselesaikan sebelum mengunci skema transaksi.

### Matriks FR dan status aplikasi

Rentang di kolom pertama mencakup semua FR BAB 1. Status menilai alur yang bisa dipakai PJ Administrasi. Bukti pengujian BAB 6 di kolom terakhir adalah target verifikasi untuk tahap terkait.

| FR | Fungsi dan status pada tahap 00 | UC / BR terkait | Tahap / target uji |
|---|---|---|---|
| FR-001–005 | Auth admin belum tersedia. Model dan guard dasar tersedia. | UC-01/02/25 | 02 · FT-01/02 |
| FR-006–015 | Dashboard, grafik, saldo dan tanggal pemeriksaan belum tersedia. | UC-03 · BR-028–030/059 | 14 · FT-25 |
| FR-016–022 | Pemasukan, koreksi, pembatalan dan total belum tersedia. | UC-04 · BR-007–017/031–034 | 06 · FT-03/05–07/19/22 |
| FR-023–029 | Pengeluaran dan total belum tersedia. Sumber dana gabungan menunggu Q-07. | UC-05 · BR-007–017 | 07 · FT-04–07/19 |
| FR-030–036 | Riwayat, filter dan unduhan belum tersedia. | UC-06 · BR-014–017/060 | 08, 15 · FT-08/17 |
| FR-037–056 | Periode, input aktual, hitungan dan draft Jumat belum tersedia. | UC-07 · BR-001–006/018–046 | 05, 09–10 · UT-01–19 sesuai fitur, FT-09/10/24 |
| FR-057–059 | Finalisasi, revisi dan kesinambungan saldo belum tersedia. | UC-07–09 · BR-004/005/035–040/047–055 | 09–11 · UT-08, FT-11–14/19 |
| FR-060–064 | Riwayat selisih, grafik dan catatan belum tersedia. | UC-10 · BR-041–046 | 12 · FT-21 |
| FR-065–069 | Laporan mingguan dan rekap kalender belum tersedia. | UC-11–13 · BR-056–059 | 13 · FT-16 |
| FR-070–073 | Excel, PDF, cetak dan salin WhatsApp belum tersedia. | UC-14–17 · BR-060 | 15 · FT-17 |
| FR-074–079 | CRUD dan penonaktifan master belum tersedia. | UC-18–20 · BR-008/011/034 | 04 · FT-15/23 |
| FR-080–082 | Pengaturan masjid, saldo awal efektif dan cutoff belum tersedia. | UC-21 · BR-001–006/035–036 | 05 · UT-15/18, FT-16 |
| FR-083–084 | Backup dan restore administratif belum tersedia. | UC-22/23 · NFR-018/024 | 16 · FT-18 |
| FR-085–087 | Audit transaksi, versi laporan dan riwayat aktivitas belum tersedia. | UC-09/24 · BR-015/049–055 | 04, 06–08, 11 · FT-07/13/14/20 |
| FR-088–092 | Bukti, impor transaksi/selisih, backup otomatis dan pengingat bersifat opsional. Belum dipilih atau dibangun. | BAB 1 §1.3 K dan BAB 7 T-03/04/08 | 17 · uji sesuai opsi terpilih |

### Keputusan bisnis dan konflik dokumen

BAB 7 §7.1 mencatat D-01–05 sebagai fakta/keputusan tentang pengguna, pemasukan dari peminjaman, laporan Jumat, pencatatan melalui website dan keluarnya Sheets API dari scope. D-06 merupakan verifikasi aritmetika contoh. D-07 adalah acuan teknologi, D-08–10 berstatus usulan pada BAB 7. Instruksi project yang berlaku mensyaratkan akses internal tanpa registrasi publik, audit dan perlindungan versi final.

Di BAB 7 §7.2, kolom **“Jawaban final” sudah berisi teks**, sedangkan status tiap pertanyaan dan checklist §7.6 masih menunjukkan konfirmasi terbuka. Ringkasan berikut mempertahankan isi jawaban untuk ditinjau PJ. Audit ini tidak menetapkan persetujuan baru.

| ID | Jawaban yang tercatat | Hal yang perlu dipastikan sebelum penggunaan resmi |
|---|---|---|
| Q-01 | Kelompok pecahan mencakup akumulasi seluruh cash tersimpan. | Sahkan cakupan pemeriksaan cash (FR-038–044, BR-018–021). |
| Q-02 | Pecahan dibundel per sepuluh lembar per nominal. Uang luar adalah lembar yang belum masuk bundel. | Sahkan bahwa input kelompok hanya mencakup bundel dan sisa dihitung satu kali. |
| Q-03 | Penyesuaian merujuk pada pengeluaran dan pemasukan rekening/QRIS. | Pada titik waktu mana mutasi sudah masuk saldo bank dan ledger? Tentukan arah dan alasan penyesuaian agar satu mutasi dihitung sekali (BR-022–030). |
| Q-04 | Contoh infaq Jumat berasal dari Jumat sebelumnya, diakui Kamis dan dilaporkan Jumat berikutnya. | Sahkan aturan berulang, tanggal pengakuan per kelompok dan perlakuan transaksi yang terlambat dicatat (BR-006/031–034). |
| Q-05 | Jawaban menyebut Kamis 23.59. | Apakah seluruh menit 23.59 WIB termasuk, dan kapan uang benar-benar diperiksa? Sahkan batas eksklusif serta prosedur bila waktu hitung berbeda (FR-037/082, UT-18). |
| Q-06 | Peminjaman masuk infaq kegiatan. | BAB 5 mengusulkan IN-04 di `other_income`. Sahkan satu kelompok eksklusif dan perlakuan titipan/jaminan jika ada sebelum seeding master (BR-034). |
| Q-07 | Pengeluaran dicatat satu per satu dan dapat dibayar sebagian cash, sebagian rekening. | ERD dan tahap 07 menyediakan satu akun sumber per transaksi. Sepakati rincian alokasi per sumber dan validasi jumlahnya terhadap total pengeluaran sebelum migration ledger. |
| Q-08 | Mekanisme koreksi selisih ditunda sampai pengujian. | Setelah uji, putuskan apakah cukup mencatat alasan atau ada koreksi berotorisasi. Selisih tidak otomatis membuat transaksi (BR-041–046). |
| Q-09 | Cash disetor ke rekening dan QRIS melalui pencairan. Biaya dan perlakuan dana belum cair menunggu pengujian. | Tetapkan saat pengakuan, perlakuan biaya dan dana belum cair, serta persetujuan fitur transfer. Penerimaan dan pencairan hanya boleh mengakui satu pemasukan (BR-016/017/028, FT-22). |
| Q-10 | Simpan versi asli, buat draft revisi, finalisasi ulang kronologis dan tandai periode berikutnya. | Sahkan alur persetujuan dan penyampaian ulang sebelum mengaktifkan versi resmi (BR-047–055, FT-11–14). |

T-02 (saldo awal dan waktu efektif) dibutuhkan untuk ledger resmi. T-01/05/10 mencakup identitas, format laporan dan pemulihan akses. Untuk impor opsional, T-03/04 mencakup sumber yang tersedia dan verifikasi tanggal 23 Juli. T-06/08/09 meliputi hosting, retensi/lokasi backup dan kondisi pengukuran performa. Audit ini memeriksa runtime lokal untuk T-07. Nilai contoh BAB 6 hanya digunakan sebagai fixture pengujian.

### Roadmap implementasi BAB 8

| Tahap | Hasil yang dituju | Ketergantungan atau keputusan sebelum menyelesaikan tahap | Status |
|---|---|---|---|
| 00 | Audit project dan dokumentasi | Pemeriksaan sumber, runtime, koneksi dan baseline uji | completed |
| 01 | Layout dan komponen admin responsif | 00, dependensi frontend dan build. Shell aman tanpa data internal. | completed |
| 02 | Auth dan provisioning admin | 01, guard dan migration users bawaan, kebijakan akses awal T-10 | completed |
| 03 | Migration, model, factory dan master seed | 00–02, target MySQL uji terisolasi, koordinasi users dan keputusan Q-07 untuk bagian ledger | completed |
| 04 | Master data dan audit perubahan | 02–03, klasifikasi Q-06/09 untuk penggunaan resmi | completed untuk CRUD; kategori provisional tetap nonaktif |
| 05 | Identitas, saldo awal dan periode | 02–03, T-01/02 dan Q-04/05 untuk konfigurasi resmi | blocked/partial: pengaturan aman tersedia, konfigurasi resmi menunggu keputusan |
| 06 | Pemasukan dan TransactionService | 04–05, mapping pendapatan Q-06/09, audit dan idempotensi | blocked/partial: CRUD kategori jelas tersedia; QRIS/peminjaman menunggu keputusan |
| 07 | Pengeluaran | 06, Q-07 dan dukungan alokasi yang disepakati | blocked/partial: CRUD dan alokasi eksplisit tersedia; kebijakan split produksi menunggu konfirmasi |
| 08 | Riwayat transaksi dan audit | 04/06/07, Q-09 khusus transfer | blocked/partial: riwayat dan audit baca saja tersedia; transfer dan audit laporan menunggu tahap terkait |
| 09 | FinancialService dan ReconciliationService | 03/05–07 untuk query ledger. Rumus murni dapat diuji dengan fixture BAB 6. | blocked/partial: kalkulasi dan query preview lulus; mode resmi menunggu keputusan |
| 10 | Draft pemeriksaan Jumat | 04–07/09, konfigurasi periode dan pemisahan draft uji | blocked/partial: draft uji tersedia, laporan resmi menunggu keputusan |
| 11 | Finalisasi, snapshot dan revisi | 08–10, baseline dan seluruh keputusan yang memengaruhi angka, terutama Q-04/05/08/10. Perlu uji concurrency MySQL. | blocked/partial: review dan proteksi tersedia; pengesahan resmi menunggu keputusan |
| 12 | Riwayat plus/minus | 11 untuk sumber versi final, 17 hanya jika legacy dipilih | blocked/partial: UI baca saja siap, final resmi menunggu Tahap 11 |
| 13 | Rekap mingguan, bulanan, tahunan | 05/09/11, batas kalender WIB dan identitas versi resmi | blocked/partial: rekap ledger dan UI tersedia; final resmi menunggu Tahap 11 |
| 14 | Dashboard keuangan | 01/08/09/12/13, jadwal dari konfigurasi | blocked/partial: ringkasan, filter, grafik dan transaksi tersedia; jadwal resmi menunggu cutoff dan saldo awal disetujui |
| 15 | Unduhan riwayat, Excel/PDF, cetak, salin WhatsApp | 08/13, format T-05 dan paket kompatibel | blocked/partial: seluruh keluaran teknis tersedia; format resmi T-05 dan UAT pembaca PDF/clipboard menunggu konfirmasi |
| 16 | Backup dan restore | 02/08, infrastruktur T-06/08 dan target restore terisolasi | blocked/partial: backup manual, verifikasi, unduh privat dan restore uji berhasil; restore produksi menunggu T-06/08 |
| 17 | Bukti, impor, backup otomatis dan pengingat opsional | Seluruh opsi dipilih pengguna; T-03/04, T-06/08, cutoff resmi dan migration aplikasi masih perlu dituntaskan | blocked/partial: fitur aman dan test tersedia, impor nyata serta jadwal produksi belum diaktifkan |
| 18 | QA, keamanan, performa, UAT | Modul inti dan opsi terpilih, MySQL uji, kondisi ukur T-09. Cakupan NFR-001–024, UT-01–19, FT-01–25 sesuai fitur. | blocked/partial: test teknis lulus dan qa-report tersedia; UAT, advisory Composer, keputusan Q/T serta target performa produksi belum selesai |
| 19 | Panduan deployment dan pemulihan | 16/18, persetujuan keputusan produksi, UAT, hosting dan backup teruji | blocked/partial: panduan dan checklist NO-GO tersedia; persetujuan, UAT, hosting dan restore file belum lengkap |

### Verifikasi yang dijalankan

| Perintah atau metode | Hasil observasi |
|---|---|
| Inventaris file, pembacaan AGENTS dan BAB 1–8, pemeriksaan manifests/lock/vendor dan source | Dokumen dan project ditemukan. Selisih terhadap FR, BR, UC dan ERD tercatat di atas. |
| `git status --short`, `git --version` | Git terpasang. Status keluar dengan kode 1 karena metadata working tree tidak ditemukan. |
| `php -v`, `php artisan --version`, `composer --version`, `node -v`, `npm.cmd -v`, `php -m` | Versi dan dukungan ekstensi pada tabel inventaris. |
| `composer validate --no-check-publish`, `composer check-platform-reqs` | Keduanya lulus pada PHP CLI aktif. |
| `php artisan route:list --json` | Empat entri route sesuai inventaris. |
| Bootstrap Laravel, `SELECT 1`, versi server, metadata schema dan waktu sesi, `php artisan migrate:status` | Database aplikasi terpilih dan dapat dijangkau. Ketiadaan tabel migration tercatat terpisah dari keberhasilan koneksi. |
| Pemeriksaan target testing sebelum PHPUnit | Dengan konfigurasi testing, driver SQLite, nama database `:memory:`, dan `PRAGMA database_list` mengonfirmasi tanpa backing file. Session/cache memakai array dan queue sync. Tidak ada konfigurasi MySQL integrasi khusus dalam project yang diaudit. |
| `php vendor/bin/phpunit --do-not-cache-result` dalam lingkungan testing tersebut | **2 test, 2 assertion, lulus** pada PHP 8.2.12. Test unit memeriksa boolean dan test fitur memeriksa HTTP 200 pada `/`. |

Build frontend belum dijalankan karena dependensi lokal belum terpasang. Belum ada implementasi/test aplikasi untuk UT-01–19 atau FT-01–25. Uji locking MySQL, UAT, performa, backup/restore dan verifikasi browser tetap menjadi pekerjaan tahap terkait.

### Rekomendasi dan QA manual

1. Untuk memverifikasi audit, jalankan kembali versi CLI, validasi Composer, `php artisan route:list` dan `php artisan migrate:status` dari root project. Sebelum hasil berubah, pesan tabel migration belum ditemukan merupakan hasil yang sesuai dengan inventaris MySQL. Pemeriksaan metadata cukup untuk QA tahap 00.
2. Saat tahap 01 diminta, gunakan Blade/Vite/Tailwind yang telah dikonfigurasi, verifikasi build dan render shell. Untuk pengujian UI lokal, perhitungkan driver session database dan review kebutuhan tabel infrastruktur pada target dev yang terverifikasi.
3. Menjelang tahap 02–03, pastikan lokasi working tree lama bila tersedia, siapkan target MySQL pengujian tersendiri, lalu tinjau migration bawaan dan tambahan. Jangan memakai seeder contoh untuk provisioning admin.
4. Prioritaskan konfirmasi Q-07 sebelum mengunci struktur transaksi dan Q-04/05 serta T-02 sebelum menetapkan periode dan baseline. Catat pula keputusan Q-03/06/09 agar penerimaan dan penyesuaian dihitung tepat sekali. Shell UI dapat direncanakan terpisah dari keputusan ini.
5. Sebelum finalisasi resmi, selaraskan status keputusan Q-01–10 dengan persetujuan PJ, perbarui BAB terdampak setelah persetujuan, dan verifikasi fixture serta riwayat versi pada database uji. Tidak ada migration atau instalasi yang perlu dijalankan untuk menutup tahap 00.

## Tahap 01 — Fondasi UI/UX dan layout

**Status: completed · 24 Desember 2026.** Dashboard dapat dibuka di `/` pada konfigurasi lokal yang diaudit. Build aset, pengujian Laravel, dan pemeriksaan browser selesai. Tahap 02–19 berstatus `not started`.

### Cakupan dan keputusan implementasi

| Kebutuhan | Hasil tahap ini |
|---|---|
| BAB 1 §1.5, BAB 3 §3.1, UC-03 dan fondasi FR-006–015 | Layout Blade menyediakan sidebar desktop, topbar, penanda halaman aktif, navigasi seluler dan tautan lompat ke konten. Dashboard menampilkan ruang untuk saldo pembukuan, saldo aktual terakhir, dan transaksi terbaru. Ketiganya menampilkan keadaan belum tersedia. FR dashboard berbasis data dilanjutkan di tahap 14. |
| NFR-006/007/008/020 | UI menggunakan Bahasa Indonesia, kelompok navigasi native yang dapat dibuka lewat keyboard, indikator fokus, satu kolom kartu pada HP dan dua kolom pada tablet/desktop. Dashboard merupakan satu-satunya tautan halaman. Pemasukan, pengeluaran, riwayat, pemeriksaan Jumat, selisih, tiga rekap, master data, pengaturan, backup dan aktivitas ditampilkan sebagai item nonaktif. |
| Komponen formulir dan umpan balik | Input mengaitkan label dan pesan validasi melalui ID serta menerima atribut HTML/Blade. Tersedia tombol, pesan kesalahan, flash sukses/gagal, tabel dengan caption, pagination berdasarkan URL paginator, empty state dan loading state yang dapat diumumkan pembaca layar. Layout membaca flash hanya pada request yang memiliki session. |
| NFR-021/022, BR-028–030/059 | Helper presentasi `App\Support\Rupiah::format()` menerima string desimal, mengelompokkan ribuan, menampilkan dua angka pecahan dan mempertahankan tanda secara eksak hingga batas DECIMAL(18,2). Tanggal topbar menggunakan locale Indonesia dan zona Asia/Jakarta. Waktu topbar menunjukkan tanggal hari ini. Belum ada pemeriksaan saldo aktual yang ditampilkan. |
| Kerahasiaan sebelum tahap 02 | Route publik GET/HEAD bernama `dashboard` menyajikan view statis tanpa middleware group session web. Route ini tidak memuat model, nominal, laporan, identitas pengguna atau flash privat. Uji request mendapati nol query dan nol cookie. GET/HEAD ini khusus shell statis. Pada tahap 02, kembalikan group web dan lindungi dashboard dengan otorisasi sebelum menghubungkan informasi internal. |
| Keputusan bisnis dan stack | Tahap ini menggunakan Blade, Tailwind dan elemen HTML native. Livewire/Flux belum dibutuhkan oleh shell statis. Dependensi frontend berasal dari `package.json` yang sudah ada. Tidak ada migration, seeder, pengubahan konfigurasi database, atau keputusan baru untuk Q-01–10. |

### File yang dibuat atau diubah

| Lokasi | Perubahan |
|---|---|
| `routes/web.php` | Diubah untuk menyajikan shell statis melalui GET/HEAD di root. View welcome bawaan tetap tersedia sebagai file. |
| `resources/views/dashboard.blade.php` | View baru untuk ringkasan saldo dan keadaan kosong transaksi. |
| `resources/views/components/admin/` | Tiga file Blade baru: `layout.blade.php`, `brand.blade.php`, `navigation.blade.php`. |
| `resources/views/components/ui/` | Sembilan file Blade baru: `button.blade.php`, `empty-state.blade.php`, `error.blade.php`, `flash.blade.php`, `icon.blade.php`, `input.blade.php`, `loading.blade.php`, `pagination.blade.php`, `table.blade.php`. |
| `resources/css/app.css` | Ditambahkan gaya layout, kartu, tabel, komponen, fokus, breakpoint dan preferensi reduced motion. |
| `app/Support/Rupiah.php` | Helper format Rupiah berbasis string untuk presentasi. |
| `tests/Feature/AdminShellTest.php`, `tests/Unit/RupiahTest.php` | Pengujian baru untuk route, navigasi, komponen dan format IDR. |
| `package-lock.json` | Lockfile frontend baru. Instalasi lokal menghasilkan `node_modules/`. Build menghasilkan `public/build/manifest.json` dan bundel CSS/JS pada `public/build/assets/`. |
| `docs/implementation-progress.md` | Status roadmap diperbarui dan entri tahap 01 ditambahkan. Matriks tahap 00 menyajikan kondisi saat audit awal. |

### Pemeriksaan dan hasil

| Perintah/pemeriksaan | Hasil akhir |
|---|---|
| `npm.cmd install --no-audit --no-fund --fetch-retries=0`, `npm.cmd ls --depth=0` | Instalasi berhasil dengan Node 22.15.1/npm 11.21.3. Vite 7.3.8, Tailwind dan plugin Tailwind 4.3.5, laravel-vite-plugin 2.1.0. |
| `npm.cmd run build`, `php artisan view:cache` | Build produksi berhasil dan template Blade berhasil dikompilasi. |
| `php artisan route:list --json` dan request HTTP ke server PHP lokal | Empat entri route. GET `/` mengembalikan HTTP 200 pada konfigurasi lokal asli. POST ke root ditolak (405) dalam feature test. |
| `php vendor/bin/phpunit --do-not-cache-result` | **11 test, 39 assertion lulus.** Sebelum suite, bootstrap memverifikasi koneksi testing SQLite `:memory:` tanpa backing file serta session/cache array. Uji mencakup regresi halaman awal, tujuan tautan, data/kuki pada shell, pesan validasi, escaping flash, loading, pagination berfilter, tanda dan presisi Rupiah. |
| `php vendor/bin/pint --test routes/web.php app/Support/Rupiah.php tests/Unit/RupiahTest.php tests/Feature/AdminShellTest.php` | Lulus setelah urutan import di file feature test dirapikan. |
| Chrome headless lokal | 1440×900: sidebar desktop, dua kolom. 768×1024: menu seluler, dua kolom. 360×800 dan 320×640: menu seluler, satu kolom. Pada seluruh ukuran, CSS/JS termuat dan lebar halaman sesuai viewport konten. Tombol Spasi membuka serta menutup navigasi seluler. |

### QA manual dan batas verifikasi

1. Dari root project, jalankan `php artisan serve` dan buka `/`. Untuk checkout baru, siapkan aset dengan `npm ci` dan `npm run build`. Build sudah tersedia pada workspace ini.
2. Pada desktop, gunakan Tab untuk mencapai tautan lompat ke konten. Buka kelompok Laporan dan Sistem. Hanya Dashboard yang dapat diikuti sebagai tautan halaman.
3. Pada lebar 360 piksel, gunakan Tab lalu Spasi untuk membuka dan menutup Menu navigasi. Periksa kedua kartu bertumpuk, teks terbaca, nominal kosong dilabeli, serta halaman tidak perlu digeser mendatar.
4. Pengujian responsif dilakukan pada Chrome lokal. UAT pada perangkat fisik dan browser lain belum dilakukan. Folder project masih belum dikenali sebagai working tree Git sehingga diff terhadap riwayat commit tidak tersedia. Keduanya tidak menghalangi verifikasi shell tahap ini.

Login, provisioning admin, perubahan schema dan koneksi ke data keuangan menunggu instruksi tahap terkait.

## Tahap 02 — Autentikasi administrator

**Status: completed · 24 Desember 2026.** FR-001–005 dan UC-01/02/25 diimplementasikan dengan guard session Laravel yang sudah tersedia. Tahap 01 telah diperiksa sebagai prasyarat. Tahap 03–19 menunggu instruksi berikutnya.

### Fitur dan integrasi

- Login email/password memvalidasi akun aktif, memakai pesan kegagalan umum, dan mengganti ID session setelah berhasil.
- Logout melalui POST dengan CSRF mengakhiri autentikasi, menghapus isi session dan memperbarui token CSRF.
- Dashboard dan seluruh endpoint profil memakai middleware web, auth, akun aktif dan auth.session. Status akun diperiksa pada setiap request internal. Perubahan password mengakhiri sesi perangkat lain saat request berikutnya.
- Profil memvalidasi nama maksimal 100 karakter, email unik dan password saat ini. Pengguna hanya dapat mengubah profilnya sendiri. Perubahan email mengosongkan penanda verifikasi lama.
- Password baru harus dikonfirmasi, minimal 12 karakter, maksimal 72 karakter sekaligus 72 byte untuk kompatibilitas bcrypt. Cast hashed pada model menyimpan hash. Password/token tidak dimasukkan ke old input oleh penanganan exception bawaan Laravel.
- Pembatasan percobaan login adalah 5 percobaan per kombinasi email/IP per 60 detik, ditambah throttle endpoint 30 request per menit. Endpoint profil/password dibatasi 10 request per menit. Angka ini merupakan pilihan implementasi tahap 02.
- Navigasi menyediakan Profil dan password serta form Keluar. Form login/profil memakai komponen input, error, button dan flash tahap 01.
- Command interaktif `php artisan admin:create` meminta nama, email unik, password tersembunyi dan konfirmasi. Input noninteraktif ditolak. Seeder bawaan kini tidak membuat akun contoh. Tidak ada akun dev/produksi yang dibuat dalam pelaksanaan tahap ini.
- Endpoint registrasi dan pemulihan password email tidak didaftarkan. Serving URL sementara disk privat bawaan dinonaktifkan melalui `config/filesystems.php` sehingga route GET/PUT storage publik hilang. Download privat dapat diintegrasikan dengan otorisasi pada tahap fiturnya.
- Cakupan NFR-001–004/024 diverifikasi melalui autentikasi, validasi, escaping Blade dan CSRF. NFR-005 (HTTPS produksi) menunggu lingkungan deployment.

### Perubahan schema dan dependensi

Koneksi efektif diperiksa sebelum perubahan dan menunjukkan environment lokal, driver MySQL serta nol tabel dalam schema target. Tiga migration bawaan sudah dibaca dan ditinjau. Satu migration additive `2026_12_24_000001_add_is_active_to_users_table.php` menambahkan boolean `users.is_active` dengan default true sesuai BAB 5. Model menggunakan cast boolean dan field tersebut tidak masuk mass assignment dari form.

`php artisan migrate --pretend --no-interaction` menampilkan SQL yang ditinjau dan membuat tabel metadata migration saat persiapan database kosong. Setelah itu `php artisan migrate --no-interaction` berhasil menerapkan keempat migration pada MySQL dev. `migrate:status` mencatat semuanya Ran. Tabel bawaan pengguna/session/cache/queue tersedia untuk konfigurasi aplikasi. Tahap 03 harus menggunakan kembali tabel users dan kolom is_active ini.

Tidak diperlukan paket baru atau perubahan versi stack. Build aset dilakukan kembali dengan dependensi yang tersedia.

### Daftar file

| Kelompok | File dibuat/diubah |
|---|---|
| Controller baru | `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/ProfileController.php` |
| Middleware dan validasi baru | `app/Http/Middleware/EnsureActiveAdministrator.php`, `app/Support/AdminValidation.php` |
| Provisioning baru | `app/Console/Commands/CreateAdministrator.php` |
| Model, migration dan seeder | `app/Models/User.php`, `database/migrations/2026_12_24_000001_add_is_active_to_users_table.php`, `database/seeders/DatabaseSeeder.php` |
| Routing dan konfigurasi | `routes/web.php`, `bootstrap/app.php`, `config/filesystems.php` |
| Antarmuka | `resources/views/auth/login.blade.php`, `resources/views/profile.blade.php`, `resources/views/components/admin/navigation.blade.php`, `resources/css/app.css` |
| Pengujian | `tests/Feature/AdministratorAuthTest.php` baru, pembaruan `tests/Feature/AdminShellTest.php` dan `tests/Feature/ExampleTest.php` untuk dashboard berautentikasi |
| Dokumentasi dan build | `docs/implementation-progress.md`, manifest dan aset hasil build di `public/build/` |

### Pengujian dan hasil

- `php vendor/bin/phpunit --do-not-cache-result` lulus dengan **22 test dan 140 assertion**. Suite autentikasi memverifikasi environment testing, driver SQLite, nama `:memory:` dan backing file kosong sebelum menjalankan migration pada setiap test. MySQL pengguna tidak menjadi target suite.
- FT-01/02 mencakup tamu, route internal, GET/POST registrasi tertutup, endpoint storage tertutup, password salah, akun nonaktif saat login dan saat akses, throttling, pergantian session ID, logout, profil, email duplikat, password lama, konfirmasi password, batas byte multibyte, pemutusan session setelah perubahan password, provisioning interaktif dan penolakan noninteraktif.
- Pengujian tahap 01 tetap lulus dengan penyesuaian kontrak dashboard yang kini memerlukan autentikasi. Helper Rupiah dan komponen tetap diuji.
- `npm.cmd run build`, `php artisan view:cache`, formatter Pint pada file PHP terkait, serta `git diff --check` berhasil.
- Smoke test HTTP dengan konfigurasi MySQL dev menghasilkan GET login 200, root tamu berakhir di login, form memuat CSRF, dan POST login tanpa token menghasilkan 419.
- Git kini mengenali working tree project dan status awal bersih. Kondisi ini memperbarui temuan audit Git tahap 00.
- Pengujian alur lengkap memakai SQLite terisolasi. Migration dan smoke HTTP diuji pada MySQL dev. UAT visual pada perangkat fisik dan uji login admin nyata belum dilakukan. Tidak ada operasi locking domain keuangan pada tahap ini.

### Langkah penggunaan dan QA manual

1. Jalankan `php artisan admin:create` di terminal interaktif project. Masukkan identitas serta password pilihan administrator. Command tidak menyediakan password default atau argumen password di command line.
2. Buka `/login`, coba kredensial salah kemudian akun aktif. Setelah berhasil, dashboard tampil dan menu profil tersedia.
3. Pada Profil dan password, ubah nama/email dengan password saat ini. Coba password salah dan email duplikat untuk memeriksa pesan validasi. Ganti password dengan konfirmasi yang cocok, lalu pastikan session perangkat lain diminta login kembali.
4. Gunakan tombol Keluar, kemudian buka `/` dan `/profil` untuk memastikan diarahkan ke login.
5. Migration dan build sudah dijalankan di workspace ini. Pada instalasi dev lain, review target database lalu jalankan `php artisan migrate` dan `npm ci && npm run build` sesuai kondisi lingkungan.

Pembuatan akun pertama memerlukan input rahasia administrator melalui terminal. Ketentuan Q-01–10, baseline keuangan dan aturan produksi yang tertunda tetap tercatat pada audit sebelumnya. Modul audit domain dan keputusan pemulihan akses lanjut mengikuti tahap terkait.

## Tahap 03 — Migration, model, factory dan seeder

**Status: completed pada 25 Desember 2026 untuk fondasi skema; pemakaian ledger resmi tetap menunggu keputusan Q-03/04/05/06/07/09.** Pemeriksaan awal menemukan Tahap 03 belum diimplementasikan. Tahap 00–02 telah selesai dan tidak ada perubahan pengguna yang terlihat pada `git status --short`.

### Implementasi

- Satu migration tambahan `database/migrations/2026_12_25_000001_create_financial_domain_tables.php` membuat 14 tabel domain di samping `users` yang telah dipakai Tahap 02. Urutan creation mengikuti FK BAB 5. Semua FK historis memakai RESTRICT, nominal memakai DECIMAL(18,2), dan status/jenis yang sudah jelas memakai enum. Field hasil draft nullable.
- MySQL memakai generated nullable column `active_final_report_id` dengan unique index `weekly_report_versions_one_final`. Nilai hanya terisi untuk status final sehingga banyak draft/superseded dapat disimpan. Operasi finalisasi nanti harus mengunci parent dan mengesahkan pergantian versi secara atomik. Proteksi ini diuji pada MySQL uji.
- Tambahan CHECK MySQL melindungi nominal transaksi positif, penyesuaian bank positif, cash count tidak negatif dan urutan batas dalam satu periode. Validasi tipe/kategori/akun lintas tabel dan kelengkapan snapshot final tetap menjadi tugas service tahap berikutnya.
- `WeeklyReportPeriodService` menyimpan batas periode eksplisit dan menolak overlap. Pada MySQL, service mengambil advisory lock untuk menyerialkan pembuatan periode, lalu memeriksa overlap dalam transaction. Penentuan cutoff WIB dan perubahan periode yang sudah dipakai masih menunggu Tahap 05 serta Q-05.
- Empat belas model domain dan relasi dasar dibuat, termasuk relasi User. Cast uang memakai `decimal:2` tanpa float, waktu memakai immutable date/datetime, flag boolean dan JSON array. Model dan factory belum dipakai oleh route publik.
- Empat belas factory menyediakan data sintetis untuk pengujian. `FinancialMasterSeeder` idempotent menambah empat kategori yang mapping-nya jelas, dua akun tanpa nomor rekening, tiga metode dan tiga kelompok pecahan. Tidak ada akun admin, saldo awal, cutoff, transaksi riil atau rekening QRIS yang di-seed. Kategori QRIS serta peminjaman ditunda karena pemetaan/pencairannya masih terbuka.
- Tabel `transactions` saat ini menerima income/expense dan satu source/destination account sesuai jenis. Transfer dan split payment belum diaktifkan. Satu sumber dana untuk pengeluaran adalah skema **provisional** sampai Q-07 ditetapkan. Sebelum Tahap 07 atau penggunaan produksi, tentukan alokasi satu pengeluaran ke kas dan rekening lalu tambah struktur yang disepakati. Jangan mencatat pembayaran gabungan seolah satu sumber.
- `users.name` masih VARCHAR(255) dari migration bawaan yang sudah diterapkan pada Tahap 02. Validasi UI membatasi 100 karakter. Penyempitan database ditunda agar tidak mengubah kolom yang mungkin berisi data tanpa review.

### File

Dibuat `database/migrations/2026_12_25_000001_create_financial_domain_tables.php`, 14 file `app/Models/` untuk tabel domain, 14 file `database/factories/`, `database/seeders/FinancialMasterSeeder.php`, `app/Services/WeeklyReportPeriodService.php` dan `tests/Feature/FinancialSchemaTest.php`. Diubah `app/Models/User.php` serta dokumen ini. Tidak ada perubahan frontend, dependensi Composer/npm atau aset.

### Database dan hasil verifikasi

- MySQL dev pada konfigurasi aplikasi diperiksa read-only. Empat migration Tahap 02 berstatus Ran. Migration Tahap 03 **Pending pada database aplikasi** dan tidak dijalankan di sana.
- MySQL lokal awalnya tidak berjalan; layanan Laragon yang sudah ada berhasil dinyalakan. Schema baru `administrasi_masjid_stage03_test` dibuat setelah diverifikasi belum ada, terpisah dari database aplikasi. Kelima migration berhasil dijalankan hanya di schema uji.
- Query metadata MySQL uji memastikan 21 kolom DECIMAL seluruhnya (18,2). Pengujian dalam transaction yang di-rollback membuktikan unique final aktif menolak final kedua dan CHECK menolak periode dengan akhir lebih awal. Pengujian berikutnya membuktikan seeder kedua tidak menggandakan 4 kategori, 2 akun, 3 metode dan 3 kelompok pecahan serta service menolak overlap tetapi menerima batas yang saling bersentuhan.
- PHPUnit memakai SQLite `:memory:` terverifikasi, tanpa backing file. **27 test dan 180 assertion lulus**, termasuk test Tahap 01–02, relasi, seeder idempotent, unique child, RESTRICT master yang direferensikan, serta service overlap. SQLite tidak digunakan sebagai bukti constraint/generated column khusus MySQL.
- Laravel Pint pada file terkait lulus. `git diff --check` tidak melaporkan whitespace error. Belum ada uji race finalisasi karena Tahap 11 belum dibangun.
- Database uji MySQL terpisah masih tersedia untuk integrasi tahap berikutnya. Ia hanya berisi schema migrasi dan data master sintetis. Tidak ada data finansial pengguna disalin.

### Verifikasi manual dan keputusan berikutnya

Periksa `php artisan migrate:status` pada database aplikasi. Migration Tahap 03 akan tampil Pending sampai target dev diverifikasi aman dan perubahan schema direview untuk penerapan. Untuk schema uji terpisah, kelima migration harus tampil Ran. Periksa nama master tanpa nilai saldo, cutoff atau nomor rekening. Jalankan `php artisan db:seed --class=FinancialMasterSeeder` hanya pada target yang telah dipilih dan ditinjau.

Q-07 membutuhkan keputusan tentang rincian alokasi kas/rekening per pengeluaran. Q-06/09 memengaruhi klasifikasi peminjaman dan QRIS, sedangkan Q-04/05 memengaruhi pengakuan waktu dan periode. Tahap selanjutnya yang bergantung pada keputusan tersebut perlu memakai status provisional sampai disetujui.

## Lanjutan Tahap 03 — Alokasi pengeluaran

**Status: completed untuk fondasi skema pada 25 Desember 2026.** Pengguna meminta Tahap 03 diteruskan dengan rancangan rekomendasi sementara. Keputusan operasional Q-01–10 pada BAB 7 tetap memerlukan penyelarasan sebelum laporan resmi diaktifkan.

### Rancangan sementara dan dampaknya

Satu pengeluaran tetap satu baris pada `transactions` (FR-023–029, UC-05, BR-012/013/016). Tabel baru `expense_allocations` menyimpan satu baris per sumber dana dengan `transaction_id`, `fund_account_id` dan nominal `DECIMAL(18,2)`. FK historis memakai RESTRICT, pasangan transaksi/akun unik, dan MySQL CHECK menolak nominal tidak positif. `transactions.source_account_id` tetap tersedia untuk kompatibilitas transaksi satu sumber yang lebih lama. Untuk pembayaran gabungan, kolom tersebut kosong dan rincian ada pada tabel alokasi. Service Tahap 07 harus menetapkan tepat satu representasi per pengeluaran, menolak campuran keduanya dan memastikan jumlah alokasi tepat sama dengan `transactions.amount` dalam satu database transaction. Ledger total harus membaca nominal transaksi satu kali. Saat ini belum ada route atau aksi yang membuat transaksi keuangan.

`weekly_report_items.source_allocations_snapshot` ditambahkan sebagai JSON nullable agar rincian per sumber dapat disalin ketika laporan difinalisasi. Baris snapshot lama tetap dapat dibaca melalui `source_account_name`. Penulisan dan perlindungan versi final sampai child rows menjadi pekerjaan Tahap 11. Struktur tambahan ini adalah penyesuaian ERD BAB 5 terhadap jawaban Q-07 yang tercatat di BAB 7; BAB 1–7 belum diubah statusnya.

Seeder master kini menambah kategori IN-04 Peminjaman Masjid dengan `report_group=activity` sesuai jawaban tertulis Q-06, tetapi `is_active=false`. IN-03 Infaq QRIS juga dibuat nonaktif karena waktu pengakuan dan pencairan pada Q-09 masih belum lengkap. Keduanya tidak dapat dipilih untuk transaksi baru sebelum aturan terkait disetujui dan alur transaksinya mengaktifkannya. Seeder mempertahankan baris existing bila kode yang sama sudah ada dan tidak mengubah mapping historis secara diam-diam. Metode pembayaran QRIS tetap master metode, terpisah dari kategori laporan.

### File dan verifikasi

- Dibuat `database/migrations/2026_12_25_000002_add_expense_allocations.php`, `app/Models/ExpenseAllocation.php`, dan `database/factories/ExpenseAllocationFactory.php`.
- Diubah `app/Models/Transaction.php`, `app/Models/FundAccount.php`, `app/Models/WeeklyReportItem.php`, `database/seeders/FinancialMasterSeeder.php`, `tests/Feature/FinancialSchemaTest.php`, dan dokumen ini.
- Pra-migrasi, database aplikasi diperiksa sebagai MySQL environment lokal, dengan 15 tabel domain dan users kosong. `migrate --pretend` pada database MySQL uji memperlihatkan CREATE tabel, FK, unique, ALTER snapshot dan CHECK. Migration kemudian lulus pada MySQL uji dan pada database aplikasi lokal. Tidak ada akun, saldo atau transaksi yang dibuat pada database aplikasi.
- PHPUnit memakai SQLite `:memory:` terisolasi dan lulus **29 test, 193 assertion**. Tambahan test menguji tabel/relasi alokasi, unique akun per transaksi, serta mapping dan status kategori master.
- Pada MySQL uji terpisah, transaksi sintetis dengan alokasi 60.00 dan 40.00 menghasilkan 100.00 menggunakan BCMath. Unique akun, FK dan CHECK nominal negatif ditolak. Insert uji di-rollback. Seeder berulang tetap menghasilkan 6 kategori, 2 akun, 3 metode, 3 kelompok pecahan.
- Pint lulus pada file PHP yang diubah. Tidak ada aset frontend atau dependensi baru, sehingga build aset tidak diperlukan pada lanjutan ini.

### Pemeriksaan manual dan batas tahap

Jalankan `php artisan migrate:status` untuk memastikan migration `2026_12_25_000002_add_expense_allocations` berstatus Ran pada target lokal. Periksa `expense_allocations` memiliki FK ke transaksi dan akun, serta `weekly_report_items` memiliki JSON snapshot nullable. Pada master data, IN-03 dan IN-04 harus tetap nonaktif. Ketika Tahap 07 dimulai, uji pengeluaran satu akun dan dua akun, penolakan jumlah alokasi yang kurang/lebih, pembatalan, perubahan akun dan audit. Pada Tahap 11, uji bahwa snapshot alokasi versi final tetap utuh setelah koreksi transaksi.

Rincian biaya QRIS dan dana belum cair (Q-09), definisi operasional split payment jika ada lebih dari dua sumber, serta cutoff dan baseline (Q-04/05/T-02) masih membutuhkan keputusan untuk pemakaian resmi. Rancangan alokasi saat ini mendukung beberapa sumber dana tanpa menambah total pengeluaran.

## Tahap 04 — Master data (catatan verifikasi susulan)

**Status: completed untuk CRUD master pada 25 Desember 2026.** Implementasi yang sudah ada pada commit `8e20728` menyediakan Livewire kategori, akun dana, metode pembayaran, dan kelompok pecahan; pencarian, filter, pagination, aktif/nonaktif, validasi, masker nomor rekening, serta audit atomik. Kategori QRIS/peminjaman tetap nonaktif karena Q-06/09. Pada verifikasi susulan, form edit dan ubah status ditambah kolom alasan agar audit perubahan mencatat alasan pengguna. File susulan: `resources/views/livewire/master-data.blade.php`, `tests/Feature/MasterDataTest.php`. Pengujian master tergabung dalam suite akhir di bawah. Penggunaan kategori provisional untuk transaksi resmi masih diblokir.

## Tahap 05 — Pengaturan masjid, saldo awal dan periode

**Status: blocked/partial pada 25 Desember 2026.** FR-080–082 dan UC-21 tersedia untuk data identitas, satu saldo awal efektif, dan *usulan* jam batas Jumat WIB. BR-001–003/006/035–036 diterapkan sebagai generator periode `[start,end)` dan satu baseline; BR-004/005 serta laporan resmi menunggu tahap laporan dan keputusan bisnis. Tidak ada saldo awal atau cutoff produksi yang di-seed/diaktifkan.

### Implementasi dan batas keputusan

- Halaman `/pengaturan` memuat nama/alamat masjid, nominal saldo awal dengan maksimal dua digit pecahan, waktu efektif WIB, serta jam batas Jumat yang jelas diberi status usulan. Input divalidasi di server. Tanggal WIB dikonversi menjadi UTC untuk penyimpanan DATETIME sesuai konvensi aplikasi.
- `MosqueSettingsService` menyimpan identitas, usulan cutoff, dan maksimal satu baris `opening_balances` dalam transaksi database dengan audit sebelum/sesudah. Baseline memakai advisory lock MySQL untuk mencegah pembuatan ganda. Perubahan saldo awal dan usulan cutoff diblokir setelah ada transaksi atau laporan agar histori tidak bergeser diam-diam. Tidak ada input saldo mingguan berulang.
- `PeriodService` menghasilkan periode Jumat tunggal atau rentang Jumat, termasuk lintas bulan/tahun. Batasnya eksklusif di akhir dan inklusif di awal setelah konversi WIB ke UTC. `readyForOfficialReports()` tetap false selama `period_cutoff_time` dan `opening_balance_approved` belum ditetapkan melalui keputusan terpisah; form saat ini hanya menulis `proposed_friday_boundary`.
- Q-04 tentang pengakuan infaq setelah pemeriksaan Jumat, Q-05 tentang jam cutoff, dan T-02 tentang nilai/waktu efektif saldo dasar masih belum disetujui. Nilai contoh BAB 6 bukan data produksi. Konfigurasi resmi dan agregasi/finalisasi laporan harus tetap terblokir hingga keputusan tertulis tersedia. Halaman laporan resmi belum dibuat pada tahap ini.

### File dan verifikasi

| Area | File |
|---|---|
| Service | `app/Services/MosqueSettingsService.php`, `app/Services/PeriodService.php` |
| HTTP dan UI | `app/Http/Controllers/MosqueSettingsController.php`, `resources/views/settings/index.blade.php`, `routes/web.php`, `resources/views/components/admin/navigation.blade.php` |
| Test | `tests/Feature/MosqueSettingsTest.php`, `tests/Feature/AdminShellTest.php` |
| Dokumentasi | `docs/implementation-progress.md` |

Tidak ada migration atau seeder baru. Pengujian memakai SQLite `:memory:` yang diverifikasi sebelum migration test, sehingga database MySQL aplikasi tidak menjadi target. `php vendor/bin/phpunit --do-not-cache-result` lulus **37 test, 278 assertion**, termasuk validasi waktu dan batas eksklusif periode. `npm.cmd run build`, `php artisan view:cache`, `php artisan route:list --path=pengaturan`, Pint, dan `git diff --check` berhasil. Locking baseline MySQL belum diuji pada race terisolasi; jangan mengklaim jaminan race lintas operasi transaksi sampai integrasi tahap transaksi selesai.

QA manual: masuk sebagai administrator aktif; isi identitas dan periksa pesan sukses; isi saldo awal desimal serta waktu WIB lalu muat ulang halaman; uji nominal lebih dari dua desimal dan waktu tidak valid; simpan jam usulan Jumat dan pastikan labelnya belum resmi. Pada database uji saja, buat transaksi sintetis lalu pastikan perubahan baseline/cutoff ditolak. Tidak ada perintah migration yang perlu dijalankan untuk tahap ini.

## Tahap 06 — Manajemen pemasukan

**Status: blocked/partial pada 25 Desember 2026.** FR-016–022, UC-04, BR-007–016 dan BR-031–034 diimplementasikan untuk pemasukan dengan kategori yang telah jelas. Bagian peminjaman dan QRIS belum dibuka karena Q-06/09 dan biaya/pencairan QRIS belum diputuskan sebagai aturan produksi. Tahap 07 tidak dikerjakan.

### Implementasi

- `TransactionService` membuat, memperbarui dan membatalkan satu transaksi `income` secara atomik, dengan audit sebelum/sesudah dan alasan wajib untuk edit/batal. Tidak ada hard delete. Kode `IN-<UUID>` unik berasal dari token formulir; retry identik mengembalikan transaksi yang sama, sedangkan token yang sama dengan data berbeda ditolak. Unique index database menangani dua submit bersamaan. Sumber dana diset `NULL` dan tujuan wajib akun kas/rekening aktif.
- Validasi server mewajibkan waktu transaksi WIB, kategori income aktif, metode aktif, nominal positif dengan maksimal dua angka desimal dan batas `DECIMAL(18,2)`. Waktu disimpan sebagai UTC. Jika saldo awal telah ditetapkan, transaksi sebelum waktu efektif ditolak. Kategori IN-03 QRIS, IN-04 peminjaman, semua kategori `qris`, metode QRIS, serta akun clearing tidak dapat dipilih/diterima. Tidak ada pencairan yang diakui sebagai pemasukan kedua.
- Hook `markReportsAffected` menandai laporan final dengan `period_end_at` setelah waktu transaksi tertua yang diubah sebagai `needs_revision`; snapshot final tetap utuh. Saat tahap finalisasi dikembangkan, locking bersama dengan mutation ledger masih harus ditinjau dan diuji pada MySQL.
- Halaman Livewire `/pemasukan` menampilkan form tambah/edit, detail, pembatalan dengan konfirmasi dan alasan, pencarian kode/judul, filter tanggal WIB/kategori/status, pagination, serta total **pemasukan aktif sesuai filter**. Total dijumlah memakai `bcadd` atas desimal string; tampilan tidak menyebutnya saldo aktual/tulis. Route dan aksi memeriksa administrator aktif di server.

### File, test dan batas

File baru: `app/Services/TransactionService.php`, `app/Livewire/IncomeManager.php`, `resources/views/livewire/income-manager.blade.php`, `tests/Feature/IncomeManagerTest.php`, `tests/Integration/IncomeMysqlTest.php`. File diubah: `routes/web.php`, `resources/views/components/admin/navigation.blade.php`, `tests/Feature/AdminShellTest.php`, dokumen ini. Tidak ada migration, seeder, dependency, atau perubahan data MySQL aplikasi.

Test fokus `php artisan test --filter=IncomeManagerTest` lulus **4 test, 47 assertion** pada SQLite `:memory:` terverifikasi. Cakupan FT-03/05/06/07/19: create/retry, edit/batal, audit, pembatasan kategori/metode/akun, nominal salah, rollback saat audit gagal, total/filter dan akses tamu. Suite penuh `php vendor/bin/phpunit --do-not-cache-result` lulus **41 test, 327 assertion**. MySQL test terisolasi `php vendor/bin/phpunit tests/Integration/IncomeMysqlTest.php --do-not-cache-result` lulus **1 test, 14 assertion** terhadap schema uji Stage 03 yang diverifikasi; seluruh data sintetis dibuat di dalam transaksi dan di-rollback. Test ini membuktikan unique code, desimal, retry, dan audit pada MySQL, tetapi belum menguji race dua koneksi secara simultan. Pint, `php artisan view:cache`, `npm.cmd run build` dan `git diff --check` berhasil. Hook revisi lintas transaksi/finalisasi serentak tetap memerlukan pengujian MySQL pada Tahap 11.

QA manual: login admin, buka Pemasukan, catat penerimaan sintetis melalui kategori aktif dan akun kas/rekening; muat ulang dan cek detail, total serta filter. Ubah nominal dengan alasan; batalkan dengan alasan dan pastikan total aktif berkurang, tetapi detail tetap tersedia. Coba nominal nol/lebih dari dua desimal, akun nonaktif, serta kategori QRIS/peminjaman untuk memastikan penolakan. Jangan memasukkan penerimaan sungguhan sebelum klasifikasi dan cutoff resmi disepakati.

## Tahap 07 — Manajemen pengeluaran

**Status: blocked/partial pada 25 Desember 2026.** FR-023–029, UC-05, BR-007–016 tersedia untuk pencatatan pengeluaran. BR-017 tentang transfer internal tetap di luar scope sampai diputuskan. Tahap 03 telah menyediakan `expense_allocations` berdasarkan arahan pengguna untuk memakai rancangan rekomendasi; Tahap 07 memakainya untuk alokasi yang **diisi eksplisit**, tanpa membuat split otomatis. Kebijakan operasional Q-07 untuk lebih dari dua sumber, metode per alokasi, dan penggunaan produksi belum disahkan.

### Implementasi

- `TransactionService` memakai validasi umum nominal/waktu, audit, pembatalan, filter, total desimal, dan hook laporan yang sama dengan pemasukan. `saveExpense` menyimpan pengeluaran satu sumber melalui `transactions.source_account_id` dan satu metode; pembayaran gabungan menyimpan minimal dua `expense_allocations` yang berbeda dengan `source_account_id` dan metode tunggal kosong. Jumlah alokasi dihitung memakai BCMath dan harus **tepat** sama dengan nominal. Bentuk campuran, akun sumber tidak aktif, kategori bukan expense, nominal tidak positif, dan metode QRIS yang belum jelas ditolak.
- Tambah/edit/batal beralasan berjalan dalam database transaction. Koreksi alokasi tercatat pada audit sebelum/sesudah. Retry token yang sama tidak membuat pengeluaran ganda. Pembatalan tidak menghapus transaksi. Perubahan menandai laporan final yang terdampak untuk review, tanpa mengubah snapshot pemeriksaan cash/rekening atau versi final.
- Livewire `/pengeluaran` menyediakan list, tambah/edit, detail termasuk alokasi, batal dengan konfirmasi, pencarian judul/kode, filter tanggal WIB/kategori/status, pagination dan total **pengeluaran aktif sesuai filter**. Tanda minus ditampilkan bersama nominal, bukan hanya warna. Tidak ada penolakan berdasarkan saldo tulis yang belum diverifikasi.
- Waktu transaksi disimpan UTC dari input WIB dan harus tidak mendahului saldo awal efektif jika baseline telah ada. Route/aksi memeriksa administrator aktif. Tidak ada route transfer, perhitungan saldo aktual, atau laporan resmi pada tahap ini.

### File dan verifikasi

File dibuat: `app/Livewire/ExpenseManager.php`, `resources/views/livewire/expense-manager.blade.php`, `tests/Feature/ExpenseManagerTest.php`, `tests/Integration/ExpenseMysqlTest.php`. File diubah: `app/Services/TransactionService.php`, `app/Livewire/IncomeManager.php` (pemakaian filter/total bersama), `routes/web.php`, `resources/views/components/admin/navigation.blade.php`, `tests/Feature/AdminShellTest.php`, dan dokumen ini. Tidak ada migration, seeder, atau dependency baru; MySQL aplikasi tidak menjadi target test.

- `php vendor/bin/phpunit --do-not-cache-result`: **46 test, 393 assertion lulus** pada SQLite `:memory:` terverifikasi. Test baru mencakup FT-04/05/06/07/19: satu sumber, dua sumber, jumlah desimal eksak, pindah bentuk, token retry, koreksi/batal/audit, filter/total, kategori salah, master nonaktif, alokasi kurang/lebih/ganda, dan rollback ketika audit gagal. Pengujian pemasukan Tahap 06 tetap lulus setelah refaktor service bersama.
- `php vendor/bin/phpunit tests/Integration/ExpenseMysqlTest.php --do-not-cache-result`: **1 test, 13 assertion lulus** pada schema MySQL uji terpisah `administrasi_masjid_stage03_test`. Uji membuat data sintetis di dalam transaksi yang di-rollback; memverifikasi presisi, retry, unique akun per transaksi dan CHECK alokasi positif. Race dua koneksi serentak belum diuji.
- Uji integrasi pemasukan Tahap 06 dijalankan ulang setelah refaktor bersama: **1 test, 14 assertion lulus** pada MySQL uji yang sama, dengan rollback.
- Pint, `npm.cmd run build`, `php artisan view:cache`, `php artisan route:list --path=pengeluaran` dan `git diff --check` berhasil. Tidak ada migrasi lokal yang perlu dijalankan untuk tahap ini.

QA manual: masuk sebagai admin aktif; catat pengeluaran sintetis satu sumber, lalu pengeluaran dua sumber dengan jumlah tepat. Uji jumlah alokasi berbeda 0,01, sumber yang sama dua kali, dan akun nonaktif. Buka detail, edit nominal/alokasi dengan alasan, lalu batalkan dan pastikan total aktif berkurang sedangkan detail tetap ada. Periksa tampilan pada HP/laptop secara manual. Sebelum data produksi dipakai, tetapkan kebijakan Q-07 dan cutoff/baseline resmi yang masih tertunda.

## Tahap 08 — Riwayat transaksi dan audit log

**Status: blocked/partial pada 25 Desember 2026.** FR-030–035, FR-085/087, UC-06/24, BR-014–016 dan NFR-017 tersedia untuk transaksi dan master yang sudah diimplementasikan. Halaman audit siap membaca entitas laporan, tetapi penulisan audit perubahan laporan (FR-086) mengikuti tahap laporan. Transfer internal belum diaktifkan karena Q-09 belum menyelesaikan pengakuan QRIS/biaya/pencairan; BR-017 dan UT-16 tidak diaktifkan. FR-036 unduhan riwayat tetap Tahap 15.

### Implementasi

- `/riwayat-transaksi` menampilkan pemasukan dan pengeluaran dalam satu tabel dengan pencarian judul/kode, filter jenis, kategori, rentang tanggal WIB, akun sumber/tujuan termasuk `expense_allocations`, status aktif/batal, pagination, detail dan tautan edit hanya untuk transaksi aktif. Tautan edit membuka form pemasukan/pengeluaran yang tepat. Total masuk dan keluar aktif dihitung terpisah memakai `bcadd` atas nominal desimal, sesuai filter; transaksi batal tidak masuk total. Tidak ditampilkan saldo aktual atau saldo tulis fiktif.
- `/riwayat-aktivitas` adalah Livewire baca saja. Filter aksi, entitas, pelaku dan tanggal WIB; daftar dan detail menampilkan waktu, aktor, nilai sebelum/sesudah serta alasan. Nilai terstruktur dengan kunci password, token, secret, kredensial, API key, authorization atau nomor rekening disamarkan saat ditampilkan. Label aksi/entitas diterjemahkan ke Bahasa Indonesia. Tidak ada route audit untuk edit/hapus.
- Pemeriksaan kode menunjukkan `TransactionService` dan `MasterDataService` menyimpan data domain dan audit dalam satu database transaction. Audit transaksi dan master dibuktikan oleh test tahap sebelumnya; `AuditLog` tetap tidak membuka mass assignment. Riwayat transaksi menggunakan filter tanggal WIB bersama dengan daftar pemasukan/pengeluaran sehingga hasilnya konsisten. Route dan aksi Livewire memeriksa administrator aktif.

### File, verifikasi dan batas

File baru: `app/Livewire/TransactionHistory.php`, `app/Livewire/AuditHistory.php`, `app/Support/WibDateFilter.php`, `app/Support/AuditRedactor.php`, `app/Support/AuditLabels.php`, `resources/views/livewire/transaction-history.blade.php`, `resources/views/livewire/audit-history.blade.php`, `tests/Feature/HistoryAndAuditTest.php`. File diubah: `app/Services/TransactionService.php`, `app/Models/AuditLog.php`, `app/Livewire/IncomeManager.php`, `app/Livewire/ExpenseManager.php`, `routes/web.php`, `resources/views/components/admin/navigation.blade.php`, `resources/css/app.css`, `tests/Feature/AdminShellTest.php`, dan dokumen ini.

- `php vendor/bin/phpunit --do-not-cache-result` lulus **50 test, 446 assertion** pada SQLite `:memory:` terverifikasi. Test baru membuktikan FT-07/08/20/23 dan UT-17 yang relevan: total terpisah, transaksi batal, filter tanggal/kategori/jenis/akun alokasi, master nonaktif tetap terbaca, pagination, tautan edit, filter audit, redaksi nilai sensitif, tidak ada route mutasi audit, dan akses tamu ditolak. Test transaksi/master sebelumnya tetap lulus.
- Pint, `npm.cmd run build`, `php artisan view:cache`, `php artisan route:list --path=riwayat`, `php artisan migrate:status` dan `git diff --check` berhasil. Seluruh migration prasyarat berstatus Ran. Tidak ada migration, seeder, dependency baru, atau perubahan data MySQL aplikasi. Tidak ada operasi locking/constraint MySQL baru pada tahap baca saja ini; test integrasi MySQL tahap sebelumnya tetap menjadi bukti untuk constraint transaksi/alokasi, bukan untuk UI riwayat.

QA manual: login sebagai administrator aktif, buka kedua halaman riwayat pada laptop dan HP. Buat data sintetis di database uji untuk pemasukan, pengeluaran satu sumber dan gabungan, lalu batal salah satunya; cek filter akun, waktu WIB, total aktif, detail dan tautan edit. Buka audit sebelum/sesudah dan alasan. Pastikan tidak ada tombol hapus/edit audit serta tidak ada menu transfer aktif. Keputusan Q-09 dan audit penulisan laporan akan ditinjau pada tahap masing-masing.

## Tahap 09 — FinancialService dan logika perhitungan

**Status: blocked/partial pada 25 Desember 2026.** Perhitungan murni dan query ledger preview untuk FR-044–055/059, BR-018–046 yang relevan telah diimplementasikan. Mode laporan resmi tetap ditolak secara eksplisit selama cutoff, saldo awal dan pengakuan QRIS/peminjaman belum menjadi kebijakan yang disetujui. Tahap 10 tidak dikerjakan.

### Implementasi

- `App\Support\Money` menormalisasi string desimal ke dua angka pecahan dan menolak input kosong, bentuk tidak valid, nilai di luar kapasitas `DECIMAL(18,2)` serta overflow hasil. Penjumlahan/pengurangan memakai BCMath; tidak ada float/double. Batas nominal mengikuti 16 angka utama dan dua angka pecahan.
- `ReconciliationService::bookTotals` menghitung `total_infaq = friday + activity + qris`, `total_income = total_infaq + other_income`, dan `closing_book_balance = opening + total_income - total_expense`. `calculate` menambah kelompok cash besar/sedang/kecil/uang luar, rekening yang diperiksa dengan daftar penyesuaian positif bertanda addition/deduction, saldo aktual, dan `difference = actual - closing`. Input kosong berbeda dari nol eksplisit. Rekening dan kelompok cash belum mengubah tabel transaksi; hasil berupa array desimal murni. Satu rekening boleh memiliki beberapa penyesuaian; beberapa rekening dijumlah sekali per rekening.
- `FinancialService::balanceBefore` mengambil satu saldo awal efektif dan hanya transaksi aktif sejak waktu efektif hingga sebelum batas UTC. `previewPeriod(start,end)` memakai interval `[start,end)`, mengelompokkan pemasukan menurut snapshot `transactions.report_group`, menjumlah pengeluaran dari nominal induk transaksi sekali meskipun memiliki beberapa alokasi, mengecualikan pembatalan, dan membawa saldo awal ke periode berikutnya melalui ledger hidup. Transfer, bila ada kelak, tidak masuk query income/expense. Kategori master yang berubah tidak mengubah klasifikasi transaksi lama. Batas waktu dan saldo awal kosong/tidak valid ditolak.
- `previewPeriod` selalu berlabel `preview_provisional` dan mensyaratkan batas UTC yang diberikan eksplisit; tidak memilih jam cutoff dari jawaban draft Q-05. `officialPeriod` sengaja melempar penolakan sampai keputusan terkait tersedia. Tidak ada route, form finalisasi atau snapshot resmi yang diaktifkan pada tahap ini. `PeriodService` Tahap 05 dipakai dalam test untuk membentuk batas WIB/UTC lintas tahun.

### File, test dan batas

File baru: `app/Support/Money.php`, `app/Services/ReconciliationService.php`, `app/Services/FinancialService.php`, `tests/Unit/ReconciliationServiceTest.php`, `tests/Feature/FinancialServiceTest.php`, `tests/Integration/FinancialMysqlTest.php`. File diubah: dokumen ini. Tidak ada migration, seeder, dependency, aset frontend, atau perubahan data MySQL aplikasi. Ekstensi PHP BCMath yang sudah tersedia menjadi kebutuhan runtime bagi service ini.

- `php vendor/bin/phpunit --do-not-cache-result`: **59 test, 511 assertion lulus** pada SQLite `:memory:` terverifikasi dan unit test murni. Fixture BAB 6 11/18 Desember menghasilkan saldo aktual **22.848.915,00 / 19.030.479,00**, saldo tulis **20.347.629,00 / 16.610.701,00**, selisih **+2.501.286,00 / +2.419.778,00**. Cakupan UT-01–15/17–19 yang relevan meliputi nol, minus, desimal -0,99, pemasukan lain, beberapa penyesuaian, periode kosong, cutoff eksklusif, pembatalan, koreksi Rp100.000 lintas periode, snapshot report_group dan overflow. UT-16 transfer tidak berlaku sampai Q-09 disetujui.
- `php vendor/bin/phpunit tests/Integration/FinancialMysqlTest.php --do-not-cache-result`: **1 test, 12 assertion lulus** pada schema MySQL uji terpisah `administrasi_masjid_stage03_test`; seluruh data sintetis berada dalam transaksi yang di-rollback. Test memverifikasi `DECIMAL`, batas cutoff, pembatalan, dan pengeluaran dengan dua alokasi dihitung sekali.
- Pint, `git diff --check` dan `php artisan migrate:status` berhasil; seluruh migration prasyarat berstatus Ran. Tidak ada perubahan aset, sehingga build frontend tidak diperlukan. Tidak ada operasi locking/finalisasi pada service preview ini.

Verifikasi manual tahap ini berupa inspeksi hasil test dan pemanggilan service pada database uji sintetis; tidak ada UI baru. Sebelum mode resmi diaktifkan, tetapkan cutoff dan waktu pemeriksaan yang disetujui (Q-04/05), saldo dasar efektif (T-02), aturan QRIS/dana belum cair/biaya (Q-09), serta klasifikasi peminjaman/titipan (Q-06). Test fixture memakai nilai QRIS sebagai input sintetis untuk memeriksa rumus BAB 2, bukan pengakuan transaksi produksi.

## Tahap 10 — Perhitungan keuangan Jumat (draft)

**Status: blocked/partial pada 25 Desember 2026.** FR-037–056 dan UC-07 tersedia sebagai **draft uji/provisional**. Alur laporan resmi tetap diblokir karena Q-01–06/08/09 dan T-02 belum disahkan; tidak ada finalisasi atau perpindahan ke Tahap 11. Prasyarat teknis master, transaksi, saldo awal, periode dan service keuangan tersedia. Preview memerlukan satu saldo awal efektif yang telah diisi, namun status persetujuannya tidak diasumsikan.

### Implementasi

- Route administrator aktif `/perhitungan-jumat` menampilkan daftar versi laporan, pilihan tanggal Jumat dan cutoff WIB **yang diisi eksplisit**, form cash per kelompok pecahan dari master, uang luar, satu atau lebih rekening bank, beberapa penyesuaian addition/deduction beserta alasan, waktu pemeriksaan, dan catatan selisih. Draft yang sudah ada dapat dibuka kembali. Versi final/superseded hanya ditandai baca saja di daftar; aksi edit dan finalisasi tidak tersedia.
- `FridayDraftService` memvalidasi periode lewat `PeriodService`, nominal string desimal, rekening bank berbeda, jenis/nominal/alasan penyesuaian, dan kelompok cash. `FinancialService::previewPeriod` mengambil pembukuan hidup dalam interval `[start, end)`; `ReconciliationService::calculate` menghitung cash, saldo rekening setelah penyesuaian, saldo aktual dan selisih. Preview server tidak memakai angka JS sebagai otoritas. Hasil aktual hanya muncul bila waktu pemeriksaan, ketiga kelompok cash, uang luar dan saldo setiap rekening dipilih sudah diisi; kosong tetap berbeda dari nol. Kelompok standar dikenali dari isi pecahan, bukan nama master.
- Simpan draft menghitung ulang di server dan menyimpan header, cash count, bank count, adjustment serta audit sebelum/sesudah dalam satu database transaction. Child draft diganti atomik saat edit; final tidak dapat diedit lewat service ini. Snapshot nominal dan nama kelompok/akun saat draft dicatat. Input pemeriksaan cash/rekening maupun selisih **tidak membuat transaksi**. Data ledger di halaman berupa total baca saja dan tautan ke riwayat transaksi untuk koreksi. Nilai draft selalu dilabel sementara; tidak ada klaim saldo aktual live dari snapshot.
- Penyesuaian rekening tetap input manual untuk preview uji. Makna operasional penambahan/pengurangan, cash bundel dan uang luar, cutoff eksklusif, waktu pengakuan infaq, QRIS/pencairan/biaya, peminjaman/titipan, serta kebijakan selisih membutuhkan konfirmasi Q-01–06/08/09. Karena itu hasil draft tidak dapat diperlakukan sebagai laporan resmi.

### File dan verifikasi

File dibuat: `app/Services/FridayDraftService.php`, `app/Livewire/FridayDraft.php`, `resources/views/livewire/friday-draft.blade.php`, `tests/Feature/FridayDraftTest.php`, `tests/Integration/FridayDraftMysqlTest.php`. File diubah: `app/Models/WeeklyReportVersion.php`, `routes/web.php`, `resources/views/components/admin/navigation.blade.php`, `resources/css/app.css`, `tests/Feature/AdminShellTest.php`, dan dokumen ini. Tidak ada migration, seeder, dependency atau perubahan data MySQL aplikasi pada tahap ini.

- `php vendor/bin/phpunit --do-not-cache-result`: **63 test, 557 assertion lulus** pada SQLite `:memory:` terverifikasi. Uji baru mencakup FT-09/10/24: fixture BAB 6 dengan aktual Rp22.848.915,00, tulis Rp20.347.629,00, selisih +Rp2.501.286,00; beberapa penyesuaian pada satu rekening; simpan/buka/edit draft; input kosong versus nol; tidak terciptanya transaksi; penolakan tanggal bukan Jumat, rekening ganda, kelompok pecahan tidak terpetakan, alasan kosong dan akses tamu. Test Tahap 09 juga memuat fixture kedua BAB 6.
- `php vendor/bin/phpunit tests/Integration/FridayDraftMysqlTest.php --do-not-cache-result`: **1 test, 21 assertion lulus** pada schema MySQL uji `administrasi_masjid_stage03_test` yang diperiksa sebelum mulai. Data sintetis dibuat di dalam transaksi dan di-rollback. Uji membuktikan penyimpanan child rows, presisi DECIMAL, update draft parsial, dan tidak ada transaksi dari input aktual. Belum ada uji race simultan; finalisasi/locking lintas mutasi ledger merupakan scope Tahap 11.
- `php vendor/bin/pint --dirty`, `php artisan view:cache`, `npm.cmd run build`, `php artisan route:list --path=perhitungan-jumat`, dan `git diff --check` berhasil. Build Vite menghasilkan manifest/aset lokal. Tidak ada perintah migration yang perlu dijalankan.

QA manual: login admin aktif, buka Perhitungan Jumat, pilih Jumat dan cutoff uji yang diketahui. Isi cash termasuk nol eksplisit, waktu pemeriksaan dan rekening, lalu tambahkan dua penyesuaian berbeda pada satu rekening. Perbarui preview dan bandingkan angka buku/aktual/selisih. Simpan, muat ulang, buka draft, periksa seluruh input dan status sementara. Kosongkan satu nominal lalu simpan lagi: draft tetap ada, saldo aktual/selisih tidak ditampilkan. Coba tanggal bukan Jumat, rekening yang sama dua kali, dan alasan penyesuaian kosong; pastikan ditolak. Periksa layout pada HP/laptop secara manual. Jangan memasukkan data resmi sampai keputusan bisnis terkait disetujui.

## Tahap 11 — Finalisasi dan revisi laporan

**Status: blocked/partial pada 25 Desember 2026.** Prasyarat teknis Tahap 08–10 tersedia, tetapi prasyarat kebijakan untuk FR-057–059/086, UC-08/09 dan BR-047–055 belum terpenuhi. BAB 7 masih menyebut Q-01–10 belum disetujui, termasuk cutoff eksklusif Q-05, pengakuan infaq Q-04, selisih Q-08, biaya dan dana QRIS belum cair Q-09, revisi Q-10, serta persetujuan saldo awal efektif T-02. Tidak ada persetujuan baru yang dicatat. `WeeklyReportService::finalize` menolak semua panggilan; tidak ada tombol atau route finalisasi maupun pembuatan draft revisi. Satu-satunya versi final dalam pengujian adalah fixture sintetis yang di-rollback.

### Bagian aman yang diimplementasikan

- `WeeklyReportService::review` membaca versi dan child rows tersimpan secara terpisah dari ledger hidup. Ia memeriksa kelengkapan waktu pemeriksaan, tiga kelompok cash berdasarkan snapshot pecahan, uang luar dan saldo rekening; membandingkan nilai draft dengan perhitungan hidup; serta membuat fingerprint atas header, child, baseline, transaksi dan label terkait. `assertFresh` menolak fingerprint usang. Rincian transaksi aktif dan label/nominalnya disiapkan sebagai data review, **belum** ditulis sebagai snapshot final. `live_difference` hanya simulasi memakai aktual historis; nilai aktual versi lama tidak ditimpa.
- Halaman Jumat menampilkan status final berlaku/digantikan/perlu revisi, rincian versi tersimpan (cash, rekening, penyesuaian dan item jika ada), perbandingan saldo tulis tersimpan dengan ledger hidup, serta waktu pemeriksaan. Tautan koreksi mengarah ke riwayat transaksi. Review bersifat baca saja dan berada di balik autentikasi administrator.
- `LedgerReportLock` memakai MySQL named lock pada koneksi yang sama sebelum transaction penulisan pemasukan/pengeluaran dan baru melepasnya setelah commit/rollback. Semua jalur create, edit, batal, termasuk pindah tanggal periode, melewati lock ini. `TransactionService` tetap menandai setiap laporan final dengan `period_end_at` setelah titik perubahan paling awal sebagai `needs_revision`; ledger hidup berubah tanpa mengubah snapshot versi lama.
- Guard model menolak edit/hapus header final/superseded dan baris cash, rekening, penyesuaian, serta item milik versi tersebut. Transisi lifecycle final ke superseded tetap diperbolehkan hanya untuk kolom status, untuk alur finalisasi kelak. Guard Eloquent ini bukan proteksi terhadap SQL langsung; service finalisasi nanti wajib memakai jalur terkoordinasi dan uji race end-to-end.
- Validasi draft Tahap 10 diperbaiki agar rekening dengan **nol penyesuaian** dapat disimpan, sesuai ERD (0 atau lebih penyesuaian).

### File, pengujian dan batas

File dibuat: `app/Services/WeeklyReportService.php`, `app/Services/LedgerReportLock.php`, `app/Models/Concerns/ProtectsReportChild.php`, `tests/Feature/WeeklyReportReviewTest.php`, `tests/Integration/ReportLockMysqlTest.php`. File diubah: `app/Services/TransactionService.php`, `app/Services/FridayDraftService.php`, `app/Livewire/FridayDraft.php`, `app/Models/WeeklyReportVersion.php`, `app/Models/WeeklyReportItem.php`, `app/Models/CashCount.php`, `app/Models/BankCount.php`, `app/Models/BankAdjustment.php`, `resources/views/livewire/friday-draft.blade.php`, dan dokumen ini. Tidak ada migration, seeder atau dependency baru; tidak ada perubahan data MySQL aplikasi.

- `php vendor/bin/phpunit --do-not-cache-result`: **67 test, 593 assertion lulus** pada SQLite `:memory:` terverifikasi. Test Tahap 11 membuktikan review draft lengkap/tidak lengkap, fingerprint berubah ketika data draft atau ledger berubah, saldo hidup setelah koreksi, snapshot lama tetap, penanda laporan berikutnya saat pindah tanggal dan batal, serta guard header/child final. FT-10/13/19 dan bagian baca FT-14 teruji. FT-11/12/14 untuk finalisasi resmi belum dapat dinyatakan lulus karena alur itu sengaja terkunci.
- `php vendor/bin/phpunit tests/Integration/ReportLockMysqlTest.php --do-not-cache-result`: **1 test, 12 assertion lulus** pada schema MySQL uji `administrasi_masjid_stage03_test`, data sintetis di-rollback. Dua koneksi membuktikan lock saling mengecualikan; generated unique index menolak final aktif kedua. Ini **belum** uji race finalisasi lawan mutation secara simultan karena finalisasi resmi belum boleh diaktifkan.
- Regresi MySQL pemasukan/pengeluaran setelah lock: `php vendor/bin/phpunit tests/Integration/IncomeMysqlTest.php tests/Integration/ExpenseMysqlTest.php --do-not-cache-result` lulus **2 test, 27 assertion**. Pint, cache Blade dan build Vite berhasil. Tidak ada perintah migration lokal yang perlu dijalankan.

QA manual: login admin, buka daftar versi Jumat, tinjau draft atau versi lama sintetis, periksa label status, waktu pemeriksaan, rincian child dan perbandingan ledger hidup pada desktop/HP. Koreksi tanggal atau batalkan transaksi sintetis pada database uji, lalu pastikan versi tersimpan tetap sama dan final terdampak bertanda perlu revisi. Jangan menguji finalisasi dengan data resmi. Untuk menyelesaikan Tahap 11, sahkan Q-01–10 yang memengaruhi angka (terutama cutoff Q-04/05, QRIS Q-09, dan revisi Q-10), mekanisme selisih Q-08 dan baseline T-02; setelah itu implementasikan finalisasi atomik, snapshot item, draft revisi beralasan, supersede terkoordinasi dan uji race/stale end-to-end pada MySQL uji.

## Tahap 12 — Riwayat plus/minus

**Status: blocked/partial pada 26 Desember 2026.** FR-060–064, UC-10 dan BR-041–046 diwujudkan sebagai tampilan baca saja untuk versi `final` yang berlaku. Tahap 11 belum dapat menerbitkan final resmi karena keputusan BAB 7 dan saldo awal efektif belum disetujui; halaman kosong secara jujur bila belum ada final. Data legacy tidak diimpor atau dicampur sampai Tahap 17 dipilih. Selisih bukan laba/rugi dan tidak dijumlahkan antarpekan.

### Implementasi

- `/riwayat-selisih` dilindungi auth administrator aktif. Daftar memakai satu versi final yang berlaku per periode, filter rentang tanggal Jumat WIB, pagination 10 baris, status perlu revisi, waktu pemeriksaan dan label plus/minus/seimbang. Final dengan `difference = NULL` tampil sebagai belum tersedia, bukan nol. Draft dan superseded tidak menjadi pekan tambahan.
- Grafik batang server-rendered menampilkan maksimal 24 Jumat terbaru dari filter, memakai panjang batang yang dihitung BCMath dari string desimal. Warna disertai tanda dan teks; tidak ada JavaScript Number sebagai sumber hasil finansial. Chart.js belum terpasang dan tidak diperlukan untuk grafik responsif ini. Tanggal kosong tidak diisi dengan titik nol.
- Detail periode memperlihatkan versi final dan superseded dari Jumat yang sama, catatan selisih, alasan revisi dan tautan ke rincian snapshot versi pada halaman Jumat. Catatan versi final tidak dapat diedit; penambahan alasan mengikuti draft revisi setelah Q-10 disetujui.

### File dan verifikasi

File dibuat: `app/Services/DifferenceHistoryService.php`, `app/Livewire/DifferenceHistory.php`, `resources/views/livewire/difference-history.blade.php`, `tests/Feature/DifferenceHistoryTest.php`, `tests/Integration/DifferenceHistoryMysqlTest.php`. File diubah: `routes/web.php`, `resources/views/components/admin/navigation.blade.php`, `app/Livewire/FridayDraft.php` (tautan inspect versi), `resources/css/app.css`, `tests/Feature/AdminShellTest.php`, dan dokumen ini. Tidak ada migration, seeder atau dependency baru; MySQL aplikasi tidak dimutasi.

- `php vendor/bin/phpunit --do-not-cache-result` lulus **70 test, 627 assertion** pada SQLite `:memory:` terverifikasi. FT-21 meliputi plus `+100,01`, minus `−0,99`, nol eksplisit, NULL sebagai belum tersedia, filter, pagination, detail versi lama, status perlu revisi, data kosong, dan akses tamu.
- `php vendor/bin/phpunit tests/Integration/DifferenceHistoryMysqlTest.php --do-not-cache-result` lulus **1 test, 9 assertion** pada MySQL uji terisolasi `administrasi_masjid_stage03_test`, dengan data sintetis dalam transaksi yang di-rollback. Query tanggal dan pilihan satu final aktif teruji.
- Pint, `npm.cmd run build`, `php artisan view:cache`, `php artisan route:list --path=riwayat-selisih` dan `git diff --check` berhasil. Tidak ada migration yang perlu dijalankan.

QA manual: masuk sebagai admin, buka Riwayat Plus/Minus pada HP/laptop. Bila belum ada final, pastikan empty state muncul tanpa angka dummy. Pada database uji sintetis, tampilkan pekan plus, minus dan nol; periksa grafik, filter, pagination, status perlu revisi, detail versi superseded dan tautan snapshot. Pastikan satu Jumat hanya satu baris dan catatan final tidak dapat diedit. Tahap 13 belum dikerjakan saat catatan Tahap 12 ini ditulis.

## Tahap 13 — Rekap mingguan, bulanan dan tahunan

**Status: blocked/partial pada 26 Desember 2026.** FR-065–069, UC-11–13 dan BR-056–059 tersedia untuk pembukuan hidup serta versi pemeriksaan yang sudah ada. Tahap 11 belum dapat membuat final resmi karena keputusan Q dan saldo awal belum disahkan, sehingga rekap mingguan menampilkan status final/draft yang benar tanpa mengklaim draft sebagai laporan resmi. Bulanan dan tahunan tetap bisa menampilkan arus transaksi aktif dengan label provisional; saldo tulis hanya muncul bila saldo dasar efektif tunggal tersedia. Tahap 14 tidak dikerjakan.

### Implementasi

- `ReportService` memakai `FinancialService::previewPeriod` untuk saldo awal/akhir ledger dalam interval `[start, end)`; kalender bulan/tahun dibentuk pada tengah malam Asia/Jakarta lalu dikonversi ke UTC. Tidak ada penjumlahan saldo mingguan, tabel rekap bulanan/tahunan baru, atau Google Sheets API. Jika baseline tidak tersedia, arus masuk/keluar tetap berasal dari transaksi aktif dan saldo awal/akhir diberi label belum tersedia.
- Pengelompokan kategori memakai `transactions.report_group` saat transaksi dicatat dan nama kategori master terkini ditandai sebagai label saat ini. Total kategori dihitung sekali dari nominal induk. Rincian akun memakai tujuan pemasukan atau sumber pengeluaran; pengeluaran gabungan dibagi menurut `expense_allocations`, sedangkan total pengeluaran pembukuan tetap memakai induk satu kali. Semua penjumlahan menggunakan string desimal/BCMath. Detail transaksi aktif berhalaman 10 baris dengan waktu WIB.
- `/laporan/mingguan` memilih periode Jumat yang tersimpan, lalu memisahkan saldo tulis ledger hidup dari snapshot final berlaku, draft uji, dan penanda perlu revisi. Versi final/draft menampilkan waktu pemeriksaan serta tautan rincian snapshot. Tanpa periode tersimpan, pilihan kosong dijelaskan dan tidak dibuat cutoff tersirat.
- `/laporan/bulanan` dan `/laporan/tahunan` memakai filter kalender WIB. Pemeriksaan aktual dan selisih terakhir diambil dari versi final/draft lengkap dengan `counted_at` di dalam periode, tanggal, dan status; bila tidak ada tampil belum tersedia. Snapshot ini tidak disebut saldo real-time. Tabel ringkasan, kategori, akun dan detail menggunakan layout responsif yang bisa menjadi sumber tahap export berikutnya, tetapi export belum diimplementasikan.

### File dan verifikasi

File dibuat: `app/Services/ReportService.php`, `app/Livewire/ReportOverview.php`, `resources/views/livewire/report-overview.blade.php`, `tests/Feature/ReportOverviewTest.php`, `tests/Integration/ReportOverviewMysqlTest.php`. File diubah: `routes/web.php`, `resources/views/components/admin/navigation.blade.php`, `resources/css/app.css`, `tests/Feature/AdminShellTest.php`, dan dokumen ini. Tidak ada migration, seeder, dependency baru, atau perubahan data MySQL aplikasi.

- `php vendor/bin/phpunit --do-not-cache-result` lulus **75 test, 689 assertion** pada SQLite `:memory:` terverifikasi. Cakupan FT-16/19 terkait: batas bulan dan tahun WIB lintas pergantian tahun, transaksi tepat cutoff, pembatalan, split expense sekali, bulan/tahun tanpa transaksi, saldo berantai dari ledger, koreksi periode lama dengan snapshot final tidak berubah, draft versus final versus ledger, pemeriksaan terakhir, baseline kosong, filter tidak valid dan auth.
- `php vendor/bin/phpunit tests/Integration/ReportOverviewMysqlTest.php tests/Integration/DifferenceHistoryMysqlTest.php --do-not-cache-result` lulus **2 test, 24 assertion** pada MySQL uji `administrasi_masjid_stage03_test`. Seluruh data sintetis dibuat dalam transaksi dan di-rollback; batas WIB/UTC, DECIMAL, alokasi split dan riwayat final terverifikasi pada MySQL.
- `php vendor/bin/pint --dirty`, `php artisan view:cache`, `npm.cmd run build`, `php artisan route:list --path=laporan` dan `git diff --check` berhasil. Tidak ada perintah migration lokal yang diperlukan.

QA manual: login admin, buka ketiga mode rekap pada laptop dan HP. Pilih periode Jumat tersimpan dan pastikan ledger hidup, final/draft dan status perlu revisi terpisah. Pilih bulan yang melintasi perubahan tahun serta bulan tanpa transaksi; cocokkan saldo awal/akhir dan detail dengan transaksi sintetis. Periksa pengeluaran dua sumber agar jumlah akun sama dengan induk sekali, dan pemeriksaan terakhir berlabel waktu/status. Dengan baseline belum tersedia, pastikan saldo tulis menyatakan belum tersedia. Sebelum laporan resmi dipakai, selesaikan keputusan Tahap 11 (terutama Q-04/05/08/09/10 dan T-02), finalisasi/versi resmi serta UAT manual.

## Tahap 14 — Dashboard keuangan

**Status: blocked/partial pada 26 Desember 2026.** FR-006–015 dan UC-03 telah diimplementasikan untuk data yang tersedia. Saldo aktual dan selisih tetap snapshot pemeriksaan, sedangkan saldo tulis dan statistik berasal dari ledger hidup. Jadwal Jumat resmi belum bisa muncul tanpa `period_cutoff_time`, `report_day=friday`, persetujuan saldo awal, dan keputusan Q-04/05 serta T-02; aplikasi hanya menyimpan usulan cutoff. Tidak ada tanggal jadwal yang dikarang. Status Tahap 11–13 dan blocker produksinya tetap berlaku.

### Implementasi

- `DashboardService` memakai `FinancialService::balanceBefore` untuk saldo tulis dari waktu efektif saldo awal sampai waktu sekarang dalam WIB dan `ReportService::month` untuk statistik bulan terpilih. Batas bulan menggunakan interval UTC hasil konversi kalender WIB. Tanpa saldo dasar efektif tunggal, hanya nilai saldo yang dinyatakan belum tersedia; arus transaksi tetap ditampilkan. Nominal tetap string desimal/BCMath, tanpa float atau JavaScript Number.
- Snapshot pemeriksaan terakhir diambil dari versi final/draft lengkap yang memiliki waktu, saldo aktual dan selisih. Status draft/final/perlu revisi serta tanggal pemeriksaan terlihat. Grafik selisih memakai `DifferenceHistoryService` sehingga hanya satu final berlaku per Jumat, tidak menjumlahkan selisih dan tidak mengubah angka historis. Grafik arus bulanan memindai transaksi aktif dalam satu rentang UTC berindeks, mengelompokkan menurut bulan WIB, dan tidak menghitung transaksi batal.
- Lima transaksi aktif terbaru menggunakan `limit(5)` dan eager loading kategori. Grafik dibuat dengan HTML/CSS berlabel nominal dan arah plus/minus, sehingga tidak mempunyai lifecycle Chart.js atau risiko chart ganda saat navigasi. Filter tahun/bulan divalidasi server; keadaan kosong, saldo dasar belum tersedia, belum diperiksa, jadwal belum disetujui dan perlu revisi mempunyai pesan tersendiri. Halaman tetap di route admin yang memakai `auth` dan `EnsureActiveAdministrator`.

### File dan verifikasi

File dibuat: `app/Services/DashboardService.php`, `app/Http/Controllers/DashboardController.php`, `tests/Feature/DashboardTest.php`. File diubah: `resources/views/dashboard.blade.php`, `resources/css/app.css`, `routes/web.php`, `tests/Feature/AdminShellTest.php`, dan dokumen ini. Tidak ada migration, dependency, seeder, atau perubahan schema/data aplikasi.

- `php artisan test --filter='DashboardTest|AdminShellTest' --compact`: **6 test, 95 assertion** lulus. `php artisan test --compact` setelah seluruh perubahan akhir: **78 test, 724 assertion** lulus pada konfigurasi PHPUnit SQLite `:memory:` terpisah. Cakupan FT-25, otorisasi guest/admin, batas WIB lintas bulan, saldo dan arus sesuai `ReportService`, transaksi batal, status final/perlu revisi, draft terpisah dari grafik final, nol eksplisit, cutoff usulan, filter tidak valid, keadaan kosong dan satu markup per grafik.
- `vendor/bin/pint --dirty` dan pemformatan ulang file PHP terkait: berhasil. `npm.cmd run build`: berhasil dengan Vite 7.3.8, 62 modul; stylesheet dan JavaScript terbangun. Grafik dashboard tidak menambah dependency atau instance JavaScript. Percobaan memasang Chart.js lewat npm tidak menghasilkan perubahan paket karena proses unduhan tidak merespons dan dihentikan; grafik HTML/CSS tetap memenuhi tampilan serta tidak memiliki instance yang perlu dibersihkan.
- Uji manual responsif dan pengukuran NFR-009/010 pada volume serta perangkat target belum dilakukan. Database MySQL aplikasi tidak disentuh; test khusus dashboard berjalan pada SQLite `:memory:` dan tidak menguji locking karena halaman hanya baca.

QA manual: login admin, buka dashboard pada desktop dan HP. Cocokkan saldo tulis dengan ledger, jumlah bulan dengan rekap bulanan, serta transaksi terbaru dengan riwayat. Periksa label waktu/status snapshot, tampilan tanpa pemeriksaan, tahun tanpa transaksi, filter bulan, dan status perlu revisi. Periksa bahwa usulan cutoff tidak menghasilkan jadwal resmi. Setelah keputusan bisnis disetujui dan konfigurasi resmi tersedia, uji ulang jadwal Jumat serta performa pada data yang mewakili pemakaian nyata. Tahap 15 belum dikerjakan.

## Tahap 15 — Export Excel, PDF, cetak dan WhatsApp

**Status: blocked/partial pada 26 Desember 2026.** FR-036/070–073, UC-14–17 dan BR-060 tersedia secara teknis untuk sumber data yang ada. Format resmi T-05 serta keputusan yang memengaruhi laporan Jumat belum disahkan. Keluaran ledger hidup, draft uji, final berlaku dan versi digantikan selalu berlabel; keluaran tidak mengubah laporan atau saldo. Persetujuan tampilan akhir dan UAT pembaca PDF/clipboard masih diperlukan sebelum menandai completed.

### Implementasi

- `ExportService` membaca ringkasan minggu/bulan/tahun melalui `ReportService`. Minggu dapat memilih satu versi `weekly_report_versions` milik periode itu; nominal, rincian cash, rekening, penyesuaian dan transaksi memakai snapshot versi, bukan data transaksi terbaru. Tanpa pilihan versi, hasil memakai ledger hidup dan diberi label sementara. Bulan/tahun memakai batas kalender WIB dari `ReportService`; pemeriksaan terakhir ditampilkan sebagai snapshot terpisah. Riwayat plus/minus hanya memasukkan final berlaku. Infaq per kelompok tetap dihitung dari kategori transaksi saat saldo dasar belum tersedia; saldo awal/akhir diberi label belum tersedia. Tidak ada angka aktual fiktif.
- XLSX dibuat dengan Laravel Excel 3.1.70/PhpSpreadsheet 1.30.9; semua sel dipaksa bertipe teks literal sehingga judul, nama masjid dan keterangan yang diawali karakter rumus tidak dapat dieksekusi sebagai formula. PDF memakai Laravel DomPDF 3.1.2/DomPDF 3.1.6 dan template lokal tanpa aset remote. Template pratinjau/cetak serta teks WhatsApp memakai data normalisasi yang sama; JavaScript hanya menyalin textarea, dengan pilihan salin manual jika clipboard gagal. Tidak ada pengiriman WhatsApp otomatis. File bernama dari mode, tanggal/angka tervalidasi dan nomor versi; respons memakai `no-store`, rute berada di grup admin aktif. XLSX menggunakan temporary file privat bawaan paket dan `deleteFileAfterSend(true)`; test membersihkan file sementara karena respons test tidak dikirim ke browser.
- Riwayat transaksi dapat diunduh sesuai filter pencarian, jenis, status, kategori, akun dan tanggal WIB yang sama dengan halaman riwayat. Total masuk/keluar hanya menghitung transaksi aktif; baris batal tetap ada bila filter mencakupnya. Validasi server menolak parameter format, periode dan urutan tanggal yang tidak valid. Tombol pratinjau, Excel, PDF dan cetak terhubung dari rekap; keluaran versi final/draft memiliki tautan sendiri. Salinan file bersifat snapshot saat dibuat (BR-060), bukan sinkronisasi.
- Daftar versi pada halaman Perhitungan Jumat juga menautkan keluaran setiap versi, termasuk versi digantikan. Saat pengujian rute ini, halaman tersebut ternyata masih memakai layout bawaan Livewire yang tidak tersedia; `FridayDraft::render` diarahkan ke layout admin project agar rute yang sudah ada dapat dibuka.

### File, paket dan verifikasi

File dibuat: `app/Services/ExportService.php`, `app/Exports/ReportSpreadsheet.php`, `app/Http/Controllers/ExportController.php`, `resources/views/exports/report.blade.php`, `tests/Feature/ExportTest.php`. File diubah: `routes/web.php`, `app/Livewire/FridayDraft.php`, `resources/views/livewire/report-overview.blade.php`, `resources/views/livewire/transaction-history.blade.php`, `resources/views/livewire/friday-draft.blade.php`, `resources/js/app.js`, `composer.json`, `composer.lock`, dan dokumen ini. Tidak ada migration atau perubahan schema/data MySQL aplikasi. Dependensi yang diperlukan telah dipasang dalam `composer.lock` dan `vendor/`; lingkungan lain perlu `composer install` serta `npm run build` seperti prosedur biasa, tanpa menjalankan `composer setup`.

- `php artisan test --filter=ExportTest --compact`: **4 test, 286 assertion** lulus. `php artisan test --compact`: **82 test, 1010 assertion** lulus pada SQLite `:memory:` terverifikasi. FT-17 mencakup file XLSX yang dibuka kembali dengan `IOFactory`, header/struktur PDF, perbandingan nominal desimal dan versi dengan service/pratinjau, koreksi transaksi tanpa mengubah snapshot final, Unicode dan formula injection, tahun/bulan/minggu, riwayat sesuai filter, akses guest, status draft dan kosong.
- `vendor/bin/pint` untuk file PHP tahap ini, `php artisan view:cache`, `php artisan route:list --path=keluaran`, `composer validate --no-check-publish`, `composer check-platform-reqs`, `git diff --check`, dan `npm.cmd run build` berhasil. Build Vite 7.3.8 menyusun 62 modul. Tidak ada file XLSX sementara tersisa setelah test terakhir.
- Pembukaan PDF dengan pembaca desktop, uji cetak kertas, izin clipboard pada browser produksi, tata letak HP, dan kecocokan format manual T-05 belum diverifikasi manual. PDF dalam test memiliki header `%PDF-` dan penutup `%%EOF`; ini belum menggantikan pemeriksaan visual. Keluaran hanya baca sehingga tidak memerlukan integration test locking MySQL; semua data test memakai database terpisah.

QA manual: login sebagai admin aktif, pilih bulan/tahun serta periode dan versi Jumat. Bandingkan angka pratinjau, XLSX, PDF dan halaman cetak; buka file pada Excel/LibreOffice dan pembaca PDF. Uji print preview dan tombol salin WhatsApp pada HP/laptop serta izin clipboard ditolak. Periksa label draft/perlu revisi dan bahwa koreksi transaksi hanya mengubah ledger hidup. Uji filter riwayat termasuk transaksi batal dan pengeluaran gabungan. Sahkan format akhir T-05 dan keputusan laporan Jumat sebelum keluaran diberi status resmi. Tahap 16 belum dikerjakan pada saat catatan Tahap 15 ini dibuat.

## Tahap 16 — Backup dan restore (26 Desember 2026)

**Status: blocked/partial.** FR-083 dan UC-22 tersedia untuk backup manual setelah lokasi privat dan executable MySQL dikonfigurasi; FR-084 dan UC-23 baru mencakup preflight arsip serta uji restore pada database terisolasi. NFR-018, FT-18 dan FT-20 diperiksa lewat pembatasan akses, autentikasi ulang, checksum, audit, dan perbandingan hasil restore. Restore produksi tetap dinonaktifkan karena T-06/T-08 belum diputuskan. Tidak ada kebijakan retensi, jadwal, lokasi final atau approval yang diada-adakan; FR-091 backup otomatis tetap di luar scope Tahap 16.

### Implementasi dan keselamatan data

- `BackupService` menggunakan `mysqldump` dan `mysql` via Symfony Process dengan argumen terpisah; password hanya dikirim ke environment proses anak, tidak menjadi argumen command. Backup SQL tabel MySQL disimpan sementara di direktori privat luar project, dikemas sebagai ZIP berisi `database.sql` dan `manifest.json`, dihitung SHA-256, lalu diberi nama final setelah diverifikasi. File sementara dibersihkan. Service menolak view, trigger, routine dan event yang belum didukung; lampiran privat opsional juga belum tercakup. Tidak ada migration, perubahan schema atau data database aplikasi.
- Halaman admin menampilkan kesiapan konfigurasi, membuat backup, daftar arsip, verifikasi checksum, unduh privat dan preflight file ZIP unggahan. Operasi memerlukan admin aktif, password ulang dan frasa konfirmasi, serta throttle. Pemeriksaan ZIP memvalidasi struktur, format manifest, batas ukuran, awalan mysqldump dan hash SQL; path arsip dibatasi pola nama internal dan symlink ditolak. Preflight tidak menjalankan SQL dan file unggahan tidak disimpan permanen. Unduh diverifikasi ulang, memakai header `no-store`. Audit mencatat jenis operasi, aktor, ID arsip bila ada, waktu dan hasil; tidak mencatat password atau isi arsip. Autentisitas/asal arsip masih perlu verifikasi operasional di luar checksum.
- Restore produksi tidak mempunyai route atau tombol aktif. Method restore uji hanya berjalan pada environment `testing`, memerlukan sumber MySQL dan target terpisah kosong dengan akhiran `_restore_test`, membuat backup pra-restore, lalu memverifikasi nama tabel. Import MySQL tidak dianggap atomik. [Runbook pemulihan](backup-restore-runbook.md) mencatat mode pemeliharaan, pembatasan akses, verifikasi isi, backup pra-pemulihan dan rencana rollback sebelum fitur produksi bisa diajukan untuk persetujuan.
- Audit runtime lokal: PHP 8.2.12, Laravel 12.78, MySQL 8.4.3, ekstensi `zip`/`openssl`/`pdo_mysql` tersedia; CLI `mysqldump.exe` dan `mysql.exe` ditemukan di instalasi Laragon tetapi tidak berada di PATH aplikasi. Lokasi penyimpanan final/privasi hosting dan izin CLI perlu ditetapkan melalui T-06/T-08. Tidak ada package baru; konfigurasi contoh menyediakan `BACKUP_PRIVATE_DIR`, `MYSQLDUMP_BINARY`, `MYSQL_BINARY`, dan `BACKUP_MAX_SQL_BYTES`. `.env` tidak diubah dan backup nyata aplikasi tidak dijalankan. Package Laravel Backup v10 meminta PHP 8.4 sehingga tidak dipasang pada PHP 8.2 saat ini.

### File dan verifikasi

File dibuat: `app/Services/BackupService.php`, `app/Http/Controllers/BackupController.php`, `config/backup.php`, `resources/views/backup/index.blade.php`, `tests/Feature/BackupTest.php`, `tests/Integration/BackupRestoreMysqlTest.php`, `docs/backup-restore-runbook.md`. File diubah: `.env.example`, `routes/web.php`, `resources/views/components/admin/navigation.blade.php`, `app/Support/AuditLabels.php`, `tests/Feature/AdminShellTest.php`, dan dokumen ini.

- `php artisan test --compact`: **86 test, 1054 assertion** lulus pada SQLite `:memory:`; cakupan Tahap 16 mencakup akses guest/admin, password dan frasa salah, konfigurasi belum siap, kegagalan ZIP/checksum, path traversal, preflight unggahan, audit tanpa secret dan guard restore aplikasi.
- `php artisan test tests/Integration/BackupRestoreMysqlTest.php --compact`: **1 test, 60 assertion** lulus pada MySQL uji. Pada eksekusi pertama yang berhasil, backup dari `administrasi_masjid_stage03_test` dipulihkan ke target baru kosong `administrasi_masjid_stage16_restore_test` dengan backup pra-restore. Eksekusi berikutnya tidak melakukan restore ulang ke target berisi; test membandingkan 24 tabel, jumlah baris, dan SHA-256 JSON baris sumber serta target. Target uji dibiarkan utuh untuk pemeriksaan, bukan database aplikasi. Arsip test sementara dibersihkan. Tidak ada DROP/restore pada database aplikasi.
- `vendor/bin/pint --test` pada file PHP tahap ini, `php artisan view:cache`, `php artisan route:list --path=backup` (5 route tanpa route restore produksi), dan `git diff --check` berhasil. Build aset tidak diperlukan karena tidak ada CSS/JavaScript berubah. Uji browser pada hosting, izin akses direktori privat, transfer/unduh arsip besar, ruang disk, restore drill produksi, dan prosedur rollback produksi belum dijalankan.

QA manual: setelah T-06/T-08 disepakati, siapkan direktori privat di luar project **dan document root**, serta konfigurasi executable MySQL; login admin aktif, buat arsip, periksa checksum, unduh, pastikan guest/admin nonaktif tertolak, dan pastikan arsip tidak dapat diakses langsung via URL. Simulasikan file rusak dan password salah. Lakukan pemulihan hanya pada target uji baru yang kosong dan bandingkan tabel/data. Jangan mengaktifkan restore produksi sebelum runbook, pembatasan akses, lokasi/retensi dan rencana rollback disetujui serta diuji.

## Tahap 17 — Fitur opsional (26 Desember 2026)

**Status: blocked/partial.** Pengguna memilih **semua** opsi FR-088–092 pada tahap ini. FR-088 bukti transaksi privat dan alur FR-089/090 impor CSV dengan pratinjau tersedia secara teknis. FR-091 backup otomatis serta FR-092 pengingat Jumat memiliki command dan pendaftaran scheduler bersyarat, tetapi default **nonaktif**. T-03/04 belum menyediakan file sumber/bukti tanggal historis; T-06/08 belum menetapkan jadwal, retensi, lokasi privat dan prosedur restore; cutoff Jumat serta saldo dasar resmi juga belum disahkan. Tidak ada data historis nyata yang diimpor, tanggal 23 Juli 2026 tidak diubah, dan tidak ada jadwal atau pesan eksternal yang diaktifkan. Keputusan Q/T dan status Tahap 05/11/16 tetap berlaku.

### Implementasi sesuai opsi terpilih

- Migration additive membuat `transaction_attachments` dengan FK RESTRICT ke transaksi, path unik dan indeks; `legacy_reconciliations` dengan `DECIMAL(18,2)` signed serta tanggal unik; `automation_runs` untuk hasil otomasi tanpa mengatasnamakan admin. Model transaksi mendapat relasi lampiran. Unggah PDF/PNG/JPEG maksimal 5 MB memakai pemeriksaan MIME dan ekstensi, nama file simpan UUID pada disk `local` privat, nama asli disanitasi, cleanup bila penyimpanan database gagal. Halaman bukti dari detail riwayat dan unduhan hanya lewat route admin aktif; path/relasi transaksi divalidasi dan respons unduh memakai `no-store`/`nosniff`. Tidak ada hard delete bukti di UI. Audit hanya mencatat metadata aman, bukan isi file. Pada database aplikasi sebelum migration, tautan bukti disembunyikan dan route memberi status 503 yang jelas.
- Backup Tahap 16 diperluas ke format manifest v2: arsip memuat SQL dan semua bukti transaksi yang tercatat, dengan ukuran dan SHA-256 per file. Upload bukti dan pembuatan backup berbagi MySQL advisory lock sehingga daftar metadata/file tidak berubah lewat aplikasi selama snapshot dibuat. Arsip ditolak bila satu file hilang/berubah; format v1 lama tetap dapat diverifikasi. Restore uji SQL sengaja menolak arsip yang berisi lampiran karena target file terisolasi belum diimplementasikan; restore produksi tetap dinonaktifkan. Runbook diperbarui agar tidak mengklaim pemulihan file sudah siap.
- `HistoricalImportService` menyediakan template CSV UTF-8 header saja untuk transaksi lama dan selisih parsial. Maksimal 2 MB/500 baris; dry run memeriksa header, tanggal/waktu WIB, desimal eksak, mapping kategori/akun/metode aktif, ID sumber unik, saldo awal efektif, tanggal Jumat, duplikat serta konflik. Pratinjau menampilkan jumlah baru/duplikat/error dan hash. Commit meminta file yang sama diunggah ulang dalam 15 menit dan frasa `IMPOR DATA`; server memeriksa hash dan semua baris kembali sebelum penulisan atomik. Transaksi memakai `TransactionService` dan token deterministik dari `source_id`, sehingga audit/ledger/penanda revisi tetap dipakai; baris ulang dilewati. Selisih lama masuk tabel tersendiri, tidak mengubah baseline atau membuat transaksi. Tanggal non-Jumat, termasuk 23 Juli 2026, ditolak dari impor sampai sumber diverifikasi. Riwayat plus/minus menampilkan label historis parsial dan menyingkirkan duplikasi tanggal bila ada versi final lengkap; dashboard tetap hanya menampilkan grafik final yang sudah ada. Pada database aplikasi sebelum migration, impor selisih dinonaktifkan dengan pesan.
- `OptionalAutomationService` menyediakan command `masjid:backup-otomatis` dan `masjid:pengingat-jumat`. Scheduler hanya mendaftarkan job jika flag persetujuan dan waktu WIB valid diberikan pada konfigurasi; `.env.example` default `false`/kosong, `.env` tidak diubah. Backup otomatis memanggil `BackupService` dan mencatat hasil sukses/gagal di `automation_runs`; tanpa retensi yang disetujui tidak ada penghapusan otomatis. Pengingat hanya aktif pada Jumat setelah jadwal internal dan sebelum cutoff resmi, dengan saldo awal serta konfigurasi laporan resmi yang sudah disetujui; penanda idempoten ditaruh di cache dan ditampilkan pada dashboard. Tidak mengirim WhatsApp/email atau membuat laporan/ubah saldo. `php artisan schedule:list` saat ini menyatakan tidak ada task terdaftar.

### File dan pengujian

File dibuat: `database/migrations/2026_12_26_000001_create_optional_import_and_attachment_tables.php`, `app/Models/TransactionAttachment.php`, `app/Models/LegacyReconciliation.php`, `app/Services/TransactionAttachmentService.php`, `app/Services/AttachmentBackupLock.php`, `app/Services/HistoricalImportService.php`, `app/Services/OptionalAutomationService.php`, `app/Http/Controllers/TransactionAttachmentController.php`, `app/Http/Controllers/HistoricalImportController.php`, `config/optional_automation.php`, `resources/views/attachments/index.blade.php`, `resources/views/imports/index.blade.php`, `tests/Feature/OptionalFeaturesTest.php`, `tests/Integration/OptionalFeaturesMysqlTest.php`. File diubah: `.env.example`, `app/Models/Transaction.php`, `app/Services/BackupService.php`, `app/Services/DifferenceHistoryService.php`, `app/Services/DashboardService.php`, `app/Livewire/DifferenceHistory.php`, `app/Support/AuditLabels.php`, `routes/web.php`, `routes/console.php`, `resources/views/livewire/transaction-history.blade.php`, `resources/views/livewire/difference-history.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/backup/index.blade.php`, `resources/views/components/admin/navigation.blade.php`, `tests/Feature/AdminShellTest.php`, `docs/backup-restore-runbook.md`, dan dokumen ini. Tidak ada dependency baru, CSS atau JavaScript baru.

- `php artisan test --compact`: **91 test, 1136 assertion** lulus pada SQLite `:memory:`. Test Tahap 17 mencakup guest, MIME berbahaya, unduh privat dan relasi transaksi, pratinjau/konfirmasi file identik, input invalid tanpa write parsial, idempotensi impor, tanggal non-Jumat, tampilan historis tanpa duplikasi final, guard otomasi dan pengingat internal idempoten.
- `php artisan test tests/Integration/OptionalFeaturesMysqlTest.php tests/Integration/BackupRestoreMysqlTest.php --compact`: **2 test, 79 assertion** lulus pada MySQL uji. Migration Tahap 17 diterapkan **hanya** ke `administrasi_masjid_stage17_test`; test memverifikasi FK RESTRICT, unique tanggal legacy, arsip SQL+file privat, checksum file rusak, backup otomatis sukses/gagal. Fixture transaksi, user, bukti dan log otomasi sintetis dibersihkan dari database uji; schema uji dibiarkan utuh. Integration test Tahap 16 tetap memeriksa 24 tabel pada target restore lama; tidak ada restore ke database aplikasi.
- `php artisan migrate:status` pada database aplikasi menunjukkan migration Tahap 17 **Pending**. `php artisan migrate --pretend` menampilkan hanya tiga tabel additive dan constraint/index; perintah itu tidak mengubah schema. Migration aplikasi tidak dijalankan karena database sudah berisi tabel dan belum ditinjau aman untuk perubahan. `php artisan view:cache`, daftar route impor/lampiran, `vendor/bin/pint --test`, dan `git diff --check` berhasil. Tidak ada perubahan CSS/JS Tahap 17 yang memerlukan build aset tersendiri.

QA manual setelah migration aman diterapkan pada target yang disetujui: login admin aktif, unggah PDF/PNG/JPEG dan file menyamar/terlalu besar; pastikan bukti tidak dapat diakses lewat URL storage publik dan guest tertolak. Unduh kembali, cocokkan hash file, periksa backup v2 berisi bukti. Uji CSV sintetis melalui pratinjau, file berbeda, commit, pengulangan dan konflik mapping; periksa ledger/audit serta grafik historis parsial dan tanggal yang memiliki final. Untuk data nyata, minta file sumber dan bukti tanggal T-03/04. Untuk otomasi, tetapkan T-06/08 dan cutoff resmi, lalu uji `schedule:list`, backup pada direktori privat, pengingat pada Jumat WIB, kegagalan dan pengulangan sebelum cron produksi diaktifkan. Restore file produksi belum tersedia dan tetap dinonaktifkan.

## Tahap 18 — Testing, security dan optimasi (27 Desember 2026)

**Status: blocked/partial untuk acceptance produksi.** Audit FR-001–087, FR-088–092 yang dipilih, BR-001–060, NFR-001–024, UT-01–19 dan FT-01–25 dicatat di [qa-report.md](qa-report.md). Pengujian teknis yang dapat dijalankan lulus; Q-04/05/08/09/10, T-02/03/04/05/06/08/09, finalisasi resmi, restore produksi/file, advisory Composer dan UAT masih menghalangi klaim selesai. Tidak ada Tahap 19 yang dikerjakan.

### Perbaikan dan audit

- `BackupService::inspectPath` sekarang memeriksa tipe string `sql_sha256` dan `database` sebelum regex. Arsip ZIP dengan manifest JSON bertipe array ditolak sebagai error validasi biasa, bukan menyebabkan 500. Test regresi ditambahkan pada `BackupTest`.
- `ExportService` membatasi jumlah baris yang akan dimuat ke memori untuk preview/PDF/XLSX, termasuk snapshot versi, dengan default 5.000 (`EXPORT_MAX_ROWS`); hasil yang lebih besar meminta filter/periode dipersempit. `ExportController` menambah header `X-Content-Type-Options: nosniff` pada keluaran. Test membuktikan filter sempit tetap dapat dipakai.
- `PreventPrivateCaching` memberi header `no-store` pada semua respons route admin. `SecurityRegressionTest` memeriksa 31 route internal yang tercatat tetap memakai `web`, `auth`, middleware admin aktif, `auth.session` dan middleware cache privat; route registrasi serta restore produksi tidak ada. Test teks `<script>` membuktikan preview/riwayat di-escape dan akses guest export ditolak. `PendingOptionalMigrationTest` menjalankan hanya migration sebelum Tahap 17 pada SQLite uji dan membuktikan halaman lama tetap terbuka, sementara lampiran memberi 503 yang jelas. Review statis menemukan query binding, Blade escape, presisi string/BCMath, pagination/eager loading/chunk/cursor, serta indeks transaksi yang tersedia. Tidak ditemukan pemakaian float/Number untuk hasil finansial. Tidak ada perubahan schema aplikasi.
- Benchmark eksplisit pada MySQL uji `administrasi_masjid_stage17_test` memakai 1.000 transaksi sintetis dan membersihkan fixture. `FinancialService::previewPeriod`: **104,94 ms**; respons dashboard Laravel test client: **1.655,33 ms** server-side CLI lokal. NFR-009/010 belum dinyatakan tercapai pada produksi karena T-09 belum menetapkan volume/perangkat/jaringan/metode dan belum ada uji browser.

### File, perintah dan hasil

File dibuat: `docs/qa-report.md`, `config/export.php`, `app/Http/Middleware/PreventPrivateCaching.php`, `tests/Feature/SecurityRegressionTest.php`, `tests/Feature/PendingOptionalMigrationTest.php`, `tests/Performance/FinanceBenchmarkMysqlTest.php`. File diubah: `.env.example`, `app/Services/BackupService.php`, `app/Services/ExportService.php`, `app/Http/Controllers/ExportController.php`, `routes/web.php`, `tests/Feature/BackupTest.php`, `tests/Feature/ExportTest.php`, `app/Livewire/MasterData.php` dan `tests/Feature/MosqueSettingsTest.php` (format Pint), serta dokumen ini. Tidak ada dependency baru.

- `php artisan test --compact`: **96 test, 1.363 assertion lulus** pada SQLite `:memory:`. `php artisan test tests/Integration --compact`: **9 test, 175 assertion lulus** pada MySQL uji terpisah. `php artisan test tests/Performance/FinanceBenchmarkMysqlTest.php --compact`: **1 test, 9 assertion lulus**; hasil waktunya hanya sampel lokal, bukan threshold test produksi.
- `vendor/bin/pint --test`, `php artisan view:cache`, `npm.cmd run build` (Vite 7.3.8, 62 modul), `composer validate --no-check-publish`, `composer check-platform-reqs`, dan `git diff --check` berhasil. Pint awal menemukan dua file lama yang belum sesuai style, lalu keduanya diformat tanpa perubahan perilaku. `php -m` tidak menampilkan Xdebug/PCOV sehingga persentase code coverage tidak diukur.
- `npm.cmd audit --offline --json` mengembalikan 0 advisory dari cache lokal; tidak membuktikan status terkini. `composer audit --locked --no-interaction --format=summary` **gagal mendapatkan advisory** karena koneksi ke Packagist tidak tersedia (dan direktori cache global tidak writable); keamanan dependency Composer tetap belum diverifikasi.
- Migration Tahap 17 tetap **Pending** pada database aplikasi. Tidak ada migration, seed, restore, reset atau penghapusan data pada database aplikasi selama Tahap 18. `schedule:list` masih kosong karena jadwal opsional belum disetujui.

QA manual: lakukan UAT desktop/tablet/HP untuk keyboard/fokus, tampilan responsif, kontras dan semua state; buka XLSX/PDF pada aplikasi nyata, cek cetak dan clipboard; uji HTTPS, cookie sesi, URL langsung bukti/arsip dan document root hosting. Setelah keputusan T-09, ukur waktu halaman/perhitungan pada volume/perangkat/jaringan yang disepakati. Selesaikan keputusan Q/T, migrasi aplikasi yang direview, audit dependency online, serta drill restore database **dan file** di target terisolasi sebelum acceptance produksi.

## Tahap 19 — Persiapan deployment (27 Desember 2026)

**Status: blocked/partial, keputusan rilis NO-GO.** Prasyarat teknis untuk menyusun panduan tersedia, tetapi acceptance produksi Tahap 18 belum selesai: Q-01–10 dan T-01–10 yang memengaruhi penggunaan resmi belum disetujui secara lengkap, BAB 1–7 masih draft, cutoff/baseline resmi belum ada, UAT/target performa belum diterima, hosting T-06 dan kebijakan backup T-08 belum dipilih, audit advisory Composer belum berhasil, serta restore bukti transaksi ke target file terisolasi belum diuji. Finalisasi dan restore produksi tetap dinonaktifkan. Tidak ada deployment, push, migration, backup nyata, restore atau perubahan `.env`.

### Hasil dan traceability

- Dibuat `docs/deployment-guide.md` sebagai panduan hosting Laravel PHP/MySQL generik. Tabel GO/NO-GO mengaitkan keputusan Q/T, BR-001–006/031–055, FR-001–005/057–059/083–084/088/091–092, UC-01/02/07–09/22/23/25, NFR-001–005/009–010/018/022/024 dan FT-01/02/11–18. Panduan mencakup runtime dan lockfile, document root `public`, HTTPS, placeholder env produksi, APP_KEY yang dipertahankan, UTC/WIB, izin storage/cache, file privat, backup di luar project, admin interaktif, log/rotasi, worker/scheduler bersyarat, urutan migration dengan review/backup, smoke test, rollback dan runbook recovery.
- Audit konfigurasi menunjukkan `config/app.php` memakai UTC, disk `local` berakar di `storage/app/private` dengan `serve=false`, session/cache/queue memakai database, command `admin:create` interaktif, scheduler otomatis hanya mendaftar jika flag/jam disetujui, serta `.gitignore` mengecualikan `.env` dan artefak privat umum. `php artisan migrate:status` masih menunjukkan migration Tahap 17 **Pending** pada DB aplikasi. Tidak ada persetujuan baru yang diasumsikan dari jawaban BAB 7.
- File dibuat: `docs/deployment-guide.md`. File diubah: `docs/implementation-progress.md`. Tidak ada kode, migration atau dependency baru. Tidak ada perintah produksi yang dijalankan.

### Pemeriksaan aktual

- `php artisan test --compact`: **96 test, 1.363 assertion lulus** pada SQLite uji `:memory:`. `php artisan test tests/Integration --compact`: **9 test, 175 assertion lulus** pada database MySQL uji terisolasi. Hasil ini tidak menggantikan UAT atau restore file/produksi.
- `composer validate --no-check-publish`, `composer check-platform-reqs` dan `npm.cmd run build` berhasil; Vite 7.3.8 membangun 62 modul dan `public/build/manifest.json`. `php artisan schedule:list` menyatakan tidak ada task terdaftar, sesuai flag default nonaktif.
- `composer audit --locked --no-interaction --format=summary` gagal memperoleh advisory: koneksi ke Packagist ditolak (curl error 7), dan cache global Composer tidak writable. Status keamanan dependency Composer tetap **tidak diketahui**; tidak boleh dianggap lulus. `git diff --check` berhasil; `git status --short` hanya menampilkan panduan baru dan perubahan dokumen progres.

QA manual sebelum perubahan status GO: pilih hosting dan pastikan PHP web/CLI serta MySQL cocok, domain HTTPS dan document root aman; sahkan Q/T, baseline/cutoff, SRS dan format; review `migrate --pretend` pada target terverifikasi dengan backup pra-migration; jalankan UAT admin di desktop/HP, test file privat/ekspor, audit dependency online dan benchmark T-09; lakukan restore database **dan file** pada target baru terisolasi; catat hasil smoke test, pemilik rilis serta prosedur rollback. Jangan mengeksekusi langkah deployment hanya berdasarkan panduan ini.

### Penyesuaian setelah Tahap 19 — seeder administrator

Atas permintaan pengguna, ditambahkan `database/seeders/AdministratorSeeder.php` yang dijalankan eksplisit melalui `php artisan db:seed --class=AdministratorSeeder`. Seeder memakai ulang command `admin:create` untuk input nama/email/password interaktif, validasi, password tersembunyi, hashing dan penolakan email duplikat. Tidak ada kredensial atau password bawaan di kode, dan `db:seed` tanpa kelas tetap tidak membuat admin. `DatabaseSeeder` hanya diperbarui komentarnya. `tests/Feature/AdministratorAuthTest.php` menambah bukti bahwa akun aktif dari seeder mempunyai password ter-hash. Panduan deployment diselaraskan. Tidak ada akun pada database aplikasi yang dibuat dalam pekerjaan ini; operator harus menjalankan seeder secara sengaja dan memasukkan kredensial sendiri. FR-001/002, UC-01/25, NFR-002/024 dan FT-01/02 tetap berlaku. Status NO-GO Tahap 19 tidak berubah.

Verifikasi: `php artisan test tests/Feature/AdministratorAuthTest.php --compact` **12 test, 108 assertion lulus**; suite `php artisan test --compact` **97 test, 1.371 assertion lulus** pada SQLite uji terpisah. `vendor/bin/pint --test` dan `git diff --check` lulus. QA manual: jalankan seeder kelas ini secara interaktif pada target yang telah diperiksa, masukkan kredensial milik operator, login lewat `/login`, lalu ulangi dengan email sama untuk memastikan akun lama tidak ditimpa. Jangan menjalankan seeder ini pada database produksi tanpa prosedur akses T-10 yang disetujui.

### Penyesuaian Tahap 05 — format input saldo awal (28 Desember 2026)

**Status Tahap 05 tetap blocked/partial.** FR-081, UC-21, BR-035 dan NFR-006/012/021: form saldo awal sekarang menerima pemisah ribuan titik, misalnya `12.345.678`, serta pecahan dengan koma (`12.345.678,50`). Format desimal tanpa pemisah ribuan yang sudah didukung tetap berlaku. Service mengubah input menjadi string desimal kanonik sebelum disimpan dan diaudit; pola ribuan yang salah, lebih dari dua angka pecahan, serta nominal di luar kapasitas `DECIMAL(18,2)` ditolak. Petunjuk format ditampilkan pada form. Tidak ada perubahan rumus, data, schema, dependency, atau aturan persetujuan laporan.

File berubah: `app/Services/MosqueSettingsService.php`, `resources/views/settings/index.blade.php`, `tests/Feature/MosqueSettingsTest.php`, dan dokumen ini. Pengujian `php artisan test tests/Feature/MosqueSettingsTest.php --compact`: **4 lulus, 46 assertion** pada SQLite `:memory:` yang diperiksa oleh setUp test. `vendor/bin/pint --test app/Services/MosqueSettingsService.php tests/Feature/MosqueSettingsTest.php` dan `git diff --check` lulus. Tidak ada migration atau perintah aplikasi yang perlu dijalankan. Locking MySQL dan blocker kebijakan T-02/keputusan laporan resmi tetap seperti catatan Tahap 05 sebelumnya.

QA manual: buka `/pengaturan` sebagai administrator, masukkan nominal bertitik ribuan dan waktu efektif WIB yang valid, simpan, lalu muat ulang dan pastikan nilainya tidak berubah secara matematis. Coba format ribuan tidak lengkap dan lebih dari dua angka pecahan; keduanya harus menampilkan pesan validasi tanpa mengubah saldo tersimpan. Jika transaksi atau laporan sudah ada, perubahan baseline tetap ditolak.

### Panduan pengguna lintas fitur (28 Desember 2026)

Atas permintaan pengguna untuk memahami kompleksitas aplikasi, dibuat `docs/panduan-fitur-dan-form.md`. Dokumen ini menjelaskan menu dan setiap kelompok form yang saat ini ada, arti saldo tulis/aktual/selisih, alur awal hingga draft Jumat, status data dan keluaran, serta keterbatasan finalisasi, QRIS/peminjaman, restore dan keputusan T-02/Q terkait. Ini hanya dokumentasi, tidak menyetujui aturan baru atau mengubah status tahap sebelumnya. Traceability utama: FR-001–092, BR-001–060, UC-01–25 dan NFR-006/011/012/021/022 sesuai bagian rujukan panduan. File berubah: panduan baru dan catatan progres ini. Tidak ada migration, dependency, perubahan aplikasi atau data. Verifikasi: pembacaan route, tampilan, service form terkait dan `git diff --check`; test aplikasi tidak dijalankan karena perubahan hanya Markdown. QA manual: PJ Administrasi membaca bagian 1–2, lalu menandai kolom/alur yang tidak dipakai atau tidak sesuai praktik nyata; keputusan keuangan direkam terpisah sebelum fitur resmi diaktifkan.


### Permintaan penyederhanaan Master data — daftar kebutuhan (30 Desember 2026)

**Status: blocked/partial menunggu daftar pilihan dari PJ Administrasi.** Pengguna meminta menu/form serta data Master data diganti dengan pilihan sesuai kebutuhan nyata, lalu meminta file Markdown untuk mengisi jawabannya. Dibuat `docs/kuesioner-kebutuhan-master-data.md` yang menjelaskan kategori pemasukan/pengeluaran, akun dana, metode, kelompok pecahan, QRIS/peminjaman, dan contoh alur tanpa nominal. File ini tidak menyetujui mapping keuangan atau mengubah aplikasi. FR-074–079, UC-18–20, BR-008/011/016/018–021/031–034 serta Q-06/09 relevan. Pemeriksaan baca saja melalui bootstrap Laravel pada database aplikasi yang terhubung menunjukkan 0 baris kategori, akun, metode, pecahan, transaksi, alokasi pengeluaran, cash count, bank count, dan versi laporan; pemeriksaan wajib diulang sebelum perubahan data. Migration tabel inti berstatus Ran, migration opsional masih Pending. Tabel teknis tetap diperlukan oleh form transaksi/laporan. Tidak ada seeding, penghapusan, migration atau test destruktif. File lain yang sudah berubah sebelum permintaan ini tidak ditimpa. Verifikasi dokumen dan `git diff --check` dilakukan; tes aplikasi tidak dijalankan karena hanya Markdown baru. QA manual: pengguna mengisi bagian Jawaban Anda, terutama daftar kategori dan akun, lalu meninjau contoh alur; setelah itu implementasi pilihan tetap dan penyederhanaan UI dapat dirancang tanpa mengarang keputusan bisnis.

### Koreksi permintaan Master Data — panduan penjelasan (30 Desember 2026)

Pengguna meminta file kuesioner dihapus dan diganti dengan penjelasan rinci fitur Master Data karena alurnya masih membingungkan. `docs/kuesioner-kebutuhan-master-data.md` dihapus sesuai permintaan; dibuat `docs/detail-fitur-master-data.md` berisi arti empat tab, setiap kolom, contoh penggunaan, efek Simpan/Edit/Aktifkan/Nonaktifkan, batas QRIS/peminjaman/pecahan, dan kondisi database saat pemeriksaan baca saja sebelumnya. Pada file kuesioner sebelum diganti, pengguna mengisi bahwa menu **jangan** dihilangkan dan perubahan pilihan tetap melalui **Master Data**; arahan terbaru adalah memahami fiturnya dahulu. Entri sebelumnya dipertahankan sebagai riwayat, bukan instruksi aktif untuk menghapus menu. Status CRUD Tahap 04 tetap seperti sebelumnya; keputusan penyederhanaan/penggantian pilihan belum ditetapkan. FR-074–079, UC-18–20, BR-008/011/034, FT-15/23. Tidak ada perubahan kode, migration, seeding, atau data. Verifikasi: tampilan dan MasterDataService dibaca, `git diff --check` lulus; tes aplikasi tidak dijalankan karena perubahan hanya dokumentasi. QA manual: baca panduan baru dan cocokkan istilah Kategori, Sumber dana, Metode, dan Pecahan dengan empat tab yang tampak di aplikasi.

### Penyesuaian form Pemasukan — empat kategori dan tanpa metode (30 Desember 2026)

**Status Tahap 06 tetap blocked/partial untuk laporan resmi.** Berdasarkan arahan terbaru pengguna, dropdown Pemasukan kini berisi empat kategori berurutan: Infaq Jumat Cash (`IN-01`, kelompok `friday`), Infaq Jumat QRIS (`IN-03`, `qris`), Infaq Kegiatan (`IN-02`, `activity`), dan Lainnya (`IN-06`, `other_income`). Form **Tujuan dana tetap ada** setelah pengguna menjelaskan Kegiatan/Lainnya dapat masuk kas atau rekening; pilihan akun disaring menurut kategori dan diverifikasi ulang pada server. Infaq Jumat Cash hanya ke akun kas aktif, Infaq Jumat QRIS hanya ke rekening aktif. Kolom **Metode pembayaran** dihapus dari form Pemasukan; transaksi baru dari form ini menyimpan metode `NULL`. Saat mengedit transaksi lama tanpa kolom metode, metode sebelumnya hanya dipertahankan jika kategori dan tujuan dana tidak berubah. Pengeluaran dan impornya tidak diubah. FR-016–022, UC-04, BR-008/011/012/016/031–034, NFR-006/012 dan FT-03/05/06/07 relevan.

Pengguna menyatakan QRIS dihitung sebagai pemasukan ke rekening saat diterima dan pencairannya tidak menjadi pemasukan kedua. Service mengizinkan `IN-03` dan memastikan tujuan rekening, sementara rincian pencairan, biaya serta kesesuaian QRIS belum cair terhadap saldo aktual Jumat belum ditetapkan dalam form/perhitungan. Jawaban BAB 7 Q-04 tentang pengakuan seluruh infaq pada Kamis dapat berbeda dengan arahan QRIS terbaru; untuk laporan resmi, aturan waktu per kelompok harus diselaraskan lebih dahulu. Tidak ada route/tombol pencairan atau finalisasi baru pada perubahan ini. Catatan Q-09 dan blocker finalisasi Tahap 11 tetap berlaku.

File kode berubah: `database/seeders/FinancialMasterSeeder.php`, `app/Services/TransactionService.php`, `app/Services/MasterDataService.php`, `app/Livewire/IncomeManager.php`, `resources/views/livewire/income-manager.blade.php`, `tests/Feature/FinancialSchemaTest.php`, `tests/Feature/IncomeManagerTest.php`, `tests/Feature/MasterDataTest.php`. Panduan `docs/panduan-fitur-dan-form.md` dan `docs/detail-fitur-master-data.md` diselaraskan; riwayat sebelumnya dipertahankan. Tidak ada migration atau dependency baru. Seeder `php artisan db:seed --class=FinancialMasterSeeder` **sudah dijalankan** pada MySQL aplikasi dengan `APP_ENV=local` setelah pemeriksaan baca saja memastikan semua master/transaksi/laporan kosong. Pemeriksaan sesudahnya menunjukkan 7 kategori (4 pilihan pemasukan aktif, peminjaman nonaktif, 2 pengeluaran), 2 akun, 3 metode, 3 kelompok pecahan, serta 0 transaksi dan 0 laporan. Tidak ada nominal atau kredensial disimpan oleh seeder.

Verifikasi: tes terfokus setelah perubahan akhir **17 lulus, 157 assertion** pada SQLite `:memory:` terverifikasi oleh setUp; suite penuh sebelum penyaringan akun terakhir **99 lulus, 1.396 assertion**; `vendor/bin/pint --test`, `php artisan view:cache` dan `git diff --check` berhasil. Perubahan terakhir berupa penyaringan akun dan teks, lalu tes terfokus diulang; suite penuh tidak diklaim dijalankan ulang setelah itu. QA manual belum dijalankan: login, buka `/pemasukan`, pastikan empat pilihan dan tidak ada kolom metode; pilih Cash lalu periksa hanya kas, pilih QRIS lalu periksa hanya rekening, pilih Kegiatan/Lainnya lalu periksa keduanya; gunakan transaksi sintetis di lingkungan uji untuk mengecek audit, kelompok `qris`, dan satu pemasukan saat diterima. Jangan mencatat pencairan sebagai pemasukan kedua. Finalisasi resmi tetap diblokir sampai aturan waktu, saldo aktual, biaya dan pencairan disepakati.

### Penyederhanaan Pengeluaran — tiga kategori dan satu sumber (30 Desember 2026)

**Status perubahan form selesai; Tahap 07 tetap partial sampai QA manual.** Keputusan eksplisit pengguna menggantikan rancangan Q-07 mengenai pembayaran gabungan: form Pengeluaran hanya menawarkan Bisyarah (`EX-03`), Operasional Masjid (`EX-04`), dan Lainnya (`EX-05`), semuanya kelompok `expense`. Sumber pembayaran hanya Kas atau Rekening Masjid dan memakai akun master yang sudah ada. Form Akun sumber, Metode pembayaran, mode beberapa sumber, dan rincian alokasi dihapus. Setiap pengeluaran baru memakai satu akun sumber; metode disimpan `NULL`. Validasi server menolak pembuatan pembayaran gabungan serta kategori di luar tiga pilihan baru. Pengeluaran gabungan lama tetap dapat dibaca dan dibatalkan, tetapi koreksinya melalui form sederhana ini diblokir agar alokasi historis tidak hilang. Metode lama pada pengeluaran tunggal dipertahankan saat koreksi hanya jika kategori dan sumber tetap sama. Impor historis masih menerima kolom metode sesuai formatnya yang sudah ada; form transaksi biasa tidak memintanya. FR-023–029, UC-05, BR-007–017, NFR-006/012, Q-07, FT-04–07/19 relevan. Dokumen BAB 1–7 tetap draft; aturan laporan resmi/QRIS lain tidak diputuskan oleh perubahan ini.

File berubah pada lingkup ini: `app/Livewire/ExpenseManager.php`, `app/Services/TransactionService.php`, `resources/views/livewire/expense-manager.blade.php`, `resources/views/livewire/transaction-history.blade.php`, `database/seeders/FinancialMasterSeeder.php`, `tests/Feature/ExpenseManagerTest.php`, `tests/Feature/HistoryAndAuditTest.php`, `tests/Feature/FinancialSchemaTest.php`, `tests/Feature/IncomeManagerTest.php`, `tests/Integration/ExpenseMysqlTest.php`, `docs/panduan-fitur-dan-form.md`, `docs/detail-fitur-master-data.md`, serta catatan ini. Tidak ada migration/dependency baru. Data lokal: setelah pemeriksaan baca saja memastikan `APP_ENV=local`, MySQL `dbmasjid`, 0 transaksi, 0 alokasi dan 0 laporan, `php artisan db:seed --class=FinancialMasterSeeder` menambahkan tiga kategori baru. Dua kategori draft lama (`EX-01` Listrik, `EX-02` Kebersihan) yang belum direferensikan dihapus secara terarah oleh Codex atas instruksi pengguna. Pemeriksaan dalam transaksi database mengulang syarat lingkungan, nama kategori dan nihil data keuangan sebelum menghapus; hasilnya Master Data lokal berisi tepat tiga kategori pengeluaran dan tetap 0 transaksi/laporan. Ini pembersihan master bawaan pada database lokal, bukan migrasi produksi. Alasan, sebelum/sesudah dan pelaksana dicatat di sini; tidak dibuat baris audit aplikasi karena tidak ada sesi pengguna untuk menjadi `user_id` audit.

Verifikasi: suite aplikasi **99 lulus, 1.406 assertion** setelah perubahan utama; tes terfokus terakhir **17 lulus, 179 assertion** pada SQLite `:memory:` yang diverifikasi oleh setUp; integrasi MySQL terisolasi `administrasi_masjid_stage03_test` **1 lulus, 15 assertion** dan rollback; `vendor/bin/pint --test`, `php artisan view:cache`, `php -l tests/Integration/ExpenseMysqlTest.php`, serta `git diff --check` lulus. Suite penuh dijalankan sebelum tambahan tes metode lama, perubahan teks detail dan format otomatis; tes terfokus dijalankan setelahnya. QA manual belum dijalankan: login sebagai PJ Administrasi, buka `/pengeluaran`, periksa urutan tiga kategori serta dua pilihan sumber, pastikan kolom Akun sumber/Metode dan opsi gabungan tidak ada. Di database uji, simpan satu pengeluaran Kas dan satu Rekening Masjid, periksa nominal, sumber, audit dan pembatalan; buka riwayat gabungan lama sintetis untuk memastikan alokasi tetap terbaca dan tidak dapat diedit. Risiko terbatas: akun master kanonik harus tetap aktif agar kedua pilihan sumber muncul; jika nanti ingin mengganti nama/akun, mapping form perlu diselaraskan. Finalisasi laporan resmi tetap mengikuti blocker tahap laporan yang sudah dicatat.
