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

class ReturnManagementTest extends TestCase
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
            throw new \RuntimeException('Return tests stopped: unexpected database.');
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

    public function test_admin_can_return_one_unit_and_complete_the_loan(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem('dipinjam');
        [$loan, $details] = $this->createRunningLoan($this->createUser('guru'), [$item]);
        $this->actingAs($admin, 'web');

        $this->get(route('admin.returns.create', $loan))->assertOk()->assertSee($item->inventory_code);

        $this->post(route('admin.returns.store', $loan), $this->returnData([$details[0]->id => 'baik']))
            ->assertRedirect();

        $return = ItemReturn::query()->where('loan_id', $loan->id)->firstOrFail();
        $this->assertSame($admin->id, $return->received_by);
        $this->assertSame(1, $return->details()->count());
        $this->assertSame('baik', $return->details()->firstOrFail()->condition_at_return);
        $this->assertSame('tersedia', $item->fresh()->status);
        $this->assertSame('baik', $item->fresh()->condition);
        $this->assertSame('selesai', $loan->fresh()->status);
    }

    public function test_one_batch_can_return_multiple_units_with_individual_conditions(): void
    {
        $admin = $this->createUser('admin');
        $usableItem = $this->createItem('dipinjam');
        $repairItem = $this->createItem('dipinjam');
        [$loan, $details] = $this->createRunningLoan($this->createUser('guru'), [$usableItem, $repairItem]);
        $this->actingAs($admin, 'web');

        $this->post(route('admin.returns.store', $loan), $this->returnData([
            $details[0]->id => 'baik',
            $details[1]->id => 'rusak_berat',
        ]))->assertRedirect();

        $return = ItemReturn::query()->where('loan_id', $loan->id)->firstOrFail();
        $this->assertSame(2, $return->details()->count());
        $this->assertSame('tersedia', $usableItem->fresh()->status);
        $this->assertSame('pemeliharaan', $repairItem->fresh()->status);
        $this->assertSame('rusak_berat', $repairItem->fresh()->condition);
        $this->assertSame('selesai', $loan->fresh()->status);
    }

    public function test_partial_returns_keep_loan_running_then_complete_after_last_unit(): void
    {
        $admin = $this->createUser('admin');
        $first = $this->createItem('dipinjam');
        $second = $this->createItem('dipinjam');
        [$loan, $details] = $this->createRunningLoan($this->createUser('guru'), [$first, $second]);
        $this->actingAs($admin, 'web');

        $this->post(route('admin.returns.store', $loan), $this->returnData([$details[0]->id => 'baik']))->assertRedirect();
        $this->assertSame('berjalan', $loan->fresh()->status);
        $this->assertSame('tersedia', $first->fresh()->status);
        $this->assertSame('dipinjam', $second->fresh()->status);

        $this->post(route('admin.returns.store', $loan), $this->returnData([$details[1]->id => 'rusak_ringan']))->assertRedirect();
        $this->assertSame('selesai', $loan->fresh()->status);
        $this->assertSame('pemeliharaan', $second->fresh()->status);
        $this->assertSame(2, ItemReturn::query()->where('loan_id', $loan->id)->count());
    }

    public function test_unit_from_another_loan_cannot_be_returned_against_this_loan(): void
    {
        $admin = $this->createUser('admin');
        $firstItem = $this->createItem('dipinjam');
        $secondItem = $this->createItem('dipinjam');
        [$firstLoan] = $this->createRunningLoan($this->createUser('guru'), [$firstItem]);
        [, $secondDetails] = $this->createRunningLoan($this->createUser('guru'), [$secondItem]);
        $this->actingAs($admin, 'web');

        $this->from(route('admin.returns.create', $firstLoan))
            ->post(route('admin.returns.store', $firstLoan), $this->returnData([$secondDetails[0]->id => 'baik']))
            ->assertSessionHasErrors('loan_detail_ids');

        $this->assertDatabaseMissing('returns', ['loan_id' => $firstLoan->id]);
        $this->assertSame('dipinjam', $secondItem->fresh()->status);
    }

    public function test_a_loan_detail_cannot_be_returned_twice(): void
    {
        $admin = $this->createUser('admin');
        $first = $this->createItem('tersedia');
        $second = $this->createItem('dipinjam');
        [$loan, $details] = $this->createRunningLoan($this->createUser('guru'), [$first, $second]);
        $this->createExistingReturn($loan, $details[0]);
        $this->actingAs($admin, 'web');

        $this->from(route('admin.returns.create', $loan))
            ->post(route('admin.returns.store', $loan), $this->returnData([$details[0]->id => 'baik']))
            ->assertSessionHasErrors('loan_detail_ids');

        $this->assertSame(1, ItemReturn::query()->where('loan_id', $loan->id)->count());
        $this->assertSame('dipinjam', $second->fresh()->status);
    }

    public function test_unit_must_be_borrowed_before_return_can_be_recorded(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem('tersedia');
        [$loan, $details] = $this->createRunningLoan($this->createUser('guru'), [$item]);
        $this->actingAs($admin, 'web');

        $this->from(route('admin.returns.create', $loan))
            ->post(route('admin.returns.store', $loan), $this->returnData([$details[0]->id => 'baik']))
            ->assertSessionHasErrors('loan_detail_ids');

        $this->assertDatabaseMissing('returns', ['loan_id' => $loan->id]);
        $this->assertSame('berjalan', $loan->fresh()->status);
    }

    public function test_invalid_unit_rolls_back_the_entire_return_batch(): void
    {
        $admin = $this->createUser('admin');
        $borrowed = $this->createItem('dipinjam');
        $notBorrowed = $this->createItem('pemeliharaan');
        [$loan, $details] = $this->createRunningLoan($this->createUser('guru'), [$borrowed, $notBorrowed]);
        $this->actingAs($admin, 'web');

        $this->from(route('admin.returns.create', $loan))
            ->post(route('admin.returns.store', $loan), $this->returnData([
                $details[0]->id => 'baik',
                $details[1]->id => 'baik',
            ]))->assertSessionHasErrors('loan_detail_ids');

        $this->assertDatabaseMissing('returns', ['loan_id' => $loan->id]);
        $returnIds = ItemReturn::query()->where('loan_id', $loan->id)->pluck('id');
        $this->assertFalse(ReturnDetail::query()->whereIn('return_id', $returnIds)->exists());
        $this->assertSame('dipinjam', $borrowed->fresh()->status);
        $this->assertSame('pemeliharaan', $notBorrowed->fresh()->status);
        $this->assertSame('berjalan', $loan->fresh()->status);
    }

    public function test_admin_return_index_and_detail_show_history(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem('tersedia');
        [$loan, $details] = $this->createRunningLoan($this->createUser('guru'), [$item]);
        $return = $this->createExistingReturn($loan, $details[0]);
        $this->actingAs($admin, 'web');

        $this->get(route('returns.index'))->assertOk()->assertSee($loan->loan_code)->assertSee($return->return_code);
        $this->get(route('returns.show', $return))
            ->assertOk()
            ->assertSee($return->return_code)
            ->assertSee($item->inventory_code)
            ->assertSee('Baik');
    }

    public function test_teacher_sees_only_own_loan_and_return_history(): void
    {
        $teacher = $this->createUser('guru');
        $otherTeacher = $this->createUser('guru');
        $ownItem = $this->createItem('tersedia');
        $otherItem = $this->createItem('tersedia');
        [$ownLoan, $ownDetails] = $this->createRunningLoan($teacher, [$ownItem]);
        [$otherLoan, $otherDetails] = $this->createRunningLoan($otherTeacher, [$otherItem]);
        $ownReturn = $this->createExistingReturn($ownLoan, $ownDetails[0]);
        $otherReturn = $this->createExistingReturn($otherLoan, $otherDetails[0]);
        $this->actingAs($teacher, 'web');

        $this->get(route('returns.index'))->assertOk()->assertSee($ownLoan->loan_code)->assertDontSee($otherLoan->loan_code)->assertSee($ownReturn->return_code)->assertDontSee($otherReturn->return_code);
        $this->get(route('returns.show', $ownReturn))->assertOk();
        $this->get(route('returns.show', $otherReturn))->assertForbidden();
        $this->get(route('admin.returns.create', $ownLoan))->assertForbidden();
        $this->post(route('admin.returns.store', $ownLoan), [])->assertForbidden();
    }

    public function test_kepsek_can_monitor_returns_but_cannot_create_them(): void
    {
        $kepsek = $this->createUser('kepsek');
        $item = $this->createItem('tersedia');
        [$loan, $details] = $this->createRunningLoan($this->createUser('guru'), [$item]);
        $return = $this->createExistingReturn($loan, $details[0]);
        $this->actingAs($kepsek, 'web');

        $this->get(route('returns.index'))->assertOk()->assertSee($return->return_code);
        $this->get(route('returns.show', $return))->assertOk();
        $this->get(route('admin.returns.create', $loan))->assertForbidden();
        $this->post(route('admin.returns.store', $loan), [])->assertForbidden();
    }

    public function test_guest_cannot_access_return_pages_or_submit_a_return(): void
    {
        $this->get(route('returns.index'))->assertRedirect(route('login'));
        $this->get(route('returns.show', 999999))->assertRedirect(route('login'));
        $this->get(route('admin.returns.create', 999999))->assertRedirect(route('login'));
        $this->post(route('admin.returns.store', 999999), [])->assertRedirect(route('login'));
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

    private function createItem(string $status): Item
    {
        $category = Category::query()->create(['name' => 'Kategori Uji '.Str::uuid()]);
        $location = Location::query()->create(['name' => 'Lokasi Uji '.Str::uuid()]);

        return Item::query()->create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'inventory_code' => 'INV-'.Str::uuid(),
            'name' => 'Barang Uji',
            'condition' => 'baik',
            'status' => $status,
        ]);
    }

    /** @return array{Loan, list<LoanDetail>} */
    private function createRunningLoan(User $borrower, array $items): array
    {
        $loan = Loan::query()->create([
            'loan_code' => 'PJM-'.Str::upper((string) Str::uuid()),
            'borrower_id' => $borrower->id,
            'requested_at' => now()->subDays(2),
            'planned_loan_date' => now()->subDay()->toDateString(),
            'planned_return_date' => now()->addDay()->toDateString(),
            'purpose' => 'Kegiatan uji',
            'status' => 'berjalan',
            'issued_at' => now()->subDay(),
        ]);

        $details = [];
        foreach ($items as $item) {
            $details[] = $loan->details()->create(['item_id' => $item->id, 'condition_at_loan' => 'baik']);
        }

        return [$loan, $details];
    }

    private function createExistingReturn(Loan $loan, LoanDetail $detail): ItemReturn
    {
        $return = ItemReturn::query()->create([
            'return_code' => 'KMB-'.Str::upper((string) Str::uuid()),
            'loan_id' => $loan->id,
            'received_by' => $this->createUser('admin')->id,
            'returned_at' => now()->subMinutes(10),
            'notes' => 'Pengembalian uji.',
        ]);
        $return->details()->create([
            'loan_detail_id' => $detail->id,
            'condition_at_return' => 'baik',
        ]);

        return $return;
    }

    private function returnData(array $detailConditions): array
    {
        $conditions = [];
        foreach ($detailConditions as $id => $condition) {
            $conditions[$id] = $condition;
        }

        return [
            'loan_detail_ids' => array_keys($detailConditions),
            'conditions' => $conditions,
            'returned_at' => now()->subMinutes(5)->format('Y-m-d\TH:i'),
            'notes' => 'Diterima dalam pemeriksaan uji.',
        ];
    }
}
