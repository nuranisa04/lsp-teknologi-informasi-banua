
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - LSP P3 Teknologi Informasi Banua</title>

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
            font-size: clamp(32px, 3.8vw, 44px);
            font-weight: 800;
            letter-spacing: -.04em;
            line-height: 1.08;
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
            padding: 54px 52px;
        }

        .form-title {
            margin: 0;
            color: var(--navy);
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -.035em;
        }

        .form-description {
            margin: 9px 0 30px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .login-form .form-label {
            margin-bottom: 8px;
            color: #373737;
            font-size: 13px;
            font-weight: 700;
        }

        .login-form .form-control {
            min-height: 52px;
            border-color: #e4e1d8;
            border-radius: 10px;
            color: var(--text);
            font-size: 14px;
        }

        .login-form .form-control::placeholder {
            color: #a0a0a0;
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

        .login-form .input-group .form-control {
            border-radius: 0 10px 10px 0;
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

        .login-form .input-group .password-toggle:focus-visible {
            position: relative;
            z-index: 1;
            outline: 3px solid rgba(244, 205, 0, .42);
            outline-offset: 2px;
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

        .btn-google {
            min-height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 1px solid #dcdcdc;
            border-radius: 10px;
            background: #ffffff;
            color: #333333;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: .18s ease;
        }

        .btn-google:hover {
            border-color: #bdbdbd;
            background: #f8f8f8;
            color: #222222;
        }

        .btn-google svg {
            width: 20px;
            height: 20px;
            flex: 0 0 auto;
        }

        .btn-login:focus-visible,
        .btn-google:focus-visible,
        .forgot-password-link:focus-visible {
            outline: 3px solid rgba(244, 205, 0, .42);
            outline-offset: 3px;
        }

        .forgot-password-link {
            color: #5a5233;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }

        .forgot-password-link:hover {
            color: var(--navy);
            text-decoration: underline;
        }

        .login-footer {
            padding: 0 24px 22px;
            color: #89877f;
            font-size: 12px;
            text-align: center;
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

            .showcase-content {
                max-width: 100%;
            }

            .showcase-title {
                max-width: 460px;
                font-size: 34px;
            }

            .showcase-description {
                max-width: 460px;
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

            .showcase-title {
                font-size: 29px;
            }

            .showcase-brand {
                gap: 8px;
                margin-bottom: 22px;
            }

            .showcase-brand-logo {
                width: 140px;
                height: 165px;
                margin-bottom: -18px;
            }

            .showcase-brand-name {
                font-size: 18px;
            }

            .showcase-brand-caption {
                font-size: 15px;
            }

            .showcase-description {
                font-size: 14px;
            }

            .login-form-panel {
                padding: 32px 24px;
            }

            .form-title {
                font-size: 27px;
            }
        }
    </style>
</head>

<body>

    <div class="login-shell">

        <main class="login-main">

            <section class="login-card" aria-labelledby="login-title">

                <!-- BAGIAN IDENTITAS LSP -->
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
                            Selamat Datang
                        </h1>

                        <p class="showcase-description">
                            Kelola kerja sama mitra dengan lebih mudah,
                            terstruktur, dan efisien.
                        </p>

                    </div>

                </div>


                <!-- BAGIAN FORM LOGIN -->
                <div class="login-form-panel">

                    <h2 class="form-title" id="login-title">
                        Masuk ke akun
                    </h2>

                    <p class="form-description">
                        Masuk menggunakan email dan password aplikasi atau akun Google yang terdaftar.
                    </p>


                    <!-- PESAN SUKSES & KESALAHAN LOGIN -->
                    @if (session('success'))

                        <div class="alert alert-success py-2" role="alert">

                            <i class="bi bi-check-circle me-1"></i>

                            {{ session('success') }}

                        </div>

                    @endif

                    @if ($errors->any())

                        <div class="alert alert-danger py-2" role="alert">

                            <i class="bi bi-exclamation-circle me-1"></i>

                            {{ $errors->first() }}

                        </div>

                    @endif


                    <!-- LOGIN EMAIL DAN PASSWORD -->
                    <form
                        action="{{ route('login.process') }}"
                        method="POST"
                        class="login-form"
                        autocomplete="off"
                    >

                        @csrf

                        <div class="mb-3">

                            <label for="email" class="form-label">
                                Email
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
                                    value=""
                                    autocomplete="off"
                                    required
                                >

                            </div>

                        </div>


                        <div class="mb-3">

                            <label for="password" class="form-label">
                                Password
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="bi bi-lock" aria-hidden="true"></i>
                                </span>

                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control password-input"
                                    placeholder="Masukkan password"
                                    autocomplete="off"
                                    required
                                >

                                <button
                                    type="button"
                                    class="password-toggle"
                                    id="toggle-password"
                                    aria-label="Tampilkan password"
                                    aria-pressed="false"
                                >
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>

                            </div>

                            <div class="text-end mt-2">
                                <a
                                    href="{{ route('password.request') }}"
                                    class="forgot-password-link"
                                >
                                    Lupa password?
                                </a>
                            </div>

                        </div>


                        <button type="submit" class="btn btn-login w-100">

                            <i
                                class="bi bi-box-arrow-in-right me-2"
                                aria-hidden="true"
                            ></i>

                            Masuk

                        </button>

                    </form>


                    <!-- PEMISAH LOGIN -->
                    <div
                        class="d-flex align-items-center gap-3 my-4 text-secondary small"
                        aria-hidden="true"
                    >

                        <span class="border-top flex-grow-1"></span>

                        <span>atau</span>

                        <span class="border-top flex-grow-1"></span>

                    </div>


                    <!-- LOGIN MENGGUNAKAN GOOGLE -->
                    <a
                        href="{{ route('google.redirect') }}"
                        class="btn-google w-100"
                    >

                        <svg
                            viewBox="0 0 48 48"
                            aria-hidden="true"
                            focusable="false"
                        >
                            <path
                                fill="#4285F4"
                                d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11c-.5 2.5-2 4.7-4.3 6.1l6.9 5.4c4-3.7 6.3-9.1 6.3-15.2z"
                            />
                            <path
                                fill="#34A853"
                                d="M24 44c5.4 0 10-1.8 13.3-4.9l-6.9-5.4c-1.9 1.3-4.3 2-6.4 2-4.9 0-9.1-3.3-10.6-7.7l-7.1 5.5C9.6 39.8 16.3 44 24 44z"
                            />
                            <path
                                fill="#FBBC05"
                                d="M13.4 28c-.4-1.2-.7-2.6-.7-4s.3-2.8.7-4l-7.1-5.5C4.8 17.2 4 20.5 4 24s.8 6.8 2.3 9.5l7.1-5.5z"
                            />
                            <path
                                fill="#EA4335"
                                d="M24 12c3 0 5.7 1 7.8 3l5.8-5.8C34 5.8 29.4 4 24 4 16.3 4 9.6 8.2 6.3 14.5l7.1 5.5C14.9 15.3 19.1 12 24 12z"
                            />
                        </svg>

                        Masuk dengan Google

                    </a>

                </div>

            </section>

        </main>

    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('toggle-password');
        const passwordToggleIcon = passwordToggle.querySelector('i');

        passwordToggle.addEventListener('click', () => {
            const isPasswordVisible = passwordInput.type === 'text';

            passwordInput.type = isPasswordVisible ? 'password' : 'text';
            passwordToggle.setAttribute('aria-pressed', String(!isPasswordVisible));
            passwordToggle.setAttribute(
                'aria-label',
                isPasswordVisible ? 'Tampilkan password' : 'Sembunyikan password'
            );
            passwordToggleIcon.classList.toggle('bi-eye', isPasswordVisible);
            passwordToggleIcon.classList.toggle('bi-eye-slash', !isPasswordVisible);
        });
    </script>

</body>

</html>
