<?php

namespace App\Support;

final class AuditLabels
{
    public static function entity(string $type): string
    {
        return match (class_basename($type)) {
            'Transaction' => 'Transaksi',
            'TransactionCategory' => 'Kategori transaksi',
            'FundAccount' => 'Akun dana',
            'PaymentMethod' => 'Metode pembayaran',
            'CashDenomination' => 'Kelompok pecahan',
            'OpeningBalance' => 'Saldo awal',
            'Setting' => 'Pengaturan',
            'WeeklyReport' => 'Laporan mingguan',
            'WeeklyReportVersion' => 'Versi laporan',
            'BackupArchive' => 'Arsip backup',
            'TransactionAttachment' => 'Bukti transaksi',
            'LegacyReconciliation' => 'Selisih historis',
            default => class_basename($type),
        };
    }

    public static function action(string $action): string
    {
        return match ($action) {
            'created' => 'Dibuat',
            'updated' => 'Diubah',
            'cancelled' => 'Dibatalkan',
            'status_changed' => 'Status diubah',
            'backup_created' => 'Backup dibuat',
            'backup_failed' => 'Backup gagal',
            'backup_verified' => 'Backup diverifikasi',
            'backup_verify_failed' => 'Verifikasi backup gagal',
            'backup_downloaded' => 'Backup diunduh',
            'backup_download_failed' => 'Unduh backup gagal',
            'restore_preflight' => 'Arsip restore diperiksa',
            'restore_preflight_failed' => 'Pemeriksaan arsip restore gagal',
            'attachment_uploaded' => 'Bukti diunggah',
            'legacy_imported' => 'Selisih historis diimpor',
            'transactions_imported' => 'Transaksi historis diimpor',
            default => $action,
        };
    }
}
