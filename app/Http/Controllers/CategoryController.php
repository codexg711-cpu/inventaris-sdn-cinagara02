<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $categories = Category::query()
            ->withCount('items')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        [$roleLabel, $menu] = $this->dashboardContext($request->user()->role);

        return view('categories.index', [
            'categories' => $categories,
            'filters' => $filters,
            'role' => $request->user()->role,
            'roleLabel' => $roleLabel,
            'menu' => $menu,
        ]);
    }

    public function create(): View
    {
        return view('categories.create', $this->adminViewContext());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        Category::query()->create($validated);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('categories.edit', [
            ...$this->adminViewContext(),
            'category' => $category,
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('categories', 'name')->ignore($category->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $category->update($validated);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->items()->exists()) {
            return redirect()->route('categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh barang.');
        }

        try {
            $category->delete();
        } catch (QueryException) {
            return redirect()->route('categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh barang.');
        }

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }

    /** @return array{role: string, roleLabel: string, menu: list<string>} */
    private function adminViewContext(): array
    {
        return [
            'role' => 'admin',
            'roleLabel' => 'Administrator',
            'menu' => $this->dashboardContext('admin')[1],
        ];
    }

    /** @return array{string, list<string>} */
    private function dashboardContext(string $role): array
    {
        return match ($role) {
            'admin' => ['Administrator', [
                'Data pengguna', 'Kategori barang', 'Lokasi barang', 'Inventaris',
                'Peminjaman', 'Pengembalian', 'Laporan',
            ]],
            'guru' => ['Guru', [
                'Data inventaris', 'Kategori barang', 'Ajukan peminjaman', 'Riwayat peminjaman', 'Status peminjaman', 'Riwayat pengembalian',
            ]],
            'kepsek' => ['Kepala Sekolah', [
                'Data inventaris', 'Kategori barang', 'Monitoring peminjaman', 'Monitoring pengembalian', 'Laporan',
            ]],
            default => abort(403),
        };
    }
}
