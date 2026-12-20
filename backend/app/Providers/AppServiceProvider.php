<?php

namespace App\Providers;

use App\Models\BackupSetting;
use App\Models\Client;
use App\Models\Demande;
use App\Models\Intervention;
use App\Models\User;
use App\Models\Vehicule;
use App\Observers\AuditObserver;
use App\Observers\DemandeObserver;
use App\Policies\DemandePolicy;
use App\Support\GoogleDrive\GoogleDriveStorage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        GoogleDriveStorage::register();
        // Sous-ensembles de polices dans les PDF : réduit fortement la taille (ouverture et impression plus rapides).
        config(['dompdf.options.enable_font_subsetting' => true]);
        Demande::observe(DemandeObserver::class);
        Gate::policy(Demande::class, DemandePolicy::class);

        // Journal d'audit : qui a modifie quoi et quand.
        Demande::observe(AuditObserver::class);
        Client::observe(AuditObserver::class);
        Vehicule::observe(AuditObserver::class);
        User::observe(AuditObserver::class);
        Intervention::observe(AuditObserver::class);
        BackupSetting::observe(AuditObserver::class);
    }
}
