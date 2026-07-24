<?php

namespace App\Policies;

use App\Models\PhotoVehicule;
use App\Models\User;

class PhotoVehiculePolicy
{
    public function delete(User $user, PhotoVehicule $photoVehicule): bool
    {
        $photoVehicule->loadMissing('intervention.demande');

        if (! $user->active || ! $photoVehicule->intervention) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        $demande = $photoVehicule->intervention->demande;

        return $photoVehicule->intervention->technicien_id === $user->id
            || $demande->assigned_to === $user->id;
    }
}
