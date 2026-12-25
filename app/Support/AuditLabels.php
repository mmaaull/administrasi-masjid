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
            default => $action,
        };
    }
}
