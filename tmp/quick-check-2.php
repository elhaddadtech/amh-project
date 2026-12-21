<?php

require __DIR__ . '/../backend/vendor/autoload.php';
$app = require_once __DIR__ . '/../backend/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\Api\ValidationController;
use App\Models\Demande;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;

// Vérifie la notification `validated` de la validation RTC automatique (rollback).
$demande = Demande::query()->where('statut', 'validee')->orderByDesc('id')->first();
if (! $demande) {
    echo "NO_VALIDEE_DEMANDE\n";
    exit(1);
}

DB::beginTransaction();
try {
    $method = new ReflectionMethod(ValidationController::class, 'notifyValidatedAfterAutoRtc');
    $method->setAccessible(true);
    $method->invoke(new ValidationController(), $demande);

    $rows = UserNotification::query()
        ->where('demande_id', $demande->id)
        ->where('type', 'validated')
        ->get();

    echo 'DEMANDE=' . $demande->id . PHP_EOL;
    echo 'VALIDATED_NOTIFS=' . $rows->count() . PHP_EOL;
    echo 'MESSAGES=' . $rows->pluck('message')->implode(' | ') . PHP_EOL;
} finally {
    DB::rollBack();
}
