<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Reset Password — IEC</title>
</head>
<body style="margin:0;padding:24px;background:#f5f7f6;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
        <div style="background:#0f6b3a;padding:22px 28px;color:#ffffff;">
            <div style="font-size:13px;letter-spacing:0.05em;text-transform:uppercase;opacity:0.88;">International English Course (IEC)</div>
            <h1 style="margin:6px 0 0;font-size:20px;font-weight:700;">Permintaan Reset Password</h1>
        </div>
        <div style="padding:26px 28px;line-height:1.65;font-size:14px;">
            <p style="margin-top:0;">Halo <strong>{{ $user->name }}</strong>,</p>
            <p>Kami menerima permintaan pemulihan akun IEC yang terhubung dengan alamat email ini. Berikut informasi username terdaftar Anda:</p>
            <div style="background:#f4faf6;border:1px solid #b7dfc8;border-radius:10px;padding:14px 18px;margin:16px 0;">
                <div style="font-size:12px;color:#475569;text-transform:uppercase;letter-spacing:0.04em;">Username Akun Anda</div>
                <div style="font-size:20px;font-weight:700;color:#15294b;margin-top:4px;">{{ $user->username }}</div>
            </div>
            <p>Jika Anda juga perlu mengatur ulang kata sandi, klik tombol di bawah ini untuk membuat kata sandi baru. Tautan ini berlaku selama <strong>{{ $expiresMinutes }} menit</strong> dan hanya dapat digunakan <strong>satu kali</strong>:</p>
            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:22px 0;">
                <tr>
                    <td align="center" bgcolor="#0f6b3a" style="border-radius:8px;background:#0f6b3a;">
                        <a href="{{ $resetUrl }}" target="_blank" rel="noopener noreferrer" style="display:inline-block;padding:12px 24px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:8px;">Atur Ulang Kata Sandi</a>
                    </td>
                </tr>
            </table>
            <p style="font-size:12px;color:#475569;word-break:break-all;">
                Atau salin tautan berikut ke browser Anda:<br>
                <a href="{{ $resetUrl }}" target="_blank" rel="noopener noreferrer" style="color:#0f6b3a;text-decoration:underline;">{{ $resetUrl }}</a>
            </p>
            <p style="font-size:12px;color:#64748b;margin-bottom:0;">Jika Anda tidak mengajukan permintaan ini, abaikan email ini. Kata sandi lama Anda tidak berubah dan tidak pernah dikirim melalui email.</p>
        </div>
        <div style="background:#faf8f2;padding:14px 28px;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">
            International English Course (IEC) Parepare &bull; Email otomatis, mohon tidak membalas email ini.
        </div>
    </div>
</body>
</html>
