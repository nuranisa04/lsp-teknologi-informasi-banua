@extends('layouts.app')

@section('title', 'Edit MoU')
@section('breadcrumb', 'Data / Data MoU / Edit')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h3 mb-0">Edit Data MoU</h1>
        <a href="{{ route('crm.mou.index') }}" class="btn btn-back">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Daftar
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('crm.mou.update', $mou->id_mou) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Mitra</label>
                        <input class="form-control" value="{{ $mou->mitra?->nama_mitra ?? '—' }}" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">{{ $mou->mitra?->academicUnitLabel() ?? 'Unit Mitra' }}</label>
                        <input class="form-control" value="{{ $mou->application?->jurusan?->nama_jurusan ?? 'Lingkup mitra (pengajuan lama)' }}" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="nomor_mou">Nomor MoU <span class="text-danger">*</span></label>
                        <input class="form-control" id="nomor_mou" name="nomor_mou" value="{{ old('nomor_mou', $mou->nomor_mou) }}" maxlength="255" required>
                        @error('nomor_mou')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="tanggal_mulai">Tanggal mulai <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', $mou->tanggal_mulai->format('Y-m-d')) }}" required>
                        @error('tanggal_mulai')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="tanggal_berakhir">Tanggal berakhir <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="tanggal_berakhir" name="tanggal_berakhir" value="{{ old('tanggal_berakhir', $mou->tanggal_berakhir->format('Y-m-d')) }}" required>
                        @error('tanggal_berakhir')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="status_mou">Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="status_mou" name="status_mou" required>
                            @foreach (['Aktif', 'Berakhir', 'Diperpanjang'] as $status)
                                <option value="{{ $status }}" @selected(old('status_mou', $mou->status_mou) === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                        @error('status_mou')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="file_mou">Ganti dokumen PDF</label>
                        <input class="form-control" type="file" id="file_mou" name="file_mou" accept="application/pdf,.pdf">
                        <div class="form-text">
                            Dokumen saat ini:
                            <a class="link-warning fw-semibold" href="{{ route('crm.mou.download', $mou->id_mou) }}">Unduh PDF</a>.
                            Kosongkan jika tidak ingin mengganti file.
                        </div>
                        @error('file_mou')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="keterangan">Keterangan</label>
                        <textarea class="form-control" id="keterangan" name="keterangan" rows="3" maxlength="5000">{{ old('keterangan', $mou->keterangan) }}</textarea>
                        @error('keterangan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <a href="{{ route('crm.mou.index') }}" class="btn btn-back">Batal</a>
                        <button class="btn btn-lsp btn-save" type="submit">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
