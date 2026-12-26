# Runbook backup dan pemulihan — Tahap 16

Status: **rancangan operasional, pemulihan produksi dinonaktifkan**. T-06 dan T-08 BAB 7 belum diputuskan. Dokumen ini tidak memberi izin untuk memulihkan database aplikasi. Implementasi saat ini hanya menyediakan backup manual, pemeriksaan arsip, unduh privat, serta uji pemulihan pada database MySQL uji yang terpisah.

## Prasyarat backup manual

1. Operator masuk sebagai administrator aktif dan mengautentikasi ulang dengan password serta frasa konfirmasi pada setiap operasi.
2. Siapkan direktori yang sudah ada, hanya dapat diakses akun proses aplikasi/operator backup, **di luar project dan di luar document root web**. Tetapkan `BACKUP_PRIVATE_DIR` ke path tersebut. Pastikan ruang tersedia dan kebijakan akses file pada hosting sudah diperiksa. Lokasi final, enkripsi, salinan di lokasi terpisah, frekuensi, retensi, dan pemilik operasional menunggu T-06/T-08; aplikasi tidak menghapus arsip otomatis.
3. Tetapkan `MYSQLDUMP_BINARY` dan `MYSQL_BINARY` ke executable MySQL yang kompatibel dengan server. Path tidak boleh diambil dari input web. `BACKUP_MAX_SQL_BYTES` membatasi SQL tak terkompresi; batas bawaan 2 GiB. File ZIP unggahan untuk pemeriksaan UI dibatasi 100 MiB.
4. Pastikan ekstensi PHP `zip`, `openssl`, dan `pdo_mysql` tersedia. Backup mencakup tabel database MySQL dan berkas bukti transaksi privat yang tercatat dalam `transaction_attachments`; file yang hilang atau berubah menyebabkan backup gagal. Pemulihan berkas ke storage produksi tetap menunggu prosedur T-08 dan belum diaktifkan. Backup menolak schema yang memiliki view, trigger, routine, atau event karena objek itu belum dicadangkan.

## Pembuatan dan verifikasi

1. Buka **Backup dan Restore**, buat backup manual. Service menjalankan `mysqldump` dengan argumen terpisah, menulis arsip ZIP privat sementara, menghitung SHA-256 SQL, dan menerbitkan nama final hanya setelah pemeriksaan ZIP/manifest/checksum lulus. Tidak ada SQL yang dijalankan saat memeriksa arsip.
2. Periksa arsip lewat tombol **Periksa checksum**. Unduh hanya melalui tombol yang memerlukan autentikasi ulang. Catat ID arsip, waktu, ukuran, hasil pemeriksaan dan lokasi penyimpanan dalam catatan operasional privat. Jangan menaruh ZIP, password, atau data keuangan di Git, log publik atau direktori web.
3. Pemeriksaan checksum mendeteksi kerusakan, tetapi tidak membuktikan asal atau kepercayaan arsip. Cocokkan arsip dengan catatan operasional dan kanal penyimpanan yang disetujui. Simpan backup sebelum tindakan restore di lokasi privat terpisah.

## Rencana pemulihan produksi sebelum fitur diaktifkan

Persetujuan T-08 harus menetapkan siapa yang berwenang, target, titik pemulihan, batas kehilangan data, jadwal/retensi, penyimpanan privat, dan prosedur rollback. T-06 harus memastikan kemampuan hosting untuk mode pemeliharaan, akses CLI MySQL, ruang disk, izin database uji, serta penyimpanan backup. Siapkan dan uji prosedur berikut pada lingkungan yang setara sebelum membuat route restore produksi:

1. Verifikasi identitas operator, sumber arsip, versi/format, checksum, kapasitas disk, schema dan kompatibilitas MySQL. Tinjau data yang akan berubah. Dapatkan konfirmasi eksplisit kedua setelah pratinjau dampak.
2. Batasi akses tulis ke aplikasi dan worker/jadwal, aktifkan mode pemeliharaan, lalu buat dan verifikasi backup **tepat sebelum** pemulihan. Simpan backup itu terpisah dari arsip yang akan dipulihkan.
3. Pulihkan lebih dahulu ke **database baru yang terisolasi**; bandingkan seluruh tabel, jumlah baris, checksum data dan invariant bisnis. Hanya setelah validasi dan persetujuan, siapkan mekanisme pergantian target produksi yang sesuai hosting. Import MySQL tidak atomik secara keseluruhan; jangan menganggap kegagalan import aman untuk dilanjutkan.
4. Jika langkah produksi gagal, hentikan akses tulis dan jangan memakai hasil parsial. Gunakan backup pra-pemulihan yang telah diverifikasi untuk membuat target pemulihan baru; verifikasi kembali sebelum mengalihkan aplikasi. Catat aktor, waktu, ID arsip dan hasil tanpa isi arsip atau kredensial.
5. Sesudah pemulihan, periksa tabel, constraint, data inti, login, dashboard, ledger, laporan dan audit; baru buka akses aplikasi. Lakukan uji drill berkala sesuai jadwal yang disetujui.

Saat ini tidak ada route atau tombol eksekusi restore produksi. `BackupService::restoreToIsolatedTest` hanya berjalan dalam `APP_ENV=testing`, memerlukan database target kosong bernama akhiran `_restore_test`, membuat backup pra-restore, dan menolak target aplikasi. Uji Tahap 16 pernah memulihkan ke `administrasi_masjid_stage16_restore_test`; database uji itu dibiarkan utuh dan tidak dipakai sebagai database aplikasi.

Setelah Tahap 17, manifest v2 juga menyertakan file bukti transaksi beserta ukuran dan SHA-256. Arsip gagal dibuat bila file yang tercatat hilang atau berubah. Restore uji SQL menolak arsip yang berisi lampiran karena belum ada target file terisolasi untuk memulihkannya; restore produksi database **dan file** tetap terblokir sampai prosedur T-08 disetujui dan diuji. Arsip v1 lama tetap dapat diperiksa sebagai backup database saja.

Backup otomatis dan pengingat Jumat tersedia sebagai command bersyarat. Keduanya tidak didaftarkan pada scheduler selama flag persetujuan dan jam WIB masih kosong/default `false`. Jangan mengisi `BACKUP_AUTOMATION_APPROVED`, `BACKUP_AUTOMATION_TIME_WIB`, `FRIDAY_REMINDER_APPROVED`, atau `FRIDAY_REMINDER_TIME_WIB` sebelum frekuensi, retensi, lokasi, penanggung jawab, cutoff resmi, dan operasi scheduler hosting disepakati. Pengingat hanya muncul di dashboard internal; tidak ada pengiriman pesan eksternal.
