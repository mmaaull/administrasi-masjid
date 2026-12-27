<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    private string $backupDir;

    protected function setUp(): void
    {
        parent::setUp();
        $db = DB::connection();
        if (! app()->environment('testing') || $db->getDriverName() !== 'sqlite'
            || $db->getDatabaseName() !== ':memory:' || $db->selectOne('PRAGMA database_list')->file !== '') {
            throw new RuntimeException('Database test harus SQLite dalam memori.');
        }
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->withoutVite();
        $this->backupDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'masjid-backup-test-'.bin2hex(random_bytes(6));
        mkdir($this->backupDir, 0700);
        config(['backup.directory' => $this->backupDir, 'backup.mysqldump_binary' => null]);
    }

    protected function tearDown(): void
    {
        foreach (scandir($this->backupDir) ?: [] as $name) {
            if ($name !== '.' && $name !== '..') {
                unlink($this->backupDir.DIRECTORY_SEPARATOR.$name);
            }
        }
        rmdir($this->backupDir);
        parent::tearDown();
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['is_active' => true]);
        $this->actingAs($admin);

        return $admin;
    }

    private function archive(string $sql = '-- MySQL dump test'): string
    {
        $id = 'backup-20300101T000000Z-abcdef0123456789.zip';
        $manifest = [
            'format_version' => 1, 'driver' => 'mysql', 'database' => 'synthetic_test',
            'created_at_utc' => '2030-01-01T00:00:00+00:00',
            'sql_sha256' => hash('sha256', '-- MySQL dump test'),
            'sql_size' => strlen('-- MySQL dump test'), 'tables' => ['users'],
        ];
        $zip = new ZipArchive;
        $zip->open($this->backupDir.DIRECTORY_SEPARATOR.$id, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('database.sql', $sql);
        $zip->addFromString('manifest.json', json_encode($manifest));
        $zip->close();

        return $id;
    }

    public function test_guest_wrong_password_and_unconfigured_backup_are_rejected_without_leaking_secrets(): void
    {
        $this->get(route('backup.index'))->assertRedirect(route('login'));
        $this->post(route('backup.create'))->assertRedirect(route('login'));
        $this->admin();
        $this->get(route('backup.index'))->assertOk()->assertSee('Restore database aplikasi dinonaktifkan')
            ->assertSee('Path tool MySQL backup/restore belum dikonfigurasi');
        $this->post(route('backup.create'), ['password' => 'salah', 'confirmation' => 'BUAT BACKUP'])
            ->assertSessionHasErrors('password');
        $this->assertSame(0, AuditLog::query()->count());
        $this->post(route('backup.create'), ['password' => 'password', 'confirmation' => 'BUAT BACKUP'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('backup_failed', AuditLog::query()->first()->action);
        $this->assertStringNotContainsString('password', json_encode(AuditLog::query()->first()->new_values));
        $this->assertSame([], app(BackupService::class)->all());
    }

    public function test_private_list_verify_download_upload_preflight_and_path_traversal(): void
    {
        $this->admin();
        $id = $this->archive();
        $service = app(BackupService::class);
        $this->assertSame([$id], array_column($service->all(), 'id'));
        $this->assertSame('synthetic_test', $service->inspect($id)['database']);
        $this->post(route('backup.verify', $id), ['password' => 'password', 'confirmation' => 'PERIKSA ARSIP'])
            ->assertRedirect()->assertSessionHas('status');
        $this->post(route('backup.download', $id), ['password' => 'password', 'confirmation' => 'UNDUH BACKUP'])
            ->assertOk()->assertDownload($id)->assertHeader('Content-Type', 'application/zip');
        $this->post(route('backup.download', $id), ['password' => 'salah', 'confirmation' => 'UNDUH BACKUP'])
            ->assertSessionHasErrors('password');
        $upload = UploadedFile::fake()->createWithContent('candidate.zip', file_get_contents($this->backupDir.DIRECTORY_SEPARATOR.$id));
        $this->post(route('backup.preflight'), ['password' => 'password', 'confirmation' => 'PERIKSA ARSIP', 'archive' => $upload])
            ->assertRedirect()->assertSessionHas('status');
        $this->assertSame(['backup_verified', 'backup_downloaded', 'restore_preflight'], AuditLog::query()->orderBy('id')->pluck('action')->all());
        $this->expectException(RuntimeException::class);
        $service->inspect('../.env');
    }

    public function test_corrupt_checksum_and_restore_to_application_connection_are_rejected(): void
    {
        $this->admin();
        $id = $this->archive('tampered');
        $this->post(route('backup.verify', $id), ['password' => 'password', 'confirmation' => 'PERIKSA ARSIP'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('backup_verify_failed', AuditLog::query()->first()->action);
        $this->expectException(RuntimeException::class);
        app(BackupService::class)->restoreToIsolatedTest($id, 'sqlite');
    }

    public function test_uploaded_non_zip_and_extra_archive_entries_are_rejected(): void
    {
        $this->admin();
        $invalid = UploadedFile::fake()->createWithContent('not-a-backup.zip', 'plain text');
        $this->post(route('backup.preflight'), ['password' => 'password', 'confirmation' => 'PERIKSA ARSIP', 'archive' => $invalid])
            ->assertRedirect()->assertSessionHas('error');
        $id = $this->archive();
        $zip = new ZipArchive;
        $zip->open($this->backupDir.DIRECTORY_SEPARATOR.$id);
        $zip->addFromString('../.env', 'fake');
        $zip->close();
        $this->post(route('backup.verify', $id), ['password' => 'password', 'confirmation' => 'PERIKSA ARSIP'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame(['restore_preflight_failed', 'backup_verify_failed'], AuditLog::query()->orderBy('id')->pluck('action')->all());
    }

    public function test_malformed_manifest_types_are_rejected_without_server_error(): void
    {
        $this->admin();
        $id = $this->archive();
        $path = $this->backupDir.DIRECTORY_SEPARATOR.$id;
        $zip = new ZipArchive;
        $zip->open($path);
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $manifest['sql_sha256'] = ['unexpected' => 'array'];
        $zip->addFromString('manifest.json', json_encode($manifest));
        $zip->close();
        $this->post(route('backup.verify', $id), ['password' => 'password', 'confirmation' => 'PERIKSA ARSIP'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('backup_verify_failed', AuditLog::query()->firstOrFail()->action);
    }
}
