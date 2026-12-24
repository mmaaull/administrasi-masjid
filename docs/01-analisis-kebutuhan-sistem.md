# BAB 1 — Analisis Kebutuhan Sistem

> Status: Draft rancangan v0.1 — acuan implementasi, belum merupakan SRS final.  
> Proyek: Sistem Informasi Administrasi dan Keuangan Masjid.  
> Tanggal: 24 Desember 2026.  
> Aturan yang belum dikonfirmasi: lihat BAB 7.

## 1.1 Identitas dan tujuan

| Aspek | Rancangan |
|---|---|
| Pengguna | PJ Administrasi Masjid (administrator internal) |
| Framework | Laravel 13 (usulan), PHP 8.4 |
| Frontend | Blade, Livewire 4, Tailwind CSS, Flux UI, Alpine.js |
| Database | MySQL |
| Arsitektur | Monolith, MVC dan Service Layer |
| Pendukung | Chart.js, Laravel Excel, DomPDF, Pest/PHPUnit |
| Bahasa, mata uang | Indonesia, IDR |
| Zona waktu bisnis | Asia/Jakarta (WIB) |

Versi runtime dan kompatibilitas package perlu diverifikasi saat inisialisasi proyek. Tujuan utama: mencatat transaksi sekali, menghitung pembukuan otomatis, merekonsiliasi saldo aktual setiap Jumat, dan menghasilkan laporan yang dapat ditelusuri. Database website adalah sumber data utama; tidak ada sinkronisasi Google Sheets API.

## 1.2 Scope

| Dalam scope | Di luar scope |
|---|---|
| Pemasukan, pengeluaran, riwayat transaksi | Persuratan, inventaris, manajemen jamaah |
| Pemasukan dari peminjaman masjid | Sistem reservasi atau peminjaman fasilitas |
| Perhitungan Jumat dan riwayat plus/minus | Jadwal imam/khatib, profil publik |
| Laporan mingguan, bulanan, tahunan | Payment gateway, integrasi bank otomatis |
| Export Excel/PDF, cetak, salin WhatsApp | Google Sheets API |
| Master data, pengaturan, audit, backup | Multi-masjid dan multi-role kompleks |

## 1.3 Kebutuhan fungsional

FR-001–087 merupakan kebutuhan inti yang diusulkan untuk keseluruhan produk (bukan berarti semua harus selesai pada sprint pertama); FR-088–092 opsional. Nomor dipertahankan dari rancangan sebelumnya.

### A. Autentikasi

| ID | Kebutuhan |
|---|---|
| FR-001 | Login administrator. |
| FR-002 | Logout. |
| FR-003 | Mengelola profil. |
| FR-004 | Mengubah password. |
| FR-005 | Membatasi akses pengguna yang belum login. |

Registrasi publik dinonaktifkan. Akun awal dibuat melalui mekanisme administratif yang aman.

### B. Dashboard

| ID | Kebutuhan |
|---|---|
| FR-006 | Menampilkan saldo aktual terakhir beserta waktu pemeriksaan. |
| FR-007 | Menampilkan saldo pembukuan terkini. |
| FR-008 | Menampilkan total pemasukan. |
| FR-009 | Menampilkan total pengeluaran. |
| FR-010 | Menampilkan selisih plus/minus terakhir. |
| FR-011 | Grafik pemasukan dan pengeluaran. |
| FR-012 | Grafik riwayat plus/minus. |
| FR-013 | Transaksi terbaru. |
| FR-014 | Jadwal perhitungan Jumat berikutnya. |
| FR-015 | Statistik berdasarkan periode. |

### C. Pemasukan

| ID | Kebutuhan |
|---|---|
| FR-016 | Tambah pemasukan. |
| FR-017 | Edit pemasukan. |
| FR-018 | Batalkan pemasukan dengan alasan. |
| FR-019 | Lihat detail pemasukan. |
| FR-020 | Cari pemasukan. |
| FR-021 | Filter periode dan kategori. |
| FR-022 | Hitung total pemasukan otomatis. |

Data minimal: tanggal/waktu transaksi, kategori, judul, nominal, tujuan dana, metode pembayaran jika relevan, keterangan. Kategori usulan: infaq Jumat, infaq kegiatan, infaq QRIS, peminjaman masjid, infaq umum, pemasukan lainnya. Pemetaan peminjaman ke kelompok laporan belum dikonfirmasi.

### D. Pengeluaran

| ID | Kebutuhan |
|---|---|
| FR-023 | Tambah pengeluaran. |
| FR-024 | Edit pengeluaran. |
| FR-025 | Batalkan pengeluaran dengan alasan. |
| FR-026 | Lihat detail pengeluaran. |
| FR-027 | Cari pengeluaran. |
| FR-028 | Filter periode dan kategori. |
| FR-029 | Hitung total pengeluaran otomatis. |

Data minimal: tanggal/waktu, kategori, keperluan, nominal, sumber dana, metode jika relevan, keterangan. Contoh kategori: listrik, air, kebersihan, pemeliharaan, perlengkapan, operasional, kegiatan, honorarium, lainnya.

### E. Riwayat transaksi

| ID | Kebutuhan |
|---|---|
| FR-030 | Tampilkan seluruh transaksi. |
| FR-031 | Bedakan pemasukan dan pengeluaran (serta transfer internal jika diaktifkan). |
| FR-032 | Cari transaksi. |
| FR-033 | Filter tanggal. |
| FR-034 | Filter kategori. |
| FR-035 | Filter sumber/tujuan dana. |
| FR-036 | Unduh riwayat transaksi. |

### F. Perhitungan Keuangan Jumat

| ID | Kebutuhan |
|---|---|
| FR-037 | Menyediakan periode laporan setiap Jumat. |
| FR-038 | Input kelompok pecahan 50k dan 100k. |
| FR-039 | Input kelompok pecahan 5k, 10k, 20k. |
| FR-040 | Input kelompok pecahan 1k, 2k. |
| FR-041 | Input uang luar. |
| FR-042 | Input saldo rekening. |
| FR-043 | Input penyesuaian rekening dengan alasan. |
| FR-044 | Hitung total cash otomatis. |
| FR-045 | Hitung saldo rekening setelah penyesuaian. |
| FR-046 | Hitung saldo aktual. |
| FR-047 | Ambil saldo tulis sebelumnya. |
| FR-048 | Ambil infaq Jumat dari transaksi. |
| FR-049 | Ambil infaq kegiatan dari transaksi. |
| FR-050 | Ambil infaq QRIS dari transaksi. |
| FR-051 | Ambil pemasukan lain yang diakui dalam pembukuan. |
| FR-052 | Ambil total pengeluaran. |
| FR-053 | Hitung infaq tulis dan total pemasukan pembukuan. |
| FR-054 | Hitung saldo tulis sekarang. |
| FR-055 | Hitung plus/minus. |
| FR-056 | Simpan draft. |
| FR-057 | Finalisasi laporan. |
| FR-058 | Revisi laporan dengan riwayat versi. |
| FR-059 | Teruskan saldo tulis ke periode berikutnya. |

Pemeriksaan uang aktual adalah input terpisah, bukan transaksi. Finalisasi perlu kelengkapan data dan batas waktu yang sudah ditentukan.

### G. Riwayat plus/minus

| ID | Kebutuhan |
|---|---|
| FR-060 | Simpan hasil selisih setiap Jumat. |
| FR-061 | Tampilkan riwayat selisih. |
| FR-062 | Grafik perkembangan selisih. |
| FR-063 | Filter periode. |
| FR-064 | Catat penyebab selisih. |

### H. Pelaporan

| ID | Kebutuhan |
|---|---|
| FR-065 | Laporan mingguan. |
| FR-066 | Laporan bulanan. |
| FR-067 | Laporan tahunan. |
| FR-068 | Tabel rekap. |
| FR-069 | Detail laporan. |
| FR-070 | Export Excel (.xlsx). |
| FR-071 | Export PDF. |
| FR-072 | Format cetak. |
| FR-073 | Salin format laporan untuk WhatsApp (bukan pengiriman otomatis). |

### I. Master data

| ID | Kebutuhan |
|---|---|
| FR-074 | Kelola kategori pemasukan. |
| FR-075 | Kelola kategori pengeluaran. |
| FR-076 | Kelola sumber dana. |
| FR-077 | Kelola metode pembayaran. |
| FR-078 | Kelola kelompok pecahan. |
| FR-079 | Nonaktifkan master data yang tidak digunakan. |

### J. Pengaturan dan keamanan data

| ID | Kebutuhan |
|---|---|
| FR-080 | Kelola identitas masjid. |
| FR-081 | Tentukan saldo awal pembukuan. |
| FR-082 | Atur periode pencatatan. |
| FR-083 | Backup data. |
| FR-084 | Restore data dengan konfirmasi dan validasi. |
| FR-085 | Audit perubahan transaksi. |
| FR-086 | Audit perubahan laporan. |
| FR-087 | Lihat riwayat aktivitas. |

### K. Opsional

| ID | Kebutuhan |
|---|---|
| FR-088 | Unggah bukti transaksi. |
| FR-089 | Impor transaksi lama. |
| FR-090 | Impor riwayat plus/minus lama. |
| FR-091 | Backup otomatis. |
| FR-092 | Pengingat perhitungan Jumat. |

Transfer antar-sumber dana adalah usulan bersyarat (BR-017), belum menjadi fitur wajib tersendiri. Jika disetujui, tambahkan kebutuhan CRUD transfer dan pengujiannya sebelum implementasi.

## 1.4 Kebutuhan nonfungsional

| ID | Aspek | Kriteria rancangan |
|---|---|---|
| NFR-001 | Security | Autentikasi wajib untuk data keuangan. |
| NFR-002 | Security | Password disimpan sebagai hash aman. |
| NFR-003 | Security | Otorisasi diperiksa pada server, termasuk aksi Livewire dan unduhan. |
| NFR-004 | Security | Perlindungan CSRF, XSS, SQL injection melalui fasilitas framework dan validasi. |
| NFR-005 | Security | HTTPS pada produksi. |
| NFR-006 | Usability | Form jelas, validasi dapat dipahami, input tidak diulang. |
| NFR-007 | Usability | Antarmuka Bahasa Indonesia. |
| NFR-008 | Responsiveness | Laptop, tablet, dan HP. |
| NFR-009 | Performance | Target halaman utama maksimal 3 detik. |
| NFR-010 | Performance | Target perhitungan maksimal 1 detik. |
| NFR-011 | Accuracy | Hasil sesuai BAB 2 dan kasus uji BAB 6. |
| NFR-012 | Accuracy | DECIMAL(18,2); aritmetika presisi tetap, bukan floating point. |
| NFR-013 | Consistency | Perubahan transaksi memperbarui rekap hidup; versi final tidak ditimpa. |
| NFR-014 | Integrity | Database transaction untuk operasi atomik. |
| NFR-015 | Reliability | Validasi nominal, kategori, waktu, sumber dana, dan kelengkapan. |
| NFR-016 | Reliability | Cegah finalisasi ganda dengan constraint dan locking. |
| NFR-017 | Auditability | Riwayat koreksi dapat ditelusuri. |
| NFR-018 | Recoverability | Backup di lokasi terpisah dan uji pemulihan. |
| NFR-019 | Maintainability | Pisahkan logika bisnis dari UI melalui Service Layer. |
| NFR-020 | Compatibility | Browser modern. |
| NFR-021 | Localization | Format Rupiah, mendukung dua angka desimal. |
| NFR-022 | Localization | Asia/Jakarta untuk batas periode dan tampilan. |
| NFR-023 | Testability | Unit/feature test untuk perhitungan dan proses kritis. |
| NFR-024 | Confidentiality | Bukti transaksi, backup, dan laporan tidak tersedia secara publik. |

Target performa masih usulan; ukuran data, perangkat, jaringan dan metode pengukuran harus ditetapkan sebelum acceptance test.

## 1.5 Struktur menu dan prioritas

| Menu | Isi |
|---|---|
| Dashboard | Saldo, statistik, transaksi terbaru |
| Keuangan | Pemasukan, pengeluaran, riwayat |
| Perhitungan | Perhitungan Jumat, riwayat plus/minus |
| Laporan | Mingguan, bulanan, tahunan, export/cetak |
| Master data | Kategori, sumber dana, metode, pecahan |
| Sistem | Profil, pengaturan, backup/restore, audit |

Urutan implementasi usulan: (1) auth, master data, saldo awal, transaksi dan audit; (2) kalkulasi dan finalisasi Jumat, riwayat selisih; (3) dashboard, pelaporan dan export; (4) backup/restore teruji sebelum produksi; (5) opsi tambahan. Konfirmasi aturan BAB 7 mendahului migrasi produksi. Lihat BAB 2–6 untuk aturan, diagram, model data, dan pengujian.
