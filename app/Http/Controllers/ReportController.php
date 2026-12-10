<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemReturn;
use App\Models\LoanDetail;
use App\Models\ReturnDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const CONDITIONS = ['baik', 'rusak_ringan', 'rusak_berat'];

    private const ITEM_STATUSES = ['tersedia', 'dipinjam', 'pemeliharaan', 'tidak_aktif'];

    private const LOAN_STATUSES = ['menunggu', 'disetujui', 'ditolak', 'berjalan', 'selesai'];

    private const DATE_BASES = ['requested_at', 'planned_loan_date', 'issued_at'];

    public function index(Request $request): View
    {
        $role = $request->user()->role;
        abort_unless(in_array($role, ['admin', 'guru', 'kepsek'], true), 403);

        $context = $this->viewContext($role);
        $reports = [
            ['key' => 'inventory', 'title' => 'Laporan Inventaris Barang', 'description' => 'Rincian unit barang berdasarkan kategori, lokasi, kondisi, dan status.'],
            ['key' => 'loans', 'title' => 'Laporan Peminjaman Barang', 'description' => $role === 'guru' ? 'Pengajuan dan unit barang yang Anda pinjam.' : 'Rincian pengajuan, penyerahan, peminjam, dan unit barang.'],
            ['key' => 'returns', 'title' => 'Laporan Pengembalian Barang', 'description' => $role === 'guru' ? 'Riwayat pengembalian unit dari transaksi Anda.' : 'Rincian batch pengembalian dan kondisi setiap unit.'],
        ];

        if ($role !== 'guru') {
            $reports[] = ['key' => 'summary', 'title' => 'Rekapitulasi Inventaris', 'description' => 'Jumlah unit menurut kategori, lokasi, kondisi, dan status.'];
        }

        return view('reports.index', [...$context, 'reports' => $reports]);
    }

    public function inventory(Request $request): View
    {
        $filters = $this->validateInventoryFilters($request);
        $rows = $this->inventoryQuery($filters)->orderBy('items.name')->orderBy('items.inventory_code')->paginate(25)->withQueryString();

        return view('reports.inventory', [
            ...$this->viewContext($request->user()->role),
            'filters' => $filters,
            'rows' => $rows,
            'categories' => $this->categories(),
            'locations' => $this->locations(),
            'printMode' => false,
            'reportTitle' => 'Laporan Inventaris Barang',
            'periodLabel' => $this->periodLabel($filters),
        ]);
    }

    public function loans(Request $request): View
    {
        $filters = $this->validateLoanFilters($request);
        $query = $this->loanDetailQuery($request->user(), $filters);
        $transactionCount = (clone $query)->distinct()->count('loan_id');
        $unitCount = (clone $query)->count('loan_details.id');
        $rows = $query->orderBy('loan_details.id')->paginate(25)->withQueryString();

        return view('reports.loans', [
            ...$this->viewContext($request->user()->role),
            'filters' => $filters,
            'rows' => $rows,
            'transactionCount' => $transactionCount,
            'unitCount' => $unitCount,
            'printMode' => false,
            'reportTitle' => 'Laporan Peminjaman Barang',
            'periodLabel' => $this->periodLabel($filters, true),
        ]);
    }

    public function returns(Request $request): View
    {
        $filters = $this->validateReturnFilters($request);
        $query = $this->returnDetailQuery($request->user(), $filters);
        $unitCount = (clone $query)->count('return_details.id');
        $transactionCount = (clone $query)->distinct()->count('return_id');
        $rows = $query->orderBy('return_details.id')->paginate(25)->withQueryString();

        return view('reports.returns', [
            ...$this->viewContext($request->user()->role),
            'filters' => $filters,
            'rows' => $rows,
            'transactionCount' => $transactionCount,
            'unitCount' => $unitCount,
            'printMode' => false,
            'reportTitle' => 'Laporan Pengembalian Barang',
            'periodLabel' => $this->periodLabel($filters),
        ]);
    }

    public function summary(Request $request): View
    {
        $this->authorizeGlobalReports($request->user());
        $filters = $this->validateSummaryFilters($request);

        return view('reports.summary', [
            ...$this->viewContext($request->user()->role),
            'filters' => $filters,
            'totalUnits' => $this->summaryItemQuery($filters)->count(),
            'byCategory' => $this->summaryGroups($filters, 'category'),
            'byLocation' => $this->summaryGroups($filters, 'location'),
            'byCondition' => $this->summaryGroups($filters, 'condition'),
            'byStatus' => $this->summaryGroups($filters, 'status'),
            'categories' => $this->categories(),
            'locations' => $this->locations(),
            'printMode' => false,
            'reportTitle' => 'Rekapitulasi Inventaris',
            'periodLabel' => 'Seluruh tanggal perolehan',
        ]);
    }

    public function print(Request $request, string $report): View
    {
        $this->authorizeReport($request->user(), $report);

        return match ($report) {
            'inventory' => $this->printInventory($request),
            'loans' => $this->printLoans($request),
            'returns' => $this->printReturns($request),
            'summary' => $this->printSummary($request),
            default => abort(404),
        };
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        $this->authorizeReport($request->user(), $report);

        return match ($report) {
            'inventory' => $this->exportInventory($request),
            'loans' => $this->exportLoans($request),
            'returns' => $this->exportReturns($request),
            'summary' => $this->exportSummary($request),
            default => abort(404),
        };
    }

    private function printInventory(Request $request): View
    {
        $filters = $this->validateInventoryFilters($request);

        return view('reports.inventory', [
            ...$this->viewContext($request->user()->role),
            'filters' => $filters,
            'rows' => $this->inventoryQuery($filters)->orderBy('items.name')->orderBy('items.inventory_code')->get(),
            'categories' => $this->categories(),
            'locations' => $this->locations(),
            'printMode' => true,
            'reportTitle' => 'Laporan Inventaris Barang',
            'periodLabel' => $this->periodLabel($filters),
        ]);
    }

    private function printLoans(Request $request): View
    {
        $filters = $this->validateLoanFilters($request);
        $query = $this->loanDetailQuery($request->user(), $filters);

        return view('reports.loans', [
            ...$this->viewContext($request->user()->role),
            'filters' => $filters,
            'rows' => $query->orderBy('loan_details.id')->get(),
            'transactionCount' => (clone $query)->distinct()->count('loan_id'),
            'unitCount' => (clone $query)->count('loan_details.id'),
            'printMode' => true,
            'reportTitle' => 'Laporan Peminjaman Barang',
            'periodLabel' => $this->periodLabel($filters, true),
        ]);
    }

    private function printReturns(Request $request): View
    {
        $filters = $this->validateReturnFilters($request);
        $query = $this->returnDetailQuery($request->user(), $filters);

        return view('reports.returns', [
            ...$this->viewContext($request->user()->role),
            'filters' => $filters,
            'rows' => $query->orderBy('return_details.id')->get(),
            'transactionCount' => (clone $query)->distinct()->count('return_id'),
            'unitCount' => (clone $query)->count('return_details.id'),
            'printMode' => true,
            'reportTitle' => 'Laporan Pengembalian Barang',
            'periodLabel' => $this->periodLabel($filters),
        ]);
    }

    private function printSummary(Request $request): View
    {
        $this->authorizeGlobalReports($request->user());
        $filters = $this->validateSummaryFilters($request);

        return view('reports.summary', [
            ...$this->viewContext($request->user()->role),
            'filters' => $filters,
            'totalUnits' => $this->summaryItemQuery($filters)->count(),
            'byCategory' => $this->summaryGroups($filters, 'category'),
            'byLocation' => $this->summaryGroups($filters, 'location'),
            'byCondition' => $this->summaryGroups($filters, 'condition'),
            'byStatus' => $this->summaryGroups($filters, 'status'),
            'categories' => $this->categories(),
            'locations' => $this->locations(),
            'printMode' => true,
            'reportTitle' => 'Rekapitulasi Inventaris',
            'periodLabel' => 'Seluruh tanggal perolehan',
        ]);
    }

    private function exportInventory(Request $request): StreamedResponse
    {
        $filters = $this->validateInventoryFilters($request);
        $query = $this->inventoryQuery($filters)->orderBy('items.id');

        return $this->csvDownload('laporan-inventaris.csv', ['Kode inventaris', 'Nama barang', 'Kategori', 'Lokasi', 'Merek', 'Tanggal perolehan', 'Kondisi', 'Status'], function ($file) use ($query) {
            $query->chunkById(500, function ($items) use ($file) {
                foreach ($items as $item) {
                    $this->writeCsvRow($file, [$item->inventory_code, $item->name, $item->category->name, $item->location->name, $item->brand, $item->acquisition_date?->format('Y-m-d'), $this->conditionLabel($item->condition), $this->itemStatusLabel($item->status)]);
                }
            }, 'items.id', 'id');
        });
    }

    private function exportLoans(Request $request): StreamedResponse
    {
        $filters = $this->validateLoanFilters($request);
        $query = $this->loanDetailQuery($request->user(), $filters)->orderBy('loan_details.id');

        return $this->csvDownload('laporan-peminjaman.csv', ['Kode peminjaman', 'Nama peminjam', 'Tanggal pengajuan', 'Rencana peminjaman', 'Rencana pengembalian', 'Penyerahan aktual', 'Tujuan', 'Kode inventaris', 'Nama barang', 'Status peminjaman'], function ($file) use ($query) {
            $query->chunkById(500, function ($details) use ($file) {
                foreach ($details as $detail) {
                    $loan = $detail->loan;
                    $this->writeCsvRow($file, [$loan->loan_code, $loan->borrower->name, $loan->requested_at?->format('Y-m-d H:i:s'), $loan->planned_loan_date?->format('Y-m-d'), $loan->planned_return_date?->format('Y-m-d'), $loan->issued_at?->format('Y-m-d H:i:s'), $loan->purpose, $detail->item->inventory_code, $detail->item->name, $this->loanStatusLabel($loan->status)]);
                }
            }, 'loan_details.id', 'id');
        });
    }

    private function exportReturns(Request $request): StreamedResponse
    {
        $filters = $this->validateReturnFilters($request);
        $query = $this->returnDetailQuery($request->user(), $filters)->orderBy('return_details.id');

        return $this->csvDownload('laporan-pengembalian.csv', ['Kode pengembalian', 'Kode peminjaman', 'Nama peminjam', 'Petugas penerima', 'Tanggal pengembalian', 'Kode inventaris', 'Nama barang', 'Kondisi saat kembali', 'Catatan transaksi', 'Catatan unit'], function ($file) use ($query) {
            $query->chunkById(500, function ($details) use ($file) {
                foreach ($details as $detail) {
                    $record = $detail->itemReturn;
                    $this->writeCsvRow($file, [$record->return_code, $record->loan->loan_code, $record->loan->borrower->name, $record->receiver->name, $record->returned_at?->format('Y-m-d H:i:s'), $detail->loanDetail->item->inventory_code, $detail->loanDetail->item->name, $this->conditionLabel($detail->condition_at_return), $record->notes, $detail->notes]);
                }
            }, 'return_details.id', 'id');
        });
    }

    private function exportSummary(Request $request): StreamedResponse
    {
        $this->authorizeGlobalReports($request->user());
        $filters = $this->validateSummaryFilters($request);

        return $this->csvDownload('rekapitulasi-inventaris.csv', ['Rekapitulasi inventaris', 'Jumlah unit'], function ($file) use ($filters) {
            $this->writeCsvRow($file, ['Total unit barang', $this->summaryItemQuery($filters)->count()]);
            foreach ([['Kategori', 'category'], ['Lokasi', 'location'], ['Kondisi', 'condition'], ['Status', 'status']] as [$title, $group]) {
                $this->writeCsvRow($file, []);
                $this->writeCsvRow($file, [$title, 'Jumlah unit']);
                foreach ($this->summaryGroups($filters, $group) as $row) {
                    $this->writeCsvRow($file, [$row->label, $row->total]);
                }
            }
        });
    }

    private function csvDownload(string $filename, array $headers, callable $writeRows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $writeRows) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            $this->writeCsvRow($file, $headers);
            $writeRows($file);
            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function writeCsvRow($file, array $values): void
    {
        $safeValues = array_map(function ($value) {
            if ($value === null || $value === '') {
                return '—';
            }

            if (is_string($value) && preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value)) {
                return "'".$value;
            }

            return $value;
        }, $values);

        fputcsv($file, $safeValues, ',', '"', '\\');
    }

    private function validateInventoryFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'status' => ['nullable', Rule::in(self::ITEM_STATUSES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    private function validateLoanFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(self::LOAN_STATUSES)],
            'date_basis' => ['nullable', Rule::in(self::DATE_BASES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    private function validateReturnFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    private function validateSummaryFilters(Request $request): array
    {
        return $request->validate([
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'status' => ['nullable', Rule::in(self::ITEM_STATUSES)],
        ]);
    }

    private function inventoryQuery(array $filters): Builder
    {
        return Item::query()
            ->with(['category', 'location'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('inventory_code', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $id) => $query->where('category_id', $id))
            ->when($filters['location_id'] ?? null, fn (Builder $query, int $id) => $query->where('location_id', $id))
            ->when($filters['condition'] ?? null, fn (Builder $query, string $condition) => $query->where('condition', $condition))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('acquisition_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('acquisition_date', '<=', $date));
    }

    private function loanDetailQuery(User $user, array $filters): Builder
    {
        return LoanDetail::query()
            ->with(['loan.borrower', 'item.category', 'item.location'])
            ->whereHas('loan', function (Builder $query) use ($user, $filters) {
                if ($user->role === 'guru') {
                    $query->where('borrower_id', $user->id);
                }

                if ($filters['status'] ?? null) {
                    $query->where('status', $filters['status']);
                }

                if ($filters['search'] ?? null) {
                    $search = $filters['search'];
                    $query->where(function (Builder $query) use ($search) {
                        $query->where('loan_code', 'like', '%'.$search.'%')
                            ->orWhereHas('borrower', fn (Builder $borrowers) => $borrowers->where('name', 'like', '%'.$search.'%'));
                    });
                }

                $basis = $filters['date_basis'] ?? 'requested_at';
                if ($filters['date_from'] ?? null) {
                    $query->whereDate($basis, '>=', $filters['date_from']);
                }
                if ($filters['date_to'] ?? null) {
                    $query->whereDate($basis, '<=', $filters['date_to']);
                }
            });
    }

    private function returnDetailQuery(User $user, array $filters): Builder
    {
        return ReturnDetail::query()
            ->with(['itemReturn.loan.borrower', 'itemReturn.receiver', 'loanDetail.item'])
            ->whereHas('itemReturn', function (Builder $query) use ($user, $filters) {
                if ($user->role === 'guru') {
                    $query->whereHas('loan', fn (Builder $loans) => $loans->where('borrower_id', $user->id));
                }

                if ($filters['date_from'] ?? null) {
                    $query->whereDate('returned_at', '>=', $filters['date_from']);
                }
                if ($filters['date_to'] ?? null) {
                    $query->whereDate('returned_at', '<=', $filters['date_to']);
                }

                if ($filters['search'] ?? null) {
                    $search = $filters['search'];
                    $query->where(function (Builder $query) use ($search) {
                        $query->where('return_code', 'like', '%'.$search.'%')
                            ->orWhereHas('loan', function (Builder $loans) use ($search) {
                                $loans->where('loan_code', 'like', '%'.$search.'%')
                                    ->orWhereHas('borrower', fn (Builder $borrowers) => $borrowers->where('name', 'like', '%'.$search.'%'));
                            });
                    });
                }
            })
            ->when($filters['condition'] ?? null, fn (Builder $query, string $condition) => $query->where('condition_at_return', $condition));
    }

    private function summaryItemQuery(array $filters): Builder
    {
        return Item::query()
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $id) => $query->where('category_id', $id))
            ->when($filters['location_id'] ?? null, fn (Builder $query, int $id) => $query->where('location_id', $id))
            ->when($filters['condition'] ?? null, fn (Builder $query, string $condition) => $query->where('condition', $condition))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));
    }

    private function summaryGroups(array $filters, string $group): array
    {
        $query = DB::table('items');
        $query->when($filters['category_id'] ?? null, fn (QueryBuilder $query, int $id) => $query->where('items.category_id', $id))
            ->when($filters['location_id'] ?? null, fn (QueryBuilder $query, int $id) => $query->where('items.location_id', $id))
            ->when($filters['condition'] ?? null, fn (QueryBuilder $query, string $condition) => $query->where('items.condition', $condition))
            ->when($filters['status'] ?? null, fn (QueryBuilder $query, string $status) => $query->where('items.status', $status));

        if ($group === 'category') {
            return $query->join('categories', 'categories.id', '=', 'items.category_id')
                ->select('categories.name as label')->selectRaw('COUNT(items.id) as total')
                ->groupBy('categories.id', 'categories.name')->orderBy('categories.name')->get()->all();
        }

        if ($group === 'location') {
            return $query->join('locations', 'locations.id', '=', 'items.location_id')
                ->select('locations.name as label')->selectRaw('COUNT(items.id) as total')
                ->groupBy('locations.id', 'locations.name')->orderBy('locations.name')->get()->all();
        }

        return $query->select("items.{$group} as label")->selectRaw('COUNT(items.id) as total')
            ->groupBy("items.{$group}")->orderBy("items.{$group}")->get()->all();
    }

    private function categories()
    {
        return \App\Models\Category::query()->orderBy('name')->get(['id', 'name']);
    }

    private function locations()
    {
        return \App\Models\Location::query()->orderBy('name')->get(['id', 'name']);
    }

    private function periodLabel(array $filters, bool $loan = false): string
    {
        $from = $filters['date_from'] ?? null;
        $to = $filters['date_to'] ?? null;
        $dateNames = ['requested_at' => 'Tanggal pengajuan', 'planned_loan_date' => 'Rencana peminjaman', 'issued_at' => 'Tanggal penyerahan'];
        $basis = $loan ? ($dateNames[$filters['date_basis'] ?? 'requested_at'] ?? 'Tanggal pengajuan') : 'Tanggal';

        if (! $from && ! $to) {
            return 'Semua periode'.($loan ? ' · '.$basis : '');
        }

        return $basis.': '.($from ?: 'awal'). ' — '.($to ?: 'hari ini');
    }

    private function conditionLabel(string $condition): string
    {
        return ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$condition] ?? $condition;
    }

    private function itemStatusLabel(string $status): string
    {
        return ['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'pemeliharaan' => 'Pemeliharaan', 'tidak_aktif' => 'Tidak aktif'][$status] ?? $status;
    }

    private function loanStatusLabel(string $status): string
    {
        return ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'][$status] ?? $status;
    }

    private function authorizeGlobalReports(User $user): void
    {
        abort_unless(in_array($user->role, ['admin', 'kepsek'], true), 403);
    }

    private function authorizeReport(User $user, string $report): void
    {
        abort_unless(in_array($report, ['inventory', 'loans', 'returns', 'summary'], true), 404);
        if ($report === 'summary') {
            $this->authorizeGlobalReports($user);
            return;
        }

        abort_unless(in_array($user->role, ['admin', 'guru', 'kepsek'], true), 403);
    }

    /** @return array{role: string, roleLabel: string, menu: list<string>} */
    private function viewContext(string $role): array
    {
        [$roleLabel, $menu] = match ($role) {
            'admin' => ['Administrator', ['Data pengguna', 'Kategori barang', 'Lokasi barang', 'Inventaris', 'Peminjaman', 'Pengembalian', 'Laporan']],
            'guru' => ['Guru', ['Data inventaris', 'Kategori barang', 'Lokasi barang', 'Ajukan peminjaman', 'Riwayat peminjaman', 'Status peminjaman', 'Riwayat pengembalian']],
            'kepsek' => ['Kepala Sekolah', ['Data inventaris', 'Kategori barang', 'Lokasi barang', 'Monitoring peminjaman', 'Monitoring pengembalian', 'Laporan']],
            default => abort(403),
        };

        if ($role === 'guru') {
            $menu[] = 'Laporan';
        }

        return ['role' => $role, 'roleLabel' => $roleLabel, 'menu' => $menu];
    }
}
