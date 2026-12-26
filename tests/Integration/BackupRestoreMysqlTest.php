<?php

namespace Tests\Integration;

use App\Services\BackupService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

/** Run explicitly once on the isolated Stage 03 source and a new Stage 16 restore target. */
class BackupRestoreMysqlTest extends TestCase
{
    public function test_mysql_backup_and_restore_into_new_empty_test_database(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $sourceName = 'administrasi_masjid_stage03_test';
        $targetName = 'administrasi_masjid_stage16_restore_test';
        config(['database.connections.stage16_source' => array_replace(config('database.connections.mysql'), [
            'database' => $sourceName, 'url' => null,
        ])]);
        DB::purge('stage16_source');
        DB::setDefaultConnection('stage16_source');
        $source = DB::connection();
        $this->assertSame('mysql', $source->getDriverName());
        $this->assertSame($sourceName, $source->selectOne('SELECT DATABASE() AS name')->name);
        foreach (['users', 'migrations', 'transactions', 'weekly_report_versions'] as $table) {
            $this->assertTrue($source->getSchemaBuilder()->hasTable($table));
        }
        $exists = $source->selectOne('SELECT SCHEMA_NAME AS name FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$targetName]);
        if (! $exists) {
            $source->statement('CREATE DATABASE `administrasi_masjid_stage16_restore_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');
        }
        config(['database.connections.stage16_target' => array_replace(config('database.connections.mysql'), [
            'database' => $targetName, 'url' => null,
        ])]);
        DB::purge('stage16_target');
        $target = DB::connection('stage16_target');
        $this->assertSame($targetName, $target->selectOne('SELECT DATABASE() AS name')->name);
        $targetTableCount = (int) $target->selectOne('SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?', [$targetName, 'BASE TABLE'])->total;

        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'masjid-stage16-'.bin2hex(random_bytes(6));
        mkdir($directory, 0700);
        config(['backup.directory' => $directory,
            'backup.mysqldump_binary' => 'C:\\laragon\\bin\\mysql\\mysql-8.4.3-winx64\\bin\\mysqldump.exe',
            'backup.mysql_binary' => 'C:\\laragon\\bin\\mysql\\mysql-8.4.3-winx64\\bin\\mysql.exe',
        ]);
        try {
            $service = app(BackupService::class);
            $backup = $service->create();
            $manifest = $service->inspect($backup['id']);
            $this->assertSame($sourceName, $manifest['database']);
            $this->assertNotEmpty($manifest['tables']);
            $zip = new ZipArchive;
            $zip->open($directory.DIRECTORY_SEPARATOR.$backup['id']);
            $sql = $zip->getFromName('database.sql');
            $zip->close();
            $this->assertStringNotContainsString('DROP TABLE', $sql);
            if ($targetTableCount === 0) {
                $restored = $service->restoreToIsolatedTest($backup['id'], 'stage16_target');
                $this->assertSame($targetName, $restored['target_database']);
                $this->assertGreaterThan(0, $restored['restored_tables']);
                $this->assertFileExists($directory.DIRECTORY_SEPARATOR.$restored['pre_restore_backup']);
            } else {
                $this->assertSame(count($manifest['tables']), $targetTableCount,
                    'Target uji yang sudah berisi hasil restore tidak boleh diubah lagi.');
            }
            foreach ($manifest['tables'] as $table) {
                $this->assertSame($source->table($table)->count(), $target->table($table)->count(), $table);
                $sourceRows = $source->table($table)->get()->map(fn ($row) => json_encode((array) $row))->sort()->values()->all();
                $targetRows = $target->table($table)->get()->map(fn ($row) => json_encode((array) $row))->sort()->values()->all();
                $this->assertSame(hash('sha256', json_encode($sourceRows)), hash('sha256', json_encode($targetRows)), $table);
            }
        } finally {
            foreach (scandir($directory) ?: [] as $name) {
                if ($name !== '.' && $name !== '..') {
                    unlink($directory.DIRECTORY_SEPARATOR.$name);
                }
            }
            rmdir($directory);
            DB::setDefaultConnection('sqlite');
            DB::purge('stage16_source');
            DB::purge('stage16_target');
        }
    }
}
