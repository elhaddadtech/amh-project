<?php

require __DIR__ . '/../backend/vendor/autoload.php';
$app = require_once __DIR__ . '/../backend/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$u = App\Models\User::where('role', 'super_admin')->first();
echo 'HASH_OK=' . (Illuminate\Support\Facades\Hash::check('CenterAMH@2030', $u->password) ? 'yes' : 'no') . PHP_EOL;

$s = App\Models\BackupSetting::current();
$payload = $s->toApiPayload();
echo 'BACKUP_PAYLOAD_OK=' . (array_key_exists('google_client_id', $payload) ? 'yes' : 'no') . PHP_EOL;
echo 'GID=' . var_export($s->google_client_id, true) . PHP_EOL;
echo 'DRIVE_READY=' . var_export($payload['drive_ready'], true) . PHP_EOL;
