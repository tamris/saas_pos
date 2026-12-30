<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi Langganan - Tak Kasirin</title>
</head>
<body style="margin:0;padding:0;background-color:#FFFFFF;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#172B4D;-webkit-font-smoothing:antialiased;">
    @php
        $logoSrc = rtrim((string) config('app.url'), '/') . '/images/logo-icon.png';
        $billingUrl = rtrim((string) config('app.url'), '/') . '/app/billing';
        $adminWa = \App\Models\PlatformSetting::adminWhatsapp();
        $endDate = $tenant->status === 'trial' ? $tenant->trial_ends_at : $tenant->expires_at;
        $daysLeft = $endDate ? (int) now()->startOfDay()->diffInDays($endDate->copy()->startOfDay(), false) : null;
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
                                @if ($tenant->status === 'trial')
                                    Informasi masa uji coba {{ $tenant->name }}
                                @elseif ($tenant->status === 'expired')
                                    Masa aktif langganan {{ $tenant->name }} telah berakhir
                                @else
                                    Informasi layanan untuk {{ $tenant->name }}
                                @endif
                            </h1>

                            <p style="margin:0 0 16px;font-size:14px;line-height:1.65;color:#172B4D;">
                                Halo {{ $tenant->owner_name ?: 'Pemilik Outlet' }},
                            </p>

                            @if ($tenant->status === 'trial')
                                <p style="margin:0 0 16px;font-size:14px;line-height:1.65;color:#172B4D;">
                                    Masa uji coba gratis Tak Kasirin untuk <strong>{{ $tenant->name }}</strong>
                                    @if ($daysLeft !== null && $daysLeft >= 0)
                                        akan berakhir dalam <strong>{{ $daysLeft }} hari</strong> (hingga {{ $endDate->translatedFormat('d M Y') }}).
                                    @else
                                        saat ini sedang berlangsung.
                                    @endif
                                </p>
                                <p style="margin:0 0 12px;font-size:14px;font-weight:700;color:#141A18;">
                                    Langkah selanjutnya
                                </p>
                                <p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#172B4D;">
                                    <strong>Jika Anda siap melanjutkan</strong>, Anda dapat memilih paket Starter, Pro, atau Enterprise langsung dari halaman Langganan &amp; Tagihan agar operasional outlet tetap berjalan tanpa jeda.
                                </p>
                                <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#172B4D;">
                                    <strong>Jika Anda membutuhkan bantuan setup</strong> seperti input menu, koneksi printer thermal, atau instalasi Aplikasi Kasir Android, tim kami siap membantu melalui WhatsApp.
                                </p>
                            @elseif ($tenant->status === 'expired')
                                <p style="margin:0 0 16px;font-size:14px;line-height:1.65;color:#172B4D;">
                                    Masa aktif langganan untuk <strong>{{ $tenant->name }}</strong> telah berakhir. Seluruh data menu, transaksi, dan laporan Anda tetap tersimpan dengan aman.
                                </p>
                                <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#172B4D;">
                                    Silakan lakukan perpanjangan melalui halaman Langganan &amp; Tagihan untuk mengaktifkan kembali akses Back Office dan Aplikasi Kasir.
                                </p>
                            @else
                                <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#172B4D;">
                                    Terima kasih telah menggunakan Tak Kasirin untuk operasional <strong>{{ $tenant->name }}</strong>. Apabila Anda membutuhkan bantuan teknis atau pertanyaan terkait fitur, tim kami siap membantu kapan saja.
                                </p>
                            @endif

                            @if (filled($customNote))
                                <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#172B4D;">
                                    {!! nl2br(e($customNote)) !!}
                                </p>
                            @endif

                            <div style="margin:0 0 24px;">
                                <a href="{{ $billingUrl }}" style="display:inline-block;padding:10px 20px;border-radius:4px;background-color:#102F15;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;">
                                    Buka Langganan &amp; Tagihan
                                </a>
                            </div>

                            <p style="margin:0 0 28px;font-size:14px;line-height:1.6;color:#172B4D;">
                                Salam,<br>
                                Tim Tak Kasirin
                            </p>
                        </td>
                    </tr>

                    {{-- Bottom Divider & Muted Footer --}}
                    <tr>
                        <td style="border-top:1px solid #DFE1E6;padding-top:22px;text-align:center;font-size:12px;line-height:1.7;color:#5E6C84;">
                            Email ini dikirim oleh Tim Tak Kasirin.<br>
                            Anda menerima email ini karena terdaftar sebagai pemilik outlet di Tak Kasirin.<br><br>
                            <a href="https://wa.me/{{ $adminWa }}" style="color:#102F15;text-decoration:underline;">Hubungi WhatsApp Admin</a><br><br>
                            &copy; {{ date('Y') }} Tak Kasirin. Seluruh hak cipta dilindungi.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
