<div>
    <!-- Smile, breathe, and go slowly. - Thich Nhat Hanh -->
</div>
@extends('layouts.app')

@section('title', 'Edit Follow-up')
@section('breadcrumb', 'CRM / Follow-up / Edit')

@section('content')
    @php
        $linkedToInteraction = $followUp->id_interaksi !== null;
        $selectedMitraId = (string) old('id_mitra', $followUp->id_mitra);
        $selectedPicId = (string) old('id_pic', $followUp->id_pic);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h3 mb-0">Edit Jadwal Follow-up</h1>
        <a href="{{ route('crm.follow-ups') }}" class="btn btn-back">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Daftar
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            @if ($linkedToInteraction)
                <div class="alert alert-info">
                    Mitra dan PIC tidak dapat diubah karena follow-up ini sudah tercatat sebagai interaksi.
                </div>
            @endif
            <form method="POST" action="{{ route('crm.follow-ups.update', $followUp->id_follow_up) }}">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    @if ($linkedToInteraction)
                        <input type="hidden" name="id_mitra" value="{{ $followUp->id_mitra }}">
                        <input type="hidden" name="id_pic" value="{{ $followUp->id_pic }}">
                        <input type="hidden" name="id_jurusan_mitra" value="{{ $followUp->id_jurusan_mitra }}">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mitra</label>
                            <input class="form-control" value="{{ $followUp->mitra->nama_mitra }}{{ $followUp->jurusan ? ' - ' . $followUp->jurusan->nama_jurusan : '' }}" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">PIC</label>
                            <input class="form-control" value="{{ $followUp->pic->nama_pic }}" disabled>
                        </div>
                    @else
                        @include('components.mitra-jurusan-select', ['selectionId' => 'follow_mitra', 'selectedMitraId' => $followUp->id_mitra, 'selectedJurusanId' => $followUp->id_jurusan_mitra ?? null])
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="follow_pic">PIC <span class="text-danger">*</span></label>
                            <select class="form-select" name="id_pic" id="follow_pic" required>
                                <option value="">Pilih PIC</option>
                                @foreach ($mitras as $mitra)
                                    @foreach ($mitra->pics as $pic)
                                        <option data-mitra="{{ $mitra->id_mitra }}" value="{{ $pic->id_pic }}" @selected($selectedPicId === (string) $pic->id_pic)>{{ $pic->nama_pic }} — {{ $mitra->nama_mitra }}</option>
                                    @endforeach
                                @endforeach
                            </select>
                            @error('id_pic')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    @endif
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="tanggal_follow_up">Waktu follow-up <span class="text-danger">*</span></label>
                        <input
                            type="datetime-local"
                            class="form-control"
                            id="tanggal_follow_up"
                            name="tanggal_follow_up"
                            value="{{ old('tanggal_follow_up', $followUp->tanggal_follow_up->timezone(config('app.display_timezone', 'Asia/Makassar'))->format('Y-m-d\TH:i')) }}"
                            @if (in_array($followUp->status_follow_up, ['Terjadwal', 'Terlewat'], true)) min="{{ now(config('app.display_timezone', 'Asia/Makassar'))->addMinute()->format('Y-m-d\TH:i') }}" @endif
                            required
                        >
                        @error('tanggal_follow_up')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="tujuan_follow_up">Tujuan follow-up <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="tujuan_follow_up" name="tujuan_follow_up" rows="3" maxlength="5000" required>{{ old('tujuan_follow_up', $followUp->tujuan_follow_up) }}</textarea>
                        @error('tujuan_follow_up')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <a href="{{ route('crm.follow-ups') }}" class="btn btn-back">Batal</a>
                        <button class="btn btn-lsp btn-save" type="submit">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @unless ($linkedToInteraction)
        <script>
            const mitraSelect = document.getElementById('follow_mitra');
            const picSelect = document.getElementById('follow_pic');
            const filterPics = () => {
                Array.from(picSelect.options).forEach((option) => {
                    option.hidden = option.value !== '' && option.dataset.mitra !== mitraSelect.value;
                });
            };
            mitraSelect.addEventListener('change', () => {
                picSelect.value = '';
                filterPics();
            });
            filterPics();
        </script>
    @endunless
@endsection
