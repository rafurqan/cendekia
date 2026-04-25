<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <title>Password sementara akun Cendekia</title>
    </head>
    <body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.6;">
        <p>Halo {{ $displayName }},</p>

        <p>Kami menerima permintaan reset password untuk akun Cendekia Anda.</p>

        <p>
            Password sementara baru Anda:
            <strong>{{ $temporaryPassword }}</strong>
        </p>

        <p>Silakan login menggunakan password sementara tersebut, lalu segera ganti password dari halaman profil.</p>

        <p>Seluruh token API aktif sebelumnya sudah dicabut demi keamanan.</p>

        <p>Salam,<br>Tim Cendekia</p>
    </body>
</html>
