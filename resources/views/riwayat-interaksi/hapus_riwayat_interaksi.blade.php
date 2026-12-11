@extends('layouts.app')

@section('title', 'Hapus Riwayat Interaksi')
@section('breadcrumb', 'CRM / Riwayat Interaksi / Hapus')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5 text-center">
                    <div class="mx-auto mb-4 d-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-dark" style="width: 70px; height: 70px; font-size: 30px;">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                    </div>
                    <h1 class="h3 fw-bold">Hapus Riwayat Interaksi?</h1>
                    <p class="text-secondary">Aktivitas kontak yang hanya terkait dengan interaksi ini ikut dihapus. Follow-up dan log WhatsApp akan tetap tersimpan.</p>
                    @if ($linkedFollowUpCount > 0 || $linkedWhatsappCount > 0)
                        <div class="alert alert-warning text-start">
                            @if ($linkedFollowUpCount > 0)
                                {{ $linkedFollowUpCount }} follow-up terkait akan tetap ada, tetapi tautan ke interaksi ini dihapus.<br>
                            @endif
                            @if ($linkedWhatsappCount > 0)
                                {{ $linkedWhatsappCount }} log WhatsApp terkait akan tetap ada, tetapi tautan ke interaksi ini dihapus.
                            @endif
                        </div>
                    @endif
                    <div class="border rounded p-3 mb-4 bg-light">
                        <div class="fw-semibold">{{ $interaction->jenis_interaksi }} · {{ $interaction->arah_interaksi }}</div>
                        <div class="mt-2">{{ $interaction->mitra->nama_mitra }} · {{ $interaction->pic->nama_pic }}</div>
                        <div class="small text-secondary mt-1">
                            {{ $interaction->activity ? \Illuminate\Support\Carbon::parse($interaction->activity->tanggal_kontak.' '.$interaction->activity->waktu_kontak)->format('d/m/Y H:i') : '—' }}
                            · {{ $interaction->hasil_interaksi }}
                        </div>
                        <div class="mt-2">{{ $interaction->isi_interaksi }}</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                        <a href="{{ route('crm.interactions') }}" class="btn btn-back py-2">Batal</a>
                        <form method="POST" action="{{ route('crm.interactions.destroy', $interaction->id_interaksi) }}" class="m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger d-inline-flex align-items-center justify-content-center py-2">
                                <i class="bi bi-trash me-1" aria-hidden="true"></i>Ya, Hapus Interaksi
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
