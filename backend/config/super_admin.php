<?php

/*
|--------------------------------------------------------------------------
| Identité du super administrateur
|--------------------------------------------------------------------------
|
| L'adresse réelle du super administrateur ne doit pas être stockée dans la
| table `users` (ni embarquée dans le code / le bundle frontend). Elle est
| lue depuis l'environnement LOCAL (backend/.env, non versionné).
|
| Dans la base, le compte super_admin utilise une adresse technique sans
| rapport avec l'adresse réelle : `local_email`. La connexion accepte l'une
| ou l'autre : SuperAdminIdentity::loginEmail() traduit l'adresse réelle en
| adresse technique avant Auth::attempt().
|
*/

return [
    'email' => env('SUPER_ADMIN_EMAIL'),
    'local_email' => env('SUPER_ADMIN_LOCAL_EMAIL', 'superadmin@amh.local'),
];
