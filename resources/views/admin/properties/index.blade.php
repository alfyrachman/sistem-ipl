@extends('layouts.app')

@section('title', 'Rumah/Kios - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Daftar Rumah/Kios</h1>
        <a class="btn" href="{{ route('admin.properties.create') }}">+ Tambah Rumah/Kios</a>
    </div>

    <div class="stat-grid">
        <div class="stat"><div class="label">Total Property</div><div class="value blue">{{ $stats->total }}</div></div>
        <div class="stat"><div class="label">Rumah</div><div class="value blue">{{ $stats->rumah }}</div></div>
        <div class="stat"><div class="label">Kios</div><div class="value blue">{{ $stats->kios }}</div></div>
        <div class="stat"><div class="label">Rumah/Kios Kosong</div><div class="value red">{{ $stats->kosong }}</div></div>
    </div>

    <form method="GET" action="{{ route('admin.properties.index') }}" class="filter-bar">
        <div class="field">
            <label for="search">Cari Blok / Nomor / Nama Warga</label>
            <input type="text" id="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Contoh: B-01">
        </div>
        <div class="field">
            <label for="occupancy">Status Hunian</label>
            <select id="occupancy" name="occupancy">
                <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Semua</option>
                <option value="occupied" {{ $filter === 'occupied' ? 'selected' : '' }}>Dihuni</option>
                <option value="empty" {{ $filter === 'empty' ? 'selected' : '' }}>Kosong</option>
            </select>
        </div>
        <button class="btn" type="submit">Cari</button>
        @if ($filter !== 'all' || $search !== '')
            <a class="btn btn-ghost" href="{{ route('admin.properties.index') }}">Reset</a>
        @endif
    </form>

    <div class="card">
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Property</th>
                    <th>Blok</th>
                    <th>Nomor</th>
                    <th>Status Hunian</th>
                    <th>Warga/Penghuni</th>
                    <th>Tarif</th>
                    <th>Kepemilikan</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($properties as $index => $property)
                    <tr>
                        <td>{{ $properties->firstItem() + $index }}</td>
                        <td><span class="badge {{ $property->type }}">{{ $property->type }}</span></td>
                        <td>{{ $property->block ?? '-' }}</td>
                        <td>{{ $property->number }}</td>
                        <td>
                            <span class="badge {{ $property->occupancy_status }}">
                                {{ $property->isEmpty() ? 'Kosong' : 'Dihuni' }}
                            </span>
                        </td>
                        <td>
                            @if ($property->user !== null)
                                {{ $property->user->name }} ({{ $property->user->username }})
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if ($property->isEmpty() && $property->empty_rate !== null)
                                {{ rupiah($property->empty_rate) }}
                            @else
                                Standar
                            @endif
                        </td>
                        <td><span class="badge {{ $property->ownership_status }}">{{ $property->ownership_status }}</span></td>
                        <td><span class="badge {{ $property->status }}">{{ $property->status }}</span></td>
                        <td>
                            <a class="btn btn-sm btn-ghost" href="{{ route('admin.properties.show', $property) }}">Detail</a>
                            <a class="btn btn-sm btn-ghost" href="{{ route('admin.properties.edit', $property) }}">Edit</a>
                            <form class="inline {{ $property->status === 'active' ? 'js-confirm' : '' }}" method="POST" action="{{ route('admin.properties.status', $property) }}"
                                data-title="Nonaktifkan Property"
                                data-message="Apakah Anda ingin menonaktifkan property {{ ucfirst($property->type) }} {{ $property->block ?? '-' }}/{{ $property->number }}?">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm {{ $property->status === 'active' ? 'btn-warn' : 'btn-ghost' }}" type="submit">
                                    {{ $property->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="muted">Belum ada data property.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <div style="margin-top:16px;">{{ $properties->links() }}</div>
    </div>
@endsection