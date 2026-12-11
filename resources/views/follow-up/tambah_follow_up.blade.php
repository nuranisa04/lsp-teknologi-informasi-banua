@extends('layouts.app')

@section('title', 'Tambah Follow-up')
@section('breadcrumb', 'CRM / Follow-up / Tambah')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h3 mb-0">Tambah Jadwal Follow-up</h1>
        <a href="{{ route('crm.follow-ups') }}" class="btn btn-back">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Daftar
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('crm.follow-ups.store') }}">
                @csrf
                <div class="row g-3">
                    @include('components.mitra-jurusan-select', ['selectionId' => 'follow_mitra'])
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="follow_pic">PIC <span class="text-danger">*</span></label>
                        <select class="form-select" name="id_pic" id="follow_pic" required>
                            <option value="">Pilih PIC</option>
                            @foreach ($mitras as $mitra)
                                @foreach ($mitra->pics as $pic)
                                    <option data-mitra="{{ $mitra->id_mitra }}" value="{{ $pic->id_pic }}" @selected((string) old('id_pic') === (string) $pic->id_pic)>{{ $pic->nama_pic }} ? {{ $mitra->nama_mitra }}</option>
                                @endforeach
                            @endforeach
                        </select>
                        @error('id_pic')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="tanggal_follow_up">Waktu follow-up <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" id="tanggal_follow_up" name="tanggal_follow_up" value="{{ old('tanggal_follow_up') }}" min="{{ now(config('app.display_timezone', 'Asia/Makassar'))->addMinute()->format('Y-m-d\TH:i') }}" required>
                        @error('tanggal_follow_up')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="tujuan_follow_up">Tujuan follow-up <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="tujuan_follow_up" name="tujuan_follow_up" rows="3" maxlength="5000" required>{{ old('tujuan_follow_up') }}</textarea>
                        @error('tujuan_follow_up')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <a href="{{ route('crm.follow-ups') }}" class="btn btn-back">Batal</a>
                        <button class="btn btn-lsp btn-save" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Simpan Jadwal</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        const mitraSelect = document.getElementById('follow_mitra');
        const mitraIdField = mitraSelect.closest('[data-mitra-jurusan-field]').querySelector('[data-mitra-id-field]');
        const picSelect = document.getElementById('follow_pic');
        const filterPics = () => {
            Array.from(picSelect.options).forEach((option) => {
                option.hidden = option.value !== '' && option.dataset.mitra !== mitraIdField.value;
            });
        };
        mitraSelect.addEventListener('change', () => {
            picSelect.value = '';
            filterPics();
        });
        filterPics();
    </script>
@endsection
