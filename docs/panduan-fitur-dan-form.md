# Panduan fitur dan form Administrasi Masjid

**Untuk dibaca dan ditinjau oleh PJ Administrasi.** Dokumen ini menjelaskan aplikasi yang saat ini ada, per 28 Desember 2026. Ini bukan persetujuan aturan keuangan atau petunjuk untuk memakai data uji sebagai laporan resmi. Rancangan dan pertanyaan kebijakan ada di BAB 1–7; status implementasi ada di [implementation-progress.md](implementation-progress.md).

**Cara membaca:** mulai dari bagian 1–2 untuk memahami alur dan arti menu. Setelah itu baca hanya bagian menu yang sedang dipakai. Bagian 12 merangkum keputusan yang belum selesai.

## 1. Gambaran paling sederhana

Ada tiga angka utama dan dua status laporan yang perlu dibedakan:

| Istilah di layar | Artinya | Asalnya |
|---|---|---|
| **Saldo tulis / pembukuan hidup** | Saldo menurut catatan pemasukan dan pengeluaran yang masih aktif. Angka ini berubah bila transaksi lama dikoreksi. | Satu saldo awal dasar + pemasukan − pengeluaran. |
| **Saldo aktual diperiksa** | Uang yang dihitung pada suatu waktu: cash dan rekening setelah penyesuaian. Ini hasil pemeriksaan, bukan saldo bank saat ini. | Form Perhitungan Jumat. |
| **Selisih / plus-minus** | Saldo aktual diperiksa − saldo tulis pada titik pemeriksaan. Positif disebut plus, negatif minus, nol seimbang. Bukan laba/rugi dan tidak otomatis menjadi transaksi. | Perbandingan dua angka di atas. |
| **Draft uji** | Perhitungan Jumat yang dapat disimpan dan dibuka kembali. Belum menjadi laporan resmi. | Form Perhitungan Jumat. |
| **Final berlaku** | Versi laporan resmi yang berlaku bila sudah ada. Aplikasi sekarang hanya bisa membacanya; tombol finalisasi belum diaktifkan. | Snapshot laporan tersimpan. |

Alur kerja yang dimaksud: **siapkan identitas, saldo awal dan master data → catat pemasukan/pengeluaran → periksa uang cash/rekening pada Jumat → tinjau draft → lihat rekap dan keluaran**. Saldo awal diisi sekali saja. Pemeriksaan cash/rekening bukan pemasukan atau pengeluaran baru.

### Sebelum mengisi nominal

- Pada **form saldo awal** di Pengaturan masjid, titik boleh menjadi pemisah ribuan: `12.345.678`; untuk pecahan gunakan `12.345.678,50`. Angka tersimpan sebagai desimal eksak.
- Pada **form transaksi, Perhitungan Jumat, dan CSV impor**, ketik tanpa pemisah ribuan: `12345678` atau `12345678.50`. Titik di sini adalah tanda desimal; koma ribuan tidak dipakai.
- Contoh angka dalam panduan ini hanya contoh format, bukan data masjid atau angka yang harus diisikan.
- Semua tanggal dan jam yang diminta pengguna di form adalah **WIB**. Waktu disimpan dengan konvensi UTC oleh aplikasi.

## 2. Peta menu

| Menu | Kegunaan saat ini | Perlu diisi? |
|---|---|---|
| Dashboard | Melihat ringkasan, grafik dan transaksi terbaru. | Hanya filter bulan/tahun. |
| Pemasukan | Mencatat, mengoreksi, membatalkan, mencari pemasukan. | Ya, tiap penerimaan yang diakui. |
| Pengeluaran | Mencatat, mengoreksi, membatalkan, mencari pengeluaran dari Kas atau Rekening Masjid. | Ya, tiap pengeluaran. |
| Riwayat transaksi | Melihat gabungan pemasukan/pengeluaran, filter, detail dan ekspor. | Filter saja; bukti transaksi melalui detail bila tabel lampiran tersedia. |
| Perhitungan Jumat | Menyimpan **draft uji** hasil pemeriksaan cash/rekening dan pratinjau pembukuan. | Hanya saat pengujian/perhitungan yang dipahami. |
| Riwayat Plus/Minus | Melihat selisih final dan riwayat lama parsial bila tersedia. | Filter saja. |
| Rekap Mingguan/Bulanan/Tahunan | Melihat saldo tulis dan arus transaksi; keluaran Excel/PDF/cetak/teks WhatsApp. | Pilih periode. |
| Master data | Menyiapkan kategori, akun dana, metode, kelompok pecahan. | Saat awal dan ketika master berubah. |
| Pengaturan masjid | Identitas, satu saldo awal dasar, usulan jam batas periode. | Saat awal; hati-hati pada saldo awal. |
| Riwayat aktivitas | Membaca catatan siapa mengubah apa dan kapan. | Filter saja. |
| Backup dan Restore | Membuat/mengecek/mengunduh arsip privat bila siap; mengecek arsip unggahan. | Hanya ketika diperlukan. **Restore aplikasi tidak tersedia.** |
| Impor data lama | Memeriksa CSV sebelum memasukkan transaksi lama atau selisih lama. | Opsional dan perlu verifikasi sumber. |
| Profil dan password | Mengubah identitas akun dan password sendiri. | Ketika diperlukan. |

Semua menu di atas memerlukan login administrator aktif. Tidak ada pendaftaran akun publik.

## 3. Pengaturan masjid (`/pengaturan`)

### Identitas masjid

| Kolom | Maksudnya |
|---|---|
| Nama masjid | Nama yang ditampilkan pada keluaran laporan. Wajib. |
| Alamat | Alamat pada keluaran laporan. Boleh kosong. |

Klik **Simpan identitas**. Form ini tidak mengubah saldo.

### Saldo awal pembukuan

| Kolom | Maksudnya |
|---|---|
| Nominal saldo awal | **Saldo tulis dasar**, yaitu posisi pembukuan pada saat mulai memakai aplikasi. Ini bukan input hasil menghitung cash tiap Jumat. |
| Waktu efektif WIB | Tanggal dan jam mulai berlakunya saldo dasar tersebut. Transaksi sebelum waktu ini akan ditolak. |

Klik **Simpan saldo awal** setelah kedua nilai benar-benar diketahui. Hanya ada satu saldo awal dasar; minggu berikutnya dihitung dari ledger, bukan diisi lagi. Bila sudah ada transaksi atau laporan, aplikasi menolak perubahan saldo awal agar sejarah tidak bergeser diam-diam. Nilai/waktu efektif untuk penggunaan resmi masih perlu dipastikan (T-02). Mengisi form **tidak otomatis menyetujui** saldo awal sebagai dasar laporan final.

### Usulan batas periode Jumat

| Kolom | Maksudnya |
|---|---|
| Jam batas WIB | Usulan jam pemisah dua periode Jumat untuk pengujian. Jam ini disimpan sebagai **usulan**, bukan cutoff resmi. |

Form ini tidak sama dengan kolom **Cutoff uji** pada Perhitungan Jumat. Cutoff uji dipilih saat membuat draft tertentu; usulan di Pengaturan tidak otomatis menjadikan semua laporan resmi. Setelah pencatatan dimulai, perubahan usulan diblokir. Aturan periode resmi tetap perlu disepakati dan diaktifkan secara terkontrol.

## 4. Master data

Master data adalah daftar pilihan yang muncul dalam form transaksi/perhitungan. **Akun dana** menyatakan *di mana uang berada*; **metode pembayaran** menyatakan *bagaimana uang diterima/dibayar*; **kategori** menyatakan *transaksi itu untuk apa*. Ketiganya berbeda.

| Tab dan kolom form | Maksudnya |
|---|---|
| **Kategori:** Kode kategori, Nama | Identitas unik dan nama jenis pemasukan/pengeluaran. |
| **Kategori:** Jenis | Pilih Pemasukan atau Pengeluaran. |
| **Kategori:** Kelompok laporan | Menentukan pengelompokan transaksi: Infaq Jumat, Infaq kegiatan, Infaq QRIS, Pemasukan lain, atau Pengeluaran. Harus cocok dengan Jenis. Jangan memilih kelompok hanya agar angka laporan terlihat sesuai. |
| **Sumber dana:** Nama, Jenis akun | Tempat uang, misalnya kas atau rekening. Jenis lain ada di form, tetapi transaksi biasa hanya menerima akun kas/rekening aktif. |
| **Sumber dana:** Nama bank, Nomor rekening | Hanya untuk akun berjenis Rekening; keduanya opsional. Nomor rekening disamarkan di daftar. |
| **Metode:** Nama | Cara pembayaran/penerimaan, misalnya cash atau transfer. Ini tidak otomatis menentukan akun dana. |
| **Pecahan:** Nama | Nama kelompok pemeriksaan cash, misalnya besar/sedang/kecil. |
| **Pecahan:** Nominal pecahan | Daftar nilai lembar yang termasuk kelompok itu, dipisahkan koma, misalnya `50000, 100000`. Ini daftar **jenis pecahan**, bukan jumlah uang yang dihitung. |
| **Pecahan:** Urutan | Posisi tampil kelompok pada daftar. |
| **Alasan perubahan** | Muncul saat mengedit master; menjelaskan mengapa data diubah untuk audit. |

Di bawah form ada **Cari**, filter **Status**, dan bila relevan filter **Jenis**. Kolom **Alasan mengubah status** wajib diisi sebelum menekan **Aktifkan/Nonaktifkan** pada baris. Menonaktifkan master menyembunyikannya dari transaksi baru; data historis tetap ada. Klasifikasi kategori atau jenis akun yang sudah dipakai dibatasi agar laporan lama tidak berubah diam-diam. Infaq Jumat QRIS kini tersedia untuk pencatatan pemasukan; peminjaman sebagai kategori tersendiri masih menunggu keputusan.

## 5. Pemasukan (`/pemasukan`)

Satu form mewakili **satu penerimaan**. Setelah simpan, pemasukan aktif menambah saldo tulis.

| Kolom | Isi dan alasan |
|---|---|
| Tanggal dan waktu transaksi (WIB) | Saat penerimaan terjadi/diakui, bukan saat Anda mengetik. Tidak boleh sebelum waktu efektif saldo awal. |
| Kategori pemasukan | Pilihan saat ini: **Infaq Jumat Cash**, **Infaq Jumat QRIS**, **Infaq Kegiatan**, dan **Lainnya**. |
| Judul penerimaan | Ringkasan agar transaksi mudah dicari. |
| Nominal Rupiah | Jumlah penerimaan, lebih dari nol, tanpa pemisah ribuan. |
| Tujuan dana | Pilih kas untuk Infaq Jumat Cash, rekening untuk Infaq Jumat QRIS, serta kas atau rekening sesuai kejadian untuk Infaq Kegiatan/Lainnya. |
| Keterangan | Penjelasan tambahan, boleh kosong. |
| Alasan koreksi | Muncul saat **Edit**; wajib untuk jejak perubahan. |

Kolom **Metode pembayaran** tidak lagi ada pada form Pemasukan; transaksi baru dari form ini tidak menyimpan metode. Infaq Jumat QRIS dihitung sebagai pemasukan ke rekening saat diterima; isi waktu penerimaan sebagai waktu transaksi. Pencairannya tidak boleh dimasukkan sebagai pemasukan kedua. **Simpan pemasukan** mencatat transaksi; **Bersihkan** mengosongkan form. Di daftar, **Cari judul/kode**, **Dari/Sampai tanggal**, **Kategori**, dan **Status** membatasi tampilan. **Total pemasukan aktif sesuai filter** menghitung transaksi aktif saja. Tombol **Detail** memperlihatkan isi; dari sana dapat **Edit** atau **Batalkan pemasukan** dengan **Alasan pembatalan**. Pembatalan menyimpan riwayat, mengeluarkan nominal dari saldo tulis, dan tidak menghapus transaksi. Koreksi/pembatalan dapat membuat laporan final yang terdampak berstatus perlu revisi.

## 6. Pengeluaran (`/pengeluaran`)

Satu form mewakili **satu pengeluaran**. Setelah simpan, pengeluaran aktif mengurangi saldo tulis. Kolom tanggal/waktu, kategori, keperluan, nominal, keterangan dan alasan koreksi berfungsi seperti pada Pemasukan, tetapi untuk uang keluar.

| Kolom khusus | Isi dan alasan |
|---|---|
| Kategori pengeluaran | Pilih **Bisyarah**, **Operasional Masjid**, atau **Lainnya** sesuai keperluan. Ketiganya masuk kelompok laporan Pengeluaran. |
| Sumber pembayaran | Pilih **Kas** atau **Rekening Masjid**. Seluruh nominal pengeluaran dicatat keluar dari sumber yang dipilih. |

Form tidak lagi meminta **Akun sumber**, **Metode pembayaran**, atau rincian pembayaran gabungan. Transaksi gabungan lama tetap terlihat di riwayat dan dapat dibatalkan, tetapi tidak dapat diedit melalui form sederhana ini. Daftar, filter status, detail, edit pengeluaran tunggal, dan pembatalan bekerja seperti Pemasukan. Transaksi yang dibatalkan tidak masuk total aktif.

## 7. Riwayat transaksi dan bukti

**Riwayat transaksi** menyatukan pemasukan dan pengeluaran. Filter **Judul/kode**, **Jenis**, **Kategori**, **Akun sumber/tujuan**, **Dari/Sampai tanggal WIB**, dan **Status** membantu mencari data. Dua total di atas daftar hanya menghitung transaksi aktif yang sesuai filter. **Detail** menunjukkan data dan klasifikasi saat dicatat; **Edit transaksi** mengantar ke form asal. Tombol keluaran membuat pratinjau, Excel, atau PDF **sesuai filter**.

Jika menu **Bukti transaksi** muncul pada detail, form **Pilih file bukti** menerima PDF/PNG/JPEG sampai 5 MB. File disimpan privat; **Unggah bukti** tidak mengubah nominal, lalu bukti dapat diunduh dari daftar. Bila tabel lampiran belum ada pada database, tautannya belum tampil. Jangan memakai lampiran sebagai pengganti pencatatan transaksi.

## 8. Perhitungan Jumat (`/perhitungan-jumat`)

Halaman ini sekarang adalah **draft uji**. Form mempunyai tiga bagian: periode, pemeriksaan uang, dan catatan. Angka pembukuan (infaq/pengeluaran/saldo tulis) diambil dari transaksi; tidak diketik ulang di sini.

| Kolom | Isi dan alasan |
|---|---|
| Tanggal Jumat (WIB) | Tanggal laporan yang sedang diuji. Harus hari Jumat. Setelah draft dibuka, tanggalnya tidak dapat diganti. |
| Cutoff uji (WIB) | Jam batas periode draft tersebut. Dipilih eksplisit untuk pengujian; **belum** menjadi cutoff resmi. Setelah draft dibuka, cutoff tidak dapat diganti. |
| Waktu pemeriksaan aktual (WIB) | Saat uang cash/rekening benar-benar diperiksa. Dibutuhkan agar hasil aktual lengkap. |
| Kelompok uang cash | **Total Rupiah yang dihitung** pada kelompok pecahan yang tertera, bukan jumlah lembar. Setiap kelompok harus diisi; tulis `0` bila sudah diperiksa tetapi nihil. |
| Uang luar | Cash yang tidak masuk kelompok pecahan di atas; hitung sekali saja. Kosong berarti belum diperiksa, `0` berarti diperiksa dan nihil. |
| Tambah rekening / Rekening | Tambahkan rekening bank yang benar-benar diperiksa; pilih akun rekening, bukan akun kas. |
| Saldo diperiksa | Saldo rekening saat pemeriksaan, sebelum penyesuaian. Kosong berarti belum diperiksa. |
| Tambah penyesuaian | Jika ada, pilih **Penambahan/Pengurangan**, isi nominal positif dan alasan. Ini mengubah hasil pemeriksaan rekening pada draft; **tidak membuat transaksi pembukuan**. |
| Catatan selisih | Keterangan mengapa angka aktual dan tulis berbeda, bila diketahui. Opsional. |

Rumus ringkas: **cash = kelompok besar + sedang + kecil + uang luar**; **rekening disesuaikan = saldo diperiksa + penambahan − pengurangan**; **aktual = cash + rekening disesuaikan**; **saldo tulis akhir = saldo tulis awal + pemasukan − pengeluaran**; **selisih = aktual − saldo tulis akhir**. Jika pemeriksaan belum lengkap, saldo aktual dan selisih tetap **belum tersedia**, bukan otomatis nol. Penyesuaian rekening atau selisih tidak menambah/mengurangi ledger; transaksi terkait tetap harus dicatat di menu transaksi sesuai aturan yang nanti disepakati agar tidak ganda.

**Perbarui preview** menghitung ulang dengan data server saat itu. **Simpan draft uji** menyimpan isian dan hasil yang tersedia; **Form baru** mengosongkan form. Daftar versi menyediakan **Tinjau** (bandingkan versi tersimpan dengan pembukuan hidup sekarang), **Buka draft**, dan **Keluaran versi ini**. Preview/ekspor draft bukan laporan resmi. **Finalisasi dan pembuatan draft revisi belum tersedia**.

## 9. Dashboard, riwayat selisih, dan rekap

- **Dashboard:** filter **Bulan (WIB)** dan **Tahun** mengubah statistik bulan dan grafik tahun. Kartu **Saldo tulis terkini** berasal dari ledger aktif; **Saldo aktual terakhir** dan **Selisih terakhir** berasal dari pemeriksaan tersimpan dan menampilkan waktunya. Kartu **Jumat berikutnya** bisa menyatakan belum dijadwalkan sampai konfigurasi resmi lengkap. Grafik selisih hanya memakai versi final yang berlaku. Daftar transaksi terbaru adalah pembukuan aktif.
- **Riwayat Plus/Minus:** filter tanggal Jumat, grafik, riwayat historis parsial dan daftar final. Selisih historis parsial hanya tanggal serta selisih; bukan laporan lengkap dan tidak mengubah saldo. Jika belum ada final, daftar final kosong. **Detail periode** memperlihatkan versi yang ada.
- **Rekap Mingguan:** pilih **Tanggal laporan Jumat** yang tersimpan, lalu **Tampilkan rekap**. Halaman memisahkan pembukuan hidup, draft uji, dan final berlaku bila ada. Pilih **Keluaran versi final/draft** untuk salinan snapshot versi tersebut; tombol keluaran di atas menggunakan pembukuan hidup saat diminta.
- **Rekap Bulanan/Tahunan:** pilih **Tahun**, dan **Bulan** untuk bulanan. Arus transaksi mengikuti kalender WIB; saldo awal/akhir diambil dari ledger, bukan dijumlah dari saldo mingguan. **Pemeriksaan aktual terakhir dalam periode** adalah snapshot dengan tanggal pemeriksaan, bukan saldo live. Ada rincian per kategori, akun dan transaksi.
- **Keluaran laporan:** tombol **Pratinjau dan salin WhatsApp**, **Unduh Excel**, **Unduh PDF**, dan **Cetak** membuat salinan sesuai sumber/status yang dipilih. Teks WhatsApp hanya disalin manual, tidak dikirim otomatis. Bila saldo dasar tidak tersedia, arus transaksi mungkin tetap terlihat tetapi saldo tulis diberi label belum tersedia.

## 10. Riwayat aktivitas, profil, dan login

**Riwayat aktivitas** hanya untuk membaca audit. Filter **Aksi**, **Entitas**, **Pelaku**, dan rentang tanggal WIB; tombol **Detail** menunjukkan waktu, alasan, serta nilai sebelum/sesudah yang dicatat. Halaman ini tidak mengedit audit.

**Login** meminta email dan password akun administrator aktif. **Profil dan password** punya dua form terpisah: (1) **Nama**, **Email**, dan **Password saat ini** untuk menyimpan profil; (2) **Password saat ini**, **Password baru** 12–72 karakter, dan **Konfirmasi password baru** untuk mengganti password. Tombol **Keluar** mengakhiri sesi.

## 11. Backup, arsip, dan impor lama

### Backup dan Restore

Bagian **Kesiapan backup** menyatakan apakah lokasi/lingkungan backup memenuhi syarat teknis. Pada **Buat backup manual**, masukkan **Password administrator** dan ketik tepat `BUAT BACKUP`; tombol hanya aktif jika siap. Arsip privat dapat **Periksa checksum** (`PERIKSA ARSIP`) atau **Unduh privat** (`UNDUH BACKUP`) dengan password. Form **Periksa arsip sebelum pemulihan** menerima ZIP sampai 100 MB, password, dan frasa `PERIKSA ARSIP`; ini hanya memeriksa struktur/checksum. **Tidak ada tombol restore database aplikasi.** Lokasi, retensi dan prosedur pemulihan produksi masih membutuhkan keputusan. Backup otomatis/pengingat Jumat adalah opsi yang default-nya nonaktif; pengingat tidak mengirim pesan eksternal.

### Impor data lama

Unduh **template CSV transaksi** atau **template CSV selisih**. Form **Jenis data** menentukan salah satunya, **File CSV sumber** memilih berkas UTF-8 maksimal 2 MB/500 baris, lalu **Periksa pratinjau** membaca file tanpa menulis data. Pratinjau menunjukkan baris baru, duplikat, kesalahan dan sidik file. Bila tidak ada kesalahan, pilih ulang **file yang sama** dalam 15 menit, ketik `IMPOR DATA`, lalu **Konfirmasi dan impor**. Konfirmasi ini **benar-benar menulis data**.

| Template | Kolom dan maksud utama |
|---|---|
| Transaksi | `source_id` ID stabil dari catatan asal; `type` pemasukan/pengeluaran; `transaction_at` waktu WIB; `category_code`; `account_id` akun tujuan/sumber; `payment_method_id`; `title`; `amount`; `description`. Gunakan kode/ID dari **Referensi mapping transaksi aktif** di halaman. Transaksi impor memengaruhi ledger hidup. |
| Selisih | `report_date` tanggal Jumat; `difference` selisih bertanda; `notes` catatan sumber. Ini hanya riwayat parsial, **tidak** membuat saldo awal atau transaksi. |

Impor selisih hanya tersedia bila migration tabel historis sudah diterapkan pada database tersebut. Sumber, tanggal dan pemetaan data lama harus diperiksa; tanggal yang tidak sesuai tidak dibetulkan otomatis. Gunakan petunjuk format angka CSV di bagian 1.

## 12. Yang masih perlu diputuskan sebelum penggunaan resmi

Status implementasi saat ini **blocked/partial** untuk laporan resmi. BAB 7 berisi jawaban/usulan pada beberapa Q, tetapi dokumen v0.1 dan decision log belum otomatis menjadi persetujuan pengaktifan seluruh alur produksi. Hal berikut tetap perlu ditinjau bersama sebelum angka draft dijadikan laporan resmi:

1. Nilai dan **waktu efektif saldo awal** yang benar (T-02), serta data lama apa saja yang masuk sesudah titik itu.
2. **Batas periode dan waktu pengakuan penerimaan** (terutama Q-04/05), agar transaksi tepat di batas tidak masuk dua periode atau salah pekan.
3. Alur **pencairan/biaya QRIS dan peminjaman** (Q-06/09). Penerimaan QRIS sekarang dicatat ke rekening saat diterima; pencairan tidak menjadi pemasukan kedua. Cara memasukkan QRIS belum cair dalam saldo aktual Jumat dan biaya layanan masih perlu dipastikan sebelum laporan resmi.
4. Makna **penyesuaian rekening dan selisih** (Q-03/08), termasuk kapan transaksi terkait dicatat di pembukuan.
5. Prosedur **finalisasi/revisi** dan data pemulihan (Q-10, T-08). Finalisasi dan restore aplikasi saat ini dinonaktifkan.

Jika alur atau kolom terasa terlalu banyak, tandai di dokumen ini kolom yang tidak dipakai dalam pekerjaan sehari-hari dan contoh kegiatan nyata yang sulit dimasukkan. Itu akan menjadi dasar penyederhanaan UI berikutnya, tanpa mengubah aturan keuangan secara diam-diam.

## 13. Rujukan kebutuhan

Peta ini merangkum implementasi yang dibahas: autentikasi/profil **FR-001–005, UC-01/02/25**; dashboard **FR-006–015, UC-03**; transaksi **FR-016–036, UC-04–06, BR-007–016**; Perhitungan Jumat **FR-037–059, UC-07–09, BR-018–055** (bagian final/revisi masih terblokir); rekap/keluaran **FR-060–073, UC-10–17, BR-056–060**; master/pengaturan **FR-074–082, UC-18–21**; keamanan data/audit **FR-083–087, UC-22–24**; bukti, impor dan otomasi opsional **FR-088–092**. Prinsip ketepatan nominal dan WIB: **NFR-011/012/021/022**. Rincian aturan serta status sebenarnya tetap mengacu pada BAB 1–7 dan `implementation-progress.md`.
