<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminEmailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        config(['super_admin.email' => 'super.admin.reel@example.test']);
        config(['super_admin.local_email' => 'superadmin@amh.local']);

        DB::purge('sqlite');
        Artisan::call('migrate');

        // Les autres tests de la suite peuvent laisser le filtrage actif en cache.
        AppSetting::clearRuntimeCache();
        AppSetting::setValue(AppSetting::KEY_DEVICE_FILTERING_ENABLED, false);
        AppSetting::setValue(AppSetting::KEY_IP_WHITELISTING_ENABLED, false);
    }

    public function test_real_email_can_login_without_being_stored_in_users(): void
    {
        // La migration historique crée déjà le compte super_admin avec l'alias.
        $user = User::where('role', 'super_admin')->firstOrFail();
        $user->update([
            'email' => config('super_admin.local_email'),
            'password' => Hash::make('password'),
            'active' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'SUPER.ADMIN.REEL@EXAMPLE.TEST',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', $user->email);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => config('super_admin.local_email'),
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'super.admin.reel@example.test',
        ]);
    }

    public function test_local_alias_cannot_be_used_to_login(): void
    {
        $user = User::where('role', 'super_admin')->firstOrFail();
        $user->update([
            'email' => config('super_admin.local_email'),
            'password' => Hash::make('password'),
            'active' => true,
        ]);

        // Même avec le bon mot de passe, l'adresse technique est refusée.
        $this->postJson('/api/login', [
            'email' => config('super_admin.local_email'),
            'password' => 'password',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Identifiants invalides.');

        $this->postJson('/api/login', [
            'email' => strtoupper(config('super_admin.local_email')),
            'password' => 'password',
        ])->assertStatus(422);
    }
}
