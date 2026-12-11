@extends('layouts.app')

@section('title', 'Hapus MoU')
@section('breadcrumb', 'Data / Data MoU / Hapus')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5 text-center">
                    <div class="mx-auto mb-4 d-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger" style="width: 70px; height: 70px; font-size: 30px;">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                    </div>
                    <h1 class="h3 fw-bold">Hapus Data MoU?</h1>
                    <p class="text-secondary">Data MoU dan dokumen PDF yang tersimpan akan dihapus. Data pengajuan kerja sama tidak ikut dihapus.</p>
                    <div class="border rounded p-3 mb-4 bg-light">
                        <div class="fw-semibold">{{ $mou->nomor_mou }}</div>
                        <div class="mt-2">{{ $mou->mitra?->nama_mitra ?? '—' }}</div>
                        <div class="small text-secondary mt-1">
                            {{ $mou->tanggal_mulai->format('d/m/Y') }} – {{ $mou->tanggal_berakhir->format('d/m/Y') }}
                            · {{ $mou->status_mou }}
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                        <a href="{{ route('crm.mou.index') }}" class="btn btn-back py-2">Batal</a>
                        <form method="POST" action="{{ route('crm.mou.destroy', $mou->id_mou) }}" class="m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger d-inline-flex align-items-center justify-content-center py-2">
                                <i class="bi bi-trash me-1" aria-hidden="true"></i>Ya, Hapus MoU
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
