<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class PendingOptionalMigrationTest extends TestCase
{
    public function test_existing_read_pages_remain_usable_before_optional_migration(): void
    {
        $db = DB::connection();
        if (! app()->environment('testing') || $db->getDriverName() !== 'sqlite'
            || $db->getDatabaseName() !== ':memory:' || $db->selectOne('PRAGMA database_list')->file !== '') {
            throw new RuntimeException('Database test harus SQLite dalam memori.');
        }
        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '0001_01_01_000001_create_cache_table.php',
            '0001_01_01_000002_create_jobs_table.php',
            '2026_12_24_000001_add_is_active_to_users_table.php',
            '2026_12_25_000001_create_financial_domain_tables.php',
            '2026_12_25_000002_add_expense_allocations.php',
        ] as $file) {
            $this->artisan('migrate', ['--path' => 'database/migrations/'.$file, '--force' => true])->assertSuccessful();
        }
        $this->assertFalse(Schema::hasTable('transaction_attachments'));
        $this->assertFalse(Schema::hasTable('legacy_reconciliations'));
        $this->withoutVite()->actingAs(User::factory()->create(['is_active' => true]));
        $transaction = Transaction::factory()->create();
        $this->get(route('difference.history'))->assertOk()->assertSee('Belum ada riwayat historis parsial');
        $this->get(route('transactions.history'))->assertOk();
        $this->get(route('imports.index'))->assertOk()->assertSee('Migration riwayat historis belum diterapkan');
        $this->get(route('attachments.index', $transaction))->assertStatus(503);
        $this->get(route('backup.index'))->assertOk();
    }
}
