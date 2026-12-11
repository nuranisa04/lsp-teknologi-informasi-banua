@extends('layouts.app')

@section('title', 'Tambah MoU')
@section('breadcrumb', 'Data / Data MoU / Tambah')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h3 mb-0">Tambah Data MoU</h1>
        <a href="{{ route('crm.mou.index') }}" class="btn btn-back">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Daftar
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            @if ($approvedApplications->isEmpty())
                <div class="alert alert-info">
                    Pengajuan yang disetujui belum tersedia. Formulir dapat disiapkan, tetapi MoU baru bisa disimpan setelah pengajuan disetujui.
                </div>
            @endif

            <form method="POST" action="{{ route('crm.mou.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="id_pengajuan">Pengajuan disetujui <span class="text-danger">*</span></label>
                        <select class="form-select" name="id_pengajuan" id="id_pengajuan" required>
                            <option value="">Pilih pengajuan</option>
                            @forelse ($approvedApplications as $application)
                                <option value="{{ $application->id_pengajuan }}" @selected((string) old('id_pengajuan') === (string) $application->id_pengajuan)>
                                    #{{ $application->id_pengajuan }} — {{ $application->mitra?->nama_mitra }}
                                    @if ($application->jurusan)
                                        · {{ $application->mitra?->academicUnitLabel() ?? 'Unit Mitra' }}: {{ $application->jurusan->nama_jurusan }}
                                    @else
                                        · Lingkup institusi (pengajuan lama)
                                    @endif
                                </option>
                            @empty
                                <option value="" disabled>Belum ada pengajuan disetujui</option>
                            @endforelse
                        </select>
                        @error('id_pengajuan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="nomor_mou">Nomor MoU <span class="text-danger">*</span></label>
                        <input class="form-control" id="nomor_mou" name="nomor_mou" value="{{ old('nomor_mou') }}" maxlength="255" required>
                        @error('nomor_mou')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="tanggal_mulai">Tanggal mulai <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required>
                        @error('tanggal_mulai')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="tanggal_berakhir">Tanggal berakhir <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="tanggal_berakhir" name="tanggal_berakhir" value="{{ old('tanggal_berakhir') }}" required>
                        @error('tanggal_berakhir')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="file_mou">Dokumen MoU (PDF) <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="file_mou" name="file_mou" accept="application/pdf,.pdf" required>
                        <div class="form-text">Format PDF, ukuran maksimal 20 MB.</div>
                        @error('file_mou')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="keterangan">Keterangan</label>
                        <textarea class="form-control" id="keterangan" name="keterangan" rows="3" maxlength="5000">{{ old('keterangan') }}</textarea>
                        @error('keterangan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <a href="{{ route('crm.mou.index') }}" class="btn btn-back">Batal</a>
                        <button class="btn btn-lsp btn-save" type="submit" @disabled($approvedApplications->isEmpty())>
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            Simpan MoU
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
