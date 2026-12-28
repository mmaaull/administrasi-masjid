<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdministratorSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministratorAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = DB::connection();
        if (! app()->environment('testing') || $db->getDriverName() !== 'sqlite'
            || $db->getDatabaseName() !== ':memory:' || $db->selectOne('PRAGMA database_list')->file !== '') {
            throw new \RuntimeException('Database test harus SQLite dalam memori.');
        }
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->withoutVite();
    }

    private function admin(bool $active = true): User
    {
        $user = new User(['name' => 'Admin sintetis', 'email' => 'admin@example.test', 'password' => 'Password-test-123']);
        $user->is_active = $active;
        $user->save();

        return $user;
    }

    public function test_guests_cannot_access_internal_routes_and_registration_is_closed(): void
    {
        foreach (['/', '/profil'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->patch('/profil')->assertRedirect('/login');
        $this->put('/profil/password')->assertRedirect('/login');
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get('/storage/private.txt')->assertNotFound();
        $this->put('/storage/private.txt')->assertNotFound();
    }

    public function test_login_regenerates_session_and_logout_invalidates_it(): void
    {
        $user = $this->admin();
        $this->get('/login')->assertOk();
        $oldId = session()->getId();
        $this->post('/login', ['email' => $user->email, 'password' => 'Password-test-123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldId, session()->getId());
        $this->get('/')->assertOk();
        $this->get('/profil')->assertOk();
        session()->put('private_marker', 'value');
        $token = session()->token();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNull(session('private_marker'));
        $this->assertNotSame($token, session()->token());
    }

    public function test_wrong_password_and_inactive_account_are_rejected(): void
    {
        $user = $this->admin(false);
        foreach (['wrong', 'Password-test-123'] as $password) {
            $this->post('/login', ['email' => $user->email, 'password' => $password])->assertSessionHasErrors('email');
            $this->assertGuest();
            $this->assertArrayNotHasKey('password', session()->getOldInput());
        }
        $this->actingAs($user)->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_even_with_correct_password_after_failures(): void
    {
        $user = $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'Password-test-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));
    }

    public function test_profile_requires_current_password_and_ignores_privilege_fields(): void
    {
        $user = $this->admin();
        $this->actingAs($user)->patch('/profil', [
            'name' => 'Nama baru', 'email' => 'baru@example.test', 'current_password' => 'wrong',
        ])->assertSessionHasErrors('current_password');
        $this->assertSame('admin@example.test', $user->fresh()->email);
        $this->patch('/profil', [
            'name' => 'Nama baru', 'email' => 'baru@example.test', 'current_password' => 'Password-test-123',
            'is_active' => false, 'id' => 99,
        ])->assertSessionHasNoErrors();
        $this->assertSame('baru@example.test', $user->fresh()->email);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_password_requires_current_password_and_matching_confirmation(): void
    {
        $user = $this->admin();
        $this->actingAs($user)->put('/profil/password', [
            'current_password' => 'wrong', 'password' => 'New-password-123', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['current_password', 'password']);
        $this->assertTrue(Hash::check('Password-test-123', $user->fresh()->password));
        $this->put('/profil/password', [
            'current_password' => 'Password-test-123', 'password' => 'New-password-123', 'password_confirmation' => 'New-password-123',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('New-password-123', $user->fresh()->password));
        $this->get('/')->assertOk();
    }

    public function test_password_change_elsewhere_ends_existing_session(): void
    {
        $user = $this->admin();
        $this->actingAs($user)->get('/')->assertOk();
        $user->password = 'Other-device-password-123';
        $user->save();
        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_provisioning_hashes_password_and_creates_active_admin(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nama administrator', 'Admin test')
            ->expectsQuestion('Email administrator', 'provision@example.test')
            ->expectsQuestion('Password (12–72 karakter)', 'Provision-test-123')
            ->expectsQuestion('Konfirmasi password', 'Provision-test-123')
            ->expectsOutput('Administrator berhasil dibuat.')
            ->assertSuccessful();
        $user = User::sole();
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Provision-test-123', $user->password));
    }

    public function test_default_seeder_does_not_create_accounts(): void
    {
        $this->artisan('db:seed')->assertSuccessful();
        $this->assertSame(0, User::count());
    }

    public function test_explicit_administrator_seeder_uses_secure_interactive_provisioning(): void
    {
        $this->artisan('db:seed', ['--class' => AdministratorSeeder::class])
            ->expectsQuestion('Nama administrator', 'Admin dari seeder')
            ->expectsQuestion('Email administrator', 'seeded@example.test')
            ->expectsQuestion('Password (12–72 karakter)', 'Seeded-test-123')
            ->expectsQuestion('Konfirmasi password', 'Seeded-test-123')
            ->assertSuccessful();

        $user = User::sole();
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Seeded-test-123', $user->password));
    }

    public function test_multibyte_password_over_bcrypt_limit_is_rejected(): void
    {
        $user = $this->admin();
        $password = str_repeat('é', 40);
        $this->actingAs($user)->put('/profil/password', [
            'current_password' => 'Password-test-123',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('Password-test-123', $user->fresh()->password));
    }

    public function test_duplicate_email_and_noninteractive_provisioning_are_rejected(): void
    {
        $user = $this->admin();
        User::create(['name' => 'Admin kedua', 'email' => 'second@example.test', 'password' => 'Another-test-123']);
        $this->actingAs($user)->patch('/profil', [
            'name' => 'Admin', 'email' => 'second@example.test', 'current_password' => 'Password-test-123',
        ])->assertSessionHasErrors('email');
        $this->assertSame('admin@example.test', $user->fresh()->email);
        $this->artisan('admin:create', ['--no-interaction' => true])
            ->expectsOutput('Jalankan command ini secara interaktif.')->assertFailed();
        $this->assertSame(2, User::count());
    }
}
