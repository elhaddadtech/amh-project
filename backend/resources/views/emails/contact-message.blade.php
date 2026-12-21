<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Message de contact AMH</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5; background: #f8fafc; padding: 20px;">
    <div style="max-width: 640px; margin: 0 auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden;">
        <div style="background: #1d4ed8; color: #ffffff; padding: 16px 20px;">
            <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.85;">AMH Contrôle — Page Contact</div>
            <div style="font-size: 20px; font-weight: bold; margin-top: 4px;">Nouveau message : {{ $typeLabel }}</div>
        </div>

        <div style="padding: 20px;">
            <table style="border-collapse: collapse; width: 100%; margin-bottom: 18px;">
                <tr>
                    <td style="padding: 6px 0; width: 140px; color: #6b7280;">Type</td>
                    <td style="padding: 6px 0; font-weight: bold;">{{ $typeLabel }}</td>
                </tr>
                <tr>
                    <td style="padding: 6px 0; color: #6b7280;">Sujet</td>
                    <td style="padding: 6px 0; font-weight: bold;">{{ $data['sujet'] }}</td>
                </tr>
                <tr>
                    <td style="padding: 6px 0; color: #6b7280;">Envoyé par</td>
                    <td style="padding: 6px 0;">{{ $data['userNom'] ?: 'Utilisateur' }} ({{ $data['userRole'] }})</td>
                </tr>
                <tr>
                    <td style="padding: 6px 0; color: #6b7280;">E-mail</td>
                    <td style="padding: 6px 0;">{{ $data['userEmail'] }}</td>
                </tr>
                @if (! empty($data['telephone']))
                <tr>
                    <td style="padding: 6px 0; color: #6b7280;">Téléphone</td>
                    <td style="padding: 6px 0;">{{ $data['telephone'] }}</td>
                </tr>
                @endif
            </table>

            <div style="font-size: 13px; color: #6b7280; margin-bottom: 6px;">Message :</div>
            <div style="background: #f8fafc; border-left: 3px solid #1d4ed8; padding: 12px 14px; border-radius: 4px; white-space: pre-line;">{{ $data['message'] }}</div>
        </div>

        <div style="padding: 12px 20px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #9ca3af;">
            Envoyé depuis la page Contact le {{ now()->format('d/m/Y H:i') }}.
        </div>
    </div>
</body>
</html>
