<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    private const CONDITIONS = ['baik', 'rusak_ringan', 'rusak_berat'];

    private const STATUSES = ['tersedia', 'dipinjam', 'pemeliharaan', 'tidak_aktif'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
        ]);

        $items = Item::query()
            ->select('items.*')
            ->selectSub(function ($query) {
                $query->from('items as similar_items')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('similar_items.category_id', 'items.category_id')
                    ->whereColumn('similar_items.name', 'items.name');
            }, 'similar_units_count')
            ->with(['category', 'location'])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('inventory_code', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['category_id'] ?? null, fn ($query, int $id) => $query->where('category_id', $id))
            ->when($filters['location_id'] ?? null, fn ($query, int $id) => $query->where('location_id', $id))
            ->when($filters['condition'] ?? null, fn ($query, string $condition) => $query->where('condition', $condition))
            ->orderBy('name')
            ->orderBy('inventory_code')
            ->paginate(10)
            ->withQueryString();

        return view('items.index', [
            ...$this->viewContext($request->user()->role),
            'items' => $items,
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'locations' => Location::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('items.create', [
            ...$this->adminViewContext(),
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request);
        $validated['acquisition_date'] = $this->dateFromYear($validated['acquisition_year'] ?? null);
        unset($validated['acquisition_year']);

        $item = Item::query()->create($validated);

        return redirect()->route('items.show', $item)->with('success', 'Data inventaris berhasil ditambahkan.');
    }

    public function show(Request $request, Item $item): View
    {
        $item->load([
            'category',
            'location',
            'loanDetails.loan.borrower',
            'loanDetails.returnDetail.itemReturn.receiver',
        ]);

        $similarUnitsCount = Item::query()
            ->where('category_id', $item->category_id)
            ->where('name', $item->name)
            ->count();

        return view('items.show', [
            ...$this->viewContext($request->user()->role),
            'item' => $item,
            'similarUnitsCount' => $similarUnitsCount,
        ]);
    }

    public function edit(Item $item): View
    {
        return view('items.edit', [
            ...$this->adminViewContext(),
            ...$this->formOptions(),
            'item' => $item,
        ]);
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $validated = $this->validateItem($request, $item);
        $validated['acquisition_date'] = $this->dateFromYear($validated['acquisition_year'] ?? null);
        unset($validated['acquisition_year']);

        $item->update($validated);

        return redirect()->route('items.show', $item)->with('success', 'Data inventaris berhasil diperbarui.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        if ($item->loanDetails()->exists()) {
            return redirect()->route('items.index')
                ->with('error', 'Barang tidak dapat dihapus karena memiliki riwayat peminjaman atau pengembalian.');
        }

        try {
            $item->delete();
        } catch (QueryException) {
            return redirect()->route('items.index')
                ->with('error', 'Barang tidak dapat dihapus karena memiliki riwayat transaksi.');
        }

        return redirect()->route('items.index')->with('success', 'Data inventaris berhasil dihapus.');
    }

    private function validateItem(Request $request, ?Item $item = null): array
    {
        return $request->validate([
            'inventory_code' => [
                'required', 'string', 'max:255',
                Rule::unique('items', 'inventory_code')->ignore($item?->getKey()),
            ],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')],
            'brand' => ['nullable', 'string', 'max:255'],
            'condition' => ['required', Rule::in(self::CONDITIONS)],
            'status' => ['required', Rule::in(self::STATUSES)],
            'acquisition_year' => ['nullable', 'integer', 'digits:4', 'min:1900', 'max:'.now()->year],
            'acquisition_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    private function dateFromYear(?int $year): ?string
    {
        return $year ? sprintf('%04d-01-01', $year) : null;
    }

    /** @return array{categories: \Illuminate\Support\Collection, locations: \Illuminate\Support\Collection, conditions: array, statuses: array} */
    private function formOptions(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'locations' => Location::query()->orderBy('name')->get(['id', 'name']),
            'conditions' => self::CONDITIONS,
            'statuses' => self::STATUSES,
        ];
    }

    /** @return array{role: string, roleLabel: string, menu: list<string>} */
    private function adminViewContext(): array
    {
        return [
            'role' => 'admin',
            'roleLabel' => 'Administrator',
            'menu' => $this->viewContext('admin')['menu'],
        ];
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
