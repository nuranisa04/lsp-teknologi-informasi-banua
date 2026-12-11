@extends('layouts.app')

@section('title', 'Hapus Follow-up')
@section('breadcrumb', 'CRM / Follow-up / Hapus')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5 text-center">
                    <div class="mx-auto mb-4 d-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-dark" style="width: 70px; height: 70px; font-size: 30px;">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                    </div>
                    <h1 class="h3 fw-bold">Hapus Jadwal Follow-up?</h1>
                    <p class="text-secondary">Jadwal berikut akan dihapus. Catatan interaksi yang sudah dibuat tidak ikut dihapus.</p>
                    <div class="border rounded p-3 mb-4 bg-light">
                        <div class="fw-semibold">{{ $followUp->tujuan_follow_up }}</div>
                        <div class="mt-2">{{ $followUp->mitra->nama_mitra }} · {{ $followUp->pic->nama_pic }}</div>
                        <div class="small text-secondary mt-1">
                            {{ $followUp->tanggal_follow_up->timezone(config('app.display_timezone', 'Asia/Makassar'))->format('d/m/Y H:i') }}
                            · {{ $followUp->status_follow_up }}
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                        <a href="{{ route('crm.follow-ups') }}" class="btn btn-back py-2">Batal</a>
                        <form method="POST" action="{{ route('crm.follow-ups.destroy', $followUp->id_follow_up) }}" class="m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger d-inline-flex align-items-center justify-content-center py-2">
                                <i class="bi bi-trash me-1" aria-hidden="true"></i>Ya, Hapus Follow-up
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
