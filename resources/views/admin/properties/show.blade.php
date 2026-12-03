@extends('layouts.app')

@section('title', 'Detail Rumah/Kios - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Detail Rumah/Kios</h1>
        <div>
            <a class="btn" href="{{ route('admin.properties.edit', $property) }}">Edit</a>
            <a class="btn btn-ghost" href="{{ route('admin.properties.index') }}">Kembali</a>
        </div>
    </div>

    <div class="card" style="max-width:640px;">
        <dl>
            <dt>Warga / Penghuni</dt>
            <dd>
                @if ($property->user !== null)
                    {{ $property->user->name }} ({{ $property->user->username }})
                @else
                    -
                @endif
            </dd>

            <dt>Jenis Objek</dt>
            <dd><span class="badge {{ $property->type }}">{{ $property->type }}</span></dd>

            <dt>Blok</dt>
            <dd>{{ $property->block ?? '-' }}</dd>

            <dt>Nomor</dt>
            <dd>{{ $property->number }}</dd>

            <dt>Status Hunian</dt>
            <dd><span class="badge {{ $property->occupancy_status }}">{{ $property->isEmpty() ? 'Kosong' : 'Dihuni' }}</span></dd>

            <dt>Tarif Rumah Kosong</dt>
            <dd>{{ $property->empty_rate !== null ? rupiah($property->empty_rate) : '-' }}</dd>

            <dt>Status Kepemilikan</dt>
            <dd><span class="badge {{ $property->ownership_status }}">{{ $property->ownership_status }}</span></dd>

            <dt>Status</dt>
            <dd><span class="badge {{ $property->status }}">{{ $property->status }}</span></dd>

            <dt>Deskripsi</dt>
            <dd>{{ $property->description ?? '-' }}</dd>

            <dt>Dibuat</dt>
            <dd>{{ $property->created_at?->format('d M Y H:i') }}</dd>

            <dt>Terakhir Diubah</dt>
            <dd>{{ $property->updated_at?->format('d M Y H:i') }}</dd>
        </dl>
    </div>
@endsection