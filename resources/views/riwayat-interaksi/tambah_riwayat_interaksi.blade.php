@extends('layouts.app')

@section('title', 'Tambah Riwayat Interaksi')
@section('breadcrumb', 'CRM / Riwayat Interaksi / Tambah')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h3 mb-0">Tambah Aktivitas dan Interaksi</h1>
        <a href="{{ route('crm.interactions') }}" class="btn btn-back">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Daftar
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('crm.interactions.store') }}">
                @csrf
                <div class="row g-3">
                    @include('components.mitra-jurusan-select', ['selectionId' => 'interaction_mitra'])
                        <div class="col-md-6">
                        <label class="form-label fw-semibold" for="interaction_pic">PIC <span class="text-danger">*</span></label>
                        <select class="form-select" id="interaction_pic" name="id_pic" required>
                            <option value="">Pilih PIC</option>
                            @foreach ($mitras as $mitra)
                                @foreach ($mitra->pics as $pic)
                                    <option data-mitra="{{ $mitra->id_mitra }}" value="{{ $pic->id_pic }}" @selected((string) old('id_pic') === (string) $pic->id_pic)>{{ $pic->nama_pic }} — {{ $pic->jabatan }}</option>
                                @endforeach
                            @endforeach
                        </select>
                        @error('id_pic')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="tanggal_kontak">Tanggal kontak <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="tanggal_kontak" name="tanggal_kontak" value="{{ old('tanggal_kontak', now(config('app.display_timezone', 'Asia/Makassar'))->toDateString()) }}" required>
                        @error('tanggal_kontak')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="waktu_kontak">Waktu kontak <span class="text-danger">*</span></label>
                        <input class="form-control" type="time" id="waktu_kontak" name="waktu_kontak" value="{{ old('waktu_kontak', now(config('app.display_timezone', 'Asia/Makassar'))->format('H:i')) }}" required>
                        @error('waktu_kontak')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="media">Media kontak <span class="text-danger">*</span></label>
                        <select class="form-select" id="media" name="media" required>
                            @foreach (['WhatsApp', 'Telepon', 'Email', 'Lainnya'] as $option)
                                <option value="{{ $option }}" @selected(old('media', 'WhatsApp') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('media')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3" id="media-lainnya-wrapper" @if(old('media') !== 'Lainnya') hidden @endif>
                        <label class="form-label fw-semibold" for="media_lainnya">Sebutkan media kontak <span class="text-danger">*</span></label>
                        <input
                            class="form-control"
                            id="media_lainnya"
                            name="media_lainnya"
                            maxlength="100"
                            placeholder="Contoh: Tatap muka"
                            value="{{ old('media_lainnya') }}"
                            @required(old('media') === 'Lainnya')
                        >
                        @error('media_lainnya')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="status_kontak">Status kontak <span class="text-danger">*</span></label>
                        <select class="form-select" id="status_kontak" name="status_kontak" required>
                            @foreach (['Berhasil', 'Tidak Berhasil'] as $option)
                                <option value="{{ $option }}" @selected(old('status_kontak', 'Berhasil') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('status_kontak')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="jenis_interaksi">Jenis interaksi <span class="text-danger">*</span></label>
                        <select class="form-select" id="jenis_interaksi" name="jenis_interaksi" required>
                            @foreach (['WhatsApp', 'Telepon', 'Email', 'Meeting'] as $option)
                                <option value="{{ $option }}" @selected(old('jenis_interaksi', 'WhatsApp') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('jenis_interaksi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="arah_interaksi">Arah interaksi <span class="text-danger">*</span></label>
                        <select class="form-select" id="arah_interaksi" name="arah_interaksi" required>
                            @foreach (['Keluar', 'Masuk'] as $option)
                                <option value="{{ $option }}" @selected(old('arah_interaksi', 'Keluar') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('arah_interaksi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="hasil_interaksi">Hasil interaksi <span class="text-danger">*</span></label>
                        <select class="form-select" id="hasil_interaksi" name="hasil_interaksi" required>
                            @foreach (['Menunggu', 'Diterima', 'Ditolak', 'Tidak Ada Respons'] as $option)
                                <option value="{{ $option }}" @selected(old('hasil_interaksi', 'Menunggu') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('hasil_interaksi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="catatan">Catatan aktivitas</label>
                        <input class="form-control" id="catatan" name="catatan" maxlength="5000" value="{{ old('catatan') }}">
                        @error('catatan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="isi_interaksi">Isi / ringkasan komunikasi <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="isi_interaksi" name="isi_interaksi" rows="3" maxlength="10000" required>{{ old('isi_interaksi') }}</textarea>
                        @error('isi_interaksi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="feedback">Feedback calon mitra</label>
                        <textarea class="form-control" id="feedback" name="feedback" rows="2" maxlength="10000">{{ old('feedback') }}</textarea>
                        @error('feedback')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <a href="{{ route('crm.interactions') }}" class="btn btn-back">Batal</a>
                        <button class="btn btn-lsp btn-save" type="submit">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            Simpan Aktivitas
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        const mitraSelect = document.getElementById('interaction_mitra');
        const picSelect = document.getElementById('interaction_pic');
        const mediaSelect = document.getElementById('media');
        const customMediaWrapper = document.getElementById('media-lainnya-wrapper');
        const customMediaInput = document.getElementById('media_lainnya');
        const filterPics = () => {
            Array.from(picSelect.options).forEach((option) => {
                option.hidden = option.value !== '' && option.dataset.mitra !== mitraSelect.value;
            });
        };
        const toggleCustomMedia = () => {
            const isCustomMedia = mediaSelect.value === 'Lainnya';
            customMediaWrapper.hidden = !isCustomMedia;
            customMediaInput.required = isCustomMedia;
        };
        mitraSelect.addEventListener('change', () => {
            picSelect.value = '';
            filterPics();
        });
        mediaSelect.addEventListener('change', toggleCustomMedia);
        filterPics();
        toggleCustomMedia();
    </script>
@endsection
