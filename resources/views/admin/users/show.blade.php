@extends('layouts.app')

@section('title', 'Detail Warga - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Detail Warga</h1>
        <div>
            <a class="btn" href="{{ route('admin.users.edit', $user) }}">Edit</a>
            <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Kembali</a>
        </div>
    </div>

    <div class="card" style="max-width:640px;margin-bottom:20px;">
        <dl>
            <dt>Nama</dt>
            <dd>{{ $user->name }}</dd>

            <dt>Username</dt>
            <dd>{{ $user->username }}</dd>

            <dt>No HP</dt>
            <dd>{{ $user->phone ?? '-' }}</dd>

            <dt>Status</dt>
            <dd><span class="badge {{ $user->status }}">{{ $user->status }}</span></dd>

            <dt>Jumlah Property</dt>
            <dd>{{ $properties->count() }} objek</dd>
        </dl>
    </div>

    <h2 style="font-size:18px;margin:0 0 12px;">Daftar Property</h2>
    <div class="card">
        @forelse ($properties as $index => $property)
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding:10px 0;{{ ! $loop->last ? 'border-bottom:1px solid #e5e7eb;' : '' }}">
                <div>
                    <strong>{{ $index + 1 }}. {{ ucfirst($property->type) }} {{ $property->block ?? '' }} No {{ $property->number }}</strong>
                    <div class="muted">
                        <span class="badge {{ $property->ownership_status }}">{{ $property->ownership_status }}</span>
                        <span class="badge {{ $property->status }}">{{ $property->status }}</span>
                    </div>
                </div>
                <a class="btn btn-sm btn-ghost" href="{{ route('admin.properties.show', $property) }}">Detail</a>
            </div>
        @empty
            <p class="muted" style="margin:0;">Warga ini belum memiliki property. Tambahkan property melalui menu Rumah/Kios.</p>
        @endforelse
    </div>
@endsection
