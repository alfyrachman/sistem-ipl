@extends('layouts.app')

@section('title', 'Detail Property - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Detail Property</h1>
        <a class="btn btn-ghost" href="{{ route('user.property.index') }}">Kembali</a>
    </div>

    <div class="card" style="max-width:640px;">
        <dl>
            <dt>Jenis Objek</dt>
            <dd><span class="badge {{ $property->type }}">{{ $property->type }}</span></dd>

            <dt>Blok</dt>
            <dd>{{ $property->block ?? '-' }}</dd>

            <dt>Nomor</dt>
            <dd>{{ $property->number }}</dd>

            <dt>Status Kepemilikan</dt>
            <dd><span class="badge {{ $property->ownership_status }}">{{ $property->ownership_status }}</span></dd>

            <dt>Status</dt>
            <dd><span class="badge {{ $property->status }}">{{ $property->status }}</span></dd>

            <dt>Deskripsi</dt>
            <dd>{{ $property->description ?? '-' }}</dd>
        </dl>
    </div>
@endsection