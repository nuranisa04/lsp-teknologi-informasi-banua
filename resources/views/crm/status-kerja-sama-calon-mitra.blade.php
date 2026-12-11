@extends('layouts.app')

@section('title', 'Status Kerja Sama Calon Mitra')
@section('breadcrumb', 'Status Kerja Sama Calon Mitra')

@section('content')
    <div class="mb-4">
        <div>
            <h1 class="h3 mb-1">Status Kerja Sama Calon Mitra</h1>
            <p class="text-secondary mb-0">Pantau dan perbarui status kerja sama calon mitra.</p>
        </div>
    </div>


    <div class="row g-3 mb-4">
        @foreach (['Belum Dihubungi', 'Sudah Dihubungi', 'Merespons', 'Follow-up', 'Meeting', 'Diterima', 'Ditolak'] as $status)
            <div class="col-6 col-md-4 col-xl-3">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="small text-secondary">{{ $status }}</div>
                        <div class="fs-3 fw-bold">{{ $statusCounts->get($status, 0) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if (auth()->user()->isAdmin())
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-semibold">Perbarui Status Kerja Sama Calon Mitra</div>
            <div class="card-body">
                <form method="POST" action="{{ route('crm.status.update') }}" class="row g-3">
                    @csrf
                    @include('components.mitra-jurusan-select', ['selectionId' => 'status_mitra', 'selectionColumnClass' => 'col-md-4'])
                    <div class="col-md-3">
                        <label class="form-label" for="status">Status</label>
                        <select class="form-select" name="status" id="status" required>
                            @foreach (['Belum Dihubungi', 'Sudah Dihubungi', 'Merespons', 'Follow-up', 'Meeting', 'Diterima', 'Ditolak'] as $status)
                                <option value="{{ $status }}">{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="status_catatan">Catatan</label>
                        <input class="form-control" name="catatan" id="status_catatan" maxlength="5000">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button class="btn btn-primary w-100" type="submit" aria-label="Simpan status"><i class="bi bi-check-lg"></i></button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @php
        $statusBadgeClasses = [
            'Belum Dihubungi' => 'bg-secondary',
            'Sudah Dihubungi' => 'bg-primary',
            'Merespons' => 'bg-info text-dark',
            'Follow-up' => 'bg-warning text-dark',
            'Meeting' => 'bg-primary',
            'Diterima' => 'bg-success',
            'Ditolak' => 'bg-danger',
        ];
    @endphp

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Daftar Mitra Berdasarkan Status Kerja Sama</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead>
                    <tr>
                        <th>Mitra</th>
                        <th>Status Terbaru</th>
                        <th>Catatan</th>
                        <th>Terakhir Diperbarui</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mitraStatuses as $mitraStatus)
                        <tr>
                            <td class="fw-semibold">{{ $mitraStatus->nama_mitra }}{{ $mitraStatus->nama_jurusan ? ' - ' . $mitraStatus->nama_jurusan : '' }}</td>
                            <td>
                                <span class="badge {{ $statusBadgeClasses[$mitraStatus->status] ?? 'bg-secondary' }}">
                                    {{ $mitraStatus->status }}
                                </span>
                            </td>
                            <td>{{ $mitraStatus->catatan ?: '-' }}</td>
                            <td class="text-nowrap">
                                {{ $mitraStatus->tanggal_status
                                    ? \Illuminate\Support\Carbon::parse($mitraStatus->tanggal_status)->format('d/m/Y H:i')
                                    : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-4">
                                Belum ada data mitra.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($mitraStatuses->hasPages())
            <div class="card-body">
                {{ $mitraStatuses->links() }}
            </div>
        @endif
    </div>

@endsection
