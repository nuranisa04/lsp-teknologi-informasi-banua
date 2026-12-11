@extends('layouts.auth')

@section('title', 'Buat Password Baru')

@section('showcase_title', 'Password Baru')

@section('showcase_description')
    Kode verifikasi Anda valid. Buat password baru untuk kembali masuk ke akun Anda.
@endsection

@section('form_content')
    <h2 class="form-title">
        Atur Ulang Password
    </h2>

    <p class="form-description">
        Buat password baru untuk akun <strong>{{ $email }}</strong>.
    </p>

    @if ($errors->any())
        <div class="alert alert-danger py-2" role="alert">
            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <form
        action="{{ route('password.reset.update') }}"
        method="POST"
        class="login-form"
        autocomplete="off"
    >
        @csrf

        <div class="mb-3">
            <label for="password" class="form-label">
                Password Baru
            </label>

            <div class="input-group">
                <span class="input-group-text">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                </span>

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control password-input @error('password') is-invalid @enderror"
                    placeholder="Minimal 8 karakter"
                    minlength="8"
                    autocomplete="new-password"
                    required
                    autofocus
                >

                <button
                    type="button"
                    class="password-toggle"
                    data-toggle-target="password"
                    aria-label="Tampilkan password"
                    aria-pressed="false"
                >
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">
                Konfirmasi Password Baru
            </label>

            <div class="input-group">
                <span class="input-group-text">
                    <i class="bi bi-lock-fill" aria-hidden="true"></i>
                </span>

                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="form-control password-input"
                    placeholder="Ulangi password baru"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

                <button
                    type="button"
                    class="password-toggle"
                    data-toggle-target="password_confirmation"
                    aria-label="Tampilkan konfirmasi password"
                    aria-pressed="false"
                >
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-login w-100">
            <i class="bi bi-check2-circle me-2" aria-hidden="true"></i>
            Simpan Password Baru
        </button>
    </form>

    <a href="{{ route('login') }}" class="btn-secondary-auth w-100 mt-3">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        Batal &amp; Kembali ke Login
    </a>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-toggle-target]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.toggleTarget);
                const icon = button.querySelector('i');
                const isVisible = input.type === 'text';

                input.type = isVisible ? 'password' : 'text';
                button.setAttribute('aria-pressed', String(!isVisible));
                icon.classList.toggle('bi-eye', isVisible);
                icon.classList.toggle('bi-eye-slash', !isVisible);
            });
        });
    </script>
@endpush
