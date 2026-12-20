<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Verifikasi Email — Renas Tour</title>
</head>
<body style="margin: 0; padding: 0; background-color: #F4F1EA; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1A2B42;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #F4F1EA; padding: 36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 580px; background-color: #FDFCFA; border: 1px solid #E2E6EC; border-radius: 22px; overflow: hidden; box-shadow: 0 18px 42px rgba(23, 53, 88, 0.10);">
                    <tr>
                        <td style="height: 5px; background: linear-gradient(90deg, #1E64A8 0%, #E59B23 55%, #2D7CC7 100%); font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="padding: 32px 36px 20px 36px; text-align: center; border-bottom: 1px solid #ECEFF3;">
                            <div style="font-size: 22px; font-weight: 800; color: #173558; letter-spacing: -0.01em;">
                                Renas Tour
                            </div>
                            <div style="font-size: 11px; font-weight: 700; color: #D08814; letter-spacing: 0.08em; text-transform: uppercase; margin-top: 4px;">
                                Customer Portal
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 32px 36px;">
                            <h1 style="margin: 0 0 14px 0; font-size: 21px; font-weight: 700; color: #173558; line-height: 1.3;">
                                Halo, {{ $customerName }}!
                            </h1>
                            <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 1.65; color: #47586E;">
                                Terima kasih telah mendaftar di <strong>Customer Portal Renas Tour</strong>. Sebelum dapat login ke akun Anda, silakan verifikasi alamat email Anda dengan menekan tombol di bawah ini:
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin: 28px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $verificationUrl }}" style="display: inline-block; padding: 14px 32px; background-color: #E59B23; color: #173558; font-size: 15px; font-weight: 700; text-decoration: none; border-radius: 999px;">
                                            Verifikasi Email Saya
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 14px 0; font-size: 14px; line-height: 1.6; color: #5A6B82;">
                                Tautan verifikasi ini berlaku selama <strong>{{ $expirationMinutes }} menit</strong>. Jika Anda tidak merasa mendaftar akun di Renas Tour, Anda dapat mengabaikan email ini.
                            </p>

                            <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid #ECEFF3;">
                                <p style="margin: 0 0 8px 0; font-size: 12px; color: #6B7B90; line-height: 1.5;">
                                    Jika tombol di atas tidak berfungsi, salin dan tempel tautan berikut ke browser Anda:
                                </p>
                                <p style="margin: 0; font-size: 12px; line-height: 1.5; word-break: break-all;">
                                    <a href="{{ $verificationUrl }}" style="color: #1E64A8; text-decoration: underline;">{{ $verificationUrl }}</a>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 20px 36px; background-color: #F7F5F0; text-align: center; border-top: 1px solid #ECEFF3;">
                            <p style="margin: 0; font-size: 12px; color: #6B7B90;">
                                &copy; {{ date('Y') }} Renas Tour &mdash; Gateway to Asia Journeys
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
