@extends('layouts.app')

@section('title', 'Hapus Jadwal Meeting')
@section('breadcrumb', 'CRM / Jadwal Meeting / Hapus')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="mx-auto mb-4 d-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-dark" style="width: 70px; height: 70px; font-size: 30px;">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                    </div>
                    <h1 class="h3 fw-bold text-center">Hapus Jadwal Meeting?</h1>
                    <p class="text-secondary text-center">Jadwal dan event Google Calendar terkait akan dihapus. Data mitra dan PIC tidak ikut dihapus.</p>
                    @if (filled($latestSync?->google_event_id))
                        <div class="alert alert-warning">
                            Meeting ini sudah disinkronkan ke Google Calendar. Akun Google yang terhubung diperlukan untuk menghapus event tersebut.
                        </div>
                    @endif
                    <div class="border rounded p-3 mb-4 bg-light">
                        <div class="fw-semibold">{{ $meeting->agenda }}</div>
                        <div class="mt-2">{{ $meeting->mitra?->nama_mitra }} · {{ $meeting->pic?->nama_pic }}</div>
                        <div class="small text-secondary mt-1">
                            {{ $meeting->tanggal_meeting->format('d/m/Y') }}
                            · {{ substr($meeting->waktu_mulai, 0, 5) }}–{{ substr($meeting->waktu_selesai, 0, 5) }}
                            · {{ $meeting->lokasi }}
                        </div>
                        <div class="small text-secondary mt-1">Status: {{ $meeting->status_meeting }}</div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-end gap-2">
                        <a href="{{ route('crm.meetings') }}" class="btn btn-back py-2">Batal</a>
                        <form method="POST" action="{{ route('crm.meetings.delete', $meeting->id_meeting) }}" class="m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger d-inline-flex align-items-center justify-content-center py-2">
                                <i class="bi bi-trash me-1" aria-hidden="true"></i>Ya, Hapus Jadwal
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
