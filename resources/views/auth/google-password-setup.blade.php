<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Buat Password Akun - LSP P3 Teknologi Informasi Banua</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <style>
        :root {
            --navy: #222222;
            --yellow: #f4cd00;
            --yellow-hover: #ddb900;
            --background: #f7f5ec;
            --white: #ffffff;
            --text: #282828;
            --muted: #737373;
            --border: #e9e5d8;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Inter, "Segoe UI", Arial, sans-serif;
        }

        .login-shell {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .login-main {
            flex: 1;
            display: grid;
            place-items: center;
            padding: 52px 24px;
        }

        .login-card {
            width: min(100%, 1040px);
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(390px, .95fr);
            overflow: hidden;
            border: 1px solid rgba(40, 40, 40, .06);
            border-radius: 22px;
            background: var(--white);
            box-shadow: 0 22px 60px rgba(40, 40, 40, .11);
        }

        .login-showcase {
            position: relative;
            min-height: 560px;
            display: flex;
            align-items: center;
            overflow: hidden;
            padding: 56px;
            border-left: 7px solid var(--yellow);
            background:
                radial-gradient(circle at 88% 82%, rgba(244, 205, 0, .11), transparent 26%),
                linear-gradient(145deg, #282828 0%, #202020 58%, #171717 100%);
            color: var(--white);
        }

        .login-showcase::before,
        .login-showcase::after {
            position: absolute;
            border: 1px solid rgba(255, 255, 255, .08);
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }

        .login-showcase::before {
            width: 430px;
            height: 430px;
            right: -190px;
            top: -190px;
        }

        .login-showcase::after {
            width: 300px;
            height: 300px;
            right: -125px;
            top: -125px;
        }

        .showcase-content {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 430px;
            margin: 0 auto;
            transform: translateY(-28px);
            text-align: center;
        }

        .showcase-brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            margin-bottom: 28px;
            text-align: center;
        }

        .showcase-brand-logo {
            width: 180px;
            height: 210px;
            margin-bottom: -24px;
            object-fit: contain;
        }

        .showcase-brand-caption {
            display: block;
            margin-bottom: 4px;
            color: rgba(255, 255, 255, .68);
            font-size: 17px;
            font-weight: 700;
            letter-spacing: .07em;
            text-transform: uppercase;
        }

        .showcase-brand-name {
            display: block;
            color: var(--white);
            font-family: "Arial Narrow", "Roboto Condensed", "Segoe UI", sans-serif;
            font-size: 21px;
            font-weight: 900;
            line-height: 1.2;
            text-transform: uppercase;
            text-align: center;
        }

        .showcase-title {
            margin: 0 0 16px;
            font-size: clamp(28px, 3.4vw, 38px);
            font-weight: 800;
            letter-spacing: -.04em;
            line-height: 1.12;
            text-align: center;
        }

        .showcase-description {
            max-width: 390px;
            margin: 0 auto;
            color: rgba(255, 255, 255, .72);
            font-size: 15px;
            line-height: 1.75;
        }

        .login-form-panel {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 48px 52px;
        }

        .form-title {
            margin: 0;
            color: var(--navy);
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -.035em;
        }

        .form-description {
            margin: 9px 0 22px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .verified-google-box {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            margin-bottom: 22px;
            border: 1px solid #e7e1cb;
            border-radius: 12px;
            background: #fffdf5;
        }

        .verified-google-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: #eef7ee;
            color: #198754;
            font-size: 18px;
        }

        .verified-google-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--navy);
        }

        .verified-google-email {
            font-size: 13px;
            color: var(--muted);
            overflow-wrap: anywhere;
        }

        .login-form .form-label {
            margin-bottom: 8px;
            color: #373737;
            font-size: 13px;
            font-weight: 700;
        }

        .login-form .form-control {
            min-height: 50px;
            border-color: #e4e1d8;
            border-radius: 10px;
            color: var(--text);
            font-size: 14px;
        }

        .login-form .form-control:focus {
            border-color: #d8bb17;
            box-shadow: 0 0 0 .22rem rgba(244, 205, 0, .18);
        }

        .login-form .input-group-text {
            min-width: 48px;
            justify-content: center;
            border-color: #e4e1d8;
            border-radius: 10px 0 0 10px;
            background: #fffdf5;
            color: #77715a;
        }

        .login-form .input-group .password-input {
            border-radius: 0;
        }

        .login-form .input-group .password-toggle {
            min-width: 48px;
            border: 1px solid #e4e1d8;
            border-left: 0;
            border-radius: 0 10px 10px 0;
            background: #fffdf5;
            color: #77715a;
            cursor: pointer;
        }

        .btn-login {
            min-height: 52px;
            border: 1px solid var(--yellow);
            border-radius: 10px;
            background: var(--yellow);
            color: var(--navy);
            font-size: 14px;
            font-weight: 800;
            transition: background-color .18s ease,
                        border-color .18s ease,
                        transform .18s ease;
        }

        .btn-login:hover {
            transform: translateY(-1px);
            border-color: var(--yellow-hover);
            background: var(--yellow-hover);
            color: var(--navy);
        }

        .btn-cancel-setup {
            min-height: 46px;
            border: 1px solid #dcdcdc;
            border-radius: 10px;
            background: #ffffff;
            color: #444444;
            font-size: 13px;
            font-weight: 700;
        }

        .btn-cancel-setup:hover {
            border-color: #bdbdbd;
            background: #f8f8f8;
            color: #222222;
        }

        @media (max-width: 800px) {
            .login-main {
                padding: 32px 20px;
            }

            .login-card {
                max-width: 560px;
                grid-template-columns: 1fr;
            }

            .login-showcase {
                min-height: auto;
                padding: 36px;
            }

            .login-form-panel {
                padding: 38px 36px;
            }
        }

        @media (max-width: 480px) {
            .login-main {
                padding: 22px 14px;
            }

            .login-card {
                border-radius: 16px;
            }

            .login-showcase {
                padding: 28px 24px;
            }

            .showcase-brand-logo {
                width: 140px;
                height: 165px;
                margin-bottom: -18px;
            }

            .login-form-panel {
                padding: 32px 24px;
            }
        }
    </style>
</head>

<body>

    <div class="login-shell">

        <main class="login-main">

            <section class="login-card" aria-labelledby="setup-password-title">

                <div class="login-showcase">

                    <div class="showcase-content">

                        <div class="showcase-brand">

                            <img
                                src="{{ asset('images/Logo-LSP-TIB.png') }}"
                                alt="Logo LSP Teknologi Informasi Banua"
                                class="showcase-brand-logo"
                            >

                            <span>
                                <span class="showcase-brand-caption">
                                    Lembaga Sertifikasi Profesi
                                </span>

                                <span class="showcase-brand-name">
                                    Teknologi Informasi Banua
                                </span>
                            </span>

                        </div>

                        <h1 class="showcase-title">
                            Aktivasi Password Akun
                        </h1>

                        <p class="showcase-description">
                            Buat password khusus untuk akun aplikasi ini agar Anda dapat masuk langsung menggunakan email dan password di halaman login.
                        </p>

                    </div>

                </div>

                <div class="login-form-panel">

                    <h2 class="form-title" id="setup-password-title">
                        Buat Password Aplikasi
                    </h2>

                    <p class="form-description">
                        Akun Google Anda telah terverifikasi. Atur password akun aplikasi sekali ini saja, lalu gunakan email dan password tersebut pada form login selanjutnya.
                    </p>

                    <div class="verified-google-box">
                        <div class="verified-google-icon" aria-hidden="true">
                            <i class="bi bi-patch-check-fill"></i>
                        </div>
                        <div>
                            <div class="verified-google-name">{{ $user->nama }}</div>
                            <div class="verified-google-email">{{ $user->email }}</div>
                        </div>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2" role="alert">
                            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form
                        action="{{ route('google.password.store') }}"
                        method="POST"
                        class="login-form"
                        autocomplete="off"
                    >
                        @csrf

                        <div class="mb-3">
                            <label for="password" class="form-label">
                                Password Akun Baru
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

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">
                                Konfirmasi Password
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

                            <div class="form-text mt-2">
                                Buat password khusus untuk aplikasi ini.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-login w-100 mt-2">
                            <i class="bi bi-check2-circle me-2" aria-hidden="true"></i>
                            Simpan Password &amp; Masuk
                        </button>
                    </form>

                    <form
                        action="{{ route('google.password.cancel') }}"
                        method="POST"
                        class="mt-3"
                    >
                        @csrf
                        <button type="submit" class="btn btn-cancel-setup w-100">
                            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                            Kembali ke Halaman Login
                        </button>
                    </form>

                </div>

            </section>

        </main>

    </div>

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

</body>

</html>
