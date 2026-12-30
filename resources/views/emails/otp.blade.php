<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Verifikasi Akun - Tak Kasirin</title>
</head>
<body style="margin:0;padding:0;background-color:#FFFFFF;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#172B4D;-webkit-font-smoothing:antialiased;">
    @php
        $logoSrc = rtrim((string) config('app.url'), '/') . '/images/logo-icon.png';
    @endphp
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#FFFFFF;">
                    {{-- Centered Brand Header --}}
                    <tr>
                        <td align="center" style="padding:8px 0 24px;">
                            <table role="presentation" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="vertical-align:middle;padding-right:10px;">
                                        <img src="{{ $logoSrc }}" alt="Tak Kasirin" width="26" height="26" style="display:block;border-radius:6px;border:0;">
                                    </td>
                                    <td style="vertical-align:middle;font-size:18px;font-weight:800;color:#102F15;letter-spacing:0.06em;text-transform:uppercase;">
                                        TAK KASIRIN
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Top Divider --}}
                    <tr>
                        <td style="border-top:1px solid #DFE1E6;padding-top:28px;">
                            <h1 style="margin:0 0 20px;font-size:24px;font-weight:700;color:#141A18;letter-spacing:-0.02em;line-height:1.25;">
                                Verifikasi alamat email akun Anda
                            </h1>

                            <p style="margin:0 0 16px;font-size:14px;line-height:1.65;color:#172B4D;">
                                Halo {{ $ownerName }},
                            </p>

                            <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#172B4D;">
                                Terima kasih telah mendaftarkan <strong>{{ $shopName }}</strong> di Tak Kasirin. Masukkan kode verifikasi 6 digit berikut pada halaman pendaftaran untuk mengaktifkan akun Anda:
                            </p>

                            <div style="margin:0 0 20px;padding:18px 20px;background-color:#F4F5F7;border-radius:6px;text-align:center;">
                                <div style="font-size:32px;font-weight:800;letter-spacing:10px;color:#102F15;font-family:'Courier New',Courier,monospace;padding-left:10px;">
                                    {{ $otpCode }}
                                </div>
                                <div style="font-size:12px;color:#5E6C84;margin-top:6px;">
                                    Kode berlaku selama 10 menit
                                </div>
                            </div>

                            <p style="margin:0 0 24px;font-size:13.5px;line-height:1.65;color:#5E6C84;">
                                Demi keamanan akun, mohon tidak membagikan kode ini kepada siapa pun. Apabila Anda tidak merasa mendaftar di Tak Kasirin, silakan abaikan email ini.
                            </p>

                            <p style="margin:0 0 28px;font-size:14px;line-height:1.6;color:#172B4D;">
                                Salam,<br>
                                Tim Tak Kasirin
                            </p>
                        </td>
                    </tr>

                    {{-- Bottom Divider & Muted Footer --}}
                    <tr>
                        <td style="border-top:1px solid #DFE1E6;padding-top:22px;text-align:center;font-size:12px;line-height:1.7;color:#5E6C84;">
                            Email ini dikirim otomatis oleh sistem Tak Kasirin.<br>
                            &copy; {{ date('Y') }} Tak Kasirin. Seluruh hak cipta dilindungi.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
