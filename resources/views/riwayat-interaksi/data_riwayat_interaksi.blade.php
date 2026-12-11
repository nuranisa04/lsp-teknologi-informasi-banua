@extends('layouts.app')

@section('title', 'Riwayat Interaksi')
@section('breadcrumb', 'CRM / Riwayat Interaksi')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Riwayat Interaksi</h1>
            <p class="text-secondary mb-0">Lihat dan kelola aktivitas komunikasi dengan mitra.</p>
        </div>
        <a href="{{ route('crm.interactions.create') }}" class="btn btn-lsp">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Interaksi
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
                        <th>Tanggal</th>
                        <th>Mitra / PIC</th>
                        <th>Interaksi</th>
                        <th>Feedback</th>
                        <th>Hasil</th>
                        <th>Admin</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($interactions as $interaction)
                        <tr>
                            <td class="text-nowrap">
                                {{ $interaction->tanggal_kontak ? \Illuminate\Support\Carbon::parse($interaction->tanggal_kontak.' '.($interaction->waktu_kontak ?? '00:00'))->format('d/m/Y H:i') : '—' }}
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $interaction->nama_mitra }}{{ $interaction->nama_jurusan ? ' - ' . $interaction->nama_jurusan : '' }}</span>
                                <div class="small text-secondary">{{ $interaction->nama_pic }}</div>
                            </td>
                            <td>
                                {{ $interaction->jenis_interaksi }} · {{ $interaction->arah_interaksi }}
                                <div class="small text-secondary">{{ $interaction->isi_interaksi }}</div>
                            </td>
                            <td>{{ $interaction->feedback ?: '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $interaction->hasil_interaksi }}</span></td>
                            <td>{{ $interaction->nama_admin }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('crm.interactions.edit', $interaction->id_interaksi) }}" class="btn btn-sm btn-outline-warning" title="Edit interaksi" aria-label="Edit interaksi">
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                </a>
                                <a href="{{ route('crm.interactions.delete.confirm', $interaction->id_interaksi) }}" class="btn btn-sm btn-outline-danger" title="Hapus interaksi" aria-label="Hapus interaksi">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-5">
                                <i class="bi bi-chat-square-text fs-3 d-block mb-2" aria-hidden="true"></i>
                                Belum ada riwayat interaksi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($interactions->hasPages())
            <div class="card-body">{{ $interactions->links() }}</div>
        @endif
    </div>
@endsection
