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

class ReportManagementTest extends TestCase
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
            throw new \RuntimeException('Report tests stopped: unexpected database.');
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

    public function test_inventory_report_shows_one_row_per_item_and_applies_search_and_filters(): void
    {
        $admin = $this->createUser('admin');
        [$category, $location] = $this->createReferences();
        $item = $this->createItem($category, $location, [
            'inventory_code' => 'RPT-'.Str::uuid(),
            'name' => 'Laptop Laporan',
            'brand' => 'Merek Uji',
            'acquisition_date' => '2024-02-12',
            'condition' => 'baik',
            'status' => 'tersedia',
        ]);
        $other = $this->createItem($category, $location, ['inventory_code' => 'OTHER-'.Str::uuid(), 'name' => 'Barang Lain']);
        $this->actingAs($admin, 'web');

        $this->get(route('reports.inventory', [
            'search' => 'Laptop Laporan',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'condition' => 'baik',
            'status' => 'tersedia',
            'date_from' => '2024-01-01',
            'date_to' => '2024-12-31',
        ]))->assertOk()
            ->assertSee($item->inventory_code)
            ->assertSee($category->name)
            ->assertSee($location->name)
            ->assertSee('Merek Uji')
            ->assertSee('12/02/2024')
            ->assertDontSee($other->inventory_code);
    }

    public function test_loan_report_lists_each_unit_and_counts_distinct_transactions(): void
    {
        $admin = $this->createUser('admin');
        $borrower = $this->createUser('guru');
        [$category, $location] = $this->createReferences();
        $first = $this->createItem($category, $location, ['inventory_code' => 'LOAN-RPT-'.Str::uuid(), 'name' => 'Unit Satu']);
        $second = $this->createItem($category, $location, ['inventory_code' => 'LOAN-RPT-'.Str::uuid(), 'name' => 'Unit Dua']);
        $loan = $this->createLoan($borrower, [$first, $second]);
        $this->actingAs($admin, 'web');

        $this->get(route('reports.loans', ['search' => $loan->loan_code]))
            ->assertOk()
            ->assertSee($first->inventory_code)
            ->assertSee($second->inventory_code)
            ->assertSee('2 unit · 1 transaksi')
            ->assertSee('Tujuan laporan');
    }

    public function test_loan_date_basis_filter_uses_the_selected_date_column(): void
    {
        $admin = $this->createUser('admin');
        [$category, $location] = $this->createReferences();
        $item = $this->createItem($category, $location);
        $loan = $this->createLoan($this->createUser('guru'), [$item], [
            'loan_code' => 'DATE-RPT-'.Str::uuid(),
            'requested_at' => '2024-01-05 10:00:00',
            'planned_loan_date' => '2024-02-10',
            'planned_return_date' => '2024-02-20',
            'issued_at' => '2024-02-11 08:30:00',
        ]);
        $this->actingAs($admin, 'web');

        $this->get(route('reports.loans', ['date_basis' => 'planned_loan_date', 'date_from' => '2024-02-01', 'date_to' => '2024-02-28']))
            ->assertOk()->assertSee($loan->loan_code);
        $this->get(route('reports.loans', ['date_basis' => 'requested_at', 'date_from' => '2024-02-01', 'date_to' => '2024-02-28']))
            ->assertOk()->assertDontSee($loan->loan_code);
    }

    public function test_return_report_lists_each_return_detail_for_staged_returns(): void
    {
        $admin = $this->createUser('admin');
        $borrower = $this->createUser('guru');
        $first = $this->createItem(attributes: ['status' => 'tersedia']);
        $second = $this->createItem(attributes: ['status' => 'tersedia']);
        $loan = $this->createLoan($borrower, [$first, $second]);
        $firstReturn = $this->createReturn($loan, $borrower, [[$loan->details()->where('item_id', $first->id)->firstOrFail(), 'baik', 'Catatan satu']], ['return_code' => 'RET-RPT-'.Str::uuid(), 'returned_at' => '2024-03-01 10:00:00']);
        $secondReturn = $this->createReturn($loan, $borrower, [[$loan->details()->where('item_id', $second->id)->firstOrFail(), 'rusak_ringan', 'Catatan dua']], ['return_code' => 'RET-RPT-'.Str::uuid(), 'returned_at' => '2024-03-02 11:00:00']);
        $this->actingAs($admin, 'web');

        $this->get(route('reports.returns', ['date_from' => '2024-03-01', 'date_to' => '2024-03-02']))
            ->assertOk()
            ->assertSee($firstReturn->return_code)
            ->assertSee($secondReturn->return_code)
            ->assertSee($first->inventory_code)
            ->assertSee($second->inventory_code)
            ->assertSee('2 unit · 2 transaksi')
            ->assertSee('Catatan dua');
    }

    public function test_inventory_summary_aggregates_units_by_category_location_condition_and_status(): void
    {
        $admin = $this->createUser('admin');
        [$category, $location] = $this->createReferences();
        $this->createItem($category, $location, ['condition' => 'baik', 'status' => 'tersedia']);
        $this->createItem($category, $location, ['condition' => 'rusak_ringan', 'status' => 'pemeliharaan']);
        $this->actingAs($admin, 'web');

        $this->get(route('reports.summary', ['category_id' => $category->id, 'location_id' => $location->id]))
            ->assertOk()
            ->assertSee('2 unit')
            ->assertSee($category->name)
            ->assertSee($location->name)
            ->assertSee('Rusak ringan')
            ->assertSee('Pemeliharaan');

        $this->get(route('reports.summary', ['category_id' => $category->id, 'condition' => 'baik', 'status' => 'tersedia']))
            ->assertOk()->assertSee('1 unit');
    }

    public function test_teacher_only_sees_own_loan_and_return_reports(): void
    {
        $teacher = $this->createUser('guru');
        $otherTeacher = $this->createUser('guru');
        $ownItem = $this->createItem();
        $otherItem = $this->createItem();
        $ownLoan = $this->createLoan($teacher, [$ownItem], ['loan_code' => 'OWN-'.Str::uuid()]);
        $otherLoan = $this->createLoan($otherTeacher, [$otherItem], ['loan_code' => 'OTHER-'.Str::uuid()]);
        $ownReturn = $this->createReturn($ownLoan, $this->createUser('admin'), [[$ownLoan->details()->firstOrFail(), 'baik', 'Milik guru']], ['return_code' => 'OWNRET-'.Str::uuid()]);
        $otherReturn = $this->createReturn($otherLoan, $this->createUser('admin'), [[$otherLoan->details()->firstOrFail(), 'baik', 'Milik guru lain']], ['return_code' => 'OTHERRET-'.Str::uuid()]);
        $this->actingAs($teacher, 'web');

        $this->get(route('reports.loans'))->assertOk()->assertSee($ownLoan->loan_code)->assertDontSee($otherLoan->loan_code);
        $this->get(route('reports.returns'))->assertOk()->assertSee($ownReturn->return_code)->assertDontSee($otherReturn->return_code);
        $this->get(route('reports.summary'))->assertForbidden();
        $this->get(route('reports.print', 'summary'))->assertForbidden();
        $this->get(route('reports.export', 'summary'))->assertForbidden();
    }

    public function test_admin_and_principal_can_view_global_reports_and_print_pages(): void
    {
        [$category, $location] = $this->createReferences();
        $item = $this->createItem($category, $location, ['inventory_code' => 'GLOBAL-'.Str::uuid()]);
        $loan = $this->createLoan($this->createUser('guru'), [$item]);
        $return = $this->createReturn($loan, $this->createUser('admin'), [[$loan->details()->firstOrFail(), 'baik', 'global']], ['return_code' => 'GLOBALRET-'.Str::uuid()]);

        foreach (['admin', 'kepsek'] as $role) {
            $this->actingAs($this->createUser($role), 'web');
            $this->get(route('reports.index'))->assertOk();
            $this->get(route('reports.inventory'))->assertOk()->assertSee($item->inventory_code);
            $this->get(route('reports.loans'))->assertOk()->assertSee($loan->loan_code);
            $this->get(route('reports.returns'))->assertOk()->assertSee($return->return_code);
            $this->get(route('reports.summary'))->assertOk();
            $this->get(route('reports.print', 'loans'))->assertOk()->assertSee($loan->loan_code);
            $this->get(route('reports.print', 'returns'))->assertOk()->assertSee($return->return_code);
            auth('web')->logout();
        }
    }

    public function test_csv_export_uses_active_filters_and_neutralizes_formula_values(): void
    {
        $admin = $this->createUser('admin');
        [$category, $location] = $this->createReferences();
        $formulaItem = $this->createItem($category, $location, ['inventory_code' => 'CSV-'.Str::uuid(), 'name' => '=HYPERLINK("https://bad.test")']);
        $otherItem = $this->createItem($category, $location, ['inventory_code' => 'NOCSV-'.Str::uuid(), 'name' => 'Tidak cocok']);
        $this->actingAs($admin, 'web');

        $response = $this->get(route('reports.export', ['report' => 'inventory', 'search' => $formulaItem->inventory_code, 'condition' => 'baik']));
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('laporan-inventaris.csv', $response->headers->get('content-disposition'));
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString($formulaItem->inventory_code, $csv);
        $this->assertStringNotContainsString($otherItem->inventory_code, $csv);
    }

    public function test_csv_exports_and_print_pages_obey_teacher_ownership(): void
    {
        $teacher = $this->createUser('guru');
        $otherTeacher = $this->createUser('guru');
        $ownItem = $this->createItem();
        $otherItem = $this->createItem();
        $ownLoan = $this->createLoan($teacher, [$ownItem], ['loan_code' => 'CSVOWN-'.Str::uuid()]);
        $otherLoan = $this->createLoan($otherTeacher, [$otherItem], ['loan_code' => 'CSVOTHER-'.Str::uuid()]);
        $ownReturn = $this->createReturn($ownLoan, $this->createUser('admin'), [[$ownLoan->details()->firstOrFail(), 'baik', 'own']], ['return_code' => 'CSVOWNRET-'.Str::uuid()]);
        $otherReturn = $this->createReturn($otherLoan, $this->createUser('admin'), [[$otherLoan->details()->firstOrFail(), 'baik', 'other']], ['return_code' => 'CSVOTHERRET-'.Str::uuid()]);
        $this->actingAs($teacher, 'web');

        $loanCsv = $this->get(route('reports.export', 'loans'))->assertOk()->streamedContent();
        $this->assertStringContainsString($ownLoan->loan_code, $loanCsv);
        $this->assertStringNotContainsString($otherLoan->loan_code, $loanCsv);
        $returnCsv = $this->get(route('reports.export', 'returns'))->assertOk()->streamedContent();
        $this->assertStringContainsString($ownReturn->return_code, $returnCsv);
        $this->assertStringNotContainsString($otherReturn->return_code, $returnCsv);
        $this->get(route('reports.print', 'loans'))->assertOk()->assertSee($ownLoan->loan_code)->assertDontSee($otherLoan->loan_code);
        $this->get(route('reports.print', 'returns'))->assertOk()->assertSee($ownReturn->return_code)->assertDontSee($otherReturn->return_code);
        $this->get(route('reports.export', 'summary'))->assertForbidden();
    }

    public function test_guest_cannot_access_report_pages_print_or_exports(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.inventory'))->assertRedirect(route('login'));
        $this->get(route('reports.print', 'inventory'))->assertRedirect(route('login'));
        $this->get(route('reports.export', 'inventory'))->assertRedirect(route('login'));
    }

    private function createUser(string $role): User
    {
        return User::query()->create([
            'name' => ucfirst($role).' '.Str::random(6),
            'email' => $role.'-'.Str::uuid().'@example.test',
            'password' => Hash::make('Password-uji-123'),
            'role' => $role,
        ]);
    }

    private function createReferences(): array
    {
        return [
            Category::query()->create(['name' => 'Kategori Laporan '.Str::uuid()]),
            Location::query()->create(['name' => 'Lokasi Laporan '.Str::uuid()]),
        ];
    }

    private function createItem(?Category $category = null, ?Location $location = null, array $attributes = []): Item
    {
        $category ??= Category::query()->create(['name' => 'Kategori Item '.Str::uuid()]);
        $location ??= Location::query()->create(['name' => 'Lokasi Item '.Str::uuid()]);

        return Item::query()->create(array_merge([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'inventory_code' => 'INV-RPT-'.Str::uuid(),
            'name' => 'Barang Laporan',
            'condition' => 'baik',
            'status' => 'tersedia',
            'acquisition_date' => '2024-01-15',
        ], $attributes));
    }

    private function createLoan(User $borrower, array $items, array $attributes = []): Loan
    {
        $loan = Loan::query()->create(array_merge([
            'loan_code' => 'PJM-RPT-'.Str::uuid(),
            'borrower_id' => $borrower->id,
            'requested_at' => '2024-01-10 09:00:00',
            'planned_loan_date' => '2024-02-10',
            'planned_return_date' => '2024-02-20',
            'purpose' => 'Tujuan laporan',
            'status' => 'berjalan',
            'issued_at' => '2024-02-10 08:00:00',
        ], $attributes));

        foreach ($items as $item) {
            $loan->details()->create(['item_id' => $item->id, 'condition_at_loan' => 'baik']);
        }

        return $loan;
    }

    private function createReturn(Loan $loan, User $receiver, array $details, array $attributes = []): ItemReturn
    {
        $record = ItemReturn::query()->create(array_merge([
            'return_code' => 'KMB-RPT-'.Str::uuid(),
            'loan_id' => $loan->id,
            'received_by' => $receiver->id,
            'returned_at' => '2024-03-01 10:00:00',
            'notes' => 'Catatan transaksi laporan',
        ], $attributes));

        foreach ($details as [$loanDetail, $condition, $note]) {
            $record->details()->create([
                'loan_detail_id' => $loanDetail->id,
                'condition_at_return' => $condition,
                'notes' => $note,
            ]);
        }

        return $record;
    }
}
