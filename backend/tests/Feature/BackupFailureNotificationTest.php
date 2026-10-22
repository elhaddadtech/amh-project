<?php

namespace Tests\Feature;

use App\Mail\BackupComplete;
use App\Models\BackupRun;
use App\Services\ConfiguredBackupService;
use App\Services\SystemBackupService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BackupFailureNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Base isolée : aucune migration ni écriture dans la base de l'application.
        config(['database.default' => 'backup_mail_test', 'database.connections.backup_mail_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]]);

        Schema::create('backup_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('backup_setting_id')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->string('trigger')->default('manual');
            $table->string('status');
            $table->text('target_disks')->nullable();
            $table->string('filename')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->datetime('started_at');
            $table->datetime('finished_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->text('message')->nullable();
            $table->text('output')->nullable();
            $table->text('metadata')->nullable();
            $table->timestamps();
        });

        Mail::fake();
    }

    private function service(): ConfiguredBackupService
    {
        return new ConfiguredBackupService(app(SystemBackupService::class));
    }

    private function creerRun(string $status = 'success'): BackupRun
    {
        return BackupRun::query()->create([
            'trigger' => 'auto',
            'status' => $status,
            'filename' => $status === 'success' ? 'amh-backup.zip' : null,
            'started_at' => now(),
            'finished_at' => now(),
            'duration_seconds' => 1,
            'message' => $status === 'failed' ? 'Erreur Spatie: ...' : 'Backup termine.',
        ]);
    }

    private function setting(array $attributs = []): \App\Models\BackupSetting
    {
        return (new \App\Models\BackupSetting)->forceFill(array_merge([
            'notification_email' => 'admin@amh.ma',
        ], $attributs));
    }

    public function test_lechec_declenche_un_email_intervention_requise(): void
    {
        $run = $this->creerRun('failed');

        $this->service()->notifyFailure($this->setting(), $run);

        Mail::assertSent(BackupComplete::class, 1);
        Mail::assertSent(BackupComplete::class, function (BackupComplete $mail) {
            return $mail->hasTo('admin@amh.ma')
                && str_contains($mail->envelope()->subject, 'ECHOUEE')
                && str_contains($mail->envelope()->subject, 'intervention manuelle requise');
        });
    }

    public function test_le_succes_est_silencieux_aucun_email(): void
    {
        // Succès direct Spatie.
        $this->service()->notifyFailure($this->setting(), $this->creerRun('success'));
        // Succès obtenu via le moteur AMH après échec Spatie.
        $this->service()->notifyFailure($this->setting(), $this->creerRun('success'));

        Mail::assertNothingSent();
    }

    public function test_aucune_adresse_configuree_aucun_email(): void
    {
        $run = $this->creerRun('failed');

        $this->service()->notifyFailure($this->setting(['notification_email' => null]), $run);

        Mail::assertNothingSent();
    }

    public function test_lechec_est_notifie_meme_apres_un_succes_precedent(): void
    {
        // Sauvegarde d'hier réussie : silencieuse.
        $this->service()->notifyFailure($this->setting(), $this->creerRun('success'));
        // Sauvegarde d'aujourd'hui échouée : email malgré l'historique de succès.
        $this->service()->notifyFailure($this->setting(), $this->creerRun('failed'));

        Mail::assertSent(BackupComplete::class, 1);
    }
}
