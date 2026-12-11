@extends('layouts.app')

@section('title', 'Pengajuan Kerja Sama')
@section('breadcrumb', 'CRM / Pengajuan Kerja Sama')

@section('content')
    <h1 class="h3 mb-1">Pengajuan Kerja Sama</h1>
    <p class="text-secondary mb-4">Daftar pengajuan dari mitra dan proses keputusan dari Admin atau Pimpinan.</p>
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Daftar Pengajuan</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead><tr><th>Tanggal</th><th>Mitra</th><th>Unit Mitra</th><th>Tujuan</th><th>Status</th><th>Catatan / Keputusan</th></tr></thead>
                <tbody>
                    @forelse($applications as $application)
                        <tr>
                            <td>{{ $application->tanggal_pengajuan->format('d/m/Y H:i') }}</td>
                            <td>{{ $application->mitra?->nama_mitra }}</td>
                            <td>
                                <span class="d-block small text-secondary">{{ $application->mitra?->academicUnitLabel() ?? 'Unit Mitra' }}</span>
                                {{ $application->jurusan?->nama_jurusan ?? 'Lingkup mitra (pengajuan lama)' }}
                            </td>
                            <td>{{ $application->tujuan_kerja_sama }}</td>
                            <td>{{ $application->status_pengajuan }}</td>
                            <td>
                                @if((auth()->user()->isAdmin() || auth()->user()->isPimpinan()) && $application->status_pengajuan === 'Menunggu')
                                    <form method="POST" action="{{ route('crm.partnerships.decide', $application->id_pengajuan) }}" class="d-grid gap-2">
                                        @csrf
                                        <input class="form-control form-control-sm" name="catatan" placeholder="Catatan keputusan / persetujuan pimpinan">
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-success" name="status_pengajuan" value="Disetujui">Setujui</button>
                                            <button class="btn btn-sm btn-outline-danger" name="status_pengajuan" value="Ditolak">Tolak</button>
                                        </div>
                                    </form>
                                @else
                                    {{ $application->catatan ?: '—' }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada pengajuan kerja sama.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $applications->links() }}</div>
    </div>
@endsection
