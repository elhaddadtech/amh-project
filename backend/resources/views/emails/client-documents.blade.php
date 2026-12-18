<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Vos documents</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5;">
    <p>Bonjour {{ $demande->client?->nom ?: 'client' }},</p>
    <p>Voici les liens securises (valables 7 jours) pour telecharger vos documents :</p>
    <ul>
        @foreach ($links as $type => $url)
            <li style="margin-bottom: 8px;">
                <a href="{{ $url }}">{{ $labels[$type] ?? $type }}</a>
            </li>
        @endforeach
    </ul>
    <p style="color: #6b7280; font-size: 12px;">AMH Controle</p>
</body>
</html>
