@php
    $selectionId = $selectionId ?? 'mitra_jurusan';
    $selectionColumnClass = $selectionColumnClass ?? 'col-md-6';
    $selectedMitraId = (string) old('id_mitra', $selectedMitraId ?? '');
    $selectedJurusanId = (string) old('id_jurusan_mitra', $selectedJurusanId ?? '');
@endphp

<div class="{{ $selectionColumnClass }}" data-mitra-jurusan-field>
    <label class="form-label fw-semibold" for="{{ $selectionId }}">Mitra / Unit Kerja Sama <span class="text-danger">*</span></label>
    <select class="form-select" id="{{ $selectionId }}" data-mitra-jurusan-select required>
        <option value="">Pilih Mitra</option>
        @foreach ($mitras as $mitra)
            @if (in_array($mitra->bidang_usaha, ['Sekolah', 'Perguruan Tinggi'], true))
                @forelse ($mitra->jurusans as $jurusan)
                    <option
                        value="{{ $mitra->id_mitra }}:{{ $jurusan->id_jurusan_mitra }}"
                        data-mitra-id="{{ $mitra->id_mitra }}"
                        data-jurusan-id="{{ $jurusan->id_jurusan_mitra }}"
                        @selected($selectedMitraId === (string) $mitra->id_mitra && $selectedJurusanId === (string) $jurusan->id_jurusan_mitra)
                    >
                        {{ $mitra->nama_mitra }} - {{ $mitra->academicUnitLabel() }}: {{ $jurusan->nama_jurusan }}
                    </option>
                @empty
                    <option value="" disabled>{{ $mitra->nama_mitra }} - {{ $mitra->academicUnitLabel() }} belum diinput</option>
                @endforelse
            @else
                <option
                    value="{{ $mitra->id_mitra }}:"
                    data-mitra-id="{{ $mitra->id_mitra }}"
                    data-jurusan-id=""
                    @selected($selectedMitraId === (string) $mitra->id_mitra && $selectedJurusanId === '')
                >
                    {{ $mitra->nama_mitra }}
                </option>
            @endif
        @endforeach
    </select>
    <input type="hidden" name="id_mitra" value="{{ $selectedMitraId }}" data-mitra-id-field>
    <input type="hidden" name="id_jurusan_mitra" value="{{ $selectedJurusanId }}" data-jurusan-id-field>
    @error('id_mitra')
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
    @error('id_jurusan_mitra')
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
</div>

<script>
    document.querySelectorAll('[data-mitra-jurusan-select]').forEach((select) => {
        const field = select.closest('[data-mitra-jurusan-field]');
        const mitraInput = field.querySelector('[data-mitra-id-field]');
        const jurusanInput = field.querySelector('[data-jurusan-id-field]');

        const syncSelection = () => {
            const option = select.selectedOptions[0];
            mitraInput.value = option?.dataset.mitraId ?? '';
            jurusanInput.value = option?.dataset.jurusanId ?? '';
        };

        select.addEventListener('change', syncSelection);
        syncSelection();
    });
</script>
