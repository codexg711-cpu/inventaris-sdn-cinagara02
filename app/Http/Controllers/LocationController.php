<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $locations = Location::query()
            ->withCount('items')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        [$roleLabel, $menu] = $this->dashboardContext($request->user()->role);

        return view('locations.index', [
            'locations' => $locations,
            'filters' => $filters,
            'role' => $request->user()->role,
            'roleLabel' => $roleLabel,
            'menu' => $menu,
        ]);
    }

    public function create(): View
    {
        return view('locations.create', $this->adminViewContext());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('locations', 'name')],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        Location::query()->create($validated);

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function edit(Location $location): View
    {
        return view('locations.edit', [
            ...$this->adminViewContext(),
            'location' => $location,
        ]);
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('locations', 'name')->ignore($location->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $location->update($validated);

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function destroy(Location $location): RedirectResponse
    {
        if ($location->items()->exists()) {
            return redirect()->route('locations.index')
                ->with('error', 'Lokasi tidak dapat dihapus karena masih digunakan oleh barang.');
        }

        try {
            $location->delete();
        } catch (QueryException) {
            return redirect()->route('locations.index')
                ->with('error', 'Lokasi tidak dapat dihapus karena masih digunakan oleh barang.');
        }

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil dihapus.');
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
                'Data inventaris', 'Kategori barang', 'Lokasi barang', 'Ajukan peminjaman',
                'Riwayat peminjaman', 'Status peminjaman', 'Riwayat pengembalian',
            ]],
            'kepsek' => ['Kepala Sekolah', [
                'Data inventaris', 'Kategori barang', 'Lokasi barang', 'Monitoring peminjaman',
                'Monitoring pengembalian', 'Laporan',
            ]],
            default => abort(403),
        };
    }
}
