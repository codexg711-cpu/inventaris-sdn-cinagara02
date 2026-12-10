<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemReturn;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\ReturnDetail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReturnController extends Controller
{
    private const CONDITIONS = ['baik', 'rusak_ringan', 'rusak_berat'];

    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255']]);
        $role = $request->user()->role;

        $loansQuery = Loan::query()
            ->with(['borrower', 'details.item', 'details.returnDetail.itemReturn'])
            ->withCount('details')
            ->withCount(['details as returned_details_count' => fn (Builder $query) => $query->whereHas('returnDetail')])
            ->when($role === 'admin', fn (Builder $query) => $query->where('status', 'berjalan'))
            ->when($role === 'guru', fn (Builder $query) => $query->where('borrower_id', $request->user()->id))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->searchLoans($query, $search));

        $loans = $loansQuery->latest('requested_at')->paginate(10, ['*'], 'loans_page')->withQueryString();

        $returnsQuery = ItemReturn::query()
            ->with(['loan.borrower', 'receiver'])
            ->withCount('details')
            ->when($role === 'guru', fn (Builder $query) => $query->whereHas('loan', fn (Builder $loans) => $loans->where('borrower_id', $request->user()->id)))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('return_code', 'like', '%'.$search.'%')
                        ->orWhereHas('loan', fn (Builder $loans) => $loans->where('loan_code', 'like', '%'.$search.'%')->orWhereHas('borrower', fn (Builder $users) => $users->where('name', 'like', '%'.$search.'%')));
                });
            });

        $returns = $returnsQuery->latest('returned_at')->paginate(10, ['*'], 'returns_page')->withQueryString();

        return view('returns.index', [
            ...$this->viewContext($role),
            'filters' => $filters,
            'loans' => $loans,
            'returns' => $returns,
        ]);
    }

    public function create(Request $request, Loan $loan): View
    {
        $this->authorizeAdmin($request);
        abort_unless($loan->status === 'berjalan', 404);

        $loan->load('borrower');
        $details = $loan->details()
            ->with(['item.category', 'item.location'])
            ->whereDoesntHave('returnDetail')
            ->whereHas('item', fn (Builder $query) => $query->where('status', 'dipinjam'))
            ->orderBy('id')
            ->get();

        return view('returns.create', [
            ...$this->viewContext('admin'),
            'loan' => $loan,
            'details' => $details,
            'conditions' => self::CONDITIONS,
        ]);
    }

    public function store(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'loan_detail_ids' => ['required', 'array', 'min:1'],
            'loan_detail_ids.*' => ['required', 'integer', 'distinct', Rule::exists('loan_details', 'id')],
            'conditions' => ['required', 'array'],
            'conditions.*' => ['required', Rule::in(self::CONDITIONS)],
            'detail_notes' => ['nullable', 'array'],
            'detail_notes.*' => ['nullable', 'string', 'max:5000'],
            'returned_at' => ['required', 'date_format:Y-m-d\TH:i', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        foreach ($validated['loan_detail_ids'] as $detailId) {
            if (! array_key_exists((string) $detailId, $validated['conditions'])) {
                throw ValidationException::withMessages(['conditions' => 'Pilih kondisi untuk setiap unit yang akan dikembalikan.']);
            }
        }

        try {
            $return = DB::transaction(function () use ($request, $loan, $validated) {
                $lockedLoan = Loan::query()->whereKey($loan->id)->lockForUpdate()->firstOrFail();
                if ($lockedLoan->status !== 'berjalan') {
                    throw ValidationException::withMessages(['loan' => 'Pengembalian hanya dapat dicatat untuk peminjaman yang sedang berjalan.']);
                }

                $detailIds = collect($validated['loan_detail_ids'])->map(fn ($id) => (int) $id)->sort()->values();
                $details = LoanDetail::query()
                    ->where('loan_id', $lockedLoan->id)
                    ->whereIn('id', $detailIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($details->count() !== $detailIds->count()) {
                    throw ValidationException::withMessages(['loan_detail_ids' => 'Unit yang dipilih bukan bagian dari transaksi peminjaman ini.']);
                }

                $existingReturns = ReturnDetail::query()
                    ->whereIn('loan_detail_id', $detailIds)
                    ->lockForUpdate()
                    ->exists();

                if ($existingReturns) {
                    throw ValidationException::withMessages(['loan_detail_ids' => 'Satu atau beberapa unit sudah tercatat dikembalikan. Muat ulang transaksi.']);
                }

                $itemIds = $details->pluck('item_id')->map(fn ($id) => (int) $id)->sort()->values();
                $items = Item::query()->whereIn('id', $itemIds)->orderBy('id')->lockForUpdate()->get();

                if ($items->count() !== $itemIds->count() || $items->contains(fn (Item $item) => $item->status !== 'dipinjam')) {
                    throw ValidationException::withMessages(['loan_detail_ids' => 'Satu atau beberapa barang tidak berstatus dipinjam. Seluruh batch dibatalkan.']);
                }

                $returnedAt = \Illuminate\Support\Carbon::createFromFormat('Y-m-d\TH:i', $validated['returned_at'], config('app.timezone'));
                if ($lockedLoan->issued_at && $returnedAt->lt($lockedLoan->issued_at)) {
                    throw ValidationException::withMessages(['returned_at' => 'Waktu pengembalian tidak boleh sebelum waktu penyerahan barang.']);
                }

                $return = ItemReturn::query()->create([
                    'return_code' => 'KMB-'.Str::upper((string) Str::uuid()),
                    'loan_id' => $lockedLoan->id,
                    'received_by' => $request->user()->id,
                    'returned_at' => $returnedAt,
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($details as $detail) {
                    $condition = $validated['conditions'][(string) $detail->id] ?? null;
                    if (! in_array($condition, self::CONDITIONS, true)) {
                        throw ValidationException::withMessages(['conditions' => 'Kondisi setiap unit wajib dipilih.']);
                    }

                    $detailNote = $validated['detail_notes'][(string) $detail->id] ?? null;
                    $return->details()->create([
                        'loan_detail_id' => $detail->id,
                        'condition_at_return' => $condition,
                        'notes' => $detailNote,
                    ]);

                    $item = $items->firstWhere('id', $detail->item_id);
                    $item->update([
                        'condition' => $condition,
                        'status' => $condition === 'baik' ? 'tersedia' : 'pemeliharaan',
                    ]);
                }

                $hasOutstandingItems = $lockedLoan->details()->whereDoesntHave('returnDetail')->exists();
                if (! $hasOutstandingItems) {
                    $lockedLoan->update(['status' => 'selesai']);
                }

                return $return;
            });
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062 || str_contains($exception->getMessage(), 'return_details_loan_detail_id_unique')) {
                return back()->withErrors(['loan_detail_ids' => 'Unit yang dipilih sudah tercatat pada pengembalian lain. Muat ulang transaksi.'])->withInput();
            }

            throw $exception;
        }

        return redirect()->route('returns.show', $return)->with('success', 'Pengembalian barang berhasil dicatat.');
    }

    public function show(Request $request, ItemReturn $itemReturn): View
    {
        $this->authorizeViewer($request, $itemReturn);
        $itemReturn->load(['loan.borrower', 'receiver', 'details.loanDetail.item.category', 'details.loanDetail.item.location']);

        return view('returns.show', [
            ...$this->viewContext($request->user()->role),
            'itemReturn' => $itemReturn,
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403);
    }

    private function authorizeViewer(Request $request, ItemReturn $itemReturn): void
    {
        if ($request->user()->role === 'guru') {
            abort_unless((int) $itemReturn->loan->borrower_id === (int) $request->user()->id, 403);

            return;
        }

        abort_unless(in_array($request->user()->role, ['admin', 'kepsek'], true), 403);
    }

    private function searchLoans(Builder $query, string $search): Builder
    {
        return $query->where(function (Builder $query) use ($search) {
            $query->where('loan_code', 'like', '%'.$search.'%')
                ->orWhereHas('borrower', fn (Builder $borrowers) => $borrowers->where('name', 'like', '%'.$search.'%'));
        });
    }

    /** @return array{role: string, roleLabel: string, menu: list<string>} */
    private function viewContext(string $role): array
    {
        [$roleLabel, $menu] = match ($role) {
            'admin' => ['Administrator', [
                'Data pengguna', 'Kategori barang', 'Lokasi barang', 'Inventaris', 'Peminjaman', 'Pengembalian', 'Laporan',
            ]],
            'guru' => ['Guru', [
                'Data inventaris', 'Kategori barang', 'Lokasi barang', 'Ajukan peminjaman', 'Riwayat peminjaman', 'Status peminjaman', 'Riwayat pengembalian',
            ]],
            'kepsek' => ['Kepala Sekolah', [
                'Data inventaris', 'Kategori barang', 'Lokasi barang', 'Monitoring peminjaman', 'Monitoring pengembalian', 'Laporan',
            ]],
            default => abort(403),
        };

        return ['role' => $role, 'roleLabel' => $roleLabel, 'menu' => $menu];
    }
}
