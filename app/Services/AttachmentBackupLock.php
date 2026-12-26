<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Prevents attachment metadata and files changing while a database/archive snapshot is built. */
class AttachmentBackupLock
{
    public function run(callable $callback, ?string $connectionName = null): mixed
    {
        $connection = DB::connection($connectionName);
        $mysql = $connection->getDriverName() === 'mysql';
        if ($mysql && (int) $connection->selectOne('SELECT GET_LOCK(?, 10) AS acquired', ['masjid_attachment_backup_v1'])->acquired !== 1) {
            throw new RuntimeException('Bukti transaksi sedang diproses. Coba lagi.');
        }
        try {
            return $callback();
        } finally {
            if ($mysql) {
                $connection->select('SELECT RELEASE_LOCK(?)', ['masjid_attachment_backup_v1']);
            }
        }
    }
}
