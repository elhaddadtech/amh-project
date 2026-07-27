<?php

namespace App\Providers;

use App\Models\Demande;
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
        Demande::observe(DemandeObserver::class);
        Gate::policy(Demande::class, DemandePolicy::class);
    }
}
