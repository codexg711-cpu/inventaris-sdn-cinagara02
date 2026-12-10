<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        [$roleLabel, $menu] = match ($user->role) {
            'admin' => ['Administrator', [
                'Data pengguna', 'Kategori barang', 'Lokasi barang', 'Inventaris',
                'Peminjaman', 'Pengembalian', 'Laporan',
            ]],
            'guru' => ['Guru', [
                'Data inventaris', 'Kategori barang', 'Lokasi barang', 'Ajukan peminjaman', 'Riwayat peminjaman', 'Status peminjaman', 'Riwayat pengembalian',
            ]],
            'kepsek' => ['Kepala Sekolah', [
                'Data inventaris', 'Kategori barang', 'Lokasi barang', 'Monitoring peminjaman', 'Monitoring pengembalian', 'Laporan',
            ]],
            default => abort(403),
        };

        return view('profile.show', [
            'user' => $user,
            'role' => $user->role,
            'roleLabel' => $roleLabel,
            'menu' => $menu,
        ]);
    }
}
