@extends('layouts.app')

@section('title', 'Edit Jadwal Meeting')
@section('breadcrumb', 'CRM / Jadwal Meeting / Edit')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Edit Jadwal Meeting</h1>
            <p class="text-secondary mb-0">Perubahan akan diterapkan ke event Google Calendar jika jadwal sudah disinkronkan.</p>
        </div>
        <a href="{{ route('crm.meetings') }}" class="btn btn-back">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Daftar
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Detail Jadwal</div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('crm.meetings.update', $meeting->id_meeting) }}" class="row g-3">
                @csrf
                @method('PUT')
                @include('components.mitra-jurusan-select', ['selectionId' => 'meeting_mitra', 'selectedMitraId' => $meeting->id_mitra, 'selectedJurusanId' => $meeting->id_jurusan_mitra ?? null])
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="meeting_pic">PIC <span class="text-danger">*</span></label>
                    <select class="form-select" name="id_pic" id="meeting_pic" required>
                        @foreach ($mitras as $mitra)
                            @foreach ($mitra->pics as $pic)
                                <option data-mitra="{{ $mitra->id_mitra }}" value="{{ $pic->id_pic }}" @selected(old('id_pic', $meeting->id_pic) == $pic->id_pic)>
                                    {{ $pic->nama_pic }} — {{ $mitra->nama_mitra }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                    @error('id_pic')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="tanggal_meeting">Tanggal <span class="text-danger">*</span></label>
                    <input class="form-control" id="tanggal_meeting" type="date" name="tanggal_meeting" value="{{ old('tanggal_meeting', $meeting->tanggal_meeting->toDateString()) }}" required>
                    @error('tanggal_meeting')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="waktu_mulai">Mulai <span class="text-danger">*</span></label>
                    <input class="form-control" id="waktu_mulai" type="time" name="waktu_mulai" value="{{ old('waktu_mulai', substr($meeting->waktu_mulai, 0, 5)) }}" required>
                    @error('waktu_mulai')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="waktu_selesai">Selesai <span class="text-danger">*</span></label>
                    <input class="form-control" id="waktu_selesai" type="time" name="waktu_selesai" value="{{ old('waktu_selesai', substr($meeting->waktu_selesai, 0, 5)) }}" required>
                    @error('waktu_selesai')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="lokasi">Lokasi / tautan <span class="text-danger">*</span></label>
                    <input class="form-control" id="lokasi" name="lokasi" maxlength="255" value="{{ old('lokasi', $meeting->lokasi) }}" required>
                    @error('lokasi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="agenda">Agenda <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="agenda" name="agenda" rows="3" maxlength="5000" required>{{ old('agenda', $meeting->agenda) }}</textarea>
                    @error('agenda')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 d-flex justify-content-end gap-2">
                    <a class="btn btn-back" href="{{ route('crm.meetings') }}">Batal</a>
                    <button class="btn btn-lsp btn-save" type="submit">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const mitraSelect = document.getElementById('meeting_mitra');
        const mitraIdField = mitraSelect.closest('[data-mitra-jurusan-field]').querySelector('[data-mitra-id-field]');
        const picSelect = document.getElementById('meeting_pic');
        const selectedPic = picSelect.value;
        const filterPics = () => {
            Array.from(picSelect.options).forEach((option) => {
                option.hidden = option.dataset.mitra !== mitraIdField.value;
            });
            if (picSelect.selectedOptions[0]?.dataset.mitra !== mitraSelect.value) {
                picSelect.value = '';
            }
        };
        filterPics();
        picSelect.value = selectedPic;
        mitraSelect.addEventListener('change', filterPics);
    </script>
@endsection
