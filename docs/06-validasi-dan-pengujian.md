# BAB 6 — Validasi Rancangan dan Pengujian

> Draft v0.1. Data nominal bersumber dari catatan manual Jumat 11 dan 18 Desember 2026 yang diberikan pengguna. Hasil aritmetika dapat diverifikasi; pengujian aplikasi Laravel belum dijalankan karena aplikasi belum dibangun.

## 6.1 Fixture laporan asli

Seluruh nominal dalam rupiah. Pemasukan lain = 0 digunakan hanya untuk mereproduksi contoh, karena total tiga kelompok infaq telah sama dengan infaq tulis yang dilaporkan. Data waktu cutoff, sumber dana tiap transaksi, rincian pengeluaran, dan alasan penyesuaian rekening tidak tersedia; jangan mengarangnya sebagai transaksi historis produksi.

| Komponen | 11 Desember 2026 | 18 Desember 2026 |
|---|---:|---:|
| Cash pecahan besar | 2.100.000 | 2.550.000 |
| Cash pecahan sedang | 1.100.000 | 2.050.000 |
| Cash pecahan kecil | 280.000 | 440.000 |
| Uang luar | 242.000 | 109.000 |
| Saldo rekening sebelum penyesuaian | 19.125.487 | 14.033.854 |
| Penambahan rekening | 222.000 | 0 |
| Pengurangan rekening | 220.572 | 152.375 |
| Saldo tulis sebelumnya | 20.309.129 | 20.347.629 |
| Infaq Jumat | 1.328.000 | 2.029.500 |
| Infaq kegiatan | 0 | 150.000 |
| Infaq QRIS | 713.500 | 577.372 |
| Pemasukan lainnya (asumsi fixture) | 0 | 0 |
| Pengeluaran | 2.003.000 | 6.493.800 |

## 6.2 Expected result

| ID | Skenario | 11 Desember | 18 Desember |
|---|---|---:|---:|
| UT-01 | Total uang cash | 3.722.000 | 5.149.000 |
| UT-02 | Rekening setelah penyesuaian | 19.126.915 | 13.881.479 |
| UT-03 | Saldo aktual | 22.848.915 | 19.030.479 |
| UT-04 | Infaq tulis | 2.041.500 | 2.756.872 |
| UT-05 | Total pemasukan | 2.041.500 | 2.756.872 |
| UT-06 | Saldo tulis akhir | 20.347.629 | 16.610.701 |
| UT-07 | Plus/minus | +2.501.286 | +2.419.778 |
| UT-08 | Saldo awal 18 Des = saldo akhir 11 Des | 20.347.629 | 20.347.629 |

Rumus menggunakan nominal desimal presisi tetap (BAB 2). Perbandingan hasil sebaiknya menggunakan string desimal kanonik atau integer sen, bukan floating point.

## 6.3 Fixture siap digunakan dalam pengujian

Contoh data PHP untuk test fixture (bukan kode aplikasi final):

```php
<?php

return [
    '2026-12-11' => [
        'input' => [
            'cash_large' => '2100000.00',
            'cash_medium' => '1100000.00',
            'cash_small' => '280000.00',
            'outside_cash' => '242000.00',
            'recorded_bank' => '19125487.00',
            'bank_adjustments' => [
                ['type' => 'deduction', 'amount' => '220572.00'],
                ['type' => 'addition', 'amount' => '222000.00'],
            ],
            'opening_book_balance' => '20309129.00',
            'friday_income' => '1328000.00',
            'activity_income' => '0.00',
            'qris_income' => '713500.00',
            'other_income' => '0.00',
            'total_expense' => '2003000.00',
        ],
        'expected' => [
            'total_cash' => '3722000.00',
            'total_bank_balance' => '19126915.00',
            'actual_balance' => '22848915.00',
            'total_infaq' => '2041500.00',
            'total_income' => '2041500.00',
            'closing_book_balance' => '20347629.00',
            'difference' => '2501286.00',
        ],
    ],
    '2026-12-18' => [
        'input' => [
            'cash_large' => '2550000.00',
            'cash_medium' => '2050000.00',
            'cash_small' => '440000.00',
            'outside_cash' => '109000.00',
            'recorded_bank' => '14033854.00',
            'bank_adjustments' => [
                ['type' => 'deduction', 'amount' => '152375.00'],
            ],
            'opening_book_balance' => '20347629.00',
            'friday_income' => '2029500.00',
            'activity_income' => '150000.00',
            'qris_income' => '577372.00',
            'other_income' => '0.00',
            'total_expense' => '6493800.00',
        ],
        'expected' => [
            'total_cash' => '5149000.00',
            'total_bank_balance' => '13881479.00',
            'actual_balance' => '19030479.00',
            'total_infaq' => '2756872.00',
            'total_income' => '2756872.00',
            'closing_book_balance' => '16610701.00',
            'difference' => '2419778.00',
        ],
    ],
];
```

Fixture kalkulasi tidak menyertakan alasan penyesuaian sebab data asli tidak menyediakan alasan. Untuk feature test validasi, gunakan alasan sintetis berlabel test, bukan data produksi.

## 6.4 Unit test tambahan

| ID | Skenario | Expected result |
|---|---|---|
| UT-09 | Saldo aktual = saldo tulis | Selisih 0.00 |
| UT-10 | Aktual 1.000.000, tulis 1.250.000 | Selisih -250.000.00 |
| UT-11 | Aktual 1.000,01, tulis 1.001,00 | Selisih -0,99 tanpa galat floating point |
| UT-12 | Pemasukan lainnya 100.000 | Total pemasukan bertambah 100.000, infaq tulis tetap |
| UT-13 | Beberapa penambahan/pengurangan bank | Seluruh penyesuaian dijumlah sekali sesuai tanda |
| UT-14 | Seluruh cash nol, rekening nol | Saldo aktual nol jika input eksplisit lengkap |
| UT-15 | Periode tanpa transaksi | Saldo awal = saldo akhir |
| UT-16 | Transfer internal 1.000.000 (jika fitur aktif) | Total saldo masjid tidak berubah |
| UT-17 | Transaksi cancelled | Tidak masuk income/expense aktif |
| UT-18 | Transaksi tepat pada cutoff | Masuk periode berikutnya, tidak ganda |
| UT-19 | Nominal maksimum yang melebihi kapasitas DECIMAL | Ditolak dengan aman; tidak dipotong diam-diam |

## 6.5 Pengujian perubahan transaksi lama

Kasus: tambahkan pengeluaran sintetis Rp100.000 pada periode 11 Desember, dengan pemeriksaan cash/rekening tetap.

| Komponen | Expected baru |
|---|---:|
| Pengeluaran 11 Des | 2.103.000 |
| Saldo tulis 11 Des | 20.247.629 |
| Selisih 11 Des | +2.601.286 |
| Saldo awal 18 Des | 20.247.629 |
| Saldo tulis 18 Des | 16.510.701 |
| Selisih 18 Des | +2.519.778 |

Kedua laporan lama harus tetap bisa dibaca dalam versi semula. Ledger hidup berubah segera; versi resmi ditandai perlu revisi sampai difinalisasi ulang. Pengujian juga mencakup perubahan tanggal transaksi lintas periode dan pembatalan transaksi.

## 6.6 Feature dan integration test

| ID | Skenario | Kriteria lulus |
|---|---|---|
| FT-01 | Login/logout | Akun valid dapat masuk, logout mengakhiri session. |
| FT-02 | Akses tanpa login | Route, aksi Livewire, unduhan privat ditolak. |
| FT-03 | Tambah pemasukan | Data, audit, total dan rekap sesuai. |
| FT-04 | Tambah pengeluaran | Data, audit, total dan rekap sesuai. |
| FT-05 | Nominal nol/negatif atau kategori salah | Ditolak; database tidak berubah. |
| FT-06 | Submit ganda | Tidak membuat transaksi duplikat. |
| FT-07 | Edit/batalkan transaksi | Rekap hidup berubah, audit memuat nilai sebelum/sesudah. |
| FT-08 | Pencarian/filter riwayat | Hasil sesuai tanggal, kategori dan akun. |
| FT-09 | Perhitungan Jumat | Hasil sesuai fixture 6.1–6.3. |
| FT-10 | Input aktual tidak lengkap | Draft bisa disimpan; finalisasi ditolak. |
| FT-11 | Finalisasi | Snapshot lengkap, status final, satu final aktif. |
| FT-12 | Finalisasi bersamaan atau preview usang | Tidak ada dua final aktif; review ulang jika data berubah. |
| FT-13 | Koreksi laporan lama | Seluruh periode terdampak ditandai; versi lama utuh. |
| FT-14 | Revisi final | Snapshot baru benar, lama superseded, sejarah tetap bisa dibaca. |
| FT-15 | Edit master yang telah dipakai | Agregasi historis/snapshot tidak berubah diam-diam. |
| FT-16 | Periode lintas bulan/tahun | Rekap kalender tidak salah hitung dari agregasi Jumat. |
| FT-17 | Export Excel/PDF/cetak/WhatsApp | Nominal, periode dan versi sama dengan preview. |
| FT-18 | Backup dan restore | Data yang dipulihkan identik, akses backup terbatas. |
| FT-19 | Kegagalan penyimpanan | Database transaction rollback, tidak ada perubahan parsial. |
| FT-20 | Audit log | Tidak dapat diubah melalui CRUD biasa, tanpa password/token. |
| FT-21 | Riwayat selisih | Plus, minus, nol dan desimal tampil benar tanpa duplikasi. |
| FT-22 | QRIS (setelah kebijakan dikonfirmasi) | Penerimaan/pencairan tidak dihitung ganda. |
| FT-23 | Master nonaktif | Tidak tersedia untuk transaksi baru, data historis tetap terbaca. |
| FT-24 | Input uang aktual | Tidak menghasilkan transaksi pemasukan baru. |
| FT-25 | Saldo aktual belum diperiksa | Dashboard menampilkan belum tersedia atau tanggal pemeriksaan terakhir. |

Gunakan database test terpisah, factory/seeder sintetis, dan test integrasi MySQL untuk constraint serta locking (SQLite tidak selalu memiliki perilaku yang sama). Uji UX pada HP/laptop dan ukur target performa NFR-009/010 setelah data dan lingkungan uji ditetapkan.

## 6.7 Riwayat plus/minus lama

Data berikut dapat dipakai untuk pengujian grafik atau impor opsional. Tahun 2026 digunakan mengikuti konteks laporan; tanggal 23 Juli disalin sebagaimana catatan, walaupun bukan Jumat pada kalender 2026. Verifikasi tanggal/tahun sebelum impor produksi. Tidak ada data untuk tanggal yang hilang; jangan mengisi dengan nol.

```csv
report_date,difference
2026-07-10,-66134.01
2026-07-17,-1320000.99
2026-07-23,-147999.01
2026-08-07,1757075.00
2026-08-14,2616275.00
2026-08-21,1247915.00
2026-08-28,-855585.00
2026-09-04,2100926.00
2026-09-11,798882.00
2026-09-18,1527922.00
2026-09-25,1779882.00
2026-10-02,2434711.00
2026-10-09,2639711.00
2026-10-16,2847021.00
2026-10-23,2732811.00
2026-10-30,2649209.00
2026-11-06,2665209.00
2026-11-13,2762710.00
2026-11-20,2451907.00
2026-11-27,2590407.00
2026-12-04,1880396.00
2026-12-11,2501286.00
2026-12-18,2419778.00
```

Selisih bukan pendapatan; jangan jumlahkan seluruh riwayat menjadi saldo.

## 6.8 Acceptance checklist sebelum produksi

- [ ] Aturan bisnis BAB 7 disepakati.
- [ ] Semua hasil fixture sesuai catatan asli.
- [ ] Unit dan feature test kritis lulus pada lingkungan pengujian.
- [ ] Tidak ada transaksi ganda dan periode tumpang tindih.
- [ ] Revisi menjaga sejarah laporan dan kesinambungan saldo.
- [ ] Autentikasi dan akses file privat teruji.
- [ ] Backup dan restore telah diuji.
- [ ] Export laporan cocok dengan tampilan dan kebutuhan pengguna.
- [ ] Administrator menyetujui hasil UAT.

Status saat dokumen dibuat: validasi aritmetika contoh tersedia; implementasi, test suite Laravel dan UAT belum dilakukan.
