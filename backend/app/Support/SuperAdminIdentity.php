<?php

namespace App\Support;

/**
 * Identité du super administrateur, centralisée hors de la table `users`.
 *
 * - `email()`        : vraie adresse, lue depuis la config locale (.env) ;
 * - `localEmail()`   : adresse technique stockée dans `users.email` ;
 * - `is()`           : contrôle d'accès basé sur le rôle uniquement ;
 * - `loginEmail()`   : n'accepte QUE la vraie adresse à la connexion (elle est
 *                      traduite en alias interne) et refuse l'alias technique.
 */
class SuperAdminIdentity
{
    public static function email(): ?string
    {
        $email = config('super_admin.email');

        return is_string($email) && trim($email) !== '' ? trim($email) : null;
    }

    public static function localEmail(): string
    {
        $email = config('super_admin.local_email');

        return is_string($email) && trim($email) !== '' ? trim($email) : 'superadmin@amh.local';
    }

    /**
     * Adresse effective pour les notifications : l'alias technique stocké en
     * base est traduit vers la vraie adresse lue dans .env, afin de ne jamais
     * exposer cette dernière dans la configuration de sauvegarde.
     */
    public static function notificationEmail(?string $email): ?string
    {
        $email = is_string($email) ? trim($email) : '';
        if ($email === '') {
            return null;
        }

        if (strcasecmp($email, self::localEmail()) === 0) {
            return self::email() ?? $email;
        }

        return $email;
    }

    /** Le super admin est identifié par son rôle, jamais par son adresse. */
    public static function is($user): bool
    {
        return $user
            && (string) ($user->role ?? '') === 'super_admin';
    }

    /**
     * Résout l'email saisi pour Auth::attempt().
     *
     * - vraie adresse configurée → adresse technique stockée en base ;
     * - adresse technique        → null (connexion refusée) ;
     * - tout autre email         → inchangé (comptes normaux).
     */
    public static function loginEmail(string $email): ?string
    {
        $email = trim($email);
        $real = self::email();
        $alias = self::localEmail();

        if ($real !== null && strcasecmp($email, $real) === 0) {
            return $alias;
        }

        if (strcasecmp($email, $alias) === 0) {
            return null;
        }

        return $email;
    }
}
