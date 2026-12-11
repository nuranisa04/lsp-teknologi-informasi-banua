@extends('layouts.app')

@section('title', 'Detail MoU')
@section('breadcrumb', 'Data / Data MoU / Detail')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Detail MoU</h1>
            <p class="text-secondary mb-0">{{ $mou->nomor_mou }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('crm.mou.index') }}" class="btn btn-back">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali
            </a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('crm.mou.edit', $mou->id_mou) }}" class="btn btn-outline-warning">
                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit MoU
                </a>
            @endif
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Informasi MoU</div>
        <div class="card-body p-4">
            <dl class="row mb-0">
                <dt class="col-md-4 mb-2">Nomor MoU</dt>
                <dd class="col-md-8 mb-3">{{ $mou->nomor_mou }}</dd>

                <dt class="col-md-4 mb-2">Mitra</dt>
                <dd class="col-md-8 mb-3">{{ $mou->mitra?->nama_mitra ?? '—' }}</dd>

                <dt class="col-md-4 mb-2">{{ $mou->mitra?->academicUnitLabel() ?? 'Unit Mitra' }}</dt>
                <dd class="col-md-8 mb-3">{{ $mou->application?->jurusan?->nama_jurusan ?? 'Lingkup mitra (pengajuan lama)' }}</dd>

                <dt class="col-md-4 mb-2">Pengajuan kerja sama</dt>
                <dd class="col-md-8 mb-3">
                    @if ($mou->application)
                        #{{ $mou->application->id_pengajuan }} — {{ $mou->application->tujuan_kerja_sama }}
                    @else
                        —
                    @endif
                </dd>

                <dt class="col-md-4 mb-2">Masa berlaku</dt>
                <dd class="col-md-8 mb-3">
                    {{ $mou->tanggal_mulai->format('d/m/Y') }} – {{ $mou->tanggal_berakhir->format('d/m/Y') }}
                </dd>

                <dt class="col-md-4 mb-2">Status</dt>
                <dd class="col-md-8 mb-3"><span class="badge bg-light text-dark border">{{ $mou->status_mou }}</span></dd>

                <dt class="col-md-4 mb-2">Keterangan</dt>
                <dd class="col-md-8 mb-3">{{ $mou->keterangan ?: '—' }}</dd>

                <dt class="col-md-4 mb-2">Dokumen</dt>
                <dd class="col-md-8 mb-0">
                    <a href="{{ route('crm.mou.download', $mou->id_mou) }}" class="btn btn-sm btn-outline-warning">
                        <i class="bi bi-download me-1" aria-hidden="true"></i>Unduh Dokumen PDF
                    </a>
                </dd>
            </dl>
        </div>
    </div>
@endsection
