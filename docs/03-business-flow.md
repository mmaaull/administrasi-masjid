# BAB 3 — Business Flow

> Draft v0.1. Diagram Mermaid dapat dirender pada editor yang mendukung Mermaid (misalnya GitHub). Aturan detail ada di BAB 2 dan keputusan tertunda di BAB 7.

## 3.1 Alur keseluruhan

```mermaid
flowchart TD
    A([Mulai]) --> B[Login administrator]
    B --> C{Login valid?}
    C -->|Tidak| B
    C -->|Ya| D[Dashboard]
    D --> E{Pilih aktivitas}
    E -->|Pemasukan| F[Catat pemasukan]
    E -->|Pengeluaran| G[Catat pengeluaran]
    F --> H[Simpan transaksi dan audit log]
    G --> H
    H --> I[Perbarui pembukuan dan rekap hidup]
    I --> D
    E -->|Perhitungan Jumat| J[Pilih periode]
    J --> K[Input pemeriksaan cash dan rekening]
    J --> L[Ambil saldo awal dan transaksi periode]
    K --> M[Hitung saldo aktual, saldo tulis dan selisih]
    L --> M
    M --> N[Periksa kelengkapan dan hasil]
    N --> O{Finalisasi?}
    O -->|Belum| P[Simpan draft]
    P --> D
    O -->|Ya| Q[Simpan snapshot final]
    Q --> R[Perbarui riwayat dan kesinambungan saldo]
    R --> S[Lihat laporan]
    E -->|Pelaporan| S
    S --> T[Excel / PDF / cetak / salin WhatsApp]
    T --> D
    E -->|Keluar| U([Logout])
```

Proses pencatatan berlangsung setiap ada transaksi. Pada Jumat, administrator melakukan pemeriksaan saldo aktual dan finalisasi laporan. Rekap hidup tersedia tanpa menunggu hari Jumat.

## 3.2 Pencatatan pemasukan

```mermaid
flowchart TD
    A([Mulai]) --> B[Buka menu pemasukan]
    B --> C[Tambah pemasukan]
    C --> D[Isi waktu, kategori, nominal dan tujuan dana]
    D --> E{Data valid?}
    E -->|Tidak| F[Tampilkan pesan kesalahan]
    F --> D
    E -->|Ya| G[Simpan transaksi dan audit secara atomik]
    G --> H[Hitung ulang pembukuan dan rekap]
    H --> I{Ada laporan final terdampak?}
    I -->|Ya| J[Tandai perlu revisi sesuai BAB 2]
    I -->|Tidak| K([Selesai])
    J --> K
```

- Aktor: administrator.
- Input: tanggal/waktu, kategori, judul, nominal, tujuan dana, metode penerimaan, keterangan.
- Output: transaksi aktif, saldo tulis dan rekap diperbarui, audit tersimpan.
- Validasi: nominal positif, master aktif, kategori income, tidak duplikat, waktu sesuai jangkauan pembukuan.
- Penerimaan QRIS hanya diakui sekali menurut kebijakan yang dikonfirmasi nanti.

## 3.3 Pencatatan pengeluaran

```mermaid
flowchart TD
    A([Mulai]) --> B[Buka menu pengeluaran]
    B --> C[Tambah pengeluaran]
    C --> D[Isi waktu, keperluan, kategori, nominal dan sumber dana]
    D --> E{Data valid?}
    E -->|Tidak| F[Tampilkan pesan kesalahan]
    F --> D
    E -->|Ya| G{Saldo tulis menjadi negatif?}
    G -->|Ya| H[Tampilkan peringatan dan minta pemeriksaan]
    H --> I{Konfirmasi lanjut?}
    I -->|Tidak| D
    I -->|Ya| J[Simpan transaksi dan audit secara atomik]
    G -->|Tidak| J
    J --> K[Hitung ulang pembukuan dan rekap]
    K --> L{Ada laporan final terdampak?}
    L -->|Ya| M[Tandai perlu revisi]
    L -->|Tidak| N([Selesai])
    M --> N
```

- Input: tanggal/waktu, kategori, keperluan, nominal, sumber dana, metode, keterangan.
- Output: transaksi aktif, pembukuan dan rekap diperbarui.
- Peringatan saldo negatif adalah usulan; tidak otomatis menolak pengeluaran riil yang valid.

## 3.4 Perhitungan Keuangan Jumat

```mermaid
flowchart TD
    A([Mulai]) --> B[Buka Perhitungan Jumat]
    B --> C[Pilih periode]
    C --> D{Laporan final tersedia?}
    D -->|Ya| E[Tampilkan versi final]
    E --> F{Perlu revisi?}
    F -->|Tidak| Z([Selesai])
    F -->|Ya| G[Isi alasan dan buat draft revisi]
    D -->|Tidak| H[Buat atau buka draft]
    G --> I[Input atau periksa kelompok cash dan uang luar]
    H --> I
    I --> J[Input saldo rekening dan penyesuaian]
    J --> K[Catat waktu pemeriksaan aktual]
    K --> L[Hitung saldo aktual]
    L --> M[Ambil saldo awal dan transaksi periode]
    M --> N[Hitung infaq tulis, total pemasukan, pengeluaran dan saldo tulis]
    N --> O[Hitung plus/minus]
    O --> P[Tampilkan hasil]
    P --> Q{Lengkap dan sesuai batas periode?}
    Q -->|Tidak| R[Koreksi input aktual atau transaksi sumber]
    R --> I
    Q -->|Ya| S{Finalisasi sekarang?}
    S -->|Tidak| T[Simpan draft]
    T --> Z
    S -->|Ya| U[Validasi ulang dan lock laporan]
    U --> V{Validasi akhir berhasil?}
    V -->|Tidak| P
    V -->|Ya| W[Simpan snapshot final dan rincian]
    W --> X[Supersede versi lama jika ada dan catat audit]
    X --> Y[Perbarui riwayat dan saldo periode berikutnya]
    Y --> Z
```

Keterangan: waktu pemeriksaan aktual harus merujuk titik waktu pembukuan yang sama atau diselaraskan dengan prosedur penyesuaian yang telah disetujui. Input uang aktual tidak membuat transaksi baru. Data infaq dan pengeluaran diambil dari transaksi yang sudah dicatat. Snapshot final tidak berubah hanya karena data sumber diedit.

## 3.5 Koreksi transaksi lama

```mermaid
flowchart TD
    A([Mulai]) --> B[Pilih transaksi]
    B --> C[Edit atau batalkan dengan alasan]
    C --> D{Valid?}
    D -->|Tidak| C
    D -->|Ya| E[Simpan perubahan dan audit]
    E --> F[Hitung ulang saldo ledger hidup]
    F --> G[Identifikasi periode lama, baru dan selanjutnya]
    G --> H{Ada laporan final terdampak?}
    H -->|Tidak| I[Perbarui atau hitung ulang draft]
    H -->|Ya| J[Tandai laporan final perlu revisi]
    J --> K[Buat draft revisi secara kronologis]
    K --> L[Hitung ulang pembukuan, pertahankan pemeriksaan aktual]
    L --> M{Administrator menyetujui?}
    M -->|Tidak| N[Simpan draft revisi]
    M -->|Ya| O[Finalisasi versi baru dan simpan versi lama]
    I --> P([Selesai])
    N --> P
    O --> P
```

Jika tanggal transaksi diubah, periksa dampak pada periode asal dan tujuan. Perhitungan ulang tidak boleh mengganti versi final secara diam-diam. Rekap hidup dan laporan resmi dibedakan pada antarmuka.

## 3.6 Export laporan

```mermaid
flowchart TD
    A([Mulai]) --> B[Buka laporan keuangan]
    B --> C[Pilih mingguan, bulanan atau tahunan]
    C --> D[Pilih periode dan versi bila relevan]
    D --> E[Tampilkan rekap dan status]
    E --> F{Format keluaran}
    F --> G[Excel XLSX]
    F --> H[PDF]
    F --> I[Halaman cetak]
    F --> J[Salin teks WhatsApp]
    G --> K([Selesai])
    H --> K
    I --> K
    J --> K
```

File berisi periode, identitas masjid, nominal Rupiah, status/versi, waktu dibuat dan tanggal pemeriksaan saldo aktual. Export data draft harus diberi label draft. Tidak ada Google Sheets API atau pengiriman WhatsApp otomatis.

## 3.7 Pembagian tanggung jawab

| Proses | Administrator | Sistem |
|---|---|---|
| Transaksi | Input, koreksi, batal | Validasi, agregasi, audit |
| Pemeriksaan Jumat | Hitung uang nyata, input saldo dan penyesuaian | Kalkulasi saldo aktual |
| Pembukuan | Pastikan transaksi lengkap | Ambil saldo awal, agregasi transaksi, hitung saldo akhir |
| Rekonsiliasi | Periksa selisih dan beri catatan | Hitung plus/minus |
| Finalisasi | Setujui hasil | Snapshot, versi, locking, audit |
| Pelaporan | Pilih periode dan format | Generate laporan |
| Backup/restore | Otorisasi dan konfirmasi | Validasi, cadangkan, pulihkan dan catat aktivitas |
