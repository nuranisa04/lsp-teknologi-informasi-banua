@extends('layouts.app')

@section('title', 'Edit Riwayat Interaksi')
@section('breadcrumb', 'CRM / Riwayat Interaksi / Edit')

@section('content')
    @php
        $activity = $interaction->activity;
        $selectedMitraId = (string) old('id_mitra', $interaction->id_mitra);
        $selectedPicId = (string) old('id_pic', $interaction->id_pic);
        $mediaOptions = ['WhatsApp', 'Telepon', 'Email', 'Lainnya'];
        $storedMedia = $activity?->media ?? 'WhatsApp';
        $selectedMedia = old('media', in_array($storedMedia, $mediaOptions, true) ? $storedMedia : 'Lainnya');
        $customMedia = old(
            'media_lainnya',
            $selectedMedia === 'Lainnya' && ! in_array($storedMedia, $mediaOptions, true) ? $storedMedia : ''
        );
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h3 mb-0">Edit Aktivitas dan Interaksi</h1>
        <a href="{{ route('crm.interactions') }}" class="btn btn-back">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Daftar
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            @if ($hasLinkedRecords)
                <div class="alert alert-info">
                    Mitra dan PIC tidak dapat diubah karena interaksi ini terhubung ke follow-up atau pesan WhatsApp.
                </div>
            @endif
            <form method="POST" action="{{ route('crm.interactions.update', $interaction->id_interaksi) }}">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    @if ($hasLinkedRecords)
                        <input type="hidden" name="id_mitra" value="{{ $interaction->id_mitra }}">
                        <input type="hidden" name="id_pic" value="{{ $interaction->id_pic }}">
                        <input type="hidden" name="id_jurusan_mitra" value="{{ $interaction->id_jurusan_mitra }}">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mitra</label>
                            <input class="form-control" value="{{ $interaction->mitra->nama_mitra }}{{ $interaction->jurusan ? ' - ' . $interaction->jurusan->nama_jurusan : '' }}" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">PIC</label>
                            <input class="form-control" value="{{ $interaction->pic->nama_pic }}" disabled>
                        </div>
                    @else
                        @include('components.mitra-jurusan-select', ['selectionId' => 'interaction_mitra', 'selectedMitraId' => $interaction->id_mitra, 'selectedJurusanId' => $interaction->id_jurusan_mitra ?? null])
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="interaction_pic">PIC <span class="text-danger">*</span></label>
                            <select class="form-select" id="interaction_pic" name="id_pic" required>
                                <option value="">Pilih PIC</option>
                                @foreach ($mitras as $mitra)
                                    @foreach ($mitra->pics as $pic)
                                        <option data-mitra="{{ $mitra->id_mitra }}" value="{{ $pic->id_pic }}" @selected($selectedPicId === (string) $pic->id_pic)>{{ $pic->nama_pic }} — {{ $pic->jabatan }}</option>
                                    @endforeach
                                @endforeach
                            </select>
                            @error('id_pic')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    @endif
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="tanggal_kontak">Tanggal kontak <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="tanggal_kontak" name="tanggal_kontak" value="{{ old('tanggal_kontak', $activity?->tanggal_kontak?->format('Y-m-d') ?? now(config('app.display_timezone', 'Asia/Makassar'))->toDateString()) }}" required>
                        @error('tanggal_kontak')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="waktu_kontak">Waktu kontak <span class="text-danger">*</span></label>
                        <input class="form-control" type="time" id="waktu_kontak" name="waktu_kontak" value="{{ old('waktu_kontak', substr($activity?->waktu_kontak ?? now(config('app.display_timezone', 'Asia/Makassar'))->format('H:i'), 0, 5)) }}" required>
                        @error('waktu_kontak')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="media">Media kontak <span class="text-danger">*</span></label>
                        <select class="form-select" id="media" name="media" required>
                            @foreach ($mediaOptions as $option)
                                <option value="{{ $option }}" @selected($selectedMedia === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('media')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3" id="media-lainnya-wrapper" @if($selectedMedia !== 'Lainnya') hidden @endif>
                        <label class="form-label fw-semibold" for="media_lainnya">Sebutkan media kontak <span class="text-danger">*</span></label>
                        <input
                            class="form-control"
                            id="media_lainnya"
                            name="media_lainnya"
                            maxlength="100"
                            placeholder="Contoh: Tatap muka"
                            value="{{ $customMedia }}"
                            @required($selectedMedia === 'Lainnya')
                        >
                        @error('media_lainnya')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="status_kontak">Status kontak <span class="text-danger">*</span></label>
                        <select class="form-select" id="status_kontak" name="status_kontak" required>
                            @foreach (['Berhasil', 'Tidak Berhasil'] as $option)
                                <option value="{{ $option }}" @selected(old('status_kontak', $activity?->status_kontak ?? 'Berhasil') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('status_kontak')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="jenis_interaksi">Jenis interaksi <span class="text-danger">*</span></label>
                        <select class="form-select" id="jenis_interaksi" name="jenis_interaksi" required>
                            @foreach (['WhatsApp', 'Telepon', 'Email', 'Meeting'] as $option)
                                <option value="{{ $option }}" @selected(old('jenis_interaksi', $interaction->jenis_interaksi) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('jenis_interaksi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="arah_interaksi">Arah interaksi <span class="text-danger">*</span></label>
                        <select class="form-select" id="arah_interaksi" name="arah_interaksi" required>
                            @foreach (['Keluar', 'Masuk'] as $option)
                                <option value="{{ $option }}" @selected(old('arah_interaksi', $interaction->arah_interaksi) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('arah_interaksi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="hasil_interaksi">Hasil interaksi <span class="text-danger">*</span></label>
                        <select class="form-select" id="hasil_interaksi" name="hasil_interaksi" required>
                            @foreach (['Menunggu', 'Diterima', 'Ditolak', 'Tidak Ada Respons'] as $option)
                                <option value="{{ $option }}" @selected(old('hasil_interaksi', $interaction->hasil_interaksi) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('hasil_interaksi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="catatan">Catatan aktivitas</label>
                        <input class="form-control" id="catatan" name="catatan" maxlength="5000" value="{{ old('catatan', $activity?->catatan) }}">
                        @error('catatan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="isi_interaksi">Isi / ringkasan komunikasi <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="isi_interaksi" name="isi_interaksi" rows="3" maxlength="10000" required>{{ old('isi_interaksi', $interaction->isi_interaksi) }}</textarea>
                        @error('isi_interaksi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="feedback">Feedback calon mitra</label>
                        <textarea class="form-control" id="feedback" name="feedback" rows="2" maxlength="10000">{{ old('feedback', $interaction->feedback) }}</textarea>
                        @error('feedback')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <a href="{{ route('crm.interactions') }}" class="btn btn-back">Batal</a>
                        <button class="btn btn-lsp btn-save" type="submit">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @unless ($hasLinkedRecords)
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
    @endunless
@endsection
