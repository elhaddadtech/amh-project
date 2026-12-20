<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\DashboardAlertsController;
use App\Http\Controllers\Api\DemandeEnvoiDocumentsController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\StatistiquesController;
use App\Mail\ClientDocumentsMail;
use App\Models\AppSetting;
use App\Models\BackupRun;
use App\Models\Client;
use App\Models\Demande;
use App\Models\DemandeType;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Vehicule;
use App\Services\DemandeEditLockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
use ZipArchive;

class NewFeaturesTest extends TestCase
{
    protected User $admin;
    protected User $superAdmin;
    protected User $signatureUser;
    protected Client $client;
    protected Vehicule $vehicule;
    protected DemandeType $typeVp;
    protected Demande $demande;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        config(['cache.default' => 'array']);
        config(['super_admin.email' => 'super.admin.reel@example.test']);
        config(['super_admin.local_email' => 'superadmin@amh.local']);

        DB::purge('sqlite');
        Artisan::call('migrate');
        Cache::flush();

        AppSetting::clearRuntimeCache();
        AppSetting::setValue(AppSetting::KEY_DEVICE_FILTERING_ENABLED, false);
        AppSetting::setValue(AppSetting::KEY_IP_WHITELISTING_ENABLED, false);

        $this->superAdmin = User::query()->where('role', 'super_admin')->firstOrFail();

        $this->admin = User::query()->create([
            'nom' => 'Admin Test',
            'email' => 'admin.newfeatures@amh.ma',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $this->signatureUser = User::query()->create([
            'nom' => 'Poste Signature',
            'email' => 'signature.newfeatures@amh.ma',
            'password' => Hash::make('password'),
            'role' => 'signature_client',
            'active' => true,
        ]);

        $this->typeVp = DemandeType::query()->create([
            'code' => 'vp',
            'libelle' => 'Verification periodique',
            'actif' => true,
        ]);

        $this->client = Client::query()->create([
            'nom' => 'Client Alpha',
            'telephone' => '0612345678',
            'email' => 'client.alpha@example.test',
            'created_by' => $this->admin->id,
        ]);

        $this->vehicule = Vehicule::query()->create([
            'client_id' => $this->client->id,
            'immatriculation' => '12345-A-1',
            'numero_chassis' => 'CHASSIS-ALPHA-001',
            'marque' => 'Volvo',
            'type_vehicule' => 'Camion',
            'proprietaire' => 'Client Alpha',
            'created_by' => $this->admin->id,
        ]);

        $this->demande = Demande::query()->create([
            'numero_demande' => 'DEM-NEW-001',
            'type_demande_id' => $this->typeVp->id,
            'client_id' => $this->client->id,
            'vehicule_id' => $this->vehicule->id,
            'statut' => 'en_attente_affectation',
            'date_demande' => now(),
            'created_by' => $this->admin->id,
            'wizard_metadata' => ['client_signature_status' => 'a_signer'],
        ]);
        $this->demande->forceFill(['updated_at' => now()->subDays(5)])->saveQuietly();
    }

    private function requestAs(User $user, string $method = 'GET', array $data = []): Request
    {
        $request = Request::create('/api/test', $method, $data);
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    public function test_login_is_throttled_after_three_failed_attempts(): void
    {
        $payload = ['email' => 'unknown.user@example.test', 'password' => 'wrong-password'];

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/login', $payload)->assertStatus(422);
        }

        $this->postJson('/api/login', $payload)->assertStatus(429);
    }

    public function test_global_search_finds_demandes_clients_and_vehicules(): void
    {
        $request = $this->requestAs($this->admin);
        $request->query->set('q', 'alpha');
        $response = app(SearchController::class)->index($request);
        $data = $response->getData(true);

        $this->assertCount(1, $data['demandes']);
        $this->assertSame('DEM-NEW-001', $data['demandes'][0]['numero_demande']);
        $this->assertCount(1, $data['clients']);
        $this->assertCount(1, $data['vehicules']);

        $request2 = $this->requestAs($this->admin);
        $request2->query->set('q', '12345');
        $data2 = app(SearchController::class)->index($request2)->getData(true);
        $this->assertCount(1, $data2['vehicules']);
    }

    public function test_dashboard_alerts_report_blocked_demands_and_missing_signatures(): void
    {
        $data = app(DashboardAlertsController::class)
            ->index($this->requestAs($this->admin))
            ->getData(true);

        $this->assertSame(1, $data['demandes_bloquees']);
        $this->assertSame(1, $data['ods_en_attente']);
        $this->assertSame(1, $data['signatures_manquantes']);
        $this->assertTrue($data['sauvegarde']['alerte']);
    }

    public function test_delay_statistics_return_averages_and_technician_ranking(): void
    {
        $tech = User::query()->create([
            'nom' => 'Tech Un',
            'email' => 'tech.newfeatures@amh.ma',
            'password' => Hash::make('password'),
            'role' => 'installateur',
            'active' => true,
        ]);
        Demande::query()->create([
            'numero_demande' => 'DEM-NEW-002',
            'type_demande_id' => $this->typeVp->id,
            'client_id' => $this->client->id,
            'vehicule_id' => $this->vehicule->id,
            'statut' => 'validee',
            'date_demande' => now()->subDays(4),
            'date_debut_traitement' => now()->subDays(3),
            'date_fin_traitement' => now()->subDays(2),
            'created_by' => $this->admin->id,
            'assigned_to' => $tech->id,
        ]);
        DB::table('demandes')->where('numero_demande', 'DEM-NEW-002')->update([
            'created_at' => now()->subDays(4),
            'updated_at' => now()->subDays(2),
        ]);

        $data = app(StatistiquesController::class)
            ->delais($this->requestAs($this->admin))
            ->getData(true);

        $this->assertNotNull($data['etapes']['total_h']);
        $this->assertGreaterThan(0, $data['etapes']['total_h']);
        $ranking = collect($data['techniciens'])->firstWhere('id', $tech->id);
        $this->assertSame(1, $ranking['validees']);
    }

    public function test_edit_lock_blocks_another_user_and_allows_owner(): void
    {
        $locks = app(DemandeEditLockService::class);
        $other = User::query()->create([
            'nom' => 'Autre Admin',
            'email' => 'other.newfeatures@amh.ma',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $first = $locks->acquire($this->demande, $this->admin);
        $this->assertTrue($first['acquired']);

        $conflict = $locks->acquire($this->demande, $other);
        $this->assertFalse($conflict['acquired']);
        $this->assertNotNull($locks->conflictFor($this->demande, $other));
        $this->assertNull($locks->conflictFor($this->demande, $this->admin));

        $locks->release($this->demande, $this->admin);
        $this->assertTrue($locks->acquire($this->demande, $other)['acquired']);
    }

    public function test_send_documents_by_email_and_whatsapp(): void
    {
        Mail::fake();
        $controller = app(DemandeEnvoiDocumentsController::class);

        $emailRequest = $this->requestAs($this->admin, 'POST', [
            'channel' => 'email',
            'documents' => ['ods'],
        ]);
        $response = $controller->send($emailRequest, $this->demande);
        $this->assertSame(200, $response->getStatusCode());
        Mail::assertSent(ClientDocumentsMail::class, function (ClientDocumentsMail $mail) {
            return str_contains($mail->links['ods'] ?? '', 'signature=');
        });

        $waRequest = $this->requestAs($this->admin, 'POST', [
            'channel' => 'whatsapp',
            'documents' => ['ods', 'rapport_verification'],
        ]);
        $wa = $controller->send($waRequest, $this->demande)->getData(true);
        $this->assertStringStartsWith('https://web.whatsapp.com/send?phone=2126', $wa['whatsapp_url']);
    }

    public function test_audit_journal_records_model_changes(): void
    {
        $this->actingAs($this->admin);
        $this->client->update(['nom' => 'Client Alpha Modifie']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'updated',
            'model_type' => 'Client',
            'model_id' => $this->client->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_signature_reminder_is_sent_to_signature_account(): void
    {
        $this->demande->forceFill(['updated_at' => now()])->saveQuietly();
        Artisan::call('notifications:send-reminders');

        $this->assertTrue(
            UserNotification::query()
                ->where('user_id', $this->signatureUser->id)
                ->where('demande_id', $this->demande->id)
                ->where('type', 'reminder')
                ->where('message', 'like', '%signature%')
                ->exists()
        );
    }

    public function test_guided_restore_test_validates_backup_archive(): void
    {
        $zipPath = storage_path('app/backup-temp/test-restore-'.uniqid().'.zip');
        @mkdir(dirname($zipPath), 0775, true);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('manifest.json', json_encode([
            'created_at' => now()->toIso8601String(),
            'db_connection' => 'sqlite',
        ]));
        $zip->addFromString('database/database.sqlite', 'dump-content');
        $zip->addFromString('storage/app/public/test.txt', 'hello');
        $zip->close();

        $run = BackupRun::query()->create([
            'trigger' => 'manual',
            'status' => 'success',
            'target_disks' => ['backup_local'],
            'filename' => basename($zipPath),
            'started_at' => now(),
            'finished_at' => now(),
            'metadata' => ['local_path' => $zipPath],
        ]);

        $token = $this->superAdmin->createToken('test')->plainTextToken;
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/super-admin/backup-runs/'.$run->id.'/test-restore');

        $response->assertOk()->assertJsonPath('ok', true);
        $labels = array_column($response->json('checks'), 'label');
        $this->assertContains('Manifeste valide', $labels);
        $this->assertContains('Dump base de donnees', $labels);

        @unlink($zipPath);
    }
}
