@extends('layouts.app')

@section('title', 'Notifikasi CRM')
@section('breadcrumb', 'CRM / Notifikasi')

@section('content')
    <div class="notifications-page">
        <section class="notifications-panel" aria-label="Daftar notifikasi">
            <header class="notifications-hero">
                <div class="notifications-hero-icon" aria-hidden="true">
                    <i class="bi bi-bell-fill"></i>
                </div>
                <div>
                    <h1>Notifikasi</h1>
                    <p>Informasi terbaru terkait akun dan aktivitas Anda.</p>
                </div>
                <span class="notifications-total">
                    <i class="bi bi-inbox" aria-hidden="true"></i>
                    {{ $notifications->total() }} notifikasi
                </span>
            </header>

            @forelse($notifications as $notification)
                <a
                    href="{{ route('crm.notifications.open', $notification->id_notifikasi) }}"
                    class="notification-item {{ $notification->status_baca ? 'is-read' : 'is-unread' }}"
                >
                    <span class="notification-icon" aria-hidden="true">
                        @if($notification->jenis_notifikasi === 'pengajuan_kerja_sama')
                            <i class="bi bi-file-earmark-check"></i>
                        @else
                            <i class="bi bi-bell"></i>
                        @endif
                    </span>
                    <span class="notification-content">
                        <span class="notification-title">{{ $notification->judul }}</span>
                        <span class="notification-message">{{ $notification->pesan }}</span>
                        <span class="notification-date">
                            <i class="bi bi-clock" aria-hidden="true"></i>
                            {{ $notification->tanggal_notifikasi->format('d M Y, H:i') }}
                        </span>
                    </span>
                    <span class="notification-status {{ $notification->status_baca ? 'status-read' : 'status-unread' }}">
                        @if($notification->status_baca)
                            <i class="bi bi-check2" aria-hidden="true"></i> Sudah dibaca
                        @else
                            <span class="notification-dot" aria-hidden="true"></span> Belum dibaca
                        @endif
                    </span>
                    <i class="bi bi-chevron-right notification-chevron" aria-hidden="true"></i>
                </a>
            @empty
                <div class="notifications-empty">
                    <span class="notifications-empty-icon" aria-hidden="true">
                        <i class="bi bi-bell-slash"></i>
                    </span>
                    <h3>Belum ada notifikasi</h3>
                    <p>Notifikasi baru akan muncul di sini saat ada informasi untuk Anda.</p>
                </div>
            @endforelse

            @if($notifications->hasPages())
                <div class="notifications-pagination">
                    {{ $notifications->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection

@push('styles')
    <style>
        .notifications-page {
            max-width: 1180px;
            margin: 0 auto;
        }

        .notifications-hero {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 34px 38px;
            color: #fff;
            background:
                radial-gradient(circle at 88% 20%, rgba(244, 205, 0, .16), transparent 25%),
                linear-gradient(115deg, #202020 0%, #292929 72%, #353225 100%);
            border-left: 6px solid #f4cd00;
        }

        .notifications-hero-icon {
            width: 58px;
            height: 58px;
            flex: 0 0 58px;
            display: grid;
            place-items: center;
            color: #f4cd00;
            background: rgba(244, 205, 0, .12);
            border: 1px solid rgba(244, 205, 0, .38);
            border-radius: 17px;
            font-size: 24px;
        }

        .notifications-hero h1 {
            margin: 0 0 2px;
            color: #fff;
            font-size: clamp(25px, 3vw, 32px);
            font-weight: 750;
            letter-spacing: -.03em;
        }

        .notifications-hero p {
            margin: 0;
            color: rgba(255, 255, 255, .72);
            font-size: 14px;
        }

        .notifications-panel {
            overflow: hidden;
            background: #fff;
            border: 1px solid #ebe6d8;
            border-radius: 16px;
            box-shadow: 0 10px 28px rgba(38, 34, 20, .07);
        }

        .notifications-total {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 12px;
            margin-left: auto;
            color: #fff7ce;
            background: rgba(244, 205, 0, .12);
            border: 1px solid rgba(244, 205, 0, .35);
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .notification-item {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding: 21px 26px;
            color: inherit;
            text-decoration: none;
            border-bottom: 1px solid #f0eee7;
            transition: background-color .18s ease, padding .18s ease;
        }

        .notification-item:last-of-type {
            border-bottom: 0;
        }

        .notification-item:hover,
        .notification-item:focus-visible {
            color: inherit;
            background: #fffdf4;
            padding-right: 22px;
            padding-left: 30px;
        }

        .notification-item:focus-visible {
            outline: 3px solid rgba(244, 205, 0, .5);
            outline-offset: -3px;
        }

        .notification-icon {
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            display: grid;
            place-items: center;
            color: #856b00;
            background: #fff7d6;
            border: 1px solid #f1e4a8;
            border-radius: 14px;
            font-size: 19px;
        }

        .notification-content {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            gap: 5px;
            min-width: 0;
        }

        .notification-title {
            color: #242424;
            font-size: 15px;
            font-weight: 750;
            line-height: 1.4;
        }

        .notification-message {
            color: #555e69;
            font-size: 14px;
            line-height: 1.55;
        }

        .notification-date {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 3px;
            color: #89919b;
            font-size: 12px;
        }

        .notification-status {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            flex: 0 0 auto;
            margin-top: 2px;
            padding: 7px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 750;
            white-space: nowrap;
        }

        .status-unread {
            color: #735d00;
            background: #fff7d6;
            border: 1px solid #f1e4a8;
        }

        .status-read {
            color: #64707c;
            background: #f3f5f6;
            border: 1px solid #e7eaed;
        }

        .notification-dot {
            width: 7px;
            height: 7px;
            background: #d3ad00;
            border-radius: 50%;
        }

        .notification-chevron {
            align-self: center;
            color: #a2a8af;
            font-size: 14px;
        }

        .notifications-empty {
            padding: 58px 24px 62px;
            text-align: center;
        }

        .notifications-empty-icon {
            width: 64px;
            height: 64px;
            display: grid;
            place-items: center;
            margin: 0 auto 16px;
            color: #806800;
            background: #fff8d9;
            border: 1px solid #f1e4a8;
            border-radius: 20px;
            font-size: 25px;
        }

        .notifications-empty h3 {
            margin: 0 0 6px;
            color: #2b2b2b;
            font-size: 17px;
            font-weight: 750;
        }

        .notifications-empty p {
            max-width: 390px;
            margin: 0 auto;
            color: #77808c;
            font-size: 13px;
            line-height: 1.6;
        }

        .notifications-pagination {
            padding: 16px 24px 4px;
            border-top: 1px solid #eeeadd;
        }

        .notifications-pagination .pagination {
            justify-content: flex-end;
        }

        .notifications-pagination .page-link {
            color: #514500;
            border-color: #e9e5d8;
        }

        .notifications-pagination .active > .page-link {
            color: #222;
            background: #f4cd00;
            border-color: #f4cd00;
        }

        @media (max-width: 640px) {
            .notifications-hero {
                gap: 14px;
                padding: 24px 20px;
            }

            .notifications-hero-icon {
                width: 48px;
                height: 48px;
                flex-basis: 48px;
                border-radius: 14px;
                font-size: 20px;
            }

            .notification-item {
                gap: 12px;
                padding: 18px;
            }

            .notification-icon {
                width: 40px;
                height: 40px;
                flex-basis: 40px;
                border-radius: 12px;
                font-size: 17px;
            }

            .notification-status {
                padding: 6px 8px;
                font-size: 10px;
            }

            .notification-chevron {
                display: none;
            }
        }

        @media (max-width: 440px) {
            .notifications-total {
                padding: 7px 9px;
                font-size: 0;
            }

            .notifications-hero {
                flex-wrap: wrap;
            }

            .notifications-total {
                margin-left: 62px;
            }

            .notifications-total i {
                font-size: 14px;
            }

            .notification-item {
                flex-wrap: wrap;
            }

            .notification-content {
                flex-basis: calc(100% - 56px);
            }

            .notification-status {
                margin-left: 52px;
            }
        }
    </style>
@endpush
