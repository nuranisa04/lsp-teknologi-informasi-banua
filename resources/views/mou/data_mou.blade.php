@extends('layouts.app')

@section('title', 'Data MoU')
@section('breadcrumb', 'Data / Data MoU')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Data MoU</h1>
            @if (auth()->user()->role?->nama_role === 'PIC Mitra')
                <p class="text-secondary mb-0">Dokumen dan status perjanjian kerja sama mitra.</p>
            @else
                <p class="text-secondary mb-0">Kelola dokumen dan status perjanjian kerja sama mitra.</p>
            @endif
        </div>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('crm.mou.create') }}" class="btn btn-lsp">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah MoU
            </a>
        @endif
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Daftar MoU</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Mitra</th>
                        <th>Masa Berlaku</th>
                        <th>Status</th>
                        <th>Dokumen</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mous as $mou)
                        <tr>
                            <td class="fw-semibold">{{ $mou->nomor_mou }}</td>
                            <td>
                                {{ $mou->mitra?->nama_mitra ?? '—' }}
                                @if ($mou->application?->jurusan)
                                    <div class="small text-secondary">{{ $mou->mitra?->academicUnitLabel() ?? 'Unit Mitra' }}</div>
                                    {{ $mou->application->jurusan->nama_jurusan }}
                                @endif
                            </td>
                            <td class="text-nowrap">
                                {{ $mou->tanggal_mulai->format('d/m/Y') }} – {{ $mou->tanggal_berakhir->format('d/m/Y') }}
                            </td>
                            <td>
                                @if (auth()->user()->isAdmin() || auth()->user()->isPimpinan())
                                    <form method="POST" action="{{ route('crm.mou.status', $mou->id_mou) }}" class="d-flex justify-content-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <select name="status_mou" class="form-select form-select-sm" aria-label="Status MoU">
                                            @foreach (['Aktif', 'Berakhir', 'Diperpanjang'] as $status)
                                                <option value="{{ $status }}" @selected($mou->status_mou === $status)>{{ $status }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-lsp text-nowrap" type="submit">
                                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan
                                        </button>
                                    </form>
                                @else
                                    <span class="badge bg-light text-dark border">{{ $mou->status_mou }}</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('crm.mou.download', $mou->id_mou) }}" class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-download me-1" aria-hidden="true"></i>PDF
                                </a>
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('crm.mou.show', $mou->id_mou) }}" class="btn btn-sm btn-outline-warning" title="Lihat MoU" aria-label="Lihat MoU">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </a>
                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('crm.mou.edit', $mou->id_mou) }}" class="btn btn-sm btn-outline-warning" title="Edit MoU" aria-label="Edit MoU">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('crm.mou.delete.confirm', $mou->id_mou) }}" class="btn btn-sm btn-outline-danger" title="Hapus MoU" aria-label="Hapus MoU">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">
                                <i class="bi bi-file-earmark-text fs-3 d-block mb-2" aria-hidden="true"></i>
                                Belum ada MoU tersimpan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($mous->hasPages())
            <div class="card-body">{{ $mous->links() }}</div>
        @endif
    </div>
@endsection
