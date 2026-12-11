@extends('layouts.auth')

@section('title', 'Lupa Password')

@section('showcase_title', 'Lupa Password')

@section('showcase_description')
    Masukkan email akun Anda yang terdaftar untuk menerima kode verifikasi 6 digit melalui email.
@endsection

@section('form_content')
    <h2 class="form-title">
        Reset Password
    </h2>

    <p class="form-description">
        Masukkan alamat email akun yang terdaftar. Kami akan mengirimkan kode verifikasi berupa 6 digit angka ke email Anda.
    </p>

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
        action="{{ route('password.email') }}"
        method="POST"
        class="login-form"
        autocomplete="off"
    >
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label">
                Email Terdaftar
            </label>

            <div class="input-group">
                <span class="input-group-text">
                    <i class="bi bi-envelope" aria-hidden="true"></i>
                </span>

                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control @error('email') is-invalid @enderror"
                    placeholder="nama@gmail.com"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    required
                    autofocus
                >
            </div>
        </div>

        <button type="submit" class="btn btn-login w-100">
            <i class="bi bi-send me-2" aria-hidden="true"></i>
            Kirim Kode Verifikasi
        </button>
    </form>

    <a href="{{ route('login') }}" class="btn-secondary-auth w-100 mt-3">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        Kembali ke Halaman Login
    </a>
@endsection
