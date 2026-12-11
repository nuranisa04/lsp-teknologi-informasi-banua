<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Kode Verifikasi Reset Password</title>
</head>

<body style="margin:0;padding:24px;background-color:#f7f5ec;font-family:Arial,Helvetica,sans-serif;color:#282828;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e9e5d8;border-radius:14px;overflow:hidden;">
        <tr>
            <td style="background:#222222;padding:24px 28px;border-bottom:4px solid #f4cd00;">
                <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#f4cd00;font-weight:bold;">
                    LSP Teknologi Informasi Banua
                </div>
                <div style="font-size:20px;font-weight:bold;color:#ffffff;margin-top:4px;">
                    Kode Verifikasi Reset Password
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                    Halo <strong>{{ $userName }}</strong>,
                </p>
                <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#555555;">
                    Kami menerima permintaan untuk mengatur ulang password akun Anda. Masukkan kode verifikasi berikut pada halaman verifikasi aplikasi:
                </p>

                <div style="margin:0 0 22px;padding:18px;text-align:center;background:#fffdf2;border:2px dashed #f4cd00;border-radius:12px;">
                    <div style="font-size:32px;font-weight:bold;letter-spacing:8px;color:#222222;">
                        {{ $code }}
                    </div>
                </div>

                <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#666666;">
                    Kode ini berlaku selama <strong>{{ $expiresInMinutes }} menit</strong>. Jangan bagikan kode ini kepada siapa pun.
                </p>
                <p style="margin:0;font-size:13px;line-height:1.6;color:#666666;">
                    Jika Anda tidak merasa meminta reset password, Anda dapat mengabaikan email ini.
                </p>
            </td>
        </tr>
    </table>
</body>

</html>
