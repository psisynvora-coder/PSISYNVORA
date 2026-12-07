<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pemulihan Username — IEC</title>
</head>
<body style="margin:0;padding:24px;background:#f5f7f6;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
        <div style="background:#0f6b3a;padding:22px 28px;color:#ffffff;">
            <div style="font-size:13px;letter-spacing:0.05em;text-transform:uppercase;opacity:0.88;">International English Course (IEC)</div>
            <h1 style="margin:6px 0 0;font-size:20px;font-weight:700;">Informasi Username Akun Anda</h1>
        </div>
        <div style="padding:26px 28px;line-height:1.65;font-size:14px;">
            <p style="margin-top:0;">Halo <strong>{{ $user->name }}</strong>,</p>
            <p>Kami menerima permintaan pemulihan username untuk akun IEC yang terhubung dengan alamat email ini.</p>
            <div style="background:#f4faf6;border:1px solid #b7dfc8;border-radius:10px;padding:16px 20px;margin:18px 0;">
                <div style="font-size:12px;color:#475569;text-transform:uppercase;letter-spacing:0.04em;">Username Terdaftar ({{ $roleLabel }})</div>
                <div style="font-size:20px;font-weight:700;color:#15294b;margin-top:4px;">{{ $user->username }}</div>
            </div>
            <p>Demi keamanan, kami tidak pernah mengirimkan kata sandi Anda melalui email. Silakan masuk kembali menggunakan username di atas:</p>
            <p style="margin:22px 0;">
                <a href="{{ $loginUrl }}" style="display:inline-block;background:#0f6b3a;color:#ffffff;text-decoration:none;padding:11px 22px;border-radius:8px;font-weight:700;">Masuk ke Portal IEC</a>
            </p>
            <p style="font-size:12px;color:#64748b;margin-bottom:0;">Jika Anda tidak pernah meminta pemulihan username ini, abaikan email ini. Akun Anda tetap aman.</p>
        </div>
        <div style="background:#faf8f2;padding:14px 28px;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">
            International English Course (IEC) Parepare &bull; Email otomatis, mohon tidak membalas email ini.
        </div>
    </div>
</body>
</html>
