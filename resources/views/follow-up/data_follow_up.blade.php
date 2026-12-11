<div>
    <!-- Nothing worth having comes easy. - Theodore Roosevelt -->
</div>
@extends('layouts.app')

@section('title', 'Follow-up')
@section('breadcrumb', 'CRM / Follow-up')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Daftar Follow-up</h1>
            <p class="text-secondary mb-0">Kelola jadwal dan hasil tindak lanjut mitra.</p>
        </div>
        <a href="{{ route('crm.follow-ups.create') }}" class="btn btn-lsp">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Follow-up
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead>
                    <tr>
                        <th>Jadwal</th>
                        <th>Mitra / PIC</th>
                        <th>Tujuan</th>
                        <th>Status</th>
                        <th>Hasil / Tindak Lanjut</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($followUps as $followUp)
                        <tr>
                            <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($followUp->tanggal_follow_up)->format('d/m/Y H:i') }}</td>
                            <td>
                                <span class="fw-semibold">{{ $followUp->nama_mitra }}{{ $followUp->nama_jurusan ? ' - ' . $followUp->nama_jurusan : '' }}</span>
                                <div class="small text-secondary">{{ $followUp->nama_pic }}</div>
                            </td>
                            <td>{{ $followUp->tujuan_follow_up }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $followUp->status_follow_up }}</span></td>
                            <td>
                                @if (in_array($followUp->status_follow_up, ['Terjadwal', 'Terlewat'], true))
                                    <form method="POST" action="{{ route('crm.follow-ups.complete', $followUp->id_follow_up) }}" class="d-grid gap-2">
                                        @csrf
                                        <select name="media" class="form-select form-select-sm" required>
                                            @foreach (['WhatsApp', 'Telepon', 'Email', 'Meeting'] as $media)
                                                <option>{{ $media }}</option>
                                            @endforeach
                                        </select>
                                        <select name="hasil_interaksi" class="form-select form-select-sm" required>
                                            @foreach (['Menunggu', 'Diterima', 'Ditolak', 'Tidak Ada Respons'] as $hasil)
                                                <option>{{ $hasil }}</option>
                                            @endforeach
                                        </select>
                                        <input name="hasil_follow_up" class="form-control form-control-sm" placeholder="Hasil follow-up" required>
                                        <input name="feedback" class="form-control form-control-sm" placeholder="Feedback (opsional)">
                                        <button class="btn btn-sm btn-outline-warning" type="submit">
                                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Tandai Dilakukan
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('crm.follow-ups.cancel', $followUp->id_follow_up) }}" class="mt-2">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger w-100" type="submit">
                                            <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Batalkan
                                        </button>
                                    </form>
                                @else
                                    {{ $followUp->hasil_follow_up ?: '—' }}
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('crm.follow-ups.edit', $followUp->id_follow_up) }}" class="btn btn-sm btn-outline-warning" title="Edit follow-up" aria-label="Edit follow-up">
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                </a>
                                <a href="{{ route('crm.follow-ups.delete.confirm', $followUp->id_follow_up) }}" class="btn btn-sm btn-outline-danger" title="Hapus follow-up" aria-label="Hapus follow-up">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">
                                <i class="bi bi-calendar2-check fs-3 d-block mb-2" aria-hidden="true"></i>
                                Belum ada jadwal follow-up.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($followUps->hasPages())
            <div class="card-body">{{ $followUps->links() }}</div>
        @endif
    </div>
@endsection
