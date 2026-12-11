@extends('layouts.app')

@section('title', 'Dashboard Mitra')
@section('breadcrumb', 'Dashboard Mitra')

@push('styles')
    <style>
        .partner-dashboard {
            display: grid;
            gap: 20px;
        }

        .partner-hero {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            min-height: 166px;
            padding: 28px 32px;
            overflow: hidden;
            border: 1px solid #292929;
            border-left: 4px solid var(--yellow);
            border-radius: 18px;
            background:
                radial-gradient(ellipse at 85% 110%, rgba(244, 205, 0, .15), transparent 35%),
                linear-gradient(115deg, #1d1d1d 0%, #292929 68%, #333128 100%);
            box-shadow: 0 15px 34px rgba(28, 27, 23, .13);
            color: #fff;
        }

        .partner-hero::before,
        .partner-hero::after {
            position: absolute;
            border: 1px solid rgba(244, 205, 0, .14);
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }

        .partner-hero::before {
            top: -150px;
            right: 180px;
            width: 330px;
            height: 330px;
        }

        .partner-hero::after {
            right: -55px;
            bottom: -155px;
            width: 290px;
            height: 290px;
            box-shadow: 0 0 0 22px rgba(244, 205, 0, .025), 0 0 0 44px rgba(244, 205, 0, .02);
        }

        .partner-hero-copy,
        .partner-date {
            position: relative;
            z-index: 1;
        }

        .partner-hero-title {
            margin: 0;
            color: #fff;
            font-size: clamp(27px, 2.5vw, 35px);
            font-weight: 800;
            letter-spacing: -.04em;
            line-height: 1.15;
        }

        .partner-hero-description {
            max-width: 620px;
            margin: 10px 0 0;
            color: rgba(255, 255, 255, .72);
            font-size: 16px;
            line-height: 1.65;
        }

        .partner-date {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 10px;
            max-width: 100%;
            padding: 11px 15px;
            border: 1px solid rgba(255, 255, 255, .16);
            border-radius: 12px;
            background: rgba(255, 255, 255, .09);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .08);
            backdrop-filter: blur(12px);
        }

        .partner-date-icon {
            display: grid;
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            place-items: center;
            border-radius: 9px;
            background: var(--yellow);
            color: #292929;
        }

        .partner-date-text {
            color: #fff;
            font-size: 14px;
            font-weight: 700;
        }

        .partner-summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .partner-stat {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
            min-height: 128px;
            padding: 19px 22px;
            border: 1px solid #ece8dc;
            border-top: 3px solid var(--partner-accent);
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 6px 18px rgba(38, 34, 20, .04);
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .partner-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(38, 34, 20, .08);
        }

        .partner-stat--mitra {
            --partner-accent: #c3a116;
            --partner-tint: #fff8df;
        }

        .partner-stat--cooperation {
            --partner-accent: #5681c1;
            --partner-tint: #edf4ff;
        }

        .partner-stat-icon {
            display: grid;
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
            place-items: center;
            border: 1px solid color-mix(in srgb, var(--partner-accent) 18%, white);
            border-radius: 15px;
            background: var(--partner-tint);
            color: var(--partner-accent);
            font-size: 21px;
        }

        .partner-stat-label {
            color: #77746b;
            font-size: 13px;
            font-weight: 700;
        }

        .partner-stat-value {
            margin: 4px 0 2px;
            color: #262626;
            font-size: clamp(20px, 1.6vw, 22px);
            font-weight: 800;
            letter-spacing: -.035em;
            overflow-wrap: anywhere;
        }

        .partner-stat-note {
            margin: 0;
            color: #89867e;
            font-size: 13px;
        }

        .partner-info-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(300px, .75fr);
            gap: 16px;
        }

        .partner-panel {
            min-width: 0;
            overflow: hidden;
            border: 1px solid #ece8dc;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 6px 20px rgba(38, 34, 20, .04);
        }

        .partner-panel-heading {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 16px 19px;
            border-bottom: 1px solid #f0eee7;
        }

        .partner-panel-icon {
            display: grid;
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            place-items: center;
            border: 1px solid #f0e5ae;
            border-radius: 10px;
            background: #fff9df;
            color: #756317;
        }

        .partner-panel-title {
            margin: 0;
            color: #292929;
            font-size: 17px;
            font-weight: 800;
            letter-spacing: -.015em;
        }

        .partner-panel-subtitle {
            margin: 3px 0 0;
            color: #858178;
            font-size: 13px;
        }

        .partner-details {
            display: grid;
            grid-template-columns: minmax(115px, .65fr) minmax(0, 1.35fr);
            gap: 0 16px;
            margin: 0;
            padding: 17px 20px 20px;
        }

        .partner-details dt,
        .partner-details dd {
            margin: 0;
            padding: 9px 0;
            border-bottom: 1px solid #f3f1eb;
            font-size: 15px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .partner-details dt {
            color: #858178;
            font-weight: 500;
        }

        .partner-details dd {
            color: #393832;
            font-weight: 600;
        }

        .partner-details dt:last-of-type,
        .partner-details dd:last-of-type {
            border-bottom: 0;
        }

        .partner-details a {
            color: #8b7415;
            text-decoration-color: #ddce8c;
            text-underline-offset: 3px;
        }

        .partner-pic-body {
            padding: 20px;
        }

        .partner-pic-name {
            margin: 0;
            color: #292929;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -.03em;
        }

        .partner-pic-role {
            margin: 3px 0 18px;
            color: #858178;
            font-size: 15px;
        }

        .partner-pic-contact {
            display: grid;
            gap: 10px;
            margin-bottom: 19px;
        }

        .partner-pic-contact-item {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            color: #55534d;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .partner-pic-contact-item i {
            color: #9b8319;
        }

        .partner-jurusan-label {
            margin-bottom: 8px;
            color: #5f5c53;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .partner-jurusan-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .partner-jurusan {
            padding: 5px 9px;
            border: 1px solid #eee7c9;
            border-radius: 7px;
            background: #fffdf4;
            color: #655718;
            font-size: 13px;
            font-weight: 700;
        }

        .partner-application {
            padding: 15px 19px;
            border-bottom: 1px solid #f0eee7;
        }

        .partner-application:last-child {
            border-bottom: 0;
        }

        .partner-application-title {
            color: #393832;
            font-size: 15px;
            font-weight: 800;
        }

        .partner-application-meta,
        .partner-application-note {
            color: #858178;
            font-size: 13px;
        }

        .partner-application-purpose {
            margin: 9px 0 4px;
            color: #55534d;
            font-size: 14px;
            line-height: 1.6;
        }

        .partner-status-badge {
            padding: 5px 9px;
            border: 1px solid #eee7c9;
            border-radius: 999px;
            background: #fff9df;
            color: #655718;
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
        }

        .partner-panel-action {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 11px;
            border: 1px solid #e6d36c;
            border-radius: 9px;
            background: #fff9df;
            color: #4b4110;
            font-size: 13px;
            font-weight: 800;
            text-decoration: none;
            transition: background-color .18s ease, transform .18s ease;
        }

        .partner-panel-action:hover {
            transform: translateY(-1px);
            background: #fff2b8;
            color: #302908;
        }

        .partner-empty {
            padding: 28px 18px;
            color: #858178;
            font-size: 14px;
            text-align: center;
        }

        .partner-empty i {
            display: block;
            margin-bottom: 8px;
            color: #a58b16;
            font-size: 22px;
        }

        .partner-footnote {
            margin: -8px 0 0;
            color: #858178;
            font-size: 13px;
            line-height: 1.6;
        }

        @media (max-width: 900px) {
            .partner-info-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        @media (max-width: 640px) {
            .partner-hero {
                align-items: flex-start;
                flex-direction: column;
                gap: 18px;
                padding: 22px;
            }

            .partner-date {
                align-self: flex-start;
            }

            .partner-summary-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 10px;
            }

            .partner-stat {
                min-height: 108px;
                padding: 16px;
            }

            .partner-details {
                grid-template-columns: minmax(0, 1fr);
                gap: 2px;
                padding: 14px 18px 18px;
            }

            .partner-details dt {
                padding: 8px 0 0;
                border-bottom: 0;
                font-size: 12px;
            }

            .partner-details dd {
                padding: 2px 0 9px;
            }

            .partner-details dt:last-of-type {
                padding-top: 8px;
            }

            .partner-panel-heading {
                align-items: flex-start;
                flex-wrap: wrap;
                padding: 14px 16px;
            }

            .partner-panel-action {
                justify-content: center;
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')
    <main class="partner-dashboard">
        <section class="partner-hero" aria-labelledby="partner-dashboard-title">
            <div class="partner-hero-copy">
                <h1 class="partner-hero-title" id="partner-dashboard-title">
                    Selamat datang, {{ auth()->user()->nama }}!
                </h1>
                <p class="partner-hero-description">
                    Pantau profil {{ $mitra->nama_mitra }}, status kerja sama, dan pengajuan Anda dalam satu tempat.
                </p>
            </div>
            <aside class="partner-date" aria-label="Tanggal hari ini">
                <span class="partner-date-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                <time class="partner-date-text" datetime="{{ now()->toDateString() }}">
                    {{ now()->locale('id')->translatedFormat('l, d F Y') }}
                </time>
            </aside>
        </section>

        <section class="partner-summary-grid" aria-label="Ringkasan mitra">
            <article class="partner-stat partner-stat--mitra">
                <span class="partner-stat-icon"><i class="bi bi-buildings" aria-hidden="true"></i></span>
                <div class="min-w-0">
                    <div class="partner-stat-label">STATUS MITRA</div>
                    <div class="partner-stat-value">{{ $mitra->status ?: 'Belum ditentukan' }}</div>
                    <p class="partner-stat-note">{{ $mitra->bidang_usaha ?: 'Bidang usaha belum diisi' }}</p>
                </div>
            </article>
            <article class="partner-stat partner-stat--cooperation">
                <span class="partner-stat-icon"><i class="bi bi-arrow-left-right" aria-hidden="true"></i></span>
                <div class="min-w-0">
                    <div class="partner-stat-label">STATUS KERJA SAMA</div>
                    <div class="partner-stat-value">{{ $currentStatus }}</div>
                    <p class="partner-stat-note">{{ number_format($applicationCount, 0, ',', '.') }} pengajuan tercatat</p>
                </div>
            </article>
        </section>

        <div class="partner-info-grid">
            <section class="partner-panel" aria-labelledby="partner-company-title">
                <header class="partner-panel-heading">
                    <span class="partner-panel-icon"><i class="bi bi-building" aria-hidden="true"></i></span>
                    <div>
                        <h2 class="partner-panel-title" id="partner-company-title">Profil Mitra</h2>
                        <p class="partner-panel-subtitle">Informasi mitra yang tercatat di LSP</p>
                    </div>
                </header>
                <dl class="partner-details">
                    <dt>Nama mitra</dt>
                    <dd>{{ $mitra->nama_mitra }}</dd>

                    <dt>Bidang usaha</dt>
                    <dd>{{ $mitra->bidang_usaha ?: '-' }}</dd>

                    <dt>Email mitra</dt>
                    <dd>{{ $mitra->email ?: '-' }}</dd>

                    <dt>Nomor telepon</dt>
                    <dd>{{ $mitra->no_telepon ?: '-' }}</dd>

                    <dt>Website</dt>
                    <dd>
                        @if (filled($mitra->website))
                            <a href="{{ str_starts_with($mitra->website, 'http') ? $mitra->website : 'https://'.$mitra->website }}" target="_blank" rel="noopener noreferrer">{{ $mitra->website }}</a>
                        @else
                            -
                        @endif
                    </dd>

                    <dt>Alamat</dt>
                    <dd>{{ $mitra->alamat ?: '-' }}</dd>
                </dl>
            </section>

            <section class="partner-panel" aria-labelledby="partner-pic-title">
                <header class="partner-panel-heading">
                    <span class="partner-panel-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                    <div>
                        <h2 class="partner-panel-title" id="partner-pic-title">Data PIC Anda</h2>
                        <p class="partner-panel-subtitle">Kontak akun yang terhubung</p>
                    </div>
                </header>
                <div class="partner-pic-body">
                    <h3 class="partner-pic-name">{{ $pic->nama_pic }}</h3>
                    <p class="partner-pic-role">{{ $pic->jabatan ?: 'PIC Mitra' }}</p>

                    <div class="partner-pic-contact">
                        <div class="partner-pic-contact-item">
                            <i class="bi bi-envelope" aria-hidden="true"></i>
                            <span>{{ $pic->email ?: '-' }}</span>
                        </div>
                        <div class="partner-pic-contact-item">
                            <i class="bi bi-telephone" aria-hidden="true"></i>
                            <span>{{ $pic->no_whatsapp ?: '-' }}</span>
                        </div>
                    </div>

                    <div class="partner-jurusan-label">{{ $mitra->academicUnitLabel() }} yang ditangani</div>
                    <div class="partner-jurusan-list">
                        @forelse ($pic->jurusans->sortBy('nama_jurusan') as $jurusan)
                            <span class="partner-jurusan">{{ $jurusan->nama_jurusan }}</span>
                        @empty
                            <span class="text-secondary small">Belum ada {{ strtolower($mitra->academicUnitLabel()) }} yang ditautkan.</span>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>

        <section class="partner-panel" aria-labelledby="partner-applications-title">
            <header class="partner-panel-heading justify-content-between flex-wrap">
                <div class="d-flex align-items-center gap-3">
                    <span class="partner-panel-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                    <div>
                        <h2 class="partner-panel-title" id="partner-applications-title">Pengajuan Terbaru</h2>
                        <p class="partner-panel-subtitle">Perkembangan pengajuan kerja sama mitra</p>
                    </div>
                </div>
                <a href="{{ route('crm.partner') }}" class="partner-panel-action">
                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>Lihat semua pengajuan
                </a>
            </header>

            @forelse ($applications as $application)
                <article class="partner-application">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="partner-application-title">
                        {{ $mitra->academicUnitLabel() }}: {{ $application->jurusan?->nama_jurusan ?? 'Lingkup mitra' }}
                            </div>
                            <div class="partner-application-meta">
                                Diajukan {{ $application->tanggal_pengajuan?->format('d/m/Y') }}
                            </div>
                        </div>
                        <span class="partner-status-badge">{{ $application->status_pengajuan }}</span>
                    </div>
                    <p class="partner-application-purpose">{{ $application->tujuan_kerja_sama }}</p>
                    @if ($application->catatan)
                        <div class="partner-application-note">Catatan: {{ $application->catatan }}</div>
                    @endif
                </article>
            @empty
                <div class="partner-empty">
                    <i class="bi bi-inbox" aria-hidden="true"></i>
                </div>
            @endforelse
        </section>

    </main>
@endsection
