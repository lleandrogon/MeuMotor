<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lembrete de manutenção — MeuMotor</title>
</head>
<body style="margin:0; padding:0; background-color:#f6f4f3; color:#211f1f; font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f6f4f3;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%; max-width:600px;">
                    <tr>
                        <td align="center" style="padding:8px 16px 24px;">
                            <img src="cid:meumotor-logo@meumotor.local" width="62" height="62" alt="MeuMotor" style="display:inline-block; width:62px; height:62px; vertical-align:middle; border:0;">
                            <span style="display:inline-block; margin-left:10px; color:#171717; font-size:22px; font-weight:800; letter-spacing:-1px; vertical-align:middle;">Meu<span style="color:#d71920;">Motor</span></span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px; border:1px solid #e8e2e0; border-radius:14px; background-color:#ffffff;">
                            <h1 style="margin:0 0 12px; color:#171717; font-size:23px; line-height:1.3;">Olá, {{ $userName }}!</h1>
                            <p style="margin:0 0 24px; color:#625d5c; font-size:15px; line-height:1.6;">Você tem um lembrete de manutenção para acompanhar.</p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">
                                <tr>
                                    <td style="padding:12px 0; border-bottom:1px solid #eee9e7; color:#77706f; font-size:13px;">Manutenção</td>
                                    <td align="right" style="padding:12px 0; border-bottom:1px solid #eee9e7; color:#211f1f; font-size:14px; font-weight:700;">{{ $maintenanceTitle }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 0; border-bottom:1px solid #eee9e7; color:#77706f; font-size:13px;">Veículo</td>
                                    <td align="right" style="padding:12px 0; border-bottom:1px solid #eee9e7; color:#211f1f; font-size:14px; font-weight:700;">{{ $vehicleName }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 0; border-bottom:1px solid #eee9e7; color:#77706f; font-size:13px;">Data prevista</td>
                                    <td align="right" style="padding:12px 0; border-bottom:1px solid #eee9e7; color:#211f1f; font-size:14px; font-weight:700;">{{ $dueDate }}</td>
                                </tr>
                                @if ($dueOdometerKm !== null)
                                    <tr>
                                        <td style="padding:12px 0; color:#77706f; font-size:13px;">Quilometragem prevista</td>
                                        <td align="right" style="padding:12px 0; color:#211f1f; font-size:14px; font-weight:700;">{{ number_format($dueOdometerKm, 0, ',', '.') }} km</td>
                                    </tr>
                                @endif
                            </table>

                            @if ($actionUrl)
                                <p style="margin:28px 0 0; text-align:center;">
                                    <a href="{{ $actionUrl }}" style="display:inline-block; padding:13px 20px; border-radius:8px; background-color:#d71920; color:#ffffff; font-size:14px; font-weight:700; text-decoration:none;">Ver lembretes do veículo</a>
                                </p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:22px 16px 0; color:#817b7a; font-size:12px; line-height:1.6;">
                            Você recebeu este e-mail porque há um lembrete de manutenção associado à sua conta MeuMotor.<br>
                            © {{ now()->year }} MeuMotor
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
