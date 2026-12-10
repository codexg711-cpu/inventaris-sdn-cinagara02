<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoanController extends Controller
{
    private const ACTIVE_STATUSES = ['menunggu', 'disetujui', 'berjalan'];

    private const STATUSES = ['menunggu', 'disetujui', 'ditolak', 'berjalan', 'selesai'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);

        $query = Loan::query()
            ->with('borrower')
            ->withCount('details')
            ->when($request->user()->role === 'guru', fn (Builder $query) => $query->where('borrower_id', $request->user()->id))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('loan_code', 'like', '%'.$search.'%')
                        ->orWhereHas('borrower', fn (Builder $borrowers) => $borrowers->where('name', 'like', '%'.$search.'%'));
                });
            });

        $loans = $query->latest('requested_at')->paginate(10)->withQueryString();

        return view('loans.index', [
            ...$this->viewContext($request->user()->role),
            'loans' => $loans,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->role === 'guru', 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
        ]);

        $items = Item::query()
            ->with(['category', 'location'])
            ->where('status', 'tersedia')
            ->whereDoesntHave('loanDetails.loan', fn (Builder $query) => $query->whereIn('status', self::ACTIVE_STATUSES))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('inventory_code', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $id) => $query->where('category_id', $id))
            ->when($filters['location_id'] ?? null, fn (Builder $query, int $id) => $query->where('location_id', $id))
            ->orderBy('name')
            ->orderBy('inventory_code')
            ->get();

        return view('loans.create', [
            ...$this->viewContext('guru'),
            'items' => $items,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'locations' => Location::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'guru', 403);

        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['required', 'integer', 'distinct', Rule::exists('items', 'id')],
            'planned_loan_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'planned_return_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:planned_loan_date'],
            'purpose' => ['required', 'string', 'max:5000'],
        ]);

        $loan = DB::transaction(function () use ($request, $validated) {
            $itemIds = collect($validated['item_ids'])->map(fn ($id) => (int) $id)->sort()->values();
            $items = Item::query()->whereIn('id', $itemIds)->orderBy('id')->lockForUpdate()->get();

            if ($items->count() !== $itemIds->count() || $items->contains(fn (Item $item) => $item->status !== 'tersedia')) {
                throw ValidationException::withMessages(['item_ids' => 'Satu atau beberapa barang sudah tidak tersedia. Muat ulang daftar barang.']);
            }

            $hasActiveRequest = LoanDetail::query()
                ->whereIn('item_id', $itemIds)
                ->whereHas('loan', fn (Builder $query) => $query->whereIn('status', self::ACTIVE_STATUSES))
                ->exists();

            if ($hasActiveRequest) {
                throw ValidationException::withMessages(['item_ids' => 'Satu atau beberapa barang sudah ada dalam pengajuan aktif. Pilih unit lain.']);
            }

            $loan = Loan::query()->create([
                'loan_code' => 'PJM-'.Str::upper((string) Str::uuid()),
                'borrower_id' => $request->user()->id,
                'planned_loan_date' => $validated['planned_loan_date'],
                'planned_return_date' => $validated['planned_return_date'],
                'purpose' => $validated['purpose'],
                'status' => 'menunggu',
            ]);

            foreach ($items as $item) {
                $loan->details()->create(['item_id' => $item->id]);
            }

            return $loan;
        });

        return redirect()->route('loans.show', $loan)->with('success', 'Pengajuan peminjaman berhasil dikirim.');
    }

    public function show(Request $request, Loan $loan): View
    {
        $this->authorizeViewer($request, $loan);
        $loan->load(['borrower', 'approver', 'details.item.category', 'details.item.location']);

        return view('loans.show', [
            ...$this->viewContext($request->user()->role),
            'loan' => $loan,
        ]);
    }

    public function approve(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $loan, $validated) {
            $lockedLoan = Loan::query()->whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $this->ensureStatus($lockedLoan, 'menunggu');

            $lockedLoan->update([
                'status' => 'disetujui',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'approval_notes' => $validated['approval_notes'] ?? null,
            ]);
        });

        return redirect()->route('loans.show', $loan)->with('success', 'Pengajuan berhasil disetujui. Status barang belum berubah sampai penyerahan.');
    }

    public function reject(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $request->validate([
            'approval_notes' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $loan, $validated) {
            $lockedLoan = Loan::query()->whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $this->ensureStatus($lockedLoan, 'menunggu');

            $lockedLoan->update([
                'status' => 'ditolak',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'approval_notes' => $validated['approval_notes'],
            ]);
        });

        return redirect()->route('loans.show', $loan)->with('success', 'Pengajuan ditolak. Status barang tidak berubah.');
    }

    public function issue(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorizeAdmin($request);

        DB::transaction(function () use ($loan) {
            $lockedLoan = Loan::query()->whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $this->ensureStatus($lockedLoan, 'disetujui');

            $details = LoanDetail::query()
                ->where('loan_id', $lockedLoan->id)
                ->orderBy('item_id')
                ->get();
            $itemIds = $details->pluck('item_id')->map(fn ($id) => (int) $id)->sort()->values();

            if ($itemIds->isEmpty()) {
                throw ValidationException::withMessages(['loan' => 'Pengajuan ini tidak memiliki detail barang.']);
            }

            $items = Item::query()->whereIn('id', $itemIds)->orderBy('id')->lockForUpdate()->get();

            if ($items->count() !== $itemIds->count() || $items->contains(fn (Item $item) => $item->status !== 'tersedia')) {
                throw ValidationException::withMessages(['items' => 'Penyerahan dibatalkan karena satu atau beberapa barang tidak lagi tersedia.']);
            }

            $hasOtherActiveLoan = LoanDetail::query()
                ->whereIn('item_id', $itemIds)
                ->where('loan_id', '!=', $lockedLoan->id)
                ->whereHas('loan', fn (Builder $query) => $query->whereIn('status', self::ACTIVE_STATUSES))
                ->exists();

            if ($hasOtherActiveLoan) {
                throw ValidationException::withMessages(['items' => 'Penyerahan dibatalkan karena barang tercatat pada transaksi aktif lain.']);
            }

            foreach ($items as $item) {
                $item->update(['status' => 'dipinjam']);
                $details->firstWhere('item_id', $item->id)?->update(['condition_at_loan' => $item->condition]);
            }

            $lockedLoan->update([
                'status' => 'berjalan',
                'issued_at' => now(),
            ]);
        });

        return redirect()->route('loans.show', $loan)->with('success', 'Barang telah diserahkan dan status unit diperbarui menjadi dipinjam.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403);
    }

    private function authorizeViewer(Request $request, Loan $loan): void
    {
        if ($request->user()->role === 'guru') {
            abort_unless((int) $loan->borrower_id === (int) $request->user()->id, 403);

            return;
        }

        abort_unless(in_array($request->user()->role, ['admin', 'kepsek'], true), 403);
    }

    private function ensureStatus(Loan $loan, string $expected): void
    {
        if ($loan->status !== $expected) {
            throw ValidationException::withMessages(['loan' => 'Status transaksi sudah berubah. Muat ulang detail pengajuan sebelum melakukan aksi.']);
        }
    }

    /** @return array{role: string, roleLabel: string, menu: list<string>} */
    private function viewContext(string $role): array
    {
        [$roleLabel, $menu] = match ($role) {
            'admin' => ['Administrator', [
                'Data pengguna', 'Kategori barang', 'Lokasi barang', 'Inventaris',
                'Peminjaman', 'Pengembalian', 'Laporan',
            ]],
            'guru' => ['Guru', [
                'Data inventaris', 'Kategori barang', 'Lokasi barang', 'Ajukan peminjaman',
                'Riwayat peminjaman', 'Status peminjaman', 'Riwayat pengembalian',
            ]],
            'kepsek' => ['Kepala Sekolah', [
                'Data inventaris', 'Kategori barang', 'Lokasi barang', 'Monitoring peminjaman',
                'Monitoring pengembalian', 'Laporan',
            ]],
            default => abort(403),
        };

        return ['role' => $role, 'roleLabel' => $roleLabel, 'menu' => $menu];
    }
}
