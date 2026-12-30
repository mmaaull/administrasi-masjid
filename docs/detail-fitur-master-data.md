# Detail fitur Master Data

**Panduan membaca fitur yang ada sekarang — 30 Desember 2026.** Dokumen ini menjelaskan arti menu, form, dan akibat perubahan Master Data. Menu **Master data** tetap ada. Pada halaman Pemasukan, pilihan kategori dan kolom metode telah disesuaikan berdasarkan arahan pengguna; uraian di bawah mencerminkan kondisi terbaru.

## 1. Master Data itu apa?

Master Data adalah **daftar pilihan** yang dipakai berulang kali saat mencatat transaksi atau menghitung uang. Master Data sendiri **bukan transaksi** dan tidak menambah atau mengurangi saldo.

Bayangkan satu pembayaran biaya operasional dari rekening:

| Pertanyaan | Jawaban pada form transaksi | Diatur pada tab Master Data |
|---|---|---|
| Uang keluar **untuk apa**? | Operasional Masjid | **Kategori** |
| Uang keluar **dari mana**? | Rekening Masjid | **Sumber dana** |

Kategori menjelaskan keperluan; Sumber pembayaran menunjukkan tempat uang keluar. Form Pengeluaran saat ini tidak meminta metode pembayaran. Tab Metode pada Master Data masih menyimpan data lama dan dipakai oleh alur impor historis.

Tab keempat, **Pecahan**, dipakai saat pemeriksaan uang tunai pada Perhitungan Jumat. Tab ini hanya mendefinisikan **jenis lembar uang dalam kelompok**, bukan memasukkan hasil hitungan uang hari itu.

## 2. Bentuk halaman Master Data

Buka menu **Master data**, lalu pilih salah satu tab: **Kategori**, **Sumber dana**, **Metode**, atau **Pecahan**. Setiap tab mempunyai:

1. **Form Tambah/Edit** di bagian atas. Setelah memilih tab, isi kolom yang relevan dan tekan **Simpan**. Tombol **Bersihkan** mengosongkan form dan keluar dari mode Edit; tombol ini tidak menghapus data tersimpan.
2. **Daftar** di bagian bawah. Di sini terlihat nama, detail, status, dan tombol **Edit** serta **Aktifkan/Nonaktifkan**. Daftar berhalaman bila panjang.
3. **Pencarian dan filter** untuk memudahkan menemukan data. Filter hanya mengubah tampilan daftar, bukan isi transaksi atau saldo.
4. **Alasan mengubah status** di atas daftar. Isi alasan sebelum menekan Aktifkan atau Nonaktifkan. Saat mengedit isi master, ada kolom terpisah bernama **Alasan perubahan** di form atas.

Semua tab hanya dapat dibuka oleh administrator yang sudah login dan aktif. Perubahan penting dicatat dalam riwayat aktivitas. Nomor rekening tidak dimasukkan ke catatan audit dan hanya empat digit akhirnya yang ditampilkan pada daftar.

## 3. Tab Kategori: uang ini untuk apa?

Kategori dipilih pada form **Pemasukan** atau **Pengeluaran**. Satu kategori mempunyai empat kolom utama:

| Kolom | Maksudnya | Hal yang perlu diperhatikan |
|---|---|---|
| **Kode kategori** | Pengenal unik kategori, misalnya kode internal untuk jenis biaya. | Maksimal 20 karakter dan tidak boleh sama dengan kode kategori lain. Kode `IN-03` dipakai Infaq Jumat QRIS; `IN-04` masih kategori peminjaman provisional. |
| **Jenis** | Pilih **Pemasukan** bila uang masuk atau **Pengeluaran** bila uang keluar. | Jenis menentukan di form transaksi mana kategori dapat dipilih. |
| **Kelompok laporan** | Baris laporan tempat nominal kategori ini dihitung. | Untuk jenis Pengeluaran, pilih **Pengeluaran**. Untuk Pemasukan, pilih salah satu kelompok pemasukan di bawah. |
| **Nama** | Teks yang dibaca pengguna pada pilihan transaksi. | Buat nama yang mudah dibedakan dari kategori lain. |

### Arti pilihan Kelompok laporan

| Pilihan pada form | Artinya saat laporan dihitung |
|---|---|
| **Infaq Jumat** | Pemasukan dalam kelompok infaq Jumat. |
| **Infaq kegiatan** | Pemasukan dalam kelompok infaq kegiatan. |
| **Infaq QRIS** | Penerimaan Infaq Jumat QRIS yang dicatat ke rekening saat diterima. Aturan pemeriksaan saldo aktual dan pencairan masih perlu ditinjau untuk laporan resmi. |
| **Pemasukan lain** | Pemasukan yang diakui, tetapi tidak digolongkan ke tiga kelompok infaq di atas. |
| **Pengeluaran** | Semua pengeluaran; hanya boleh dipasangkan dengan Jenis Pengeluaran. |

**Contoh konsep:** “Operasional Masjid” memiliki Jenis **Pengeluaran** dan Kelompok laporan **Pengeluaran**. “Infaq Jumat Cash” memiliki Jenis **Pemasukan** dan Kelompok laporan **Infaq Jumat**.

Pilihan kelompok laporan penting karena satu penerimaan harus dihitung **sekali** pada kelompok yang tepat. Jangan memilih kelompok hanya agar total laporan terlihat cocok. **Metode pembayaran QRIS** juga tidak otomatis membuat transaksi masuk kelompok **Infaq QRIS**; keduanya adalah jenis data berbeda.

### Saat kategori diedit atau dinonaktifkan

- Tekan **Edit** pada baris, ubah form atas, isi **Alasan perubahan**, lalu Simpan. Bila kategori sudah dipakai transaksi, **kode, jenis, dan kelompok laporannya tidak boleh diganti**. Ini melindungi klasifikasi historis; nama dapat diperbarui, sedangkan transaksi lama menyimpan kelompok laporan saat transaksi dicatat.
- Tekan **Nonaktifkan** setelah mengisi **Alasan mengubah status**. Kategori yang nonaktif tidak tersedia untuk transaksi baru, tetapi tetap ada dalam riwayat lama. **Aktifkan** dapat mengembalikannya, kecuali kategori provisional yang memang masih diblokir.
- Saat ini `IN-03` adalah **Infaq Jumat QRIS** dan aktif untuk pencatatan pemasukan; `IN-04` (Peminjaman Masjid) tetap nonaktif dan tidak bisa diaktifkan melalui tombol biasa. Kode tersebut disediakan oleh seeder, bukan dibuat manual lewat form. Form Pemasukan hanya menampilkan empat kategori: Infaq Jumat Cash, Infaq Jumat QRIS, Infaq Kegiatan, dan Lainnya.
- Form Pengeluaran menampilkan tiga kategori: **Bisyarah**, **Operasional Masjid**, dan **Lainnya**. Jika kategori pengeluaran lama pernah dipakai di lingkungan lain, label riwayatnya tetap dapat dibaca.

## 4. Tab Sumber dana: uang berada di mana?

Istilah **Sumber dana** pada menu merujuk pada **akun/tempat uang**. Pada pemasukan, akun ini menjadi **Tujuan dana**. Pada pengeluaran, pilihan **Sumber pembayaran** berisi Kas dan Rekening Masjid; satu transaksi pengeluaran memakai satu sumber.

| Kolom | Maksudnya |
|---|---|
| **Nama** | Nama tempat uang yang mudah dikenali, misalnya “Kas Tunai Masjid” atau nama rekening yang bisa dibedakan. |
| **Jenis akun** | **Kas** untuk uang tunai; **Rekening** untuk saldo bank. Pilihan **Clearing** dan **Lainnya** juga ada di form tetapi belum dipakai sebagai akun transaksi biasa. |
| **Nama bank** | Opsional, hanya boleh diisi bila jenis akun **Rekening**. |
| **Nomor rekening** | Opsional, hanya boleh diisi bila jenis akun **Rekening**. Jangan menaruhnya di nama akun. Nomor ini data privat dan ditampilkan tersamar di daftar. |
| **Alasan perubahan** | Muncul saat Edit untuk menjelaskan perubahan. |

Form transaksi biasa hanya menerima akun **Kas** atau **Rekening** yang aktif. Infaq Jumat Cash harus menuju Kas; Infaq Jumat QRIS harus menuju Rekening; Infaq Kegiatan dan Lainnya boleh memilih salah satu sesuai kejadian. Pada Perhitungan Jumat, kolom **Rekening** hanya dapat memilih akun berjenis Rekening. Akun **Clearing** tidak dipakai oleh alur pemasukan saat ini.

Saldo awal pembukuan saat ini diisi sebagai **satu total**, bukan saldo awal masing-masing akun. Karena itu daftar akun tidak boleh dibaca sebagai laporan saldo pembukuan per akun yang sudah pasti benar.

Jika jenis akun sudah dipakai transaksi atau pemeriksaan rekening, jenisnya tidak boleh diganti. Menonaktifkan akun akan mencegah pemilihannya pada transaksi baru; referensi lama tetap disimpan. **Catatan kondisi saat ini:** form pemeriksaan Jumat masih menampilkan akun rekening yang nonaktif ketika membaca pemeriksaan historis/menyiapkan pilihan, jadi status nonaktif di sana belum sepenuhnya menyembunyikan akun dari layar. Validasi jenis rekening tetap dilakukan di server.

## 5. Tab Metode: pembayaran dilakukan bagaimana?

Tab **Metode** hanya meminta kolom **Nama**, misalnya “Cash” atau “Transfer”. Nama harus unik. Saat Edit, isi **Alasan perubahan**. Status dapat diubah dari daftar setelah mengisi **Alasan mengubah status**.

Metode adalah **cara** pembayaran, bukan akun tempat uang disimpan dan bukan kategori laporan. Form **Pemasukan** dan **Pengeluaran** tidak lagi meminta Metode pembayaran; transaksi baru dari kedua form itu menyimpan metode kosong. Tab Metode tetap ada untuk membaca data lama dan alur impor historis yang masih menyertakan metode.

Metode bernama **QRIS** tetap tidak dipilih pada form transaksi. QRIS pada form Pemasukan ditentukan oleh **kategori Infaq Jumat QRIS**, lalu tujuan dananya dipilih Rekening. Pencairannya tidak boleh dicatat sebagai pemasukan kedua.

## 6. Tab Pecahan: cara mengelompokkan uang cash

Tab ini menentukan **jenis pecahan dalam tiap kelompok**. Saat menghitung uang pada Jumat, pengguna memasukkan **total nilai Rupiah hasil hitung kelompok**, bukan mengetik jumlah lembar di Master Data.

| Kolom | Maksudnya | Contoh format |
|---|---|---|
| **Nama** | Nama kelompok uang. | Besar, Sedang, Kecil. |
| **Nominal pecahan, pisahkan dengan koma** | Daftar nilai lembar dalam kelompok tersebut. Ketik angka bulat tanpa titik ribuan. | `50000, 100000` untuk kelompok Besar. |
| **Urutan** | Nomor posisi tampil pada daftar Master Data dan form Jumat. | `1`, `2`, `3`. |
| **Alasan perubahan** | Muncul saat mengedit kelompok. | Jelaskan mengapa daftar pecahan berubah. |

Rancangan yang saat ini dikenali oleh perhitungan Jumat adalah:

| Kelompok | Jenis pecahan yang dikenali |
|---|---|
| Besar | 50.000 dan 100.000 |
| Sedang | 5.000, 10.000, dan 20.000 |
| Kecil | 1.000 dan 2.000 |

**Uang luar** adalah kolom terpisah di Perhitungan Jumat untuk uang tunai yang tidak berada dalam kelompok tersebut. Isi tiap lembar/uang hanya pada satu tempat agar cash tidak dihitung ganda.

Setiap nominal pecahan harus bilangan bulat positif, maksimal 1.000.000, dan tidak boleh berulang di kelompok yang sama atau kelompok lain. Bila kelompok sudah dipakai dalam pemeriksaan, susunan pecahannya tidak boleh diubah.

**Batas aplikasi saat ini:** Master Data mengizinkan pembuatan kelompok baru, tetapi kalkulasi Jumat hanya mengenali tiga susunan Besar/Sedang/Kecil di atas. Kelompok tambahan tidak otomatis ikut rumus. Status nonaktif kelompok pecahan juga **belum menyembunyikannya** dari form Jumat. Karena itu jangan memakai kelompok baru atau status nonaktif untuk mengubah cara hitung resmi sebelum aturan dan kodenya disesuaikan.

## 7. Apa akibat tombol-tombolnya?

| Tindakan | Apa yang berubah | Apa yang tetap |
|---|---|---|
| **Simpan** pada Tambah | Menambah pilihan baru yang dapat dipakai bila jenis/status/aturan mengizinkan. | Tidak membuat transaksi atau mengubah saldo. |
| **Edit → Simpan** | Mengubah data yang diizinkan dan mencatat alasan. | Transaksi lama tidak dihapus; klasifikasi kategori yang sudah dipakai dilindungi. |
| **Nonaktifkan** | Menghentikan penggunaan master untuk transaksi baru pada tab yang didukung. | Baris master dan transaksi lama tetap ada. Untuk tampilan Jumat, lihat keterbatasan akun/pecahan di atas. |
| **Aktifkan** | Mengizinkan master biasa dipakai lagi bila valid. | Tidak mengubah transaksi lama; kategori peminjaman provisional tetap diblokir oleh aturan lain. |
| **Bersihkan** | Mengosongkan form yang sedang diisi. | Tidak menghapus data tersimpan. |
| **Cari/Status/Jenis** | Menyaring daftar di layar. | Tidak mengubah data atau saldo. |

**Tidak ada tombol Hapus** pada halaman Master Data. Data yang pernah digunakan memang perlu dipertahankan agar transaksi dan laporan historis tetap bisa dibaca. Menonaktifkan adalah cara yang tersedia ketika sebuah pilihan tidak dipakai lagi. Perubahan dicatat pada **Riwayat aktivitas** dengan pelaku, waktu, dan alasan sesuai aksi.

## 8. Contoh alur tanpa angka keuangan

Misalnya masjid ingin mencatat biaya operasional dari rekening:

1. Pastikan tab **Kategori** mempunyai pilihan pengeluaran “Operasional Masjid” dengan Jenis **Pengeluaran** dan Kelompok laporan **Pengeluaran**.
2. Pastikan tab **Sumber dana** mempunyai akun rekening aktif yang benar.
3. Di menu **Pengeluaran**, pilih kategori Operasional Masjid dan Sumber pembayaran Rekening Masjid, lalu isi waktu, keperluan dan nominal sebenarnya di **form transaksi**. Master Data tidak menerima nominal pengeluaran tersebut.

Misalnya ingin menghitung cash pada Jumat: tab **Pecahan** hanya menjelaskan lembar mana termasuk Besar/Sedang/Kecil. **Hasil total Rupiah tiap kelompok** diisi pada menu **Perhitungan Jumat**, bukan pada tab Pecahan. Jika semua kelompok dan uang luar telah diperiksa, isi `0` secara jelas untuk kelompok yang nihil; kosong berarti belum dihitung.

## 9. Kondisi data dan keputusan yang belum selesai

Sebelum perubahan, pemeriksaan baca saja pada 30 Desember 2026 menunjukkan tabel master dan transaksi kosong. Setelah database lokal dipastikan berada pada lingkungan `local` dan tetap tanpa transaksi/laporan, `FinancialMasterSeeder` dijalankan secara eksplisit. Empat pilihan pemasukan dan tiga pilihan pengeluaran di atas kini tersimpan dan aktif di database lokal; kategori peminjaman tetap nonaktif. Dua kategori pengeluaran draft lama (Listrik dan Kebersihan) dihapus dari database lokal setelah pemeriksaan ulang memastikan tidak ada transaksi atau laporan yang merujuknya. Seeder juga menambah akun Kas/Rekening, metode dan kelompok pecahan bawaan. Tidak ada transaksi atau laporan yang dibuat oleh seeder.

Dokumen BAB 1–7 masih mengandung rancangan dan keputusan yang belum lengkap untuk penggunaan resmi, khususnya pemeriksaan aktual/pencairan/biaya QRIS, peminjaman, dan kelompok pecahan di luar susunan standar. Menu Master Data tidak menyelesaikan kebijakan itu hanya dengan menambah atau mengaktifkan baris. Laporan final tetap belum bisa dibuat melalui aplikasi saat ini.

Jika nanti ingin menyederhanakan halaman ini, hal yang perlu dipilih adalah **pilihan mana yang benar-benar digunakan dalam kerja harian** dan **siapa yang boleh mengubahnya**. Sampai ada keputusan baru, panduan ini hanya menjelaskan perilaku sekarang; tidak menghapus menu, form, tabel, atau data.

## Rujukan

Fitur ini berkaitan dengan **FR-074–079, UC-18–20, BR-008/011/034, FT-15/23**. Struktur teknisnya ada di [BAB 5](05-perancangan-database-erd.md); pertanyaan kebijakan ada di [BAB 7](07-finalisasi-aturan-bisnis.md). Ringkasan menu lain tersedia di [panduan fitur dan form](panduan-fitur-dan-form.md).
