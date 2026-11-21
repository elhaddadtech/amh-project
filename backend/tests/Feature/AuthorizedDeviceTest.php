<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AuthorizedDevice;
use App\Models\User;
use App\Models\IpWhitelistEntry;
use App\Support\SystemAccessGate;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Tests\TestCase;

class AuthorizedDeviceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);

        // Isolation : purge la connexion pour repartir d'une base :memory: vierge à chaque test
        DB::purge('sqlite');
        Artisan::call('migrate');

        // Création du Super Admin seedé (adresse technique, pas la vraie adresse)
        $this->superAdmin = User::firstOrCreate(
            ['email' => config('super_admin.local_email')],
            [
                'nom' => 'Super Admin',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'active' => true,
            ]
        );

        // Admin disposant de la permission viewAny sur les utilisateurs
        $this->admin = User::firstOrCreate(
            ['email' => 'admin-test@amh.ma'],
            [
                'nom' => 'Admin Test',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'active' => true,
            ]
        );
    }

    /** @test */
    public function super_admin_can_toggle_device_filtering(): void
    {
        $this->actingAs($this->superAdmin);

        // 1. Activer le filtrage par appareil
        $response = $this->postJson('/api/super-admin/authorized-devices/toggle', [
            'enabled' => true,
        ]);
        $response->assertStatus(200);
        $this->assertTrue(AppSetting::getBool(AppSetting::KEY_DEVICE_FILTERING_ENABLED));
    }

    /** @test */
    public function super_admin_can_create_authorized_device(): void
    {
        $this->actingAs($this->superAdmin);

        // Activer le filtrage
        $this->postJson('/api/super-admin/authorized-devices/toggle', ['enabled' => true]);

        // 2. Créer un appareil en attente
        $deviceUuid = 'test-uuid-' . uniqid();
        $device = AuthorizedDevice::create([
            'device_uuid' => $deviceUuid,
            'device_name' => 'Tablette Test',
            'status' => 'pending',
        ]);

        // 3. Voir la liste
        $response = $this->getJson('/api/super-admin/authorized-devices');
        $response->assertStatus(200)
            ->assertJsonFragment(['device_uuid' => $deviceUuid]);

        // 4. Autoriser l'appareil
        $response = $this->postJson("/api/super-admin/authorized-devices/{$device->id}/authorize");
        $response->assertStatus(200);
        $this->assertEquals('authorized', $device->fresh()->status);
    }

    /** @test */
    public function unknown_device_is_registered_as_pending_when_filtering_enabled(): void
    {
        AppSetting::setValue(AppSetting::KEY_DEVICE_FILTERING_ENABLED, true);

        $uuid = 'fresh-install-' . uniqid();
        // POST /login sans compte valide mais avec UUID : le device.guard doit renvoyer 403
        // et enregistrer l'appareil en attente (avant toute vérification d'identifiants).
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@amh.ma',
            'password' => 'wrong-password',
        ], [
            'X-Device-UUID' => $uuid,
            'X-Device-Name' => 'Tablette atelier',
            'X-Device-Platform' => 'android',
        ]);

        $response->assertStatus(403);
        $device = AuthorizedDevice::where('device_uuid', $uuid)->first();
        $this->assertNotNull($device);
        $this->assertEquals('pending', $device->status);
        $this->assertEquals('android', $device->platform);
    }

    /** @test */
    public function super_admin_is_hidden_from_user_lists(): void
    {
        // On teste le filtrage applicatif des contrôleurs, indépendamment des gardes système/licence.
        $this->withoutMiddleware();
        $this->actingAs($this->admin);

        // 1. Liste des utilisateurs
        $response = $this->getJson('/api/utilisateurs');
        $response->assertStatus(200);
        $emails = collect($response->json('data'))->pluck('email');
        $this->assertNotContains(config('super_admin.local_email'), $emails);

        // 2. Monitoring
        $response = $this->getJson('/api/monitoring/users');
        $response->assertStatus(200);
        $monitoredEmails = collect($response->json('users'))->pluck('email');
        $this->assertNotContains(config('super_admin.local_email'), $monitoredEmails);
    }

    /** @test */
    public function ip_whitelist_integrity_hash_is_verified(): void
    {
        // 1. Créer une entrée via l'API (hash correct généré)
        $this->actingAs($this->superAdmin);
        $ip = '192.168.1.100';
        $response = $this->postJson('/api/super-admin/ip-whitelist', [
            'ip_address' => $ip,
            'label' => 'Test IP',
            'is_active' => true
        ]);
        $response->assertStatus(201);
        $entry = IpWhitelistEntry::where('ip_address', $ip)->first();
        $this->assertNotNull($entry->integrity_hash);

        // 2. Simuler un ajout manuel en base sans hash ou hash faux
        $badIp = '10.0.0.50';
        DB::table('ip_whitelist_entries')->insert([
            'ip_address' => $badIp,
            'label' => 'Bad Manual IP',
            'is_active' => 1,
            'integrity_hash' => 'invalid-hash',
            'created_by' => $this->superAdmin->id,
            'updated_by' => $this->superAdmin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Vérifier via SystemAccessGate (simuler une requête)
        $request = Request::create('/api/user', 'GET');
        $request->server->set('REMOTE_ADDR', $ip);
        
        // Activer le filtrage IP
        AppSetting::setValue(AppSetting::KEY_IP_WHITELISTING_ENABLED, true);

        // L'IP valide doit passer
        $this->assertTrue(SystemAccessGate::isIpAllowed($request));

        // L'IP manuelle invalide doit être rejetée
        $requestBad = Request::create('/api/user', 'GET');
        $requestBad->server->set('REMOTE_ADDR', $badIp);
        $this->assertFalse(SystemAccessGate::isIpAllowed($requestBad));
    }
}
