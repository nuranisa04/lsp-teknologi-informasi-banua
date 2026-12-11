<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Autentikasi') - LSP P3 Teknologi Informasi Banua</title>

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
            margin: 9px 0 24px;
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

        .otp-code-input {
            letter-spacing: 0.45em;
            font-size: 20px !important;
            font-weight: 800;
            text-align: center;
        }

        .info-email-box {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            margin-bottom: 22px;
            border: 1px solid #e7e1cb;
            border-radius: 12px;
            background: #fffdf5;
        }

        .info-email-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: #fff4c2;
            color: #7a6200;
            font-size: 18px;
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

        .btn-secondary-auth {
            min-height: 46px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: 1px solid #dcdcdc;
            border-radius: 10px;
            background: #ffffff;
            color: #444444;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }

        .btn-secondary-auth:hover {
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

            <section class="login-card">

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
                            @yield('showcase_title', 'Pemulihan Akun')
                        </h1>

                        <p class="showcase-description">
                            @yield('showcase_description')
                        </p>

                    </div>

                </div>

                <div class="login-form-panel">
                    @yield('form_content')
                </div>

            </section>

        </main>

    </div>

    @stack('scripts')

</body>

</html>
