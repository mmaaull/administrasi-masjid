# BAB 2 — Aturan Bisnis Keuangan Masjid

> Draft v0.1. Rumus terbukti sesuai dua contoh manual; kebijakan operasional tertentu masih usulan (BAB 7).

## 2.1 Istilah

- Saldo aktual: jumlah uang hasil pemeriksaan cash dan rekening yang diperhitungkan milik masjid.
- Saldo tulis: saldo menurut pembukuan transaksi.
- Plus/minus: saldo aktual dikurangi saldo tulis pada titik pemeriksaan yang sama, bukan laba/rugi.
- Infaq tulis: agregat infaq Jumat, kegiatan, dan QRIS sesuai contoh. Pemasukan lainnya tidak boleh dihitung ganda.

## 2.2 Periode

| ID | Aturan |
|---|---|
| BR-001 | Laporan dibuat setiap Jumat. |
| BR-002 | Periode memiliki awal dan akhir jelas. |
| BR-003 | Satu transaksi hanya masuk satu periode mingguan. |
| BR-004 | Satu periode hanya mempunyai satu versi final yang berlaku. |
| BR-005 | Saldo tulis akhir menjadi saldo awal berikutnya. |
| BR-006 | Pengelompokan berdasarkan waktu transaksi, bukan waktu input. |

Usulan teknis: interval setengah terbuka `[period_start_at, period_end_at)` dalam WIB. Transaksi tepat di batas akhir masuk periode berikutnya. Jam cutoff, pengakuan infaq Jumat dan kesesuaian waktu pemeriksaan aktual dengan batas laporan harus dikonfirmasi. Jangan hardcode Jumat–Kamis sebelum disepakati. Periode berurutan tanpa tumpang tindih; perubahan cutoff hanya berlaku ke depan kecuali revisi terkontrol.

## 2.3 Transaksi

| ID | Aturan |
|---|---|
| BR-007 | Setiap transaksi memiliki ID dan kode unik. |
| BR-008 | Pemasukan dan pengeluaran memiliki kategori yang sesuai jenisnya. |
| BR-009 | Nominal transaksi > 0. |
| BR-010 | Waktu transaksi wajib. |
| BR-011 | Sumber/tujuan dana wajib sesuai jenis. |
| BR-012 | Pemasukan menambah saldo pembukuan. |
| BR-013 | Pengeluaran mengurangi saldo pembukuan. |
| BR-014 | Transaksi batal tidak masuk agregasi aktif. |
| BR-015 | Koreksi tercatat dalam audit log. |
| BR-016 | Satu penerimaan/pengeluaran tidak dihitung dua kali. |
| BR-017 | Transfer antar-sumber dana milik masjid bukan pemasukan/pengeluaran bersih (fitur bersyarat). |

| Contoh | Kategori | Sumber/tujuan dana | Metode |
|---|---|---|---|
| Infaq Jumat tunai | Infaq Jumat | Tujuan: kas | Cash |
| Infaq QRIS | Infaq QRIS | Tujuan: rekening atau dana belum cair | QRIS |
| Peminjaman masjid | Peminjaman masjid (usulan) | Tujuan: kas/rekening | Cash/transfer |
| Listrik | Listrik | Sumber: rekening | Transfer |
| Perlengkapan | Perlengkapan | Sumber: kas | Cash |

Khusus QRIS: apabila dicatat saat diterima, pencairan ke rekening tidak boleh dianggap infaq kedua. Waktu pengakuan, biaya layanan, dan apakah dana belum cair masuk saldo aktual perlu dikonfirmasi. Kategori laporan bersifat eksklusif; metode pembayaran tidak menjadi sumber agregasi tambahan. Peringatan saldo tulis negatif diusulkan tanpa otomatis menolak transaksi riil yang valid.

## 2.4 Uang cash

| ID | Aturan |
|---|---|
| BR-018 | Input hasil penghitungan kelompok pecahan dan uang luar. |
| BR-019 | Nominal setiap kelompok tidak negatif. |
| BR-020 | Total cash dihitung otomatis. |
| BR-021 | Pemeriksaan cash bukan pemasukan baru. |

```text
cash_total = cash_large + cash_medium + cash_small + outside_cash
```

Kelompok besar: Rp50.000 dan Rp100.000; sedang: Rp5.000, Rp10.000, Rp20.000; kecil: Rp1.000, Rp2.000. Uang luar dihitung sekali dan tidak boleh sudah termasuk kelompok lain. Catatan sementara pada formulir sebelumnya mengarah bahwa uang cash merupakan akumulasi dan uang luar juga bagian dari cash; konfirmasi eksplisit masih diperlukan, termasuk definisi operasional uang luar.

Contoh 18 Desember: 2.550.000 + 2.050.000 + 440.000 + 109.000 = Rp5.149.000.

## 2.5 Rekening

| ID | Aturan |
|---|---|
| BR-022 | Input saldo rekening saat pemeriksaan. |
| BR-023 | Satu rekening dapat memiliki beberapa penyesuaian. |
| BR-024 | Penyesuaian berjenis addition/deduction. |
| BR-025 | Nominal penyesuaian positif dan alasan wajib. |
| BR-026 | Saldo rekening disesuaikan secara otomatis. |
| BR-027 | Penyesuaian aktual tidak otomatis menjadi transaksi pembukuan. |

```text
adjusted_bank = recorded_balance + sum(additions) - sum(deductions)
bank_total = sum(adjusted_bank for each included bank account)
```

11 Des: 19.125.487 - 220.572 + 222.000 = 19.126.915.  
18 Des: 14.033.854 - 152.375 = 13.881.479.

Makna pengurangan/penambahan belum diketahui. Jangan otomatis mengubahnya menjadi pemasukan/pengeluaran; bila memang terkait transaksi, tentukan cara pengakuannya agar tidak ganda.

## 2.6 Saldo aktual

| ID | Aturan |
|---|---|
| BR-028 | Saldo aktual hanya mencakup uang yang diperhitungkan milik masjid. |
| BR-029 | Saldo aktual dihitung otomatis. |
| BR-030 | Simpan nilai dan waktu pemeriksaan. |

```text
actual_balance = cash_total + bank_total
```

Rumus ini sesuai contoh manual; apabila dana QRIS belum cair atau sumber lain perlu masuk, ubah rumus dan skema setelah konfirmasi. Saldo aktual terakhir bukan saldo bank real-time.

## 2.7 Infaq tulis dan total pemasukan

| ID | Aturan |
|---|---|
| BR-031 | Infaq tulis berasal dari transaksi pemasukan yang sesuai. |
| BR-032 | Infaq Jumat, kegiatan, QRIS tidak diinput ulang saat rekonsiliasi. |
| BR-033 | Pemasukan lain yang diakui dalam pembukuan ikut diperhitungkan. |
| BR-034 | Setiap penerimaan masuk hanya satu kelompok laporan. |

```text
infaq_tulis = friday_income + activity_income + qris_income
total_income = infaq_tulis + other_income
```

| Komponen | 11 Des | 18 Des |
|---|---:|---:|
| Infaq Jumat | 1.328.000 | 2.029.500 |
| Infaq kegiatan | 0 | 150.000 |
| Infaq QRIS | 713.500 | 577.372 |
| Infaq tulis | 2.041.500 | 2.756.872 |

Peminjaman masjid belum dipastikan masuk kelompok mana; jika termasuk infaq kegiatan, jangan menambahkan kembali pada `other_income`. Nilai other_income = 0 pada fixture BAB 6 adalah asumsi untuk mereproduksi contoh, bukan kesimpulan mengenai seluruh pemasukan masjid.

## 2.8 Saldo tulis

| ID | Aturan |
|---|---|
| BR-035 | Saldo awal dasar ditetapkan saat inisialisasi. |
| BR-036 | Saldo awal periode berikutnya berasal dari saldo akhir sebelumnya. |
| BR-037 | Total pemasukan berdasarkan transaksi periode aktif. |
| BR-038 | Total pengeluaran berdasarkan transaksi periode aktif. |
| BR-039 | Saldo tulis akhir dihitung otomatis. |
| BR-040 | Koreksi transaksi lama menghitung ulang pembukuan dan menandai laporan final terdampak. |

```text
closing_book_balance = opening_book_balance + total_income - total_expense
live_book_balance(t) = initial_balance + sum(active_income before t) - sum(active_expense before t)
```

Untuk saldo hidup, agregasikan hanya transaksi sejak waktu efektif saldo awal. Jangan sekaligus menggunakan saldo akhir laporan dan menjumlahkan lagi transaksi yang sudah tercakup. Periode tanpa transaksi membawa saldo sebelumnya; periode tanpa laporan bukan alasan mengabaikan transaksi. Saldo pembukuan periode dapat dihitung dari ledger hidup, dan laporan final disimpan sebagai snapshot.

18 Des: 20.347.629 + 2.756.872 - 6.493.800 = 16.610.701.

## 2.9 Plus/minus

| ID | Aturan |
|---|---|
| BR-041 | Selisih = saldo aktual - saldo tulis. |
| BR-042 | Positif = plus, negatif = minus, nol = balance. |
| BR-043 | Simpan berdasarkan periode laporan. |
| BR-044 | Selisih tidak otomatis mengubah pembukuan. |
| BR-045 | Selisih antarperiode bukan angka yang dijumlahkan sebagai laba/rugi. |
| BR-046 | Catatan penyebab selisih dapat disimpan. |

11 Des: 22.848.915 - 20.347.629 = +2.501.286.  
18 Des: 19.030.479 - 16.610.701 = +2.419.778.

Jika koreksi saldo diperlukan, mekanisme harus dikonfirmasi dan dicatat dengan alasan, bukan menimpa angka historis.

## 2.10 Finalisasi dan revisi

| ID | Aturan |
|---|---|
| BR-047 | Draft dapat diedit. |
| BR-048 | Finalisasi memerlukan data lengkap dan valid. |
| BR-049 | Final menyimpan snapshot hasil dan rincian. |
| BR-050 | Isi versi final tidak boleh ditimpa. |
| BR-051 | Revisi wajib memiliki alasan. |
| BR-052 | Versi sebelum dan sesudah revisi disimpan. |
| BR-053 | Koreksi transaksi menandai periode asal, periode tujuan jika tanggal berubah, dan periode berikutnya yang terdampak. |
| BR-054 | Perubahan pembukuan tidak mengubah hasil hitung cash/rekening lama. |
| BR-055 | Draft revisi diperiksa dan difinalisasi kembali. |

Usulan state machine: `draft -> final -> superseded` (isi snapshot tetap immutable; hanya status lifecycle boleh berubah). Revisi dibuat sebagai versi draft baru. Versi final lama tetap berlaku sampai versi baru disahkan secara atomik; tampilkan `needs_revision` jika tidak sesuai ledger hidup. Finalisasi ulang secara kronologis, validasi saldo awal, gunakan transaksi database dan locking. Jangan otomatis mengesahkan laporan yang terdampak.

| Koreksi tambahan pengeluaran 11 Des Rp100.000 | Sebelum | Sesudah |
|---|---:|---:|
| Saldo tulis 11 Des | 20.347.629 | 20.247.629 |
| Selisih 11 Des | +2.501.286 | +2.601.286 |
| Saldo awal 18 Des | 20.347.629 | 20.247.629 |
| Saldo tulis 18 Des | 16.610.701 | 16.510.701 |
| Selisih 18 Des | +2.419.778 | +2.519.778 |

## 2.11 Pelaporan

| ID | Aturan |
|---|---|
| BR-056 | Bulanan menggunakan transaksi berdasarkan bulan kalender WIB. |
| BR-057 | Tahunan menggunakan transaksi berdasarkan tahun kalender WIB. |
| BR-058 | Saldo awal/akhir berasal dari batas periode, bukan jumlah saldo mingguan. |
| BR-059 | Saldo aktual/selisih terakhir dalam periode disertai tanggal pemeriksaan; bila tidak ada, tampilkan belum tersedia. |
| BR-060 | File export adalah salinan saat dibuat, tidak ikut berubah otomatis. |

Laporan mingguan resmi mengacu versi final yang dipilih; rekap hidup memakai ledger aktif dan diberi label apabila berbeda dari versi resmi. Bulanan/tahunan dihitung dari transaksi pada batas kalender (jangan menjumlah laporan Jumat yang melintasi bulan). Export harus menyatakan periode, status, versi jika ada, waktu dibuat dan satuan Rupiah.
