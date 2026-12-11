@extends('layouts.app')

@section('title', 'Edit Data PIC')

@section(
    'breadcrumb',
    'Data PIC / Edit'
)


@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">

    <div>

        <h2 class="page-title">
            Edit Data PIC
        </h2>

    </div>


    <a
        href="{{ route('pic.index') }}"
        class="btn btn-back"
    >

        <i class="bi bi-arrow-left me-1"></i>

        Kembali

    </a>

</div>


<div class="card">

    <div class="card-body p-4">

        <form
            action="{{ route(
                'pic.update',
                $pic
            ) }}"
            method="POST"
        >

            @csrf

            @method('PUT')


            <div class="row g-3">


                {{-- MITRA --}}

                @php
                    $selectedMitraId = (string) old('mitra_id', $pic->id_mitra);
                    $oldJurusanIds = old('jurusans', $selectedJurusanIds);
                    $selectedJurusanIds = array_map(
                        'strval',
                        is_array($oldJurusanIds) ? $oldJurusanIds : []
                    );
                    $selectedMitra = $mitra->firstWhere('id_mitra', $selectedMitraId);
                    $selectedUnitLabel = $selectedMitra?->academicUnitLabel() ?? 'Unit Mitra';
                @endphp

                <div class="col-12">
                    <label class="form-label fw-semibold" for="pic-mitra-dropdown">
                        Mitra
                        <span class="text-danger">*</span>
                    </label>
                    <div class="pic-mitra-dropdown position-relative">
                        <input
                            class="form-select text-start"
                            type="text"
                            id="pic-mitra-dropdown"
                            role="combobox"
                            aria-controls="pic-mitra-options"
                            aria-expanded="false"
                            placeholder="Pilih Mitra"
                            autocomplete="off"
                        >
                        <div id="pic-mitra-options" class="dropdown-menu w-100 p-3" style="max-height: 360px; overflow-y: auto;">
                        @foreach($mitra as $item)
                            @php
                                $mitraId = (string) $item->id_mitra;
                                $jurusanPanelId = 'jurusan-panel-' . $item->id_mitra;
                                $isSelected = $selectedMitraId === $mitraId;
                                $selectedScopes = $selectedJurusanIds;
                            @endphp
                            <div class="py-2 pic-mitra-option">
                                <div class="form-check">
                                    <input
                                        class="form-check-input pic-mitra-radio"
                                        type="radio"
                                        name="mitra_id"
                                        value="{{ $item->id_mitra }}"
                                        id="mitra-{{ $item->id_mitra }}"
                                        data-panel="{{ $jurusanPanelId }}"
                                        data-name="{{ $item->nama_mitra }}"
                                        data-unit-label="{{ $item->academicUnitLabel() }}"
                                        @checked($isSelected)
                                    >
                                    <label class="form-check-label fw-semibold" for="mitra-{{ $item->id_mitra }}">
                                        {{ $item->nama_mitra }}
                                    </label>
                                </div>

                                @if($item->jurusans->isNotEmpty())
                                    <div id="{{ $jurusanPanelId }}" class="ms-4 mt-2" @unless($isSelected) hidden @endunless>
                                        <div class="form-check">
                                            <input
                                                class="form-check-input pic-jurusan-checkbox"
                                                type="checkbox"
                                                name="jurusans[]"
                                                value="all"
                                                id="jurusan-all-{{ $item->id_mitra }}"
                                                data-all="true"
                                                @checked(in_array('all', $selectedScopes, true))
                                                @disabled(!$isSelected)
                                            >
                                            <label class="form-check-label" for="jurusan-all-{{ $item->id_mitra }}">Seluruh {{ $item->academicUnitLabel() }}</label>
                                        </div>
                                        @foreach($item->jurusans as $jurusan)
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input pic-jurusan-checkbox"
                                                    type="checkbox"
                                                    name="jurusans[]"
                                                    value="{{ $jurusan->id_jurusan_mitra }}"
                                                    id="jurusan-{{ $item->id_mitra }}-{{ $jurusan->id_jurusan_mitra }}"
                                                    @checked(in_array((string) $jurusan->id_jurusan_mitra, $selectedScopes, true))
                                                    @disabled(!$isSelected)
                                                >
                                                <label class="form-check-label" for="jurusan-{{ $item->id_mitra }}-{{ $jurusan->id_jurusan_mitra }}">{{ $jurusan->nama_jurusan }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                        </div>
                    </div>
                    <div class="form-text">Pilih satu Mitra, lalu pilih <span id="pic-unit-label">{{ strtolower($selectedUnitLabel) }}</span> yang ditangani PIC.</div>
                    @error('mitra_id')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    @error('jurusans')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>


                {{-- NAMA PIC --}}

                <div class="col-md-6">

                    <label class="form-label fw-semibold">

                        Nama PIC

                        <span class="text-danger">
                            *
                        </span>

                    </label>

                    <input
                        type="text"
                        name="nama_pic"
                        class="form-control"
                        value="{{ old(
                            'nama_pic',
                            $pic->nama_pic
                        ) }}"
                        required
                    >

                </div>


                {{-- JABATAN --}}

                <div class="col-md-6">

                    <label class="form-label fw-semibold">

                        Jabatan

                        <span class="text-danger">
                            *
                        </span>

                    </label>

                    <input
                        type="text"
                        name="jabatan"
                        class="form-control"
                        value="{{ old(
                            'jabatan',
                            $pic->jabatan
                        ) }}"
                        required
                    >

                </div>


                {{-- EMAIL --}}

                <div class="col-md-6">

                    <label class="form-label fw-semibold">
                        Email
                    </label>

                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        value="{{ old(
                            'email',
                            $pic->email
                        ) }}"
                        maxlength="255"
                    >

                    @error('email')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror

                </div>


                {{-- NOMOR WHATSAPP --}}

                <div class="col-md-6">

                    <label class="form-label fw-semibold">

                        Nomor WhatsApp

                        <span class="text-danger">
                            *
                        </span>

                    </label>

                    <input
                        type="text"
                        name="no_whatsapp"
                        class="form-control"
                        value="{{ old(
                            'no_whatsapp',
                            $pic->no_whatsapp
                        ) }}"
                        required
                        inputmode="numeric"
                        maxlength="13"
                        pattern="[0-9]{1,13}"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 13)"
                    >


                    @error('no_whatsapp')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror

                </div>


                {{-- STATUS --}}

                <div class="col-md-6">

                    <label class="form-label fw-semibold">

                        Status

                        <span class="text-danger">
                            *
                        </span>

                    </label>


                    <select
                        name="status"
                        class="form-select"
                        required
                    >

                        <option
                            value="Aktif"
                            @selected(
                                old(
                                    'status',
                                    $pic->status
                                ) === 'Aktif'
                            )
                        >
                            Aktif
                        </option>

                        <option
                            value="Tidak Aktif"
                            @selected(
                                old(
                                    'status',
                                    $pic->status
                                ) === 'Tidak Aktif'
                            )
                        >
                            Tidak Aktif
                        </option>

                    </select>

                </div>

            </div>


            <div
                class="d-flex justify-content-end gap-2 mt-4"
            >

                <a
                    href="{{ route('pic.index') }}"
                    class="btn btn-back"
                >

                    Batal

                </a>


                <button
                    type="submit"
                    class="btn btn-lsp btn-save"
                >

                    <i class="bi bi-check2-circle" aria-hidden="true"></i>

                    Simpan Perubahan

                </button>

            </div>


        </form>

    </div>

</div>

<script>
    const picMitraDropdown = document.querySelector('.pic-mitra-dropdown');
    const picMitraSearch = document.getElementById('pic-mitra-dropdown');
    const picMitraOptions = document.getElementById('pic-mitra-options');
    const picMitraRadios = document.querySelectorAll('.pic-mitra-radio');
    const picUnitLabel = document.getElementById('pic-unit-label');

    function updatePicUnitLabel() {
        const selectedMitra = [...picMitraRadios].find((radio) => radio.checked);
        picUnitLabel.textContent = (selectedMitra?.dataset.unitLabel ?? 'Unit Mitra').toLocaleLowerCase();
    }

    function getPicMitraSelectionLabel() {
        const selectedMitra = [...picMitraRadios].find((radio) => radio.checked);

        if (!selectedMitra) {
            return '';
        }

        const panel = document.getElementById(selectedMitra.dataset.panel);
        const selectedJurusan = panel
            ? [...panel.querySelectorAll('.pic-jurusan-checkbox:checked')]
                .map((checkbox) => checkbox.closest('.form-check').querySelector('label').textContent.trim())
            : [];
        const jurusanLabel = selectedJurusan.length > 0 ? ` - ${selectedJurusan.join(', ')}` : '';

        return `${selectedMitra.dataset.name}${jurusanLabel}`;
    }

    function updatePicMitraSelectionLabel() {
        const selectedLabel = getPicMitraSelectionLabel();
        picMitraSearch.placeholder = selectedLabel || 'Pilih Mitra';

        if (!picMitraOptions.classList.contains('show')) {
            picMitraSearch.value = selectedLabel;
        }
    }

    function filterPicMitraOptions(searchTerm) {
        const normalizedSearchTerm = searchTerm.trim().toLocaleLowerCase();

        document.querySelectorAll('.pic-mitra-option').forEach((option) => {
            option.hidden = !option.textContent.toLocaleLowerCase().includes(normalizedSearchTerm);
        });
    }

    function showPicMitraOptions() {
        picMitraOptions.classList.add('show');
        picMitraSearch.setAttribute('aria-expanded', 'true');
    }

    function hidePicMitraOptions() {
        picMitraOptions.classList.remove('show');
        picMitraSearch.setAttribute('aria-expanded', 'false');
        picMitraSearch.value = getPicMitraSelectionLabel();
        filterPicMitraOptions('');
    }

    picMitraSearch.addEventListener('focus', () => {
        if (!picMitraOptions.classList.contains('show')) {
            picMitraSearch.value = '';
        }

        showPicMitraOptions();
        filterPicMitraOptions(picMitraSearch.value);
    });
    picMitraSearch.addEventListener('click', showPicMitraOptions);
    picMitraSearch.addEventListener('input', () => {
        showPicMitraOptions();
        filterPicMitraOptions(picMitraSearch.value);
    });
    picMitraSearch.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hidePicMitraOptions();
            picMitraSearch.blur();
        }
    });
    document.addEventListener('click', (event) => {
        if (!picMitraDropdown.contains(event.target)) {
            hidePicMitraOptions();
        }
    });

    function updateJurusanPanels() {
        picMitraRadios.forEach((mitraRadio) => {
            const panel = document.getElementById(mitraRadio.dataset.panel);

            if (!panel) {
                return;
            }

            panel.hidden = !mitraRadio.checked;
            panel.querySelectorAll('.pic-jurusan-checkbox').forEach((checkbox) => {
                checkbox.disabled = !mitraRadio.checked;
            });
        });
    }

    picMitraRadios.forEach((radio) => {
        radio.addEventListener('change', () => {
            updateJurusanPanels();
            updatePicUnitLabel();
            updatePicMitraSelectionLabel();
        });
    });

    document.querySelectorAll('.pic-jurusan-checkbox').forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
            const group = checkbox.closest('[id^="jurusan-panel-"]');
            const allCheckbox = group?.querySelector('[data-all="true"]');

            if (checkbox.dataset.all === 'true' && checkbox.checked) {
                group.querySelectorAll('.pic-jurusan-checkbox:not([data-all="true"])')
                    .forEach((item) => item.checked = false);
            } else if (checkbox.checked && allCheckbox) {
                allCheckbox.checked = false;
            }

            updatePicMitraSelectionLabel();
        });
    });

    updateJurusanPanels();
    updatePicUnitLabel();
    updatePicMitraSelectionLabel();
</script>

@endsection
