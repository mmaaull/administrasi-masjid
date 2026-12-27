<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureActiveAdministrator;
use App\Http\Middleware\PreventPrivateCaching;
use App\Models\FundAccount;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class SecurityRegressionTest extends TestCase
{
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
    }

    public function test_every_named_internal_route_keeps_server_authorization(): void
    {
        $names = ['dashboard', 'profile.edit', 'profile.update', 'profile.password', 'logout',
            'master.index', 'income.index', 'expense.index', 'friday.drafts', 'difference.history',
            'reports.index', 'reports.export', 'transactions.history', 'transactions.export',
            'attachments.index', 'attachments.store', 'attachments.download', 'audit.history',
            'imports.index', 'imports.template', 'imports.preview', 'imports.commit',
            'backup.index', 'backup.create', 'backup.preflight', 'backup.verify', 'backup.download',
            'settings.index', 'settings.identity', 'settings.baseline', 'settings.cutoff'];
        foreach ($names as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, $name);
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth', $middleware, $name);
            $this->assertContains(EnsureActiveAdministrator::class, $middleware, $name);
            $this->assertContains('auth.session', $middleware, $name);
            $this->assertContains('web', $middleware, $name);
            $this->assertContains(PreventPrivateCaching::class, $middleware, $name);
        }
        $this->assertNull(Route::getRoutes()->getByName('register'));
        $this->assertNull(Route::getRoutes()->getByName('backup.restore'));
    }

    public function test_private_exports_escape_user_text_and_send_no_sniff_headers(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->actingAs($user);
        $category = TransactionCategory::factory()->create(['type' => 'income', 'report_group' => 'friday']);
        $account = FundAccount::factory()->create(['type' => 'cash']);
        Transaction::factory()->create([
            'type' => 'income', 'category_id' => $category->id, 'report_group' => 'friday',
            'destination_account_id' => $account->id, 'source_account_id' => null,
            'transaction_at' => '2030-01-01 00:00:00', 'title' => '<script>alert(1)</script>', 'amount' => '1.00',
        ]);
        $preview = $this->get(route('transactions.export', ['format' => 'preview']))->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->assertStringContainsString('no-store', $preview->headers->get('Cache-Control'));
        $this->get(route('transactions.history'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        auth()->logout();
        $this->get(route('transactions.export', ['format' => 'preview']))->assertRedirect(route('login'));
    }
}
