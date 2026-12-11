@extends('layouts.app')

@section('title', 'Pesan WhatsApp')
@section('breadcrumb', 'CRM / Pesan WhatsApp')

@section('content')
    <h1 class="h3 mb-1">Pesan WhatsApp</h1>
    <p class="text-secondary mb-4">Pilih mitra dan PIC, unggah PDF final, tulis pesan, lalu kirim secara manual.</p>
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Kirim Pesan</div>
        <div class="card-body">
            <form method="POST" action="{{ route('crm.whatsapp.send') }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                @include('components.mitra-jurusan-select', ['selectionId' => 'whatsapp_mitra'])
                <div class="col-md-6">
                    <label class="form-label" for="whatsapp_pic">PIC</label>
                    <select class="form-select" name="id_pic" id="whatsapp_pic" required>
                        <option value="">Pilih PIC</option>
                        @foreach($mitras as $mitra)@foreach($mitra->pics as $pic)<option data-mitra="{{ $mitra->id_mitra }}" value="{{ $pic->id_pic }}">{{ $pic->nama_pic }} — {{ $pic->no_whatsapp }}</option>@endforeach @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="jenis_pesan">Jenis pesan</label>
                    <select class="form-select" name="jenis_pesan" id="jenis_pesan" required>
                        @foreach(['Penawaran','Follow-up','Informasi','Lainnya'] as $jenis)
                            <option value="{{ $jenis }}" @selected(old('jenis_pesan', 'Penawaran') === $jenis)>{{ $jenis }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8"><label class="form-label">Lampiran PDF (opsional, maksimal 100 MB)</label><input class="form-control" type="file" name="file_pdf" accept="application/pdf,.pdf"></div>
                <div class="col-md-4" id="jenis-pesan-lainnya-wrapper" @if(old('jenis_pesan') !== 'Lainnya') hidden @endif>
                    <label class="form-label" for="jenis_pesan_lainnya">Sebutkan jenis pesan</label>
                    <input
                        class="form-control"
                        type="text"
                        name="jenis_pesan_lainnya"
                        id="jenis_pesan_lainnya"
                        maxlength="100"
                        placeholder="Contoh: Undangan acara"
                        value="{{ old('jenis_pesan_lainnya') }}"
                        @required(old('jenis_pesan') === 'Lainnya')
                    >
                    @error('jenis_pesan_lainnya')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12"><label class="form-label">Pesan / caption</label><textarea class="form-control" name="pesan" rows="4" maxlength="4000" required>{{ old('pesan') }}</textarea></div>
                <div class="col-12"><button class="btn btn-success" type="submit"><i class="bi bi-whatsapp me-1"></i>Kirim melalui WhatsApp</button></div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Riwayat Pengiriman</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead><tr><th>Waktu</th><th>Mitra / PIC</th><th>Tujuan</th><th>Pesan</th><th>Dokumen</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($messages as $message)
                        <tr>
                            <td>{{ $message->waktu_pengiriman?->format('d/m/Y H:i') ?? $message->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $message->mitra?->nama_mitra }}<div class="small text-secondary">{{ $message->pic?->nama_pic }}</div></td>
                            <td>{{ $message->no_tujuan }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($message->pesan, 120) }}</td>
                            <td>@if($message->file_dokumen)<a href="{{ route('crm.whatsapp.attachment', $message->id_whatsapp_log) }}">Unduh PDF</a>@else—@endif</td>
                            <td><span class="badge text-bg-{{ $message->status_pengiriman === 'Terkirim' ? 'success' : ($message->status_pengiriman === 'Gagal' ? 'danger' : 'warning') }}">{{ $message->status_pengiriman }}</span></td>
                            <td class="text-nowrap">
                                <a href="{{ route('crm.whatsapp.delete.confirm', $message->id_whatsapp_log) }}" class="btn btn-sm btn-outline-danger" title="Hapus pesan WhatsApp" aria-label="Hapus pesan WhatsApp">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada pesan dikirim.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $messages->links() }}</div>
    </div>

    <script>
        const mitraSelect = document.getElementById('whatsapp_mitra');
        const mitraIdField = mitraSelect.closest('[data-mitra-jurusan-field]').querySelector('[data-mitra-id-field]');
        const picSelect = document.getElementById('whatsapp_pic');
        const messageTypeSelect = document.getElementById('jenis_pesan');
        const customMessageTypeWrapper = document.getElementById('jenis-pesan-lainnya-wrapper');
        const customMessageTypeInput = document.getElementById('jenis_pesan_lainnya');

        mitraSelect.addEventListener('change', () => {
            picSelect.value = '';
            Array.from(picSelect.options).forEach((option) => {
                option.hidden = option.value !== '' && option.dataset.mitra !== mitraIdField.value;
            });
        });

        Array.from(picSelect.options).forEach((option) => {
            option.hidden = option.value !== '' && option.dataset.mitra !== mitraIdField.value;
        });
        messageTypeSelect.addEventListener('change', () => {
            const isCustomType = messageTypeSelect.value === 'Lainnya';
            customMessageTypeWrapper.hidden = !isCustomType;
            customMessageTypeInput.required = isCustomType;
        });
    </script>
@endsection
