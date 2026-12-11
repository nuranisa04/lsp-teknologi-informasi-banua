@extends('layouts.auth')

@section('title', 'Verifikasi Kode Email')

@section('showcase_title', 'Verifikasi Email')

@section('showcase_description')
    Periksa kotak masuk atau folder spam email Anda dan masukkan kode verifikasi 6 digit untuk melanjutkan.
@endsection

@section('form_content')
    <h2 class="form-title">
        Masukkan Kode Verifikasi
    </h2>

    <p class="form-description">
        Kode verifikasi 6 digit berlaku selama {{ $expiresInMinutes }} menit dan telah dikirim ke email berikut:
    </p>

    <div class="info-email-box">
        <div class="info-email-icon" aria-hidden="true">
            <i class="bi bi-envelope-check"></i>
        </div>
        <div>
            <div class="small text-muted">Email tujuan</div>
            <div class="fw-bold">{{ $email }}</div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success py-2" role="alert">
            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger py-2" role="alert">
            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <form
        action="{{ route('password.verify') }}"
        method="POST"
        class="login-form"
        autocomplete="off"
    >
        @csrf

        <div class="mb-4">
            <label for="code" class="form-label">
                Kode Verifikasi (6 Digit)
            </label>

            <input
                type="text"
                id="code"
                name="code"
                class="form-control otp-code-input @error('code') is-invalid @enderror"
                placeholder="000000"
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6)"
                autocomplete="one-time-code"
                required
                autofocus
            >

            <div class="form-text mt-2">
                Masukkan 6 digit angka yang dikirimkan ke email Anda.
            </div>
        </div>

        <button type="submit" class="btn btn-login w-100">
            <i class="bi bi-shield-check me-2" aria-hidden="true"></i>
            Verifikasi Kode
        </button>
    </form>

    <form action="{{ route('password.resend') }}" method="POST" class="mt-3">
        @csrf
        <button
            type="submit"
            id="resend-code-btn"
            class="btn-secondary-auth w-100"
            data-cooldown="{{ $cooldownSeconds }}"
            @disabled($cooldownSeconds > 0)
        >
            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
            <span id="resend-code-label">
                @if ($cooldownSeconds > 0)
                    Kirim Ulang Kode ({{ $cooldownSeconds }} dtk)
                @else
                    Kirim Ulang Kode
                @endif
            </span>
        </button>
    </form>

    <a href="{{ route('password.request') }}" class="btn-secondary-auth w-100 mt-2">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        Ganti Email
    </a>
@endsection

@push('scripts')
    <script>
        (() => {
            const button = document.getElementById('resend-code-btn');
            const label = document.getElementById('resend-code-label');
            if (!button || !label) {
                return;
            }

            let remaining = Number(button.dataset.cooldown || 0);
            if (remaining <= 0) {
                return;
            }

            const timer = setInterval(() => {
                remaining -= 1;
                if (remaining <= 0) {
                    clearInterval(timer);
                    button.disabled = false;
                    label.textContent = 'Kirim Ulang Kode';
                    return;
                }

                label.textContent = `Kirim Ulang Kode (${remaining} dtk)`;
            }, 1000);
        })();
    </script>
@endpush
