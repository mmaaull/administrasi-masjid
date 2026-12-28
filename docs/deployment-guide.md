# Panduan persiapan deployment Administrasi Masjid

**Status: NO-GO, rancangan operasional Tahap 19 (27 Desember 2026).** Hosting belum dipilih (T-06). Panduan ini untuk menyiapkan dan meninjau rilis Laravel pada PHP/MySQL; ini bukan izin deploy, migrasi, atau pemulihan database aplikasi. BAB 1–7 masih draft v0.1 dan [laporan QA](qa-report.md) mencatat blocker penerimaan produksi.

## Gerbang go/no-go

| Gerbang | Bukti yang harus tersedia | Kondisi saat ini |
|---|---|---|
| Aturan keuangan | Persetujuan eksplisit Q-01–10 yang relevan, terutama Q-04/05/08/09/10; BAB 1–7 konsisten dan SRS disahkan; cutoff eksklusif serta waktu pemeriksaan jelas (BR-001–006, BR-031–055). | **NO-GO.** Jawaban dalam BAB 7 belum otomatis menjadi approval. Finalisasi resmi sengaja terkunci. |
| Data dasar dan historis | T-01/02 menetapkan identitas, nominal dan waktu efektif saldo awal; T-03/04 memverifikasi sumber dan tanggal impor; T-05 menyetujui format laporan. | **NO-GO.** Jangan memakai angka fixture BAB 6 sebagai saldo produksi. |
| QA dan UAT | FT-01–25 yang berlaku, NFR-001–024, audit dependency online, UAT admin dan pengukuran NFR-009/010 pada volume/perangkat/jaringan T-09 lulus. | **NO-GO.** Test otomatis lulus pada lingkungan uji; UAT, target kinerja produksi, dan advisory Composer belum diverifikasi. |
| Infrastruktur | T-06/08 memilih hosting, HTTPS, ruang/izin file privat, CLI MySQL, penyimpanan backup terpisah, retensi, jadwal, pemilik dan restore drill database **serta file** pada target terisolasi. | **NO-GO.** Restore file belum tersedia; restore produksi dinonaktifkan. |
| Akses | T-10 menentukan admin awal/pemulihan akses; akun admin aktif dibuat dengan `db:seed --class=AdministratorSeeder` secara interaktif, tanpa password bawaan. | Seeder provisioning ada, keputusan operasional T-10 belum ada. |
| Migration | Target DB, tabel, backup terverifikasi, SQL `migrate --pretend`, dampak/rollback dan jendela pemeliharaan ditinjau. | Migration `2026_12_26_000001_create_optional_import_and_attachment_tables` masih **Pending** pada DB aplikasi. |

Keputusan **GO** memerlukan bukti tertulis untuk setiap baris dan penanggung jawab rilis. Satu baris NO-GO menahan rilis produksi. Catat keputusan, versi artefak, waktu, target DB, hasil pemeriksaan dan penanggung jawab di catatan operasional privat; jangan menaruh data keuangan, password atau isi `.env` di tiket publik. Tahap 19 hanya menyiapkan prosedur.

## Kebutuhan hosting dan artefak

- Baseline yang diuji lokal: Laravel 12.78.0, PHP CLI 8.2.12, MySQL uji 8.4.3, Node 22.15.1, npm 11.21.3. `composer.json` mensyaratkan PHP `^8.2`. Samakan PHP web dan CLI, ekstensi yang dibutuhkan Composer (`composer check-platform-reqs`), `pdo_mysql`, `bcmath`, `zip`, `openssl`, dan kemampuan MySQL InnoDB/constraint. Verifikasi versi web server/hosting sebelum menetapkan target T-06; angka lokal bukan jaminan kompatibilitas semua hosting.
- Web server hanya boleh melayani direktori `public/`. Root project, `.env`, `storage/`, `vendor/`, `docs/` dan arsip backup tidak boleh menjadi document root atau dapat diunduh melalui URL. Tolak listing direktori, batasi akses administrasi hosting dan gunakan HTTPS dengan sertifikat valid; arahkan HTTP ke HTTPS.
- Siapkan artefak dari lockfile yang direview. Pada lingkungan build/staging: `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader` dan `npm ci`, lalu `npm run build`. Pastikan `public/build/manifest.json` ada. `composer setup` **tidak** dipakai karena menjalankan `key:generate` dan `migrate --force`; jangan menjalankan `npm run dev`/Vite hot server pada produksi. Pastikan paket platform dan audit advisory online lulus sebelum artefak disetujui.
- Buat direktori `storage/` dan `bootstrap/cache/` dapat ditulis hanya oleh akun proses aplikasi yang tepat. Hindari izin tulis global. Disk `local` memakai `storage/app/private` dan `serve=false`; bukti transaksi tetap di sana. `public/storage` symlink tidak diperlukan untuk berkas keuangan. Backup memakai `BACKUP_PRIVATE_DIR` di luar project **dan** document root, dengan izin terbatas, salinan di lokasi terpisah serta kapasitas yang sesuai T-08.

## Konfigurasi produksi yang harus ditinjau

Simpan nilai sebenarnya hanya di secret store atau `.env` server yang tidak masuk Git. Contoh ini **placeholder**, bukan file yang siap dipakai:

```dotenv
APP_NAME=<nama-internal>
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<domain-internal>
APP_KEY=<kunci-yang-tersimpan-aman-dan-konsisten>
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
DB_CONNECTION=mysql
DB_HOST=<host-private>
DB_PORT=3306
DB_DATABASE=<database-yang-direview>
DB_USERNAME=<akun-aplikasi-dengan-hak-minimum>
DB_PASSWORD=<secret>
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
FILESYSTEM_DISK=local
CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_CHANNEL=daily
LOG_LEVEL=warning
BACKUP_PRIVATE_DIR=<direktori-private-di-luar-project>
MYSQLDUMP_BINARY=<path-executable-yang-direview>
MYSQL_BINARY=<path-executable-yang-direview>
BACKUP_AUTOMATION_APPROVED=false
FRIDAY_REMINDER_APPROVED=false
EXPORT_MAX_ROWS=5000
```

Pertahankan `APP_KEY` dari instalasi yang sudah berjalan; jangan menjalankan `key:generate` pada data/sesi yang ada. Aplikasi menyimpan waktu domain konsisten dengan konfigurasi `config/app.php` **UTC**, lalu mengonversi batas/tampilan bisnis ke **Asia/Jakarta**. Pastikan jam sistem, PHP dan MySQL sinkron; jangan mengganti timezone aplikasi menjadi WIB tanpa audit data/waktu historis. Isi `APP_URL` dan kebijakan cookie/domain sesuai host HTTPS yang benar. Pertimbangkan pembatasan jaringan/VPN untuk situs internal. `APP_DEBUG=false` dan akses log terbatas wajib diverifikasi pada respons error.

`LOG_CHANNEL=daily` didukung oleh konfigurasi Laravel, tetapi retensi lokal, kapasitas disk, pemantauan error/backup, dan pengiriman log terpusat harus ditetapkan T-06/08. Jangan log SQL, isi arsip, password, token atau lampiran. Rotasi log aplikasi dan log web server perlu diuji agar disk tidak penuh.

## Urutan rilis yang disiapkan, belum dijalankan

1. Catat persetujuan GO, versi kode/lockfile, lingkungan tujuan dan pemilik perubahan. Periksa `php -v`, ekstensi PHP web/CLI, `composer check-platform-reqs`, MySQL, HTTPS, ruang disk, hak akses, waktu UTC/WIB, dan target DB **tanpa mencetak secret**. Pastikan database staging terpisah untuk pengujian; jangan arahkan PHPUnit atau seeder ke database aplikasi.
2. Di staging setara hosting, jalankan test kritis SQLite dan integrasi MySQL terisolasi, audit Composer/npm **online**, UAT desktop/HP, uji ekspor, keamanan file privat, dan benchmark NFR-009/010 dengan T-09. Simpan hasil dan exception pada QA report. Uji restore database **dan bukti** ke target baru terisolasi sesuai [runbook pemulihan](backup-restore-runbook.md); saat ini langkah file belum dapat diluluskan.
3. Siapkan artefak dan konfigurasi placeholder yang telah diganti secara aman di server. Verifikasi `public/build/manifest.json`, izin `storage/` dan `bootstrap/cache/`, serta document root `public/`. Jalankan `php artisan config:cache` dan `php artisan view:cache` hanya setelah konfigurasi final terpasang. Periksa `php artisan route:list`; `route:cache` hanya setelah diuji pada staging. Bila config berubah, bangun cache kembali. Jangan memindahkan `.env` atau APP_KEY melalui repositori.
4. Sebelum migration, batasi penulisan (mode pemeliharaan jika disetujui), hentikan worker/scheduler yang relevan, buat backup database dan file privat, verifikasi checksum serta salinan terpisah. Tinjau `php artisan migrate:status` dan `php artisan migrate --pretend` pada **target yang telah diverifikasi**; review SQL, FK, unique, indeks, volume tabel dan lama lock. Migration Tahap 17 membuat tabel additive; jangan menyimpulkan aman hanya dari label additive. Eksekusi `php artisan migrate --force` hanya setelah approval perubahan schema, backup, jendela dan rollback tersedia. Tidak ada migration dijalankan dalam Tahap 19.
5. Provision admin melalui `php artisan db:seed --class=AdministratorSeeder` secara interaktif pada terminal aman setelah T-10 diputuskan. Laravel dapat memerlukan `--force` di environment produksi, setelah target database diperiksa dan tindakan disetujui. Seeder memakai validasi dan input password tersembunyi dari command `admin:create`; `db:seed` biasa tidak membuat admin. Periksa pengguna aktif tanpa menampilkan hash/password. Registrasi publik harus tetap tidak tersedia. Session/cache/queue berbasis database membutuhkan tabel terkait; verifikasi setelah migration yang disetujui.
6. `php artisan schedule:list` kini kosong karena otomasi belum disetujui. Tambahkan cron Laravel `schedule:run` hanya setelah T-06/08, cutoff, waktu WIB dan flag otomasi disetujui serta diuji. Worker `queue:work` hanya bila ada job yang benar-benar digunakan dan supervisi/restartnya disiapkan; `QUEUE_CONNECTION=database` sendiri tidak berarti worker wajib. Jangan mengaktifkan backup otomatis atau pengingat dari placeholder ini.
7. Setelah rilis yang disetujui, lakukan smoke test di bawah sebelum membuka akses internal penuh. Pantau log/error, kapasitas disk, backup dan jadwal; catat waktu dan hasil. Jangan mengaktifkan finalisasi resmi atau restore produksi hanya karena deployment teknis berhasil.

## Smoke test dan kriteria hentikan rilis

Gunakan data sintetis atau akun test yang disetujui, tanpa membuat transaksi nyata yang tak dapat dibatalkan.

| Pemeriksaan | Hasil yang diharapkan |
|---|---|
| HTTPS dan root | Sertifikat valid, HTTP dialihkan ke HTTPS, `GET /up` sehat; URL `.env`, `storage/app/private`, backup dan root project tidak terlayani. |
| Auth | Guest tidak dapat membuka dashboard, export, lampiran atau backup; registrasi publik tidak ada; admin aktif login/logout dan sesi aman; admin nonaktif ditolak (FR-001–005, FT-01/02). |
| UI/aset | Dashboard, navigasi, formulir, empty/error states dan `public/build` tampil pada desktop/HP; tidak ada Vite hot server. |
| Data | `migrate:status` sesuai rencana; kategori/akun tersimpan, audit terisi, ledger/draft tetap provisional bila Q/T belum disahkan; tidak ada angka fixture tampil sebagai data nyata. |
| Export/file | Preview, XLSX, PDF dan cetak dapat dibuka; bukti hanya lewat route admin, respons privat `no-store`; backup bisa diverifikasi/diunduh hanya setelah autentikasi ulang (FT-17/18, NFR-024). |
| Operasional | Tidak ada error baru di log, backup tersimpan privat/terpisah, ruang dan rotasi log cukup, jadwal/worker sesuai keputusan, waktu WIB dan UTC konsisten. |

Hentikan rilis atau kembali ke mode pemeliharaan bila login, DB, batas data, keamanan file, backup atau perhitungan kritis gagal. Jangan membuka akses saat pemeriksaan itu gagal.

## Pemulihan dan rollback

Simpan artefak rilis sebelumnya, konfigurasi aman dan backup pra-migration yang sudah diverifikasi. Jika **kode saja** gagal dan schema tetap kompatibel, kembalikan artefak lama, bangun ulang cache konfigurasi/view dan ulangi smoke test. Jangan mengganti `APP_KEY` atau `.env`. Bila schema atau data sudah berubah, jangan menjalankan `migrate:rollback`, `migrate:fresh`, `DROP` atau restore langsung pada DB aplikasi. Pertahankan akses tulis tertutup, nilai dampak, lalu ikuti [runbook pemulihan](backup-restore-runbook.md) dengan target baru terisolasi, verifikasi database **dan file**, serta persetujuan penanggung jawab sebelum pengalihan. Import MySQL tidak atomik secara keseluruhan. Restore produksi belum diimplementasikan dan tidak boleh diklaim siap.

## Hal yang masih harus diputuskan

T-06: penyedia/arsitektur hosting, versi PHP web dan MySQL, domain/HTTPS, akses CLI, cron, disk, observabilitas. T-08: lokasi backup terpisah, frekuensi/retensi, enkripsi, RPO/RTO, pemilik, restore file dan drill. T-09: volume/perangkat/jaringan serta metode ukur. T-10: identitas admin awal dan pemulihan akses. Q-01–10, T-01–05 dan SRS final: aturan laporan, baseline/cutoff serta data historis. Sampai bukti tersebut tersedia, keputusan rilis tetap **NO-GO**.
