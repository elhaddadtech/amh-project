<?php

require __DIR__.'/../backend/vendor/autoload.php';
$app = require __DIR__.'/../backend/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\LicenseKey;
use App\Models\UserNotification;
use App\Support\LicenseExpiryNotifier;
use App\Support\SystemAccessGate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

$ok = 0;
$fail = 0;
function check(string $name, bool $cond): void
{
    global $ok, $fail;
    if ($cond) { $ok++; echo "PASS $name\n"; }
    else { $fail++; echo "FAIL $name\n"; }
}

DB::beginTransaction();
try {
    Cache::flush();
    $license = LicenseKey::first();
    check('licence existe', $license !== null);
    $license->license_days = 20;
    $license->expires_at = now()->addDays(20);
    $license->is_activated = true;
    $license->save();

    $status = LicenseExpiryNotifier::buildStatus($license);
    check('20j: pas en alerte', $status && !$status['warning'] && !$status['is_expired']);
    check('20j: systeme deverrouille', SystemAccessGate::isConfigured());
    check('20j: aucune notif planifiee', LicenseExpiryNotifier::notifyAdmins(false, $license) === 0);

    $license->expires_at = now()->addDays(15);
    $license->save();
    $status = LicenseExpiryNotifier::buildStatus($license);
    check('15j: alerte active', $status && $status['warning'] && !$status['critical']);
    $sent = LicenseExpiryNotifier::notifyAdmins(false, $license);
    check('15j: notif envoyee a admin+adv (3)', $sent === 3);
    $second = LicenseExpiryNotifier::notifyAdmins(false, $license);
    check('15j: pas de doublon meme jour', $second === 0);
    $types = UserNotification::whereIn('type', ['license_expiry', 'license_expired'])->pluck('type')->unique()->values()->all();
    check('15j: type license_expiry', $types === ['license_expiry']);
    $msg = UserNotification::where('type', 'license_expiry')->first()?->message ?? '';
    check('15j: message contient date et contact', str_contains($msg, 'La licence sera terminée le') && str_contains($msg, "contacter l'équipe d'application"));

    $license->expires_at = now()->addDays(6);
    $license->save();
    $status = LicenseExpiryNotifier::buildStatus($license);
    check('6j: critique', $status && $status['critical']);
    $c1 = LicenseExpiryNotifier::notifyOnConnection($license);
    $c2 = LicenseExpiryNotifier::notifyOnConnection($license);
    check('6j: notif a chaque connexion', $c1 === 3 && $c2 === 3);
    check('6j: systeme encore deverrouille', SystemAccessGate::isConfigured());

    $license->expires_at = now()->subDay();
    $license->save();
    $status = LicenseExpiryNotifier::buildStatus($license);
    check('expiree: is_expired', $status && $status['is_expired'] && $status['warning']);
    check('expiree: message verrouillage', str_contains($status['message'], 'a expiré le') && str_contains($status['message'], 'système est verrouillé'));
    check('expiree: systeme verrouille', !SystemAccessGate::isConfigured());
    $c3 = LicenseExpiryNotifier::notifyOnConnection($license);
    check('expiree: notif a la connexion', $c3 === 3);
} catch (Throwable $e) {
    $fail++;
    echo 'ERROR '.$e->getMessage()."\n";
} finally {
    DB::rollBack();
    Cache::flush();
    App\Models\AppSetting::clearRuntimeCache();
}

// Verifier que la licence en base n'a pas ete modifiee
$after = LicenseKey::first();
echo 'Etat licence en base apres test : days='.var_export($after?->license_days, true).' expires='.var_export($after?->expires_at?->toDateTimeString(), true)."\n";
echo "RESULT $ok PASS / $fail FAIL\n";
exit($fail === 0 ? 0 : 1);
