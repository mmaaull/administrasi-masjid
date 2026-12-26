<?php

namespace Tests\Integration;

use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\BackupService;
use App\Services\OptionalAutomationService;
use App\Services\TransactionAttachmentService;
use App\Services\TransactionService;
use Database\Seeders\FinancialMasterSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class OptionalFeaturesMysqlTest extends TestCase
{
    public function test_optional_schema_private_evidence_and_backup_archive_on_isolated_mysql(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $name = 'administrasi_masjid_stage17_test';
        config(['database.connections.stage17_server' => array_replace(config('database.connections.mysql'), [
            'database' => 'administrasi_masjid_stage03_test', 'url' => null,
        ])]);
        $server = DB::connection('stage17_server');
        $this->assertSame('mysql', $server->getDriverName());
        if (! $server->selectOne('SELECT SCHEMA_NAME AS name FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$name])) {
            $server->statement('CREATE DATABASE `administrasi_masjid_stage17_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');
        }
        config(['database.connections.stage17_test' => array_replace(config('database.connections.mysql'), [
            'database' => $name, 'url' => null,
        ])]);
        DB::purge('stage17_test');
        DB::setDefaultConnection('stage17_test');
        $this->assertSame($name, DB::connection()->selectOne('SELECT DATABASE() AS name')->name);
        $this->artisan('migrate', ['--database' => 'stage17_test', '--force' => true])->assertSuccessful();
        foreach (['transaction_attachments', 'legacy_reconciliations', 'automation_runs'] as $table) {
            $this->assertTrue(DB::getSchemaBuilder()->hasTable($table));
        }
        $this->seed(FinancialMasterSeeder::class);
        Storage::fake('local');
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'masjid-stage17-'.bin2hex(random_bytes(6));
        mkdir($directory, 0700);
        config(['backup.directory' => $directory,
            'backup.mysqldump_binary' => 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe',
            'backup.mysql_binary' => 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe',
        ]);
        $user = null;
        $transaction = null;
        $attachment = null;
        $legacyId = null;
        $legacyDate = '2099-01-01';
        $automationRunStart = (int) (DB::table('automation_runs')->max('id') ?? 0);
        try {
            $user = User::factory()->create(['is_active' => true]);
            $transaction = app(TransactionService::class)->saveIncome([
                'token' => (string) str()->uuid(), 'transaction_at' => '2030-01-04T08:00',
                'category_id' => TransactionCategory::where('code', 'IN-01')->value('id'),
                'destination_account_id' => FundAccount::where('type', 'cash')->value('id'),
                'payment_method_id' => PaymentMethod::where('name', 'Cash')->value('id'),
                'title' => 'Data sintetis Tahap 17', 'amount' => '1.01',
            ], $user->id);
            $attachment = app(TransactionAttachmentService::class)->upload($transaction,
                UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"), $user->id);
            try {
                DB::table('transactions')->where('id', $transaction->id)->delete();
                $this->fail('FK bukti harus mencegah penghapusan transaksi yang direferensikan.');
            } catch (QueryException $exception) {
                $this->assertSame('23000', (string) $exception->getCode());
            }
            while (DB::table('legacy_reconciliations')->where('report_date', $legacyDate)->exists()) {
                $legacyDate = (new \DateTimeImmutable($legacyDate))->modify('+1 day')->format('Y-m-d');
            }
            $legacyId = DB::table('legacy_reconciliations')->insertGetId(['report_date' => $legacyDate, 'difference' => '-0.99', 'created_at' => now(), 'updated_at' => now()]);
            try {
                DB::table('legacy_reconciliations')->insert(['report_date' => $legacyDate, 'difference' => '1.00', 'created_at' => now(), 'updated_at' => now()]);
                $this->fail('Tanggal legacy yang sama harus ditolak oleh unique index MySQL.');
            } catch (QueryException $exception) {
                $this->assertSame('23000', (string) $exception->getCode());
            }
            $backup = app(BackupService::class)->create();
            $manifest = app(BackupService::class)->inspect($backup['id']);
            $this->assertSame(2, $manifest['format_version']);
            $this->assertCount(1, $manifest['attachments']);
            $this->assertSame($attachment->file_path, $manifest['attachments'][0]['path']);
            $zip = new ZipArchive;
            $zip->open($directory.DIRECTORY_SEPARATOR.$backup['id']);
            $this->assertNotFalse($zip->getFromName('attachments/'.$attachment->file_path));
            $this->assertStringContainsString($attachment->file_path, $zip->getFromName('database.sql'));
            $zip->addFromString('attachments/'.$attachment->file_path, 'tampered');
            $zip->close();
            try {
                app(BackupService::class)->inspect($backup['id']);
                $this->fail('Checksum file yang diubah harus ditolak.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('Bukti transaksi', $exception->getMessage());
            }
            config(['optional_automation.backup_approved' => true, 'optional_automation.backup_time_wib' => '02:00']);
            $scheduledId = app(OptionalAutomationService::class)->backup(app(BackupService::class));
            $this->assertSame($scheduledId, DB::table('automation_runs')->where('kind', 'backup')->where('status', 'success')->latest('id')->value('archive_id'));
            $this->assertCount(1, app(BackupService::class)->inspect($scheduledId)['attachments']);
            config(['backup.directory' => $directory.DIRECTORY_SEPARATOR.'missing']);
            try {
                app(OptionalAutomationService::class)->backup(app(BackupService::class));
                $this->fail('Kegagalan backup otomatis harus dicatat.');
            } catch (\RuntimeException $exception) {
                $this->assertSame('Backup otomatis gagal. Periksa penyimpanan privat dan tool MySQL.', $exception->getMessage());
            }
            $this->assertSame(1, DB::table('automation_runs')->where('kind', 'backup')->where('status', 'failed')->count());
        } finally {
            if ($legacyId) {
                DB::table('legacy_reconciliations')->where('id', $legacyId)->delete();
            }
            DB::table('automation_runs')->where('id', '>', $automationRunStart)->delete();
            if ($attachment) {
                DB::table('transaction_attachments')->where('id', $attachment->id)->delete();
                Storage::disk('local')->delete($attachment->file_path);
            }
            if ($transaction) {
                DB::table('audit_logs')->where('auditable_type', Transaction::class)->where('auditable_id', $transaction->id)->delete();
                DB::table('transactions')->where('id', $transaction->id)->delete();
            }
            if ($user) {
                DB::table('audit_logs')->where('user_id', $user->id)->delete();
                DB::table('users')->where('id', $user->id)->delete();
            }
            foreach (scandir($directory) ?: [] as $file) {
                if ($file !== '.' && $file !== '..') {
                    unlink($directory.DIRECTORY_SEPARATOR.$file);
                }
            }
            rmdir($directory);
            DB::setDefaultConnection('sqlite');
            DB::purge('stage17_test');
            DB::purge('stage17_server');
        }
    }
}
