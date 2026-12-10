<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class LocationManagementTest extends TestCase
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
            throw new \RuntimeException('Location tests stopped: unexpected database.');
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

    public function test_admin_can_create_and_edit_a_location(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        $name = 'Lokasi Uji '.Str::uuid();

        $this->post(route('admin.locations.store'), [
            'name' => $name,
            'description' => 'Keterangan lokasi uji.',
        ])->assertRedirect(route('locations.index'));

        $location = Location::query()->where('name', $name)->firstOrFail();
        $this->assertSame('Keterangan lokasi uji.', $location->description);

        $updatedName = 'Lokasi Diperbarui '.Str::uuid();
        $this->put(route('admin.locations.update', $location), [
            'name' => $updatedName,
            'description' => 'Keterangan baru.',
        ])->assertRedirect(route('locations.index'));

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'name' => $updatedName,
            'description' => 'Keterangan baru.',
        ]);
    }

    public function test_location_name_must_be_unique_when_creating_and_editing(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        $existing = $this->createLocation('Lokasi Sudah Ada '.Str::uuid());
        $target = $this->createLocation('Lokasi Target '.Str::uuid());

        $this->from(route('admin.locations.create'))->post(route('admin.locations.store'), [
            'name' => $existing->name,
        ])->assertSessionHasErrors('name');

        $this->from(route('admin.locations.edit', $target))->put(route('admin.locations.update', $target), [
            'name' => $existing->name,
        ])->assertSessionHasErrors('name');

        $this->put(route('admin.locations.update', $target), [
            'name' => $target->name,
        ])->assertRedirect(route('locations.index'));
    }

    public function test_admin_can_delete_a_location_that_has_no_items(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        $location = $this->createLocation('Lokasi Hapus '.Str::uuid());

        $this->delete(route('admin.locations.destroy', $location))
            ->assertRedirect(route('locations.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('locations', ['id' => $location->id]);
    }

    public function test_location_in_use_by_items_cannot_be_deleted(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        $location = $this->createLocation('Lokasi Terpakai '.Str::uuid());
        $this->createItem($location);

        $this->delete(route('admin.locations.destroy', $location))
            ->assertRedirect(route('locations.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('locations', ['id' => $location->id]);
    }

    public function test_all_roles_can_view_locations_and_only_admin_can_mutate_them(): void
    {
        $location = $this->createLocation('Lokasi Akses '.Str::uuid());

        foreach (['admin', 'guru', 'kepsek'] as $role) {
            $this->actingAs($this->createUser($role), 'web');

            $this->get(route('locations.index'))
                ->assertOk()
                ->assertSee($location->name)
                ->assertSee(route('locations.index'));
            $this->get(route($role.'.dashboard'))->assertOk()->assertSee(route('locations.index'));

            if ($role === 'admin') {
                $this->get(route('admin.locations.create'))->assertOk();
            } else {
                $this->get(route('admin.locations.create'))->assertForbidden();
                $this->post(route('admin.locations.store'), [])->assertForbidden();
                $this->get(route('admin.locations.edit', $location))->assertForbidden();
                $this->put(route('admin.locations.update', $location), [])->assertForbidden();
                $this->delete(route('admin.locations.destroy', $location))->assertForbidden();
            }

            auth('web')->logout();
        }
    }

    public function test_location_search_and_item_count_are_displayed(): void
    {
        $this->actingAs($this->createUser('kepsek'), 'web');
        $location = $this->createLocation('Gudang Peralatan '.Str::uuid());
        $other = $this->createLocation('Ruang Kelas '.Str::uuid());
        $this->createItem($location);
        $this->createItem($location);

        $this->get(route('locations.index', ['search' => 'Gudang Peralatan']))
            ->assertOk()
            ->assertSee($location->name)
            ->assertSee('2 ')
            ->assertSee('barang')
            ->assertDontSee($other->name);
    }

    private function createUser(string $role): User
    {
        return User::query()->create([
            'name' => ucfirst($role).' Uji',
            'email' => $role.'-'.Str::uuid().'@example.test',
            'password' => Hash::make('Password-uji-123'),
            'role' => $role,
        ]);
    }

    private function createLocation(string $name): Location
    {
        return Location::query()->create(['name' => $name]);
    }

    private function createItem(Location $location): Item
    {
        $category = Category::query()->create(['name' => 'Kategori Uji '.Str::uuid()]);

        return Item::query()->create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'inventory_code' => 'INV-'.Str::uuid(),
            'name' => 'Barang Uji',
            'condition' => 'baik',
            'status' => 'tersedia',
        ]);
    }
}
