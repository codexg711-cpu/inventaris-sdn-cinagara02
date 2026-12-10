<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    private $transactionConnection;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'inventaris_sdn_cinagara02',
        ]);
        DB::purge('mysql');
        DB::setDefaultConnection('mysql');

        $this->transactionConnection = DB::connection('mysql');
        $database = $this->transactionConnection->selectOne('SELECT DATABASE() AS database_name')->database_name;

        if ($database !== 'inventaris_sdn_cinagara02') {
            throw new \RuntimeException('User management tests stopped: unexpected database.');
        }

        $this->transactionConnection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->transactionConnection && $this->transactionConnection->transactionLevel() > 0) {
            $this->transactionConnection->rollBack();
        }

        DB::disconnect('mysql');

        parent::tearDown();
    }

    public function test_admin_can_create_guru_and_kepsek_accounts_with_hashed_passwords(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin, 'web');

        foreach (['guru', 'kepsek'] as $role) {
            $email = $role.'-'.Str::uuid().'@example.test';

            $this->post(route('admin.users.store'), [
                'name' => ucfirst($role).' Uji',
                'email' => $email,
                'role' => $role,
                'password' => 'Sandi-uji-123',
                'password_confirmation' => 'Sandi-uji-123',
            ])->assertRedirect(route('admin.users.index'));

            $user = User::query()->where('email', $email)->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check('Sandi-uji-123', $user->password));
            $this->assertNotSame('Sandi-uji-123', $user->password);
        }
    }

    public function test_admin_can_edit_name_email_and_password(): void
    {
        $admin = $this->createAdmin();
        $target = $this->createUser('guru');
        $this->actingAs($admin, 'web');
        $newEmail = 'updated-'.Str::uuid().'@example.test';

        $this->put(route('admin.users.update', $target), [
            'name' => 'Nama Diperbarui',
            'email' => $newEmail,
            'password' => 'Password-baru-123',
            'password_confirmation' => 'Password-baru-123',
        ])->assertRedirect(route('admin.users.index'));

        $target->refresh();
        $this->assertSame('Nama Diperbarui', $target->name);
        $this->assertSame($newEmail, $target->email);
        $this->assertSame('guru', $target->role);
        $this->assertTrue(Hash::check('Password-baru-123', $target->password));
    }

    public function test_email_must_be_unique_when_creating_and_editing_users(): void
    {
        $admin = $this->createAdmin();
        $existing = $this->createUser('guru');
        $target = $this->createUser('kepsek');
        $this->actingAs($admin, 'web');

        $this->from(route('admin.users.create'))->post(route('admin.users.store'), [
            'name' => 'Pengguna Duplikat',
            'email' => $existing->email,
            'role' => 'guru',
            'password' => 'Sandi-uji-123',
            'password_confirmation' => 'Sandi-uji-123',
        ])->assertSessionHasErrors('email');

        $this->from(route('admin.users.edit', $target))->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $existing->email,
        ])->assertSessionHasErrors('email');
    }

    public function test_user_list_searches_and_filters_by_role_without_exposing_passwords(): void
    {
        $admin = $this->createAdmin();
        $matching = $this->createUser('guru', 'Guru Inventaris Khusus');
        $other = $this->createUser('kepsek', 'Kepala Sekolah Lain');
        $this->actingAs($admin, 'web');

        $this->get(route('admin.users.index', ['search' => 'Inventaris Khusus', 'role' => 'guru']))
            ->assertOk()
            ->assertSee($matching->email)
            ->assertDontSee($other->email)
            ->assertDontSee($matching->password);
    }

    public function test_user_list_paginates_and_create_edit_pages_render(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin, 'web');

        for ($index = 0; $index < 11; $index++) {
            $this->createUser('guru', 'Guru Pagination '.$index);
        }

        $this->get(route('admin.users.index', ['search' => 'Guru Pagination']))
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->perPage() === 10 && $users->total() === 11 && $users->lastPage() === 2);

        $this->get(route('admin.users.create'))->assertOk()->assertSee('Tambah Pengguna');
        $this->get(route('admin.users.edit', User::query()->where('name', 'Guru Pagination 0')->firstOrFail()))
            ->assertOk()
            ->assertSee('Edit Pengguna');
    }

    public function test_guru_and_kepsek_cannot_access_user_management_routes(): void
    {
        $target = $this->createUser('guru');

        foreach (['guru', 'kepsek'] as $role) {
            $this->actingAs($this->createUser($role), 'web');

            $this->get(route('admin.users.index'))->assertForbidden();
            $this->get(route('admin.users.edit', $target))->assertForbidden();
            $this->post(route('admin.users.store'), [])->assertForbidden();
            $this->put(route('admin.users.update', $target), [])->assertForbidden();
            $this->delete(route('admin.users.destroy', $target))->assertForbidden();
        }
    }

    public function test_admin_cannot_delete_the_account_used_for_the_current_session(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin, 'web');

        $this->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_delete_another_user_without_leaving_the_record(): void
    {
        $admin = $this->createAdmin();
        $target = $this->createUser('guru');
        $this->actingAs($admin, 'web');

        $this->delete(route('admin.users.destroy', $target))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    private function createAdmin(): User
    {
        return $this->createUser('admin', 'Admin Uji');
    }

    private function createUser(string $role, ?string $name = null): User
    {
        return User::query()->create([
            'name' => $name ?? ucfirst($role).' Uji',
            'email' => $role.'-'.Str::uuid().'@example.test',
            'password' => Hash::make('Password-uji-123'),
            'role' => $role,
        ]);
    }
}
