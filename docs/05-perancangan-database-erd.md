# BAB 5 — Perancangan Database (ERD)

> Draft v0.1 — MySQL, Laravel migrations, Eloquent. Struktur ini belum berupa migrasi yang dijalankan. Konfirmasi BAB 7 sebelum mengunci skema produksi.

## 5.1 Prinsip desain

- Satu tabel transaksi untuk pemasukan/pengeluaran; transfer internal bersifat usulan.
- Pisahkan pemeriksaan uang aktual dari transaksi pembukuan.
- Laporan final menyimpan snapshot dan versi agar koreksi tidak menghilangkan sejarah.
- Bulanan, tahunan, dashboard, dan rekap hidup dihasilkan melalui agregasi, bukan tabel redundan.
- Nominal `DECIMAL(18,2)` signed; validasi nonnegatif sesuai makna kolom. Gunakan aritmetika desimal presisi tetap di PHP, jangan cast ke float.
- Gunakan BIGINT UNSIGNED untuk PK/FK yang terkait, indeks untuk pencarian, foreign key dan aturan integritas.
- Simpan waktu konsisten (usulan UTC dalam database, konversi ke Asia/Jakarta saat menetapkan periode dan menampilkan tanggal). `report_date` adalah tanggal kalender WIB.
- `created_at` dan `updated_at` adalah timestamp standar Laravel kecuali tabel immutable yang cukup `created_at`.

## 5.2 Daftar tabel

| No | Tabel | Fungsi |
|---:|---|---|
| 1 | users | Administrator |
| 2 | transaction_categories | Kategori dan kelompok laporan |
| 3 | fund_accounts | Tempat penyimpanan dana |
| 4 | payment_methods | Metode pembayaran |
| 5 | transactions | Ledger transaksi |
| 6 | opening_balances | Saldo awal dasar |
| 7 | cash_denominations | Kelompok pecahan cash |
| 8 | weekly_reports | Identitas periode Jumat |
| 9 | weekly_report_versions | Snapshot hasil per versi |
| 10 | weekly_report_items | Snapshot transaksi per versi |
| 11 | cash_counts | Pemeriksaan cash per versi |
| 12 | bank_counts | Pemeriksaan rekening per versi |
| 13 | bank_adjustments | Penyesuaian rekening |
| 14 | settings | Konfigurasi |
| 15 | audit_logs | Jejak perubahan |
| 16 | transaction_attachments | Bukti transaksi (opsional) |
| 17 | legacy_reconciliations | Riwayat plus/minus tanpa detail (opsional) |

Tabel bawaan Laravel untuk session, cache, queue atau password reset tidak dihitung dalam tabel domain. Tabel opsional dapat ditambahkan setelah kebutuhan disepakati.

## 5.3 ERD keseluruhan

```mermaid
erDiagram
    USERS ||--o{ TRANSACTIONS : records
    USERS ||--o{ WEEKLY_REPORT_VERSIONS : creates
    USERS ||--o{ AUDIT_LOGS : performs
    TRANSACTION_CATEGORIES o|--o{ TRANSACTIONS : classifies
    PAYMENT_METHODS o|--o{ TRANSACTIONS : uses
    FUND_ACCOUNTS o|--o{ TRANSACTIONS : source
    FUND_ACCOUNTS o|--o{ TRANSACTIONS : destination
    WEEKLY_REPORTS ||--o{ WEEKLY_REPORT_VERSIONS : contains
    WEEKLY_REPORT_VERSIONS ||--o{ WEEKLY_REPORT_ITEMS : includes
    TRANSACTIONS ||--o{ WEEKLY_REPORT_ITEMS : referenced
    WEEKLY_REPORT_VERSIONS ||--o{ CASH_COUNTS : contains
    CASH_DENOMINATIONS ||--o{ CASH_COUNTS : classifies
    WEEKLY_REPORT_VERSIONS ||--o{ BANK_COUNTS : contains
    FUND_ACCOUNTS ||--o{ BANK_COUNTS : identifies
    BANK_COUNTS ||--o{ BANK_ADJUSTMENTS : adjusted_by
    TRANSACTIONS ||--o{ TRANSACTION_ATTACHMENTS : has
    OPENING_BALANCES {
        bigint id PK
        datetime effective_at
        decimal amount
    }
    SETTINGS {
        bigint id PK
        varchar key UK
        text value
    }
    LEGACY_RECONCILIATIONS {
        bigint id PK
        date report_date UK
        decimal difference
    }
```

Tiga tabel terakhir berdiri sendiri pada rancangan awal. Relasi polymorphic audit (`auditable_type`, `auditable_id`) tidak memiliki FK ke setiap objek.

## 5.4 Data Dictionary

Notasi: PK = primary key, FK = foreign key, UQ = unique, NN = wajib/non-null, NULL = nullable. `DEC` berarti `DECIMAL(18,2)`. Field hasil kalkulasi pada draft dapat NULL sebelum data lengkap; versi final wajib lengkap. Timestamps standar dicantumkan pada masing-masing tabel.

### A. `users`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| name | VARCHAR(100) | NN |
| email | VARCHAR(255) | NN, UQ |
| password | VARCHAR(255) | NN, hash |
| is_active | BOOLEAN | default true |
| remember_token | VARCHAR(100) | NULL |
| created_at, updated_at | TIMESTAMP | Laravel |

Tidak ada registrasi publik. Jangan simpan password/token dalam audit log.

### B. `transaction_categories`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| code | VARCHAR(20) | NN, UQ |
| name | VARCHAR(100) | NN |
| type | ENUM | income, expense |
| report_group | VARCHAR(30) | friday, activity, qris, other_income, expense |
| description | TEXT | NULL |
| is_active | BOOLEAN | default true |
| created_at, updated_at | TIMESTAMP | Laravel |

Seed usulan:

| Code | Nama | Type | report_group |
|---|---|---|---|
| IN-01 | Infaq Jumat | income | friday |
| IN-02 | Infaq Kegiatan | income | activity |
| IN-03 | Infaq QRIS | income | qris |
| IN-04 | Peminjaman Masjid | income | other_income (belum final) |
| IN-05 | Infaq Umum | income | other_income (usulan) |
| IN-06 | Pemasukan Lainnya | income | other_income |
| EX-01 | Listrik | expense | expense |
| EX-02 | Kebersihan | expense | expense |

Pemetaan historis tidak boleh diam-diam berubah akibat edit master. Usulan teknis: simpan `report_group` pada transaksi ketika dicatat (tambahan di bawah) dan ubah melalui koreksi transaksi yang diaudit. Nama kategori juga disalin pada snapshot laporan final.

### C. `fund_accounts`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| name | VARCHAR(100) | NN |
| type | ENUM | cash, bank, clearing, other |
| bank_name | VARCHAR(100) | NULL |
| account_number | VARCHAR(100) | NULL, data privat |
| description | TEXT | NULL |
| is_active | BOOLEAN | default true |
| created_at, updated_at | TIMESTAMP | Laravel |

Seed: Kas Tunai Masjid, Rekening Masjid. Clearing QRIS hanya ditambahkan jika proses pencairan memerlukannya. Rancangan saldo awal saat ini bersifat total, bukan per akun; jangan tampilkan saldo pembukuan per akun sebagai akurat tanpa menambahkan saldo awal per akun.

### D. `payment_methods`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| name | VARCHAR(100) | NN, UQ |
| is_active | BOOLEAN | default true |
| created_at, updated_at | TIMESTAMP | Laravel |

Seed: Cash, Transfer, QRIS.

### E. `transactions`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| transaction_code | VARCHAR(50) | NN, UQ |
| transaction_at | DATETIME | NN |
| type | ENUM | income, expense, transfer (bersyarat) |
| category_id | BIGINT | FK transaction_categories, NULL untuk transfer |
| report_group | VARCHAR(30) | Snapshot pemetaan kategori, NULL untuk transfer |
| source_account_id | BIGINT | FK fund_accounts, NULL sesuai type |
| destination_account_id | BIGINT | FK fund_accounts, NULL sesuai type |
| payment_method_id | BIGINT | FK payment_methods, NULL jika tidak relevan |
| title | VARCHAR(255) | NN |
| amount | DEC | NN, > 0 |
| description | TEXT | NULL |
| status | ENUM | active, cancelled |
| created_by | BIGINT | FK users, NN |
| cancelled_at | TIMESTAMP | NULL |
| cancellation_reason | TEXT | NULL, wajib jika batal |
| created_at, updated_at | TIMESTAMP | Laravel |

| Jenis | Sumber | Tujuan | Kategori | Dampak total saldo tulis |
|---|---|---|---|---|
| income | NULL | Wajib | income | +amount |
| expense | Wajib | NULL | expense | -amount |
| transfer | Wajib | Wajib dan berbeda | NULL | 0 |

Index usulan: `(status, transaction_at)`, `(type, status, transaction_at)`, `category_id`, `source_account_id`, `destination_account_id`. Cegah submit ganda dengan token idempotensi atau mekanisme setara; kode unik saja tidak mencegah dua transaksi identik dengan kode berbeda. Pembatalan, edit, dan audit dilakukan atomik. Jangan hard delete transaksi yang pernah masuk laporan.

### F. `opening_balances`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| effective_at | DATETIME | NN, UQ |
| amount | DEC | NN, saldo awal tulis |
| description | TEXT | NULL |
| created_at, updated_at | TIMESTAMP | Laravel |

Pada v1 gunakan tepat satu saldo awal dasar yang berlaku, dibuat melalui service terkontrol. Jangan membuat saldo awal baru setiap minggu. Koreksi saldo awal harus diaudit dan menandai seluruh laporan terdampak. Tolak transaksi sebelum waktu efektif kecuali melalui prosedur migrasi/koreksi yang disepakati.

### G. `cash_denominations`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| name | VARCHAR(100) | NN |
| denominations | JSON | Array nominal pecahan |
| sort_order | INT | default 0 |
| is_active | BOOLEAN | default true |
| created_at, updated_at | TIMESTAMP | Laravel |

Seed: besar `[50000,100000]`, sedang `[5000,10000,20000]`, kecil `[1000,2000]`. Uang luar disimpan terpisah pada versi laporan. Validasi kelompok pecahan tidak saling tumpang tindih.

### H. `weekly_reports`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| report_code | VARCHAR(50) | NN, UQ |
| report_date | DATE | NN, UQ, tanggal Jumat WIB |
| period_start_at | DATETIME | NN |
| period_end_at | DATETIME | NN |
| needs_revision | BOOLEAN | default false |
| created_at, updated_at | TIMESTAMP | Laravel |

`period_start_at < period_end_at`; periode tidak tumpang tindih dan berurutan. Validasi lintas baris dilakukan di service dengan transaksi/locking. Batas periode yang sudah digunakan laporan tidak diganti tanpa prosedur revisi.

### I. `weekly_report_versions`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| weekly_report_id | BIGINT | FK weekly_reports, NN |
| version_number | INT UNSIGNED | NN, mulai 1 |
| counted_at | DATETIME | wajib saat final |
| opening_book_balance | DEC | saldo tulis minggu lalu |
| friday_income | DEC | infaq Jumat |
| activity_income | DEC | infaq kegiatan |
| qris_income | DEC | infaq QRIS |
| other_income | DEC | pemasukan lain |
| total_infaq | DEC | infaq tulis |
| total_income | DEC | seluruh pemasukan |
| total_expense | DEC | pengeluaran |
| outside_cash | DEC | uang luar |
| total_cash | DEC | cash total |
| total_bank_balance | DEC | rekening disesuaikan |
| actual_balance | DEC | saldo aktual |
| closing_book_balance | DEC | saldo tulis akhir |
| difference | DEC | plus/minus, signed |
| discrepancy_notes | TEXT | NULL |
| revision_reason | TEXT | NULL, wajib versi revisi |
| status | ENUM | draft, final, superseded |
| created_by | BIGINT | FK users, NN |
| finalized_at | TIMESTAMP | NULL jika draft |
| created_at, updated_at | TIMESTAMP | Laravel |

Constraint UQ `(weekly_report_id, version_number)`. Maksimal satu final aktif per laporan; implementasikan dengan locking row parent dan constraint unique tambahan jika didukung (misalnya generated nullable column yang berisi `weekly_report_id` hanya jika status = final, unique pada kolom tersebut). MySQL memperbolehkan beberapa NULL dalam unique index. Jangan menambah unique `(weekly_report_id,status)` karena banyak versi superseded diperbolehkan. Maksimal satu draft terbuka sebagai kebijakan service usulan. Semua hasil dihitung di server, tidak menerima total kiriman client sebagai sumber kebenaran. Versi final/superseded immutable untuk isi nominal dan rincian.

### J. `weekly_report_items`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| weekly_report_version_id | BIGINT | FK weekly_report_versions, NN |
| transaction_id | BIGINT | FK transactions, NN |
| transaction_at | DATETIME | snapshot |
| transaction_type | VARCHAR(20) | snapshot |
| category_name | VARCHAR(100) | snapshot, NULL untuk transfer |
| report_group | VARCHAR(30) | snapshot, NULL untuk transfer |
| title | VARCHAR(255) | snapshot |
| amount | DEC | snapshot |
| source_account_name | VARCHAR(100) | snapshot, NULL sesuai type |
| destination_account_name | VARCHAR(100) | snapshot, NULL sesuai type |
| payment_method_name | VARCHAR(100) | snapshot, NULL jika tidak relevan |
| description | TEXT | snapshot, NULL |
| created_at | TIMESTAMP | immutable |

UQ `(weekly_report_version_id, transaction_id)`. Nama sumber/tujuan/metode dan keterangan ditambahkan sebagai usulan teknis agar detail export versi lama tidak mengambil data master terkini. Transfer jika ditampilkan hanya sebagai informasi, tidak masuk total pemasukan/pengeluaran.

### K. `cash_counts`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| weekly_report_version_id | BIGINT | FK weekly_report_versions |
| cash_denomination_id | BIGINT | FK cash_denominations |
| denomination_name | VARCHAR(100) | snapshot |
| denominations_snapshot | JSON | snapshot pecahan |
| amount | DEC | >= 0, NN |
| notes | TEXT | NULL |
| created_at, updated_at | TIMESTAMP | Laravel |

UQ `(weekly_report_version_id, cash_denomination_id)`. Sebelum finalisasi, semua kelompok yang dipakai wajib memiliki input eksplisit (nol diperbolehkan, berbeda dengan belum diisi).

### L. `bank_counts`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| weekly_report_version_id | BIGINT | FK weekly_report_versions |
| fund_account_id | BIGINT | FK fund_accounts |
| account_name | VARCHAR(100) | snapshot nama rekening |
| recorded_balance | DEC | saldo pemeriksaan |
| adjusted_balance | DEC | hasil kalkulasi |
| notes | TEXT | NULL |
| created_at, updated_at | TIMESTAMP | Laravel |

UQ `(weekly_report_version_id, fund_account_id)`. Rekening yang dimasukkan harus sesuai aturan cakupan saldo aktual; `clearing` belum otomatis masuk sampai dikonfirmasi. Nama rekening disalin agar versi lama konsisten.

### M. `bank_adjustments`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| bank_count_id | BIGINT | FK bank_counts |
| type | ENUM | addition, deduction |
| amount | DEC | NN, > 0 |
| description | TEXT | NN, alasan |
| created_at, updated_at | TIMESTAMP | Laravel |

Satu pemeriksaan rekening dapat memiliki 0 atau lebih penyesuaian.

### N. `settings`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| key | VARCHAR(100) | NN, UQ |
| value | TEXT | nilai tervalidasi |
| created_at, updated_at | TIMESTAMP | Laravel |

Key: mosque_name, mosque_address, timezone, currency, report_day, period_cutoff_time. Jam cutoff belum ditentukan. Jangan menyimpan secret dalam pengaturan biasa; gunakan konfigurasi environment. Perubahan aturan yang memengaruhi pembukuan perlu audit dan berlaku prospektif.

### O. `audit_logs`

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| user_id | BIGINT | FK users, NN untuk aktivitas administrator |
| action | VARCHAR(50) | NN |
| auditable_type | VARCHAR(100) | NN |
| auditable_id | BIGINT | ID objek; NULL untuk event sistem umum |
| old_values | JSON | NULL |
| new_values | JSON | NULL |
| description | TEXT | NULL |
| ip_address | VARCHAR(45) | NULL, privat |
| created_at | TIMESTAMP | append-only |

Index `(auditable_type, auditable_id, created_at)`, `(user_id, created_at)`. Jangan sediakan edit/hapus biasa. Password, token dan data rahasia tidak masuk payload audit. Backup/restore harus mempertimbangkan riwayat audit sebelum restore; simpan bukti aktivitas penting di lokasi terpisah bila diperlukan. Jika menggunakan package activity log, sesuaikan nama dan mapping tabel (jangan menduplikasi audit tanpa alasan).

### P. `transaction_attachments` (opsional)

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| transaction_id | BIGINT | FK transactions |
| file_name | VARCHAR(255) | nama asli |
| file_path | VARCHAR(255) | private storage |
| mime_type | VARCHAR(100) | validasi tipe |
| file_size | BIGINT | ukuran byte |
| created_at | TIMESTAMP | Laravel |

Gunakan nama file penyimpanan aman, validasi ukuran dan MIME, autentikasi pada unduhan. File tidak ditempatkan pada public disk terbuka.

### Q. `legacy_reconciliations` (opsional)

| Field | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT | PK |
| report_date | DATE | NN, UQ |
| difference | DEC | NN, signed |
| notes | TEXT | NULL |
| created_at, updated_at | TIMESTAMP | Laravel |

Untuk catatan selisih historis tanpa data lengkap. Jangan membuat saldo/transaksi fiktif agar bisa mengisi laporan lama. Tampilkan label data historis; jika tanggal yang sama memiliki laporan lengkap final, gunakan versi final untuk grafik dan hindari duplikasi.

## 5.5 ERD rinci modul Jumat

```mermaid
erDiagram
    WEEKLY_REPORTS ||--o{ WEEKLY_REPORT_VERSIONS : has
    WEEKLY_REPORT_VERSIONS ||--o{ WEEKLY_REPORT_ITEMS : includes
    TRANSACTIONS ||--o{ WEEKLY_REPORT_ITEMS : references
    WEEKLY_REPORT_VERSIONS ||--o{ CASH_COUNTS : contains
    CASH_DENOMINATIONS ||--o{ CASH_COUNTS : groups
    WEEKLY_REPORT_VERSIONS ||--o{ BANK_COUNTS : contains
    FUND_ACCOUNTS ||--o{ BANK_COUNTS : identifies
    BANK_COUNTS ||--o{ BANK_ADJUSTMENTS : has
    WEEKLY_REPORTS {
        bigint id PK
        varchar report_code UK
        date report_date UK
        datetime period_start_at
        datetime period_end_at
        boolean needs_revision
    }
    WEEKLY_REPORT_VERSIONS {
        bigint id PK
        bigint weekly_report_id FK
        int version_number
        datetime counted_at
        decimal opening_book_balance
        decimal total_income
        decimal total_expense
        decimal total_cash
        decimal total_bank_balance
        decimal actual_balance
        decimal closing_book_balance
        decimal difference
        enum status
    }
    WEEKLY_REPORT_ITEMS {
        bigint id PK
        bigint weekly_report_version_id FK
        bigint transaction_id FK
        varchar transaction_type
        varchar category_name
        decimal amount
    }
    TRANSACTIONS {
        bigint id PK
        bigint category_id FK
        datetime transaction_at
        enum type
        decimal amount
        enum status
    }
    CASH_COUNTS {
        bigint id PK
        bigint weekly_report_version_id FK
        bigint cash_denomination_id FK
        decimal amount
    }
    CASH_DENOMINATIONS {
        bigint id PK
        varchar name
        json denominations
    }
    BANK_COUNTS {
        bigint id PK
        bigint weekly_report_version_id FK
        bigint fund_account_id FK
        decimal recorded_balance
        decimal adjusted_balance
    }
    BANK_ADJUSTMENTS {
        bigint id PK
        bigint bank_count_id FK
        enum type
        decimal amount
        text description
    }
    FUND_ACCOUNTS {
        bigint id PK
        varchar name
        enum type
    }
```

Diagram ini menampilkan field utama; data dictionary 5.4 menjadi rujukan kolom lengkap.

## 5.6 Relasi Eloquent dan urutan migration

| Model | Relasi utama |
|---|---|
| User | hasMany Transaction, WeeklyReportVersion, AuditLog |
| TransactionCategory | hasMany Transaction |
| FundAccount | hasMany transaksi sumber, transaksi tujuan, BankCount |
| PaymentMethod | hasMany Transaction |
| Transaction | belongsTo kategori, akun sumber/tujuan, metode, user; hasMany snapshot dan lampiran |
| WeeklyReport | hasMany versions; query current final dan draft |
| WeeklyReportVersion | belongsTo report, user; hasMany items, cashCounts, bankCounts |
| WeeklyReportItem | belongsTo version dan transaction |
| CashCount | belongsTo version dan denomination |
| BankCount | belongsTo version dan fundAccount; hasMany adjustments |
| BankAdjustment | belongsTo bankCount |
| AuditLog | belongsTo user; referensi polymorphic objek |

Urutan: users → kategori, akun, metode, pecahan, saldo awal, settings → transactions → weekly_reports → weekly_report_versions → weekly_report_items, cash_counts, bank_counts → bank_adjustments → audit_logs → tabel opsional. Gunakan RESTRICT pada FK historis dan nonaktifkan master, bukan menghapusnya. Semua data versi final dilindungi dari perubahan lewat policy/service, termasuk child rows.

## 5.7 Service Layer dan indeks agregasi

| Service usulan | Tanggung jawab |
|---|---|
| TransactionService | Validasi type/kategori/akun, create/update/cancel, audit, deteksi dampak |
| FinancialService | Saldo awal, query ledger aktif, agregasi income/expense |
| ReconciliationService | Cash, rekening disesuaikan, saldo aktual, selisih |
| WeeklyReportService | Draft, snapshot, finalisasi, revisi, locking |
| ReportService | Mingguan, bulanan, tahunan, data dashboard |
| ExportService | Excel, PDF, cetak, teks WhatsApp |
| BackupService | Backup/restore, verifikasi, audit |

Agregasi ledger menggunakan range `transaction_at >= start AND transaction_at < end` dan `status = active`. Saldo awal menggunakan transaksi sebelum batas awal, sejak saldo awal efektif. Jangan menerapkan fungsi tanggal pada kolom berindeks jika query range lebih efisien. Pada finalisasi, koordinasikan locking dengan operasi transaksi agar data yang disetujui sama dengan snapshot yang ditulis; jika data berubah sejak preview, minta review ulang.

## 5.8 Integritas dan keputusan desain

- FK, unique, check constraint yang didukung MySQL, plus validasi service. Validasi lintas tabel dan lintas periode tidak cukup dengan CHECK satu baris.
- Satu final aktif per minggu, versi lama tetap dapat dibaca.
- Snapshot transaksi, label master dan kelompok pecahan diperlukan untuk reproduksi laporan.
- Tidak diperlukan `monthly_reports`, `yearly_reports`, maupun `spreadsheet_sync_logs`.
- Saldo aktual belum tersedia tidak boleh dianggap nol. Jangan finalisasi sampai semua input pemeriksaan lengkap.
- Rancangan menambah beberapa kolom snapshot dibanding jawaban awal untuk menjaga laporan historis; keputusan teknis ini masih dapat disederhanakan bila kebutuhan revisi berbeda.
