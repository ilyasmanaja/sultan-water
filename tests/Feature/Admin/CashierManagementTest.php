<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CashierManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_10_23_113551_add_remember_token_to_users_table.php',
            'database/migrations/2026_12_02_142601_add_is_active_to_users_table.php',
        ] as $migrationPath) {
            Artisan::call('migrate', ['--path' => $migrationPath]);
        }
    }

    private function createUser(string $role, string $username, string $name = 'Pengguna', bool $isActive = true): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'password' => Hash::make('password123'),
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    public function test_users_default_to_is_active_true(): void
    {
        $user = User::create([
            'name' => 'Kasir Default',
            'username' => 'kasir_default',
            'password' => Hash::make('password123'),
            'role' => 'kasir',
        ])->fresh();

        $this->assertTrue($user->is_active);
    }

    public function test_kasir_gets_403_on_admin_cashier_management_routes(): void
    {
        $kasirA = $this->createUser('kasir', 'kasir_a', 'Kasir A');
        $kasirB = $this->createUser('kasir', 'kasir_b', 'Kasir B');

        $this->actingAs($kasirA)->get(route('admin.cashiers.index'))->assertForbidden();
        $this->actingAs($kasirA)->get(route('admin.cashiers.create'))->assertForbidden();
        $this->actingAs($kasirA)->post(route('admin.cashiers.store'), [
            'name' => 'Kasir Baru',
            'username' => 'kasir_baru',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
        $this->actingAs($kasirA)->get(route('admin.cashiers.edit', $kasirB->id))->assertForbidden();
        $this->actingAs($kasirA)->put(route('admin.cashiers.update', $kasirB->id), [
            'name' => 'Ubah',
            'username' => 'kasir_b',
        ])->assertForbidden();
        $this->actingAs($kasirA)->patch(route('admin.cashiers.toggle-status', $kasirB->id))->assertForbidden();
    }

    public function test_admin_can_view_cashier_list_and_create_cashier_with_forced_kasir_role(): void
    {
        $admin = $this->createUser('admin', 'admin_depot', 'Admin Depot');
        $existingKasir = $this->createUser('kasir', 'kasir_lama', 'Kasir Lama');

        $this->actingAs($admin)
            ->get(route('admin.cashiers.index'))
            ->assertOk()
            ->assertSee('Kasir Lama')
            ->assertSee('kasir_lama')
            ->assertDontSee('admin_depot');

        $this->actingAs($admin)
            ->get(route('admin.cashiers.create'))
            ->assertOk()
            ->assertSee('Tambah Kasir');

        $response = $this->actingAs($admin)->post(route('admin.cashiers.store'), [
            'role' => 'admin',
            'name' => 'Budi Kasir',
            'username' => 'budi_kasir',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.cashiers.index'));

        $created = User::where('username', 'budi_kasir')->firstOrFail();
        $this->assertSame('kasir', $created->role);
        $this->assertSame('Budi Kasir', $created->name);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('password123', $created->password));
        $this->assertNotNull($existingKasir->id);
    }

    public function test_admin_can_update_cashier_without_changing_password_or_with_password_reset(): void
    {
        $admin = $this->createUser('admin', 'admin_depot', 'Admin Depot');
        $kasir = $this->createUser('kasir', 'kasir_awal', 'Kasir Awal');
        $originalHash = $kasir->password;

        // Update tanpa mengganti password
        $this->actingAs($admin)->put(route('admin.cashiers.update', $kasir->id), [
            'name' => 'Kasir Update',
            'username' => 'kasir_update',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
        ])->assertRedirect(route('admin.cashiers.index'));

        $kasir->refresh();
        $this->assertSame('Kasir Update', $kasir->name);
        $this->assertSame('kasir_update', $kasir->username);
        $this->assertSame($originalHash, $kasir->password);

        // Reset password
        $this->actingAs($admin)->put(route('admin.cashiers.update', $kasir->id), [
            'name' => 'Kasir Update',
            'username' => 'kasir_update',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'is_active' => '1',
        ])->assertRedirect(route('admin.cashiers.index'));

        $kasir->refresh();
        $this->assertTrue(Hash::check('newpassword123', $kasir->password));
    }

    public function test_admin_cannot_manage_other_admin_via_cashier_routes(): void
    {
        $admin = $this->createUser('admin', 'admin_utama', 'Admin Utama');
        $otherAdmin = $this->createUser('admin', 'admin_kedua', 'Admin Kedua');

        $this->actingAs($admin)->get(route('admin.cashiers.edit', $otherAdmin->id))->assertNotFound();
        $this->actingAs($admin)->patch(route('admin.cashiers.toggle-status', $otherAdmin->id))->assertNotFound();
    }

    public function test_admin_can_toggle_cashier_status_without_deleting_record(): void
    {
        $admin = $this->createUser('admin', 'admin_depot', 'Admin Depot');
        $kasir = $this->createUser('kasir', 'kasir_toggle', 'Kasir Toggle', true);

        $this->actingAs($admin)
            ->patch(route('admin.cashiers.toggle-status', $kasir->id))
            ->assertRedirect(route('admin.cashiers.index'));

        $kasir->refresh();
        $this->assertFalse($kasir->is_active);
        $this->assertDatabaseHas('users', ['id' => $kasir->id, 'is_active' => false]);

        $this->actingAs($admin)
            ->patch(route('admin.cashiers.toggle-status', $kasir->id))
            ->assertRedirect(route('admin.cashiers.index'));

        $kasir->refresh();
        $this->assertTrue($kasir->is_active);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->createUser('kasir', 'kasir_nonaktif', 'Kasir Nonaktif', false);

        $response = $this->from(route('login'))->post(route('login'), [
            'username' => 'kasir_nonaktif',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_active_session_is_logged_out_automatically_when_user_is_deactivated(): void
    {
        $kasir = $this->createUser('kasir', 'kasir_sesi', 'Kasir Sesi', true);

        // Login terlebih dahulu
        $this->post(route('login'), [
            'username' => 'kasir_sesi',
            'password' => 'password123',
        ])->assertRedirect('/pos/dashboard');

        $this->assertAuthenticatedAs($kasir);

        // Admin menonaktifkan akun kasir (simulasi request HTTP baru tanpa cache guard in-memory)
        $kasir->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        // Request berikutnya langsung ter-logout otomatis
        $response = $this->get(route('pos.index'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('username');
        $this->assertGuest();

        // Request JSON dari user nonaktif juga mendapat 403
        $this->actingAs($kasir->fresh())
            ->getJson(route('pos.index'))
            ->assertForbidden();
    }
}
