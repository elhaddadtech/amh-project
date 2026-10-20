<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::first();
Illuminate\Support\Facades\Auth::login($user);
$ctrl = app(App\Http\Controllers\Api\DemandeController::class);
$d = App\Models\Demande::latest()->first();

// Check without fresh (simulate user standard call):
$reqStandard = new Illuminate\Http\Request();
$respStandard = $ctrl->ordreServicePdf($reqStandard, $d);

// Check with fresh:
$reqFresh = new Illuminate\Http\Request(['fresh' => 1]);
$respFresh = $ctrl->ordreServicePdf($reqFresh, $d);

file_put_contents(__DIR__ . '/storage/standard.pdf', $respStandard->getContent());
file_put_contents(__DIR__ . '/storage/fresh.pdf', $respFresh->getContent());

echo "Standard PDF size: " . strlen($respStandard->getContent()) . "\n";
echo "Fresh PDF size: " . strlen($respFresh->getContent()) . "\n";
