<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Lunas {{ $subscription->invoice_number }} - Tak Kasirin</title>
</head>
<body style="margin:0;padding:0;background-color:#FFFFFF;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#172B4D;-webkit-font-smoothing:antialiased;">
    @php
        $tenant = $subscription->tenant;
        $plan = $subscription->plan;
        $logoSrc = rtrim((string) config('app.url'), '/') . '/images/logo-icon.png';
        $backOfficeUrl = rtrim((string) config('app.url'), '/') . '/app';
        $cycleLabel = $subscription->billing_cycle === 'yearly' ? 'Tahunan (365 Hari)' : 'Bulanan (30 Hari)';
        $paidAt = ($subscription->paid_at ?? now())->translatedFormat('d M Y, H:i') . ' WIB';
        $endsAt = $subscription->ends_at ? $subscription->ends_at->translatedFormat('d M Y') : '-';
        $amountFormatted = 'Rp ' . number_format((float) $subscription->amount, 0, ',', '.');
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
                                Pembayaran diterima - Invoice {{ $subscription->invoice_number }}
                            </h1>

                            <p style="margin:0 0 16px;font-size:14px;line-height:1.65;color:#172B4D;">
                                Halo {{ $tenant?->owner_name ?? 'Pemilik Outlet' }},
                            </p>

                            <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#172B4D;">
                                Pembayaran langganan untuk <strong>{{ $tenant?->name ?? 'Outlet Anda' }}</strong> telah kami verifikasi dengan status <strong>LUNAS</strong>. Berikut rincian invoice Anda:
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-top:1px solid #DFE1E6;border-bottom:1px solid #DFE1E6;margin:0 0 24px;font-size:13.5px;color:#172B4D;">
                                <tr>
                                    <td style="padding:10px 0;color:#5E6C84;">Nomor Invoice</td>
                                    <td align="right" style="padding:10px 0;font-weight:700;font-family:'Courier New',Courier,monospace;">{{ $subscription->invoice_number }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;color:#5E6C84;">Outlet</td>
                                    <td align="right" style="padding:8px 0;font-weight:600;">{{ $tenant?->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;color:#5E6C84;">Paket</td>
                                    <td align="right" style="padding:8px 0;font-weight:600;">Paket {{ $plan?->name ?? '-' }} - {{ $cycleLabel }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;color:#5E6C84;">Tanggal Konfirmasi</td>
                                    <td align="right" style="padding:8px 0;">{{ $paidAt }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;color:#5E6C84;">Masa Aktif Hingga</td>
                                    <td align="right" style="padding:8px 0;font-weight:700;color:#102F15;">{{ $endsAt }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 0 10px;border-top:1px solid #DFE1E6;font-weight:700;color:#141A18;">Total Dibayar</td>
                                    <td align="right" style="padding:12px 0 10px;border-top:1px solid #DFE1E6;font-size:16px;font-weight:800;color:#102F15;">{{ $amountFormatted }}</td>
                                </tr>
                            </table>

                            <div style="margin:0 0 24px;">
                                <a href="{{ $backOfficeUrl }}" style="display:inline-block;padding:10px 20px;border-radius:4px;background-color:#102F15;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;">
                                    Buka Back Office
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
                            Simpan email ini sebagai bukti pembayaran resmi langganan Tak Kasirin Anda.<br>
                            &copy; {{ date('Y') }} Tak Kasirin. Seluruh hak cipta dilindungi.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
