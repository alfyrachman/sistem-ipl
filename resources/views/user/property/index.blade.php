@extends('layouts.app')

@section('title', 'Property Saya - IPL')

@section('content')
    <h1>Property Saya</h1>

    <div class="card">
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Jenis</th>
                    <th>Blok</th>
                    <th>Nomor</th>
                    <th>Kepemilikan</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($properties as $index => $property)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td><span class="badge {{ $property->type }}">{{ $property->type }}</span></td>
                        <td>{{ $property->block ?? '-' }}</td>
                        <td>{{ $property->number }}</td>
                        <td><span class="badge {{ $property->ownership_status }}">{{ $property->ownership_status }}</span></td>
                        <td><span class="badge {{ $property->status }}">{{ $property->status }}</span></td>
                        <td>
                            <a class="btn btn-sm btn-ghost" href="{{ route('user.property.show', $property) }}">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="muted">Anda belum memiliki property terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
@endsection