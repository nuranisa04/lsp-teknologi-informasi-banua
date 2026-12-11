@extends('layouts.app')

@section('title', 'Jadwal Meeting')
@section('breadcrumb', 'CRM / Jadwal Meeting')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Jadwal Meeting</h1>
            <p class="text-secondary mb-0">Kelola jadwal dan sinkronkan meeting ke Google Calendar.</p>
        </div>
        <a href="{{ route('crm.meetings.create') }}" class="btn btn-lsp">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Jadwal
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @if ($calendarAccount)
        <div class="alert alert-success d-flex justify-content-between align-items-center gap-3">
            <span>Google Calendar terhubung: {{ $calendarAccount->email_google }}</span>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <span class="badge text-bg-success">Terhubung</span>
                <a class="btn btn-sm btn-outline-warning" href="{{ route('google-calendar.connect') }}">
                    <i class="bi bi-google me-1" aria-hidden="true"></i>Ganti akun Google
                </a>
                <form method="POST" action="{{ route('google-calendar.disconnect') }}" onsubmit="return confirm('Putuskan koneksi Google Calendar? Event yang sudah ada tetap tersimpan di akun Google.')">
                    @csrf
                    <button class="btn btn-sm btn-outline-danger" type="submit">
                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Putuskan koneksi
                    </button>
                </form>
            </div>
        </div>
    @else
        <div class="alert alert-warning d-flex justify-content-between align-items-center gap-3">
            <span>Akun Google Calendar belum terhubung.</span>
            <a class="btn btn-sm btn-outline-warning" href="{{ route('google-calendar.connect') }}">
                <i class="bi bi-google me-1" aria-hidden="true"></i>Hubungkan Google Calendar
            </a>
        </div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Daftar Meeting dan Sinkronisasi</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Mitra / PIC</th>
                        <th>Agenda</th>
                        <th>Status Calendar</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($meetings as $meeting)
                        @php($sync = $meeting->synchronizations->sortByDesc('id_sinkronisasi')->first())
                        <tr>
                            <td>
                                {{ $meeting->tanggal_meeting->format('d/m/Y') }}
                                <div class="small text-secondary">{{ substr($meeting->waktu_mulai, 0, 5) }}–{{ substr($meeting->waktu_selesai, 0, 5) }}</div>
                            </td>
                            <td>
                                {{ $meeting->mitra?->nama_mitra }}{{ $meeting->jurusan?->nama_jurusan ? ' - ' . $meeting->jurusan->nama_jurusan : '' }}
                                <div class="small text-secondary">{{ $meeting->pic?->nama_pic }}</div>
                            </td>
                            <td>
                                {{ $meeting->agenda }}
                                <div class="small text-secondary">{{ $meeting->lokasi }}</div>
                            </td>
                            <td>
                                {{ $sync?->status_sinkronisasi ?? 'Belum Sinkron' }}
                                @if ($sync?->link_event)
                                    <div><a href="{{ $sync->link_event }}" target="_blank" rel="noopener">Buka Calendar</a></div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if ($meeting->status_meeting === 'Terjadwal')
                                    <div class="d-grid gap-2">
                                        <form method="POST" action="{{ route('crm.meetings.sync', $meeting->id_meeting) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-warning w-100" type="submit">
                                                <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Sinkronkan
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('crm.meetings.result', $meeting->id_meeting) }}">
                                            @csrf
                                            @method('PUT')
                                            <input class="form-control form-control-sm mb-1" name="hasil_meeting" placeholder="Hasil meeting" required>
                                            <select class="form-select form-select-sm mb-1" name="hasil_interaksi">
                                                @foreach (['Menunggu', 'Diterima', 'Ditolak', 'Tidak Ada Respons'] as $hasil)
                                                    <option>{{ $hasil }}</option>
                                                @endforeach
                                            </select>
                                            <select class="form-select form-select-sm mb-1" name="status_meeting">
                                                <option>Selesai</option>
                                                <option>Dibatalkan</option>
                                            </select>
                                            <button class="btn btn-sm btn-lsp w-100" type="submit">
                                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan Hasil
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <div class="mb-2">{{ $meeting->status_meeting }}</div>
                                    <div class="small mb-2">{{ $meeting->hasil_meeting }}</div>
                                @endif
                                <div class="d-flex gap-2 mt-2">
                                    <a class="btn btn-sm btn-outline-warning" href="{{ route('crm.meetings.edit', $meeting->id_meeting) }}" title="Edit jadwal" aria-label="Edit jadwal">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    <a class="btn btn-sm btn-outline-danger" href="{{ route('crm.meetings.delete.confirm', $meeting->id_meeting) }}" title="Hapus jadwal" aria-label="Hapus jadwal">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada jadwal meeting.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($meetings->hasPages())
            <div class="card-body">{{ $meetings->links() }}</div>
        @endif
    </div>
@endsection
