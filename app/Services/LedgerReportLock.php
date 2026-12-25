<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Serializes ledger writes with a future report finalization on the same MySQL connection. */
class LedgerReportLock
{
    public const NAME = 'masjid_ledger_report_v1';

    public function run(callable $callback): mixed
    {
        $connection = DB::connection();
        $mysql = $connection->getDriverName() === 'mysql';
        if ($mysql && (int) $connection->selectOne('SELECT GET_LOCK(?, 10) AS acquired', [self::NAME])->acquired !== 1) {
            throw new RuntimeException('Pembukuan sedang diproses. Coba lagi.');
        }

        try {
            return $connection->transaction($callback);
        } finally {
            if ($mysql) {
                $connection->select('SELECT RELEASE_LOCK(?)', [self::NAME]);
            }
        }
    }
}
