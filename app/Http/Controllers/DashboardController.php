<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function redirectByRole(Request $request): RedirectResponse
    {
        return redirect()->route(match ($request->user()->role) {
            'admin' => 'admin.dashboard',
            'guru' => 'guru.dashboard',
            'kepsek' => 'kepsek.dashboard',
            default => abort(403),
        });
    }

    public function admin(): View
    {
        return $this->renderDashboard('admin', 'Administrator', [
            'Data pengguna', 'Kategori barang', 'Lokasi barang', 'Inventaris',
            'Peminjaman', 'Pengembalian', 'Laporan',
        ]);
    }

    public function guru(): View
    {
        return $this->renderDashboard('guru', 'Guru', [
            'Data inventaris', 'Kategori barang', 'Lokasi barang', 'Ajukan peminjaman', 'Riwayat peminjaman', 'Status peminjaman', 'Riwayat pengembalian',
        ]);
    }

    public function kepsek(): View
    {
        return $this->renderDashboard('kepsek', 'Kepala Sekolah', [
            'Data inventaris', 'Kategori barang', 'Lokasi barang', 'Monitoring peminjaman', 'Monitoring pengembalian', 'Laporan',
        ]);
    }

    /** @param list<string> $menu */
    private function renderDashboard(string $role, string $roleLabel, array $menu): View
    {
        return view("dashboard.{$role}", [
            'role' => $role,
            'roleLabel' => $roleLabel,
            'menu' => $menu,
        ]);
    }
}
