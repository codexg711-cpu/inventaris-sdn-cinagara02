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

class CategoryManagementTest extends TestCase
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
            throw new \RuntimeException('Category tests stopped: unexpected database.');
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

    public function test_admin_can_create_and_edit_a_category(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        $name = 'Kategori Uji '.Str::uuid();

        $this->post(route('admin.categories.store'), [
            'name' => $name,
            'description' => 'Deskripsi kategori uji.',
        ])->assertRedirect(route('categories.index'));

        $category = Category::query()->where('name', $name)->firstOrFail();
        $this->assertSame('Deskripsi kategori uji.', $category->description);

        $updatedName = 'Kategori Diperbarui '.Str::uuid();
        $this->put(route('admin.categories.update', $category), [
            'name' => $updatedName,
            'description' => 'Deskripsi baru.',
        ])->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => $updatedName,
            'description' => 'Deskripsi baru.',
        ]);
    }

    public function test_category_name_must_be_unique_when_creating_and_editing(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        $existing = $this->createCategory('Kategori Sudah Ada '.Str::uuid());
        $target = $this->createCategory('Kategori Target '.Str::uuid());

        $this->from(route('admin.categories.create'))->post(route('admin.categories.store'), [
            'name' => $existing->name,
        ])->assertSessionHasErrors('name');

        $this->from(route('admin.categories.edit', $target))->put(route('admin.categories.update', $target), [
            'name' => $existing->name,
        ])->assertSessionHasErrors('name');

        $this->put(route('admin.categories.update', $target), [
            'name' => $target->name,
        ])->assertRedirect(route('categories.index'));
    }

    public function test_admin_can_delete_a_category_that_has_no_items(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        $category = $this->createCategory('Kategori Hapus '.Str::uuid());

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_in_use_by_items_cannot_be_deleted(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        $category = $this->createCategory('Kategori Terpakai '.Str::uuid());
        $this->createItem($category);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_all_roles_can_view_categories_and_only_admin_can_mutate_them(): void
    {
        $category = $this->createCategory('Kategori Akses '.Str::uuid());

        foreach (['admin', 'guru', 'kepsek'] as $role) {
            $this->actingAs($this->createUser($role), 'web');

            $this->get(route('categories.index'))
                ->assertOk()
                ->assertSee($category->name)
                ->assertSee(route('categories.index'));
            $this->get(route($role.'.dashboard'))->assertOk()->assertSee(route('categories.index'));

            if ($role === 'admin') {
                $this->get(route('admin.categories.create'))->assertOk();
            } else {
                $this->get(route('admin.categories.create'))->assertForbidden();
                $this->post(route('admin.categories.store'), [])->assertForbidden();
                $this->get(route('admin.categories.edit', $category))->assertForbidden();
                $this->put(route('admin.categories.update', $category), [])->assertForbidden();
                $this->delete(route('admin.categories.destroy', $category))->assertForbidden();
            }

            auth('web')->logout();
        }
    }

    public function test_category_search_and_item_count_are_displayed(): void
    {
        $this->actingAs($this->createUser('guru'), 'web');
        $category = $this->createCategory('Peralatan Olahraga '.Str::uuid());
        $other = $this->createCategory('Bahan Ajar '.Str::uuid());
        $this->createItem($category);
        $this->createItem($category);

        $this->get(route('categories.index', ['search' => 'Peralatan Olahraga']))
            ->assertOk()
            ->assertSee($category->name)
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

    private function createCategory(string $name): Category
    {
        return Category::query()->create(['name' => $name]);
    }

    private function createItem(Category $category): Item
    {
        $location = Location::query()->create(['name' => 'Lokasi Uji '.Str::uuid()]);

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
