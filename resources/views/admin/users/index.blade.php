@extends('layouts.app')

@section('title', 'Data Warga - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Data Warga</h1>
        <a class="btn" href="{{ route('admin.users.create') }}">+ Tambah Warga</a>
    </div>

    <div class="stat-grid">
        <div class="stat"><div class="label">Total Warga</div><div class="value blue">{{ $stats->total }}</div></div>
        <div class="stat"><div class="label">Warga Aktif</div><div class="value green">{{ $stats->active }}</div></div>
        <div class="stat"><div class="label">Warga Inactive</div><div class="value red">{{ $stats->inactive }}</div></div>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="filter-bar">
        <div class="field">
            <label for="search">Cari Nama / Username / No HP / Blok / Nomor</label>
            <input type="text" id="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Contoh: Harys atau A-01">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Semua</option>
                <option value="active" {{ $filter === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ $filter === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <button class="btn" type="submit">Cari</button>
        @if ($filter !== 'all' || $search !== '')
            <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Reset</a>
        @endif
    </form>

    <div class="card">
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>No HP</th>
                    <th>Property</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $index => $user)
                    <tr>
                        <td>{{ $users->firstItem() + $index }}</td>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->username }}</td>
                        <td>{{ $user->phone ?? '-' }}</td>
                        <td>{{ $user->properties_count }} objek</td>
                        <td><span class="badge {{ $user->status }}">{{ $user->status }}</span></td>
                        <td>
                            <a class="btn btn-sm btn-ghost" href="{{ route('admin.users.show', $user) }}">Detail</a>
                            <a class="btn btn-sm btn-ghost" href="{{ route('admin.users.edit', $user) }}">Edit</a>
                            <form class="inline {{ $user->status === 'active' ? 'js-confirm' : '' }}" method="POST" action="{{ route('admin.users.status', $user) }}"
                                data-title="Nonaktifkan Warga"
                                data-message="Apakah Anda ingin menonaktifkan warga {{ $user->name }}?">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm {{ $user->status === 'active' ? 'btn-warn' : 'btn-ghost' }}" type="submit">
                                    {{ $user->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="muted">Belum ada data warga.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <div style="margin-top:16px;">{{ $users->links() }}</div>
    </div>
@endsection
