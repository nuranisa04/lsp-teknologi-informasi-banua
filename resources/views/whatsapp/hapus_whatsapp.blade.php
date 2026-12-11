@extends('layouts.app')

@section('title', 'Hapus Pesan WhatsApp')
@section('breadcrumb', 'CRM / Pesan WhatsApp / Hapus')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5 text-center">
                    <div class="mx-auto mb-4 d-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-dark" style="width: 70px; height: 70px; font-size: 30px;">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                    </div>
                    <h1 class="h3 fw-bold">Hapus Riwayat WhatsApp?</h1>
                    <p class="text-secondary">Log pengiriman dan lampiran PDF akan dihapus. Riwayat interaksi terkait tetap tersimpan.</p>
                    <div class="border rounded p-3 mb-4 bg-light text-start">
                        <div class="fw-semibold">{{ $message->mitra?->nama_mitra }} · {{ $message->pic?->nama_pic }}</div>
                        <div class="small text-secondary mt-1">
                            {{ $message->no_tujuan }} · {{ $message->created_at?->format('d/m/Y H:i') }}
                        </div>
                        <div class="mt-2">{{ \Illuminate\Support\Str::limit($message->pesan, 500) }}</div>
                        <div class="small text-secondary mt-2">Status: {{ $message->status_pengiriman }}</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                        <a href="{{ route('crm.whatsapp') }}" class="btn btn-back py-2">Batal</a>
                        <form method="POST" action="{{ route('crm.whatsapp.destroy', $message->id_whatsapp_log) }}" class="m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger d-inline-flex align-items-center justify-content-center py-2">
                                <i class="bi bi-trash me-1" aria-hidden="true"></i>Ya, Hapus Pesan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
