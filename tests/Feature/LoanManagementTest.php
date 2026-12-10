<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoanManagementTest extends TestCase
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
            throw new \RuntimeException('Loan tests stopped: unexpected database.');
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

    public function test_guru_can_submit_a_loan_for_one_unit(): void
    {
        $guru = $this->createUser('guru');
        $item = $this->createItem();
        $this->actingAs($guru, 'web');

        $response = $this->post(route('loans.store'), $this->requestData([$item->id]));
        $loan = Loan::query()->where('borrower_id', $guru->id)->firstOrFail();

        $response->assertRedirect(route('loans.show', $loan));
        $this->assertSame('menunggu', $loan->status);
        $this->assertSame('2026-12-15', $loan->planned_loan_date->format('Y-m-d'));
        $this->assertSame('Kegiatan belajar', $loan->purpose);
        $this->assertDatabaseHas('loan_details', ['loan_id' => $loan->id, 'item_id' => $item->id]);
        $this->assertSame('tersedia', $item->fresh()->status);
    }

    public function test_guru_can_submit_multiple_units_in_one_loan(): void
    {
        $guru = $this->createUser('guru');
        $first = $this->createItem();
        $second = $this->createItem();
        $this->actingAs($guru, 'web');

        $this->post(route('loans.store'), $this->requestData([$first->id, $second->id]))->assertRedirect();

        $loan = Loan::query()->where('borrower_id', $guru->id)->firstOrFail();
        $this->assertSame(2, $loan->details()->count());
        $this->assertSame('tersedia', $first->fresh()->status);
        $this->assertSame('tersedia', $second->fresh()->status);
    }

    public function test_unavailable_item_cannot_be_requested(): void
    {
        $guru = $this->createUser('guru');
        $item = $this->createItem(['status' => 'pemeliharaan']);
        $this->actingAs($guru, 'web');

        $this->from(route('loans.create'))->post(route('loans.store'), $this->requestData([$item->id]))
            ->assertSessionHasErrors('item_ids');

        $this->assertDatabaseMissing('loans', ['borrower_id' => $guru->id]);
        $this->assertSame('pemeliharaan', $item->fresh()->status);
    }

    public function test_planned_dates_and_purpose_are_required_and_validated(): void
    {
        $guru = $this->createUser('guru');
        $item = $this->createItem();
        $this->actingAs($guru, 'web');

        $this->from(route('loans.create'))->post(route('loans.store'), [
            'item_ids' => [$item->id],
            'planned_loan_date' => now()->subDay()->toDateString(),
            'planned_return_date' => now()->subDays(2)->toDateString(),
            'purpose' => '',
        ])->assertSessionHasErrors(['planned_loan_date', 'planned_return_date', 'purpose']);

        $this->assertDatabaseMissing('loans', ['borrower_id' => $guru->id]);
    }

    public function test_unit_with_another_active_request_cannot_be_requested_again(): void
    {
        $item = $this->createItem();
        $firstGuru = $this->createUser('guru');
        $secondGuru = $this->createUser('guru');

        $this->actingAs($firstGuru, 'web')->post(route('loans.store'), $this->requestData([$item->id]))->assertRedirect();
        $this->actingAs($secondGuru, 'web');
        $this->from(route('loans.create'))->post(route('loans.store'), $this->requestData([$item->id]))
            ->assertSessionHasErrors('item_ids');

        $this->assertSame(1, Loan::query()->where('borrower_id', $firstGuru->id)->count());
        $this->assertDatabaseMissing('loans', ['borrower_id' => $secondGuru->id]);
        $this->assertSame('tersedia', $item->fresh()->status);
    }

    public function test_guru_can_search_and_filter_the_available_unit_list(): void
    {
        $guru = $this->createUser('guru');
        $available = $this->createItem(['inventory_code' => 'PILIH-'.Str::uuid(), 'name' => 'Kamera Kelas']);
        $unavailable = $this->createItem(['inventory_code' => 'TAK-'.Str::uuid(), 'name' => 'Kamera Gudang', 'status' => 'dipinjam']);
        $this->actingAs($guru, 'web');

        $this->get(route('loans.create', [
            'search' => 'Kamera Kelas',
            'category_id' => $available->category_id,
            'location_id' => $available->location_id,
        ]))->assertOk()->assertSee($available->inventory_code)->assertDontSee($unavailable->inventory_code);
    }

    public function test_guru_can_only_list_and_open_own_transactions(): void
    {
        $owner = $this->createUser('guru');
        $other = $this->createUser('guru');
        $ownLoan = $this->createLoan($owner, [$this->createItem()]);
        $otherLoan = $this->createLoan($other, [$this->createItem()]);

        $this->actingAs($owner, 'web');
        $this->get(route('loans.index'))->assertOk()->assertSee($ownLoan->loan_code)->assertDontSee($otherLoan->loan_code);
        $this->get(route('loans.show', $otherLoan))->assertForbidden();
        $this->get(route('loans.show', $ownLoan))->assertOk()->assertSee($ownLoan->loan_code);
    }

    public function test_loan_list_can_filter_status_and_search_transaction_code(): void
    {
        $admin = $this->createUser('admin');
        $pending = $this->createLoan($this->createUser('guru'), [$this->createItem()]);
        $rejected = $this->createLoan($this->createUser('guru'), [$this->createItem()], ['status' => 'ditolak']);
        $this->actingAs($admin, 'web');

        $this->get(route('loans.index', ['status' => 'menunggu', 'search' => $pending->loan_code]))
            ->assertOk()->assertSee($pending->loan_code)->assertDontSee($rejected->loan_code);
    }

    public function test_admin_approval_does_not_change_item_status(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem();
        $loan = $this->createLoan($this->createUser('guru'), [$item]);
        $this->actingAs($admin, 'web');

        $this->post(route('admin.loans.approve', $loan), ['approval_notes' => 'Silakan gunakan sesuai jadwal.'])
            ->assertRedirect(route('loans.show', $loan));

        $this->assertSame('disetujui', $loan->fresh()->status);
        $this->assertSame($admin->id, $loan->fresh()->approved_by);
        $this->assertNotNull($loan->fresh()->approved_at);
        $this->assertSame('tersedia', $item->fresh()->status);
    }

    public function test_admin_rejects_with_required_reason_without_changing_item_status(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem();
        $loan = $this->createLoan($this->createUser('guru'), [$item]);
        $this->actingAs($admin, 'web');

        $this->from(route('loans.show', $loan))->post(route('admin.loans.reject', $loan), [])
            ->assertSessionHasErrors('approval_notes');
        $this->assertSame('menunggu', $loan->fresh()->status);

        $this->post(route('admin.loans.reject', $loan), ['approval_notes' => 'Barang dibutuhkan untuk kegiatan sekolah.'])
            ->assertRedirect(route('loans.show', $loan));

        $this->assertSame('ditolak', $loan->fresh()->status);
        $this->assertSame('Barang dibutuhkan untuk kegiatan sekolah.', $loan->fresh()->approval_notes);
        $this->assertSame('tersedia', $item->fresh()->status);
    }

    public function test_admin_can_issue_approved_items_and_status_becomes_borrowed(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem();
        $loan = $this->createLoan($this->createUser('guru'), [$item], ['status' => 'disetujui']);
        $this->actingAs($admin, 'web');

        $this->post(route('admin.loans.issue', $loan))->assertRedirect(route('loans.show', $loan));

        $this->assertSame('berjalan', $loan->fresh()->status);
        $this->assertNotNull($loan->fresh()->issued_at);
        $this->assertSame('dipinjam', $item->fresh()->status);
        $this->assertSame('baik', $loan->details()->firstOrFail()->condition_at_loan);
    }

    public function test_issue_fails_if_an_approved_item_is_no_longer_available(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem();
        $loan = $this->createLoan($this->createUser('guru'), [$item], ['status' => 'disetujui']);
        $item->update(['status' => 'pemeliharaan']);
        $this->actingAs($admin, 'web');

        $this->from(route('loans.show', $loan))->post(route('admin.loans.issue', $loan))->assertSessionHasErrors('items');

        $this->assertSame('disetujui', $loan->fresh()->status);
        $this->assertSame('pemeliharaan', $item->fresh()->status);
    }

    public function test_kepsek_can_monitor_but_cannot_process_transactions(): void
    {
        $kepsek = $this->createUser('kepsek');
        $loan = $this->createLoan($this->createUser('guru'), [$this->createItem()]);
        $this->actingAs($kepsek, 'web');

        $this->get(route('loans.index'))->assertOk()->assertSee($loan->loan_code);
        $this->get(route('loans.show', $loan))->assertOk();
        $this->post(route('admin.loans.approve', $loan))->assertForbidden();
        $this->post(route('admin.loans.reject', $loan), ['approval_notes' => 'Tidak'])->assertForbidden();
        $this->post(route('admin.loans.issue', $loan))->assertForbidden();
    }

    public function test_unauthenticated_users_cannot_access_loan_pages_or_submit_requests(): void
    {
        $this->get(route('loans.index'))->assertRedirect(route('login'));
        $this->get(route('loans.create'))->assertRedirect(route('login'));
        $this->post(route('loans.store'), [])->assertRedirect(route('login'));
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

    private function createItem(array $attributes = []): Item
    {
        $category = Category::query()->create(['name' => 'Kategori Uji '.Str::uuid()]);
        $location = Location::query()->create(['name' => 'Lokasi Uji '.Str::uuid()]);

        return Item::query()->create(array_merge([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'inventory_code' => 'INV-'.Str::uuid(),
            'name' => 'Barang Uji',
            'condition' => 'baik',
            'status' => 'tersedia',
        ], $attributes));
    }

    private function createLoan(User $borrower, array $items, array $attributes = []): Loan
    {
        $loan = Loan::query()->create(array_merge([
            'loan_code' => 'PJM-'.Str::upper((string) Str::uuid()),
            'borrower_id' => $borrower->id,
            'planned_loan_date' => now()->addDay()->toDateString(),
            'planned_return_date' => now()->addWeek()->toDateString(),
            'purpose' => 'Kegiatan belajar',
            'status' => 'menunggu',
        ], $attributes));

        foreach ($items as $item) {
            $loan->details()->create(['item_id' => $item->id]);
        }

        return $loan;
    }

    private function requestData(array $itemIds): array
    {
        return [
            'item_ids' => $itemIds,
            'planned_loan_date' => '2026-12-15',
            'planned_return_date' => '2026-12-20',
            'purpose' => 'Kegiatan belajar',
        ];
    }
}
