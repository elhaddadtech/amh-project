<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #333;">
  <h2 style="color: {{ $status === 'Reussi' ? '#16a34a' : '#dc2626' }};">{{ $status }} &mdash; Backup {{ $trigger }}</h2>
  <table style="border-collapse: collapse; width: 100%; max-width: 500px;">
    <tr><td style="padding: 6px 12px; font-weight: bold;">Fichier</td><td>{{ $filename }}</td></tr>
    <tr><td style="padding: 6px 12px; font-weight: bold;">Taille</td><td>{{ $size }}</td></tr>
    <tr><td style="padding: 6px 12px; font-weight: bold;">Duree</td><td>{{ $duration }}</td></tr>
    <tr><td style="padding: 6px 12px; font-weight: bold;">Demarre</td><td>{{ $startedAt }}</td></tr>
    <tr><td style="padding: 6px 12px; font-weight: bold;">Destinations</td><td>{{ $targetDisks }}</td></tr>
    <tr><td style="padding: 6px 12px; font-weight: bold;">Message</td><td>{{ $message }}</td></tr>
  </table>
  @if ($metadata && isset($metadata['drive_path']))
  <p style="margin-top: 12px;">Drive : {{ $metadata['drive_path'] }}</p>
  @endif
  @if ($metadata && isset($metadata['drive_error']))
  <p style="color: #d97706;">Drive : {{ $metadata['drive_error'] }}</p>
  @endif
  @if ($metadata && isset($metadata['local_path']))
  <p>Local : {{ $metadata['local_path'] }}</p>
  @endif
  <hr style="margin-top: 20px;">
  <p style="font-size: 12px; color: #888;">{{ config('app.name') }} &mdash; {{ now()->format('d/m/Y H:i:s') }}</p>
</body>
</html>
