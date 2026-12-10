@extends('layouts.dashboard')

@section('title', 'Manajemen Pengguna')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">PENGELOLAAN AKUN</span><h1>Data Pengguna</h1><p>Kelola akun Admin, Guru, dan Kepala Sekolah.</p></div>
        <a class="button button-primary add-user-button" href="{{ route('admin.users.create') }}"><span aria-hidden="true">＋</span> Tambah pengguna</a>
    </div>

    @if (session('success'))
        <div class="management-alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="management-alert alert-error" role="alert">{{ session('error') }}</div>
    @endif

    <section class="management-panel">
        <div class="management-panel-heading">
            <div><h2>Daftar akun</h2><p>{{ $users->total() }} pengguna terdaftar</p></div>
        </div>

        <form class="user-filters" method="GET" action="{{ route('admin.users.index') }}">
            <label class="search-box">
                <span class="search-symbol" aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama atau email..." aria-label="Cari nama atau email">
            </label>
            <div class="role-filter-group">
                <label class="filter-role-label" for="role-filter">Role</label>
                <select id="role-filter" name="role" class="role-filter">
                    <option value="">Semua role</option>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-actions">
                <button class="button button-secondary" type="submit">Terapkan</button>
                @if (($filters['search'] ?? '') !== '' || ($filters['role'] ?? '') !== '')
                    <a class="clear-filter-link" href="{{ route('admin.users.index') }}">Hapus filter</a>
                @endif
            </div>
        </form>

        <div class="table-scroll">
            <table class="user-table">
                <colgroup>
                    <col class="column-user">
                    <col class="column-email">
                    <col class="column-role">
                    <col class="column-date">
                    <col class="column-actions">
                </colgroup>
                <thead>
                    <tr><th scope="col">Pengguna</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Bergabung</th><th scope="col" class="actions-heading">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td><div class="user-cell"><span class="user-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span><span class="user-cell-name">{{ $user->name }}@if($user->is(auth()->user())) <small>Akun Anda</small>@endif</span></div></td>
                            <td class="email-cell">{{ $user->email }}</td>
                            <td><span class="role-tag role-{{ $user->role }}">{{ $roles[$user->role] ?? $user->role }}</span></td>
                            <td class="date-cell">{{ $user->created_at?->format('d M Y') ?? '—' }}</td>
                            <td class="user-actions"><div class="action-buttons">
                                <a class="action-link" href="{{ route('admin.users.edit', $user) }}">Edit</a>
                                @if ($user->is(auth()->user()))
                                    <span class="action-muted" title="Akun yang sedang digunakan tidak dapat dihapus">Hapus</span>
                                @else
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm-message="Hapus akun {{ $user->name }}? Tindakan ini tidak dapat dibatalkan." onsubmit="return confirm(this.dataset.confirmMessage);">
                                        @csrf
                                        @method('DELETE')
                                        <button class="action-delete" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </div></td>
                        </tr>
                    @empty
                        <tr><td class="empty-users" colspan="5"><span class="empty-icon">⌕</span><strong>Pengguna tidak ditemukan</strong><span>Coba ubah kata pencarian atau filter role.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="user-pagination">{{ $users->links() }}</div>
        @endif
    </section>
@endsection
