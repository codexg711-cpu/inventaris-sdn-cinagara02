<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemReturn;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\Location;
use App\Models\ReturnDetail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ItemManagementTest extends TestCase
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
            throw new \RuntimeException('Item tests stopped: unexpected database.');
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

    public function test_admin_can_create_and_edit_an_individual_inventory_unit(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        [$category, $location] = $this->createReferences();
        $code = 'INV-'.Str::uuid();

        $this->post(route('admin.items.store'), [
            'inventory_code' => $code,
            'name' => 'Proyektor Uji',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'brand' => 'Merek Uji',
            'condition' => 'baik',
            'status' => 'tersedia',
            'acquisition_year' => '2024',
            'acquisition_price' => '1250000',
            'description' => 'Unit uji inventaris.',
        ])->assertRedirect();

        $item = Item::query()->where('inventory_code', $code)->firstOrFail();
        $this->assertSame('2024-01-01', $item->acquisition_date->format('Y-m-d'));
        $this->assertSame('1250000.00', $item->acquisition_price);

        $updatedName = 'Proyektor Diperbarui '.Str::uuid();
        $this->put(route('admin.items.update', $item), [
            'inventory_code' => $code,
            'name' => $updatedName,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'condition' => 'rusak_ringan',
            'status' => 'pemeliharaan',
            'acquisition_year' => '2023',
            'description' => 'Keterangan diperbarui.',
        ])->assertRedirect(route('items.show', $item));

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'inventory_code' => $code,
            'name' => $updatedName,
            'condition' => 'rusak_ringan',
            'status' => 'pemeliharaan',
            'acquisition_date' => '2023-01-01',
        ]);
    }

    public function test_inventory_code_must_be_unique_but_same_name_and_brand_are_allowed(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        [$category, $location] = $this->createReferences();
        $existing = $this->createItem($category, $location, ['name' => 'Kursi', 'brand' => 'Kayu']);

        $this->from(route('admin.items.create'))->post(route('admin.items.store'), [
            'inventory_code' => $existing->inventory_code,
            'name' => 'Kursi',
            'brand' => 'Kayu',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'condition' => 'baik',
            'status' => 'tersedia',
        ])->assertSessionHasErrors('inventory_code');

        $newCode = 'INV-'.Str::uuid();
        $this->post(route('admin.items.store'), [
            'inventory_code' => $newCode,
            'name' => 'Kursi',
            'brand' => 'Kayu',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'condition' => 'baik',
            'status' => 'tersedia',
        ])->assertRedirect();

        $this->assertDatabaseHas('items', ['inventory_code' => $newCode, 'name' => 'Kursi', 'brand' => 'Kayu']);
    }

    public function test_item_form_validates_positive_price_year_category_location_condition_and_status(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');

        $this->from(route('admin.items.create'))->post(route('admin.items.store'), [
            'inventory_code' => 'INV-'.Str::uuid(),
            'name' => 'Barang tidak valid',
            'category_id' => 999999,
            'location_id' => 999999,
            'condition' => 'hilang',
            'status' => 'rusak',
            'acquisition_year' => (string) (now()->year + 1),
            'acquisition_price' => '-1',
        ])->assertSessionHasErrors([
            'category_id', 'location_id', 'condition', 'status', 'acquisition_year', 'acquisition_price',
        ]);
    }

    public function test_admin_can_delete_an_item_without_transaction_history(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        [$category, $location] = $this->createReferences();
        $item = $this->createItem($category, $location);

        $this->delete(route('admin.items.destroy', $item))
            ->assertRedirect(route('items.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
    }

    public function test_item_with_loan_or_return_history_cannot_be_deleted(): void
    {
        $this->actingAs($this->createUser('admin'), 'web');
        [$category, $location] = $this->createReferences();
        $borrower = $this->createUser('guru');
        $receiver = $this->createUser('admin');
        $item = $this->createItem($category, $location);
        $loanDetail = $this->createLoanDetail($item, $borrower);
        $return = ItemReturn::query()->create([
            'return_code' => 'RET-'.Str::uuid(),
            'loan_id' => $loanDetail->loan_id,
            'received_by' => $receiver->id,
            'returned_at' => now(),
        ]);
        ReturnDetail::query()->create([
            'return_id' => $return->id,
            'loan_detail_id' => $loanDetail->id,
            'condition_at_return' => 'baik',
        ]);

        $this->delete(route('admin.items.destroy', $item))
            ->assertRedirect(route('items.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_all_roles_can_search_filter_and_view_item_details_but_only_admin_can_mutate(): void
    {
        [$category, $location] = $this->createReferences();
        $item = $this->createItem($category, $location, [
            'inventory_code' => 'FIND-'.Str::uuid(),
            'name' => 'Mesin Ketik Uji',
            'condition' => 'rusak_ringan',
        ]);

        foreach (['admin', 'guru', 'kepsek'] as $role) {
            $this->actingAs($this->createUser($role), 'web');

            $this->get(route('items.index', [
                'search' => 'Mesin Ketik',
                'category_id' => $category->id,
                'location_id' => $location->id,
                'condition' => 'rusak_ringan',
            ]))->assertOk()->assertSee($item->inventory_code)->assertSee('Rusak ringan');
            $this->get(route('items.show', $item))
                ->assertOk()
                ->assertSee($category->name)
                ->assertSee($location->name)
                ->assertSee($item->inventory_code);
            $this->get(route($role.'.dashboard'))->assertOk()->assertSee(route('items.index'));

            if ($role === 'admin') {
                $this->get(route('admin.items.create'))->assertOk();
                $this->get(route('admin.items.edit', $item))->assertOk();
            } else {
                $this->get(route('admin.items.create'))->assertForbidden();
                $this->post(route('admin.items.store'), [])->assertForbidden();
                $this->get(route('admin.items.edit', $item))->assertForbidden();
                $this->put(route('admin.items.update', $item), [])->assertForbidden();
                $this->delete(route('admin.items.destroy', $item))->assertForbidden();
            }

            auth('web')->logout();
        }
    }

    public function test_item_list_counts_matching_units_by_category_and_name(): void
    {
        $this->actingAs($this->createUser('kepsek'), 'web');
        [$category, $location] = $this->createReferences();
        $first = $this->createItem($category, $location, ['name' => 'Meja Guru']);
        $second = $this->createItem($category, $location, ['name' => 'Meja Guru']);
        $otherName = $this->createItem($category, $location, ['name' => 'Lemari']);

        $this->get(route('items.index', ['search' => $first->inventory_code]))
            ->assertOk()
            ->assertSee('Meja Guru')
            ->assertSee('2 ')
            ->assertSee('unit')
            ->assertDontSee($second->inventory_code)
            ->assertDontSee($otherName->inventory_code);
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

    /** @return array{Category, Location} */
    private function createReferences(): array
    {
        return [
            Category::query()->create(['name' => 'Kategori Uji '.Str::uuid()]),
            Location::query()->create(['name' => 'Lokasi Uji '.Str::uuid()]),
        ];
    }

    private function createItem(Category $category, Location $location, array $attributes = []): Item
    {
        return Item::query()->create(array_merge([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'inventory_code' => 'INV-'.Str::uuid(),
            'name' => 'Barang Uji',
            'condition' => 'baik',
            'status' => 'tersedia',
        ], $attributes));
    }

    private function createLoanDetail(Item $item, User $borrower): LoanDetail
    {
        $loan = Loan::query()->create([
            'loan_code' => 'LOAN-'.Str::uuid(),
            'borrower_id' => $borrower->id,
            'requested_at' => now(),
            'planned_return_date' => now()->addWeek()->toDateString(),
            'status' => 'selesai',
        ]);

        return LoanDetail::query()->create([
            'loan_id' => $loan->id,
            'item_id' => $item->id,
            'condition_at_loan' => 'baik',
        ]);
    }
}
