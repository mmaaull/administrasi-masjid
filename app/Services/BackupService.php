<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use ZipArchive;

class BackupService
{
    private const FILE_PATTERN = '/\Abackup-\d{8}T\d{6}Z-[a-f0-9]{16}\.zip\z/';

    public function readiness(): array
    {
        try {
            $this->directory();
            $this->binary('mysqldump_binary');
            if (DB::connection()->getDriverName() !== 'mysql') {
                throw new RuntimeException('Backup hanya tersedia untuk koneksi MySQL.');
            }

            return ['ready' => true, 'message' => 'Direktori privat dan mysqldump siap.'];
        } catch (RuntimeException $exception) {
            return ['ready' => false, 'message' => $exception->getMessage()];
        }
    }

    public function create(?string $connectionName = null, bool $allowEmpty = false): array
    {
        $directory = $this->directory();
        $binary = $this->binary('mysqldump_binary');
        $connection = DB::connection($connectionName);
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('Backup hanya tersedia untuk MySQL.');
        }
        $database = (string) $connection->selectOne('SELECT DATABASE() AS name')->name;
        if (! preg_match('/\A[a-zA-Z0-9_]+\z/', $database)) {
            throw new RuntimeException('Nama database tidak memenuhi syarat backup.');
        }
        $this->assertTablesOnly($connectionName, $database);
        $tables = $this->tableNames($connectionName, $database);
        if (! $allowEmpty && (! in_array('users', $tables, true) || ! in_array('migrations', $tables, true))) {
            throw new RuntimeException('Schema aplikasi belum lengkap untuk backup.');
        }
        $stamp = now('UTC')->format('Ymd\THis\Z');
        $id = 'backup-'.$stamp.'-'.bin2hex(random_bytes(8)).'.zip';
        $sqlPath = $directory.DIRECTORY_SEPARATOR.$id.'.sql.part';
        $zipPath = $directory.DIRECTORY_SEPARATOR.$id.'.part';
        $finalPath = $directory.DIRECTORY_SEPARATOR.$id;
        $handle = @fopen($sqlPath, 'x+b');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuat file kerja backup di direktori privat.');
        }
        try {
            $config = $connection->getConfig();
            $args = [$binary, '--single-transaction', '--quick', '--skip-lock-tables',
                '--skip-add-drop-table', '--skip-triggers', '--no-create-db', '--hex-blob',
                '--set-gtid-purged=OFF', '--default-character-set=utf8mb4',
                '--host='.$config['host'], '--port='.(string) $config['port'],
                '--user='.$config['username'], $database];
            $process = new Process($args, null, ['MYSQL_PWD' => (string) ($config['password'] ?? '')]);
            $process->setTimeout(600)->disableOutput();
            $writeFailed = false;
            $process->run(function ($type, $buffer) use ($handle, &$writeFailed) {
                if ($type === Process::OUT && fwrite($handle, $buffer) !== strlen($buffer)) {
                    $writeFailed = true;
                }
            });
            fflush($handle);
            if (! $process->isSuccessful() || $writeFailed || filesize($sqlPath) === 0) {
                throw new RuntimeException('mysqldump gagal atau hasilnya tidak lengkap.');
            }
            if (filesize($sqlPath) > (int) config('backup.max_sql_bytes')) {
                throw new RuntimeException('SQL backup melebihi batas ukuran yang dikonfigurasi.');
            }
            $hash = hash_file('sha256', $sqlPath);
            $manifest = [
                'format_version' => 1, 'driver' => 'mysql', 'database' => $database,
                'created_at_utc' => now('UTC')->toIso8601String(),
                'sql_sha256' => $hash, 'sql_size' => filesize($sqlPath), 'tables' => $tables,
            ];
            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Arsip backup tidak dapat dibuat.');
            }
            try {
                if (! $zip->addFile($sqlPath, 'database.sql')
                    || ! $zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR))) {
                    throw new RuntimeException('Isi arsip backup tidak dapat ditulis.');
                }
            } finally {
                $zip->close();
            }
            $this->inspectPath($zipPath);
            if (! rename($zipPath, $finalPath)) {
                throw new RuntimeException('Arsip backup tidak dapat dipindahkan ke nama final.');
            }

            return ['id' => $id, 'size' => filesize($finalPath), 'sha256' => $hash, 'database' => $database];
        } finally {
            fclose($handle);
            if (is_file($sqlPath)) {
                unlink($sqlPath);
            }
            if (is_file($zipPath)) {
                unlink($zipPath);
            }
        }
    }

    public function all(): array
    {
        try {
            $directory = $this->directory();
        } catch (RuntimeException) {
            return [];
        }
        $entries = [];
        foreach (scandir($directory) ?: [] as $name) {
            if (! preg_match(self::FILE_PATTERN, $name)) {
                continue;
            }
            $path = $directory.DIRECTORY_SEPARATOR.$name;
            if (is_file($path) && ! is_link($path)) {
                $entries[] = ['id' => $name, 'size' => filesize($path), 'created_utc' => substr($name, 7, 8).' '.substr($name, 16, 6).' UTC'];
            }
        }
        usort($entries, fn ($a, $b) => strcmp($b['id'], $a['id']));

        return $entries;
    }

    public function inspect(string $id): array
    {
        return $this->inspectPath($this->path($id));
    }

    public function inspectUploaded(string $path): array
    {
        return $this->inspectPath($path);
    }

    public function downloadPath(string $id): string
    {
        $path = $this->path($id);
        $this->inspectPath($path);

        return $path;
    }

    /** Only for a separate, empty MySQL test database. Never callable for the application database. */
    public function restoreToIsolatedTest(string $id, string $targetConnection): array
    {
        if (! app()->environment('testing')) {
            throw new RuntimeException('Restore database aplikasi dinonaktifkan.');
        }
        $source = DB::connection();
        if ($source->getDriverName() !== 'mysql') {
            throw new RuntimeException('Restore uji memerlukan sumber MySQL terpisah.');
        }
        $target = DB::connection($targetConnection);
        $targetName = (string) $target->selectOne('SELECT DATABASE() AS name')->name;
        $sourceName = (string) $source->selectOne('SELECT DATABASE() AS name')->name;
        if ($target->getDriverName() !== 'mysql' || ! preg_match('/\A[a-zA-Z0-9_]+_restore_test\z/', $targetName)
            || $targetName === $sourceName || $this->tableNames($targetConnection, $targetName) !== []) {
            throw new RuntimeException('Target restore harus database MySQL uji terpisah dan kosong.');
        }
        $manifest = $this->inspect($id);
        $preRestore = $this->create($targetConnection, true);
        $zip = new ZipArchive;
        $zip->open($this->path($id));
        $stream = $zip->getStream('database.sql');
        if (! is_resource($stream)) {
            $zip->close();
            throw new RuntimeException('SQL backup tidak dapat dibaca.');
        }
        try {
            $config = $target->getConfig();
            $process = new Process([$this->binary('mysql_binary'), '--default-character-set=utf8mb4',
                '--host='.$config['host'], '--port='.(string) $config['port'],
                '--user='.$config['username'], $targetName], null, ['MYSQL_PWD' => (string) ($config['password'] ?? '')]);
            $process->setTimeout(600)->setInput($stream)->disableOutput();
            $process->run();
            if (! $process->isSuccessful()) {
                throw new RuntimeException('Restore ke database uji gagal. Periksa backup sebelum target digunakan lagi.');
            }
        } finally {
            fclose($stream);
            $zip->close();
        }
        $restoredTables = $this->tableNames($targetConnection, $targetName);
        if ($restoredTables !== $manifest['tables']) {
            throw new RuntimeException('Restore uji selesai tetapi daftar tabel tidak cocok dengan manifest. Target harus diperiksa.');
        }

        return ['source_database' => $manifest['database'], 'target_database' => $targetName,
            'pre_restore_backup' => $preRestore['id'], 'restored_tables' => count($restoredTables)];
    }

    private function inspectPath(string $path): array
    {
        if (! is_file($path) || is_link($path)) {
            throw new RuntimeException('Arsip backup tidak ditemukan.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Format ZIP backup tidak valid.');
        }
        try {
            if ($zip->numFiles !== 2 || $zip->locateName('database.sql') === false || $zip->locateName('manifest.json') === false) {
                throw new RuntimeException('Arsip backup harus berisi hanya database.sql dan manifest.json.');
            }
            $sqlStat = $zip->statName('database.sql');
            if ($sqlStat === false || $sqlStat['size'] > (int) config('backup.max_sql_bytes')) {
                throw new RuntimeException('SQL backup melebihi batas ukuran yang dikonfigurasi.');
            }
            $json = $zip->getFromName('manifest.json', 65536);
            $manifest = is_string($json) ? json_decode($json, true) : null;
            if (! is_array($manifest) || ($manifest['format_version'] ?? null) !== 1
                || ($manifest['driver'] ?? null) !== 'mysql'
                || ! preg_match('/\A[a-f0-9]{64}\z/', $manifest['sql_sha256'] ?? '')
                || ! preg_match('/\A[a-zA-Z0-9_]+\z/', $manifest['database'] ?? '')
                || ! is_string($manifest['created_at_utc'] ?? null)
                || ! preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|\+00:00)\z/', $manifest['created_at_utc'])
                || ! is_int($manifest['sql_size'] ?? null) || $manifest['sql_size'] <= 0
                || ! is_array($manifest['tables'] ?? null)
                || count(array_filter($manifest['tables'], fn ($name) => ! is_string($name) || ! preg_match('/\A[a-zA-Z0-9_]+\z/', $name))) !== 0) {
                throw new RuntimeException('Manifest backup tidak valid.');
            }
            $stream = $zip->getStream('database.sql');
            if (! is_resource($stream)) {
                throw new RuntimeException('SQL backup tidak dapat dibaca.');
            }
            try {
                $hash = hash_init('sha256');
                $prefix = fread($stream, 32);
                if ($prefix === false || ! str_starts_with($prefix, '-- MySQL dump')) {
                    throw new RuntimeException('Format SQL mysqldump tidak dikenal.');
                }
                $size = strlen($prefix);
                hash_update($hash, $prefix);
                while (! feof($stream)) {
                    $chunk = fread($stream, 65536);
                    if ($chunk === false) {
                        throw new RuntimeException('SQL backup rusak.');
                    }
                    $size += strlen($chunk);
                    hash_update($hash, $chunk);
                }
                if ($size !== $manifest['sql_size'] || ! hash_equals($manifest['sql_sha256'], hash_final($hash))) {
                    throw new RuntimeException('Checksum backup tidak cocok.');
                }
            } finally {
                fclose($stream);
            }

            return $manifest;
        } finally {
            $zip->close();
        }
    }

    private function path(string $id): string
    {
        if (! preg_match(self::FILE_PATTERN, $id)) {
            throw new RuntimeException('ID backup tidak valid.');
        }
        $path = $this->directory().DIRECTORY_SEPARATOR.$id;
        if (! is_file($path) || is_link($path)) {
            throw new RuntimeException('Arsip backup tidak ditemukan.');
        }

        return $path;
    }

    private function directory(): string
    {
        $raw = config('backup.directory');
        $directory = is_string($raw) && $raw !== '' ? realpath($raw) : false;
        if ($directory === false || ! is_dir($directory) || ! is_writable($directory)) {
            throw new RuntimeException('Direktori backup privat di luar project belum dikonfigurasi atau tidak dapat ditulis.');
        }
        $base = strtolower(str_replace('\\', '/', realpath(base_path())));
        $normalized = strtolower(str_replace('\\', '/', $directory));
        if ($normalized === $base || str_starts_with($normalized, $base.'/')) {
            throw new RuntimeException('Direktori backup harus berada di luar project.');
        }

        return $directory;
    }

    private function binary(string $key): string
    {
        $configured = config('backup.'.$key);
        if (! is_string($configured) || $configured === '') {
            throw new RuntimeException('Path tool MySQL backup/restore belum dikonfigurasi.');
        }
        $path = str_contains($configured, '/') || str_contains($configured, '\\')
            ? realpath($configured) : (new ExecutableFinder)->find($configured);
        if ($path === false || $path === null || ! is_file($path)) {
            throw new RuntimeException('Tool MySQL backup/restore tidak ditemukan.');
        }

        return $path;
    }

    private function assertTablesOnly(?string $connectionName, string $database): void
    {
        $connection = DB::connection($connectionName);
        foreach (['VIEWS' => 'information_schema.views', 'TRIGGERS' => 'information_schema.triggers',
            'ROUTINES' => 'information_schema.routines', 'EVENTS' => 'information_schema.events'] as $label => $table) {
            $column = match ($label) {
                'VIEWS' => 'TABLE_SCHEMA', 'TRIGGERS' => 'TRIGGER_SCHEMA',
                'ROUTINES' => 'ROUTINE_SCHEMA', default => 'EVENT_SCHEMA',
            };
            if ((int) $connection->selectOne("SELECT COUNT(*) AS total FROM $table WHERE $column = ?", [$database])->total !== 0) {
                throw new RuntimeException('Database memiliki view, trigger, routine atau event yang belum didukung backup ini.');
            }
        }
    }

    private function tableNames(?string $connectionName, string $database): array
    {
        $rows = DB::connection($connectionName)->select(
            'SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ? ORDER BY TABLE_NAME',
            [$database, 'BASE TABLE'],
        );

        return array_map(fn ($row) => $row->name, $rows);
    }
}
