@extends('layouts.app')

@section('title', 'Pengajuan Kerja Sama')
@section('breadcrumb', 'Pengajuan Kerja Sama')

@push('styles')
    <style>
        .partner-history-panel {
            overflow: hidden;
            border: 1px solid #e9e4d6;
            border-radius: 17px;
            background: #fff;
            box-shadow: 0 10px 28px rgba(38, 34, 20, .065);
        }

        .partner-history-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 19px 22px;
            border: 0;
            border-bottom: 3px solid var(--yellow);
            background:
                radial-gradient(circle at 96% 0%, rgba(244, 205, 0, .13), transparent 27%),
                linear-gradient(115deg, #202020, #302f29);
            color: #fff;
        }

        .partner-history-heading-copy {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .partner-status-section-icon {
            display: grid;
            width: 44px;
            height: 44px;
            flex: 0 0 44px;
            place-items: center;
            border: 1px solid rgba(244, 205, 0, .38);
            border-radius: 13px;
            background: rgba(244, 205, 0, .13);
            color: var(--yellow);
            font-size: 19px;
        }

        .partner-history-title {
            margin: 0;
            color: #fff;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -.025em;
        }

        .partner-history-subtitle {
            margin-top: 3px;
            color: rgba(255, 255, 255, .68);
            font-size: 14px;
        }

        .partner-history-body {
            display: grid;
            gap: 0;
            padding: 20px;
            background: #faf9f5;
        }

        .partner-status-list {
            display: grid;
            gap: 12px;
        }

        .partner-status-card {
            position: relative;
            overflow: hidden;
            padding: 18px 20px;
            border: 1px solid #e9e4d6;
            border-radius: 13px;
            background: linear-gradient(115deg, #fff 0%, #fffdf8 100%);
            box-shadow: 0 4px 14px rgba(38, 34, 20, .04);
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .partner-status-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 9px 20px rgba(38, 34, 20, .075);
        }

        .partner-status-card::before {
            position: absolute;
            inset: 0 0 auto;
            height: 3px;
            background: linear-gradient(90deg, #d5b52e, #f4cd00);
            content: "";
        }

        .partner-status-card--approved::before {
            background: linear-gradient(90deg, #287052, #69b48b);
        }

        .partner-status-card--rejected::before {
            background: linear-gradient(90deg, #a33e47, #d78186);
        }

        .partner-status-card-top {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .partner-status-state-icon {
            display: grid;
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            place-items: center;
            border-radius: 11px;
            background: #fff5d5;
            color: #97750d;
            font-size: 16px;
        }

        .partner-status-card--approved .partner-status-state-icon {
            background: #e9f6ef;
            color: #287052;
        }

        .partner-status-card--rejected .partner-status-state-icon {
            background: #fff0f0;
            color: #a33e47;
        }

        .partner-status-title {
            color: #292929;
            font-size: 17px;
            font-weight: 800;
        }

        .partner-status-date {
            margin-top: 4px;
            color: #858178;
            font-size: 13px;
        }

        .partner-status-pill {
            flex: 0 0 auto;
            margin-left: auto;
            padding: 6px 11px;
            border: 1px solid #f0e5ae;
            border-radius: 999px;
            background: #fff9df;
            color: #756317;
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
        }

        .partner-status-pill--approved {
            border-color: #c8e4d7;
            background: #edf8f2;
            color: #287052;
        }

        .partner-status-pill--rejected {
            border-color: #f0d0d2;
            background: #fff1f1;
            color: #a33e47;
        }

        .partner-status-unit {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 14px 0 0 50px;
            padding: 6px 10px;
            border: 1px solid #eee8d4;
            border-radius: 8px;
            background: #fbf9f0;
            color: #6d6448;
            font-size: 13px;
        }

        .partner-status-purpose {
            margin: 13px 0 0 50px;
            padding: 11px 13px;
            border-left: 3px solid #e4d27b;
            border-radius: 0 8px 8px 0;
            background: rgba(247, 245, 236, .8);
            color: #393832;
            font-size: 15px;
            line-height: 1.6;
        }

        .partner-status-note {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin: 11px 0 0 50px;
            padding: 10px 12px;
            border: 1px solid #dce7f3;
            border-radius: 9px;
            background: #f4f8fc;
            color: #4c6178;
            font-size: 13px;
            line-height: 1.55;
        }

        .partner-status-empty {
            display: grid;
            justify-items: center;
            gap: 7px;
            padding: 30px 16px;
            border: 1px dashed #ded8c6;
            border-radius: 12px;
            background: #fff;
            color: #77746b;
            font-size: 12px;
            text-align: center;
        }

        .partner-status-empty i {
            color: #a58b16;
            font-size: 25px;
        }

        @media (max-width: 520px) {
            .partner-history-heading {
                align-items: flex-start;
                flex-direction: column;
                padding: 16px;
            }

            .partner-history-body {
                padding: 13px;
            }

            .partner-status-card {
                padding: 16px 14px;
            }

            .partner-status-unit,
            .partner-status-purpose,
            .partner-status-note {
                margin-left: 0;
            }

            .partner-status-pill {
                margin-left: 50px;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $unitLabel = $pic->mitra?->academicUnitLabel() ?? 'Unit Mitra';
    @endphp

    <h1 class="h3 mb-1">Pengajuan Kerja Sama</h1>
    <p class="text-secondary mb-4">
        {{ $pic->mitra?->nama_mitra }}
    </p>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold py-3">Ajukan Kerja Sama</div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('crm.partnerships.store') }}">
                @csrf
                @if ($pic->jurusans->isNotEmpty())
                    <label class="form-label fw-semibold" for="id_jurusan_mitra">
                        {{ $unitLabel }} <span class="text-danger">*</span>
                    </label>
                    <select class="form-select mb-3" id="id_jurusan_mitra" name="id_jurusan_mitra" required>
                        <option value="">Pilih {{ strtolower($unitLabel) }}</option>
                        @foreach ($pic->jurusans->sortBy('nama_jurusan') as $jurusan)
                            <option value="{{ $jurusan->id_jurusan_mitra }}" @selected((string) old('id_jurusan_mitra') === (string) $jurusan->id_jurusan_mitra)>
                                {{ $jurusan->nama_jurusan }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_jurusan_mitra')
                        <div class="text-danger small mb-3">{{ $message }}</div>
                    @enderror
                @else
                    <div class="alert alert-warning">
                        PIC Anda belum ditautkan ke {{ strtolower($unitLabel) }}. Hubungi Admin LSP untuk memperbarui data PIC sebelum mengajukan kerja sama.
                    </div>
                @endif

                <label class="form-label fw-semibold" for="tujuan_kerja_sama">Tujuan kerja sama</label>
                <textarea class="form-control mb-3" id="tujuan_kerja_sama" name="tujuan_kerja_sama" rows="3" maxlength="5000" required>{{ old('tujuan_kerja_sama') }}</textarea>
                <button class="btn btn-lsp btn-save" @disabled($pic->jurusans->isEmpty())>
                    <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Pengajuan
                </button>
            </form>
        </div>
    </div>

    <section class="partner-history-panel mb-4" aria-labelledby="partner-status-heading">
        <header class="partner-history-heading">
            <div class="partner-history-heading-copy">
                <span class="partner-status-section-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                <div>
                    <h2 class="partner-history-title" id="partner-status-heading">Status Pengajuan</h2>
                    <div class="partner-history-subtitle">Pantau perkembangan kerja sama Anda</div>
                </div>
            </div>
        </header>
        <div class="partner-history-body">
            <div class="partner-status-list">
            @forelse ($applications as $application)
                @php
                    $statusStyle = match ($application->status_pengajuan) {
                        'Menunggu' => ['pending', 'hourglass-split'],
                        'Disetujui' => ['approved', 'check-circle-fill'],
                        'Ditolak' => ['rejected', 'x-circle-fill'],
                        default => ['pending', 'info-circle-fill'],
                    };
                @endphp
                <article class="partner-status-card partner-status-card--{{ $statusStyle[0] }}">
                    <div class="partner-status-card-top">
                        <span class="partner-status-state-icon"><i class="bi bi-{{ $statusStyle[1] }}" aria-hidden="true"></i></span>
                        <div>
                            <div class="partner-status-title">Pengajuan Kerja Sama</div>
                            <div class="partner-status-date"><i class="bi bi-calendar3 me-1" aria-hidden="true"></i>Diajukan {{ $application->tanggal_pengajuan->format('d/m/Y') }}</div>
                        </div>
                        <span class="partner-status-pill partner-status-pill--{{ $statusStyle[0] }}">
                            {{ $application->status_pengajuan }}
                        </span>
                    </div>
                    <div class="partner-status-unit">
                        <i class="bi bi-diagram-3 me-1" aria-hidden="true"></i>
                        {{ $unitLabel }}: {{ $application->jurusan?->nama_jurusan ?? 'Lingkup mitra (pengajuan lama)' }}
                    </div>
                    <p class="partner-status-purpose"><strong class="d-block small mb-1">Tujuan kerja sama</strong>{{ $application->tujuan_kerja_sama }}</p>
                    @if ($application->catatan)
                        <div class="partner-status-note">
                            <i class="bi bi-chat-left-text" aria-hidden="true"></i>
                            <span><strong>Catatan Admin</strong><br>{{ $application->catatan }}</span>
                        </div>
                    @endif
                </article>
            @empty
                <div class="partner-status-empty">
                    <i class="bi bi-inbox" aria-hidden="true"></i>
                    <strong>Belum ada pengajuan</strong>
                    <span>Pengajuan kerja sama yang Anda kirim akan tampil di sini.</span>
                </div>
            @endforelse
            </div>
        </div>
    </section>
@endsection
