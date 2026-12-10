<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CategoryController extends Controller
{
    private const IMPORT_LIMIT = 500;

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

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kategori');
        $sheet->fromArray(['nama_kategori', 'deskripsi'], null, 'A1');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(32);
        $sheet->getColumnDimension('B')->setWidth(60);

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-kategori.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function previewImport(Request $request): View|RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        try {
            $reader = IOFactory::createReaderForFile($request->file('file')->getRealPath());
            $reader->setReadDataOnly(true);
            $info = $reader->listWorksheetInfo($request->file('file')->getRealPath());
            $rowCount = (int) ($info[0]['totalRows'] ?? 0);

            if ($rowCount < 2 || $rowCount > self::IMPORT_LIMIT + 1) {
                return back()->withErrors(['file' => 'File harus berisi 1 sampai '.self::IMPORT_LIMIT.' baris kategori.']);
            }

            $spreadsheet = $reader->load($request->file('file')->getRealPath());
            $sheet = $spreadsheet->getSheet(0);
            $rows = $sheet->toArray(null, true, false, false);
            $spreadsheet->disconnectWorksheets();
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['file' => 'File Excel tidak dapat dibaca. Gunakan template yang disediakan.']);
        }

        if (array_map(fn ($value) => mb_strtolower(trim((string) $value)), $rows[0] ?? []) !== ['nama_kategori', 'deskripsi']) {
            return back()->withErrors(['file' => 'Header harus berurutan: nama_kategori, deskripsi.']);
        }

        $preview = [];
        $errors = [];
        $seen = [];
        $existingNames = Category::query()->pluck('name')
            ->mapWithKeys(fn (string $name) => [mb_strtolower($name) => true])
            ->all();

        foreach (array_slice($rows, 1) as $index => $row) {
            if (count(array_slice($row, 2)) > 0 && count(array_filter(array_slice($row, 2), fn ($value) => trim((string) $value) !== '')) > 0) {
                $errors[] = 'Baris '.($index + 2).': hanya kolom nama_kategori dan deskripsi yang diperbolehkan.';

                continue;
            }

            $name = trim((string) ($row[0] ?? ''));
            $description = trim((string) ($row[1] ?? ''));
            $line = $index + 2;

            if ($name === '' && $description === '') {
                continue;
            }

            if ($name === '') {
                $errors[] = "Baris {$line}: nama_kategori wajib diisi.";

                continue;
            }

            if (mb_strlen($name) > 255) {
                $errors[] = "Baris {$line}: nama_kategori maksimal 255 karakter.";

                continue;
            }

            if (mb_strlen($description) > 5000) {
                $errors[] = "Baris {$line}: deskripsi maksimal 5.000 karakter.";

                continue;
            }

            $normalizedName = mb_strtolower($name);
            if (isset($seen[$normalizedName])) {
                $errors[] = "Baris {$line}: nama kategori duplikat di dalam file.";

                continue;
            }
            $seen[$normalizedName] = true;

            if (isset($existingNames[$normalizedName])) {
                $errors[] = "Baris {$line}: nama kategori sudah terdaftar.";

                continue;
            }

            $preview[] = ['name' => $name, 'description' => $description];
        }

        if ($preview === [] && $errors === []) {
            $errors[] = 'Tidak ada data kategori untuk diimpor.';
        }

        $token = '';
        if ($errors === [] && $preview !== []) {
            $token = (string) Str::uuid();
            Cache::put($this->importCacheKey($request, $token), $preview, now()->addMinutes(15));
        }

        return view('categories.import-preview', [
            ...$this->adminViewContext(),
            'preview' => $preview,
            'errors' => $errors,
            'token' => $token,
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate(['token' => ['required', 'uuid']]);
        $cacheKey = $this->importCacheKey($request, $validated['token']);
        $rows = Cache::get($cacheKey);

        if (! is_array($rows) || $rows === []) {
            return redirect()->route('categories.index')->with('error', 'Pratinjau import sudah tidak berlaku. Silakan unggah ulang file.');
        }

        try {
            DB::transaction(function () use ($rows): void {
                $timestamp = now();
                Category::query()->insert(array_map(fn (array $row) => [
                    ...$row,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ], $rows));
            });
        } catch (QueryException) {
            Cache::forget($cacheKey);

            return redirect()->route('categories.index')->with('error', 'Import dibatalkan karena nama kategori sudah terdaftar. Data tidak berubah.');
        }

        $count = count($rows);
        Cache::forget($cacheKey);

        return redirect()->route('categories.index')->with('success', "{$count} kategori berhasil diimpor.");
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

    private function importCacheKey(Request $request, string $token): string
    {
        return 'category-import:'.$request->user()->getAuthIdentifier().':'.$token;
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
