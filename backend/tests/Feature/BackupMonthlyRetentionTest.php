<?php

namespace Tests\Feature;

use App\Models\BackupRun;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BackupMonthlyRetentionTest extends TestCase
{
    private array $fichiersTemps = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Base isolée : aucune migration ni écriture dans la base de l'application.
        config(['database.default' => 'backup_test', 'database.connections.backup_test' => [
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
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        foreach ($this->fichiersTemps as $fichier) {
            @unlink($fichier);
        }
        $this->fichiersTemps = [];

        parent::tearDown();
    }

    private function creerRun(string $stubDate, string $status = 'success'): BackupRun
    {
        $fichier = null;
        if ($status === 'success') {
            $fichier = tempnam(sys_get_temp_dir(), 'amh-backup-test-').'.zip';
            file_put_contents($fichier, 'archive-test');
            $this->fichiersTemps[$stubDate.'-'.$status.'-'.count($this->fichiersTemps)] = $fichier;
        }

        return BackupRun::query()->create([
            'trigger' => 'auto',
            'status' => $status,
            'filename' => $fichier !== null ? basename($fichier) : null,
            'started_at' => Carbon::parse($stubDate),
            'finished_at' => Carbon::parse($stubDate),
            'duration_seconds' => 1,
            'metadata' => $fichier !== null ? ['local_path' => $fichier] : null,
        ]);
    }

    public function test_rotation_intra_mois_garde_deux_dernieres(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-20 10:00:00'));

        $oct05 = $this->creerRun('2026-10-05 02:00:00');
        $oct10 = $this->creerRun('2026-10-10 02:00:00');
        $oct20 = $this->creerRun('2026-10-20 02:00:00');

        BackupRun::pruneToLatestSuccessful(BackupRun::RETENTION_PAR_MOIS);

        $this->assertNull(BackupRun::find($oct05->id), 'La plus vieille du mois doit être écrasée.');
        $this->assertFileDoesNotExist($oct05->metadata['local_path']);
        $this->assertNotNull(BackupRun::find($oct10->id));
        $this->assertFileExists($oct10->metadata['local_path']);
        $this->assertNotNull(BackupRun::find($oct20->id));

        // Un 4e run le même mois : le plus ancien encore présent est écrasé.
        $oct21 = $this->creerRun('2026-10-21 02:00:00');
        BackupRun::pruneToLatestSuccessful(BackupRun::RETENTION_PAR_MOIS);

        $this->assertNull(BackupRun::find($oct10->id));
        $this->assertFileDoesNotExist($oct10->metadata['local_path']);
        $this->assertNotNull(BackupRun::find($oct20->id));
        $this->assertFileExists($oct20->metadata['local_path']);
        $this->assertNotNull(BackupRun::find($oct21->id));
        $this->assertSame(2, BackupRun::query()->count(), 'Rotation intra-mois : 2 sauvegardes max.');
    }

    public function test_le_nouveau_mois_necrase_pas_les_archives_du_mois_precedent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-30 22:00:00'));

        $oct20 = $this->creerRun('2026-10-20 02:00:00');
        $oct30 = $this->creerRun('2026-10-30 02:00:00');

        // Passage au 01-11-2026 : novembre démarre sa propre rotation.
        Carbon::setTestNow(Carbon::parse('2026-11-01 03:00:00'));
        $nov01 = $this->creerRun('2026-11-01 03:00:00');
        BackupRun::pruneToLatestSuccessful(BackupRun::RETENTION_PAR_MOIS);

        // Les 2 dernières d'octobre restent : lignes ET fichiers intacts.
        $this->assertNotNull(BackupRun::find($oct20->id), 'Le mois clôturé ne doit jamais être touché.');
        $this->assertNotNull(BackupRun::find($oct30->id));
        $this->assertFileExists($oct20->metadata['local_path']);
        $this->assertFileExists($oct30->metadata['local_path']);
        $this->assertNotNull(BackupRun::find($nov01->id));
        $this->assertSame(3, BackupRun::query()->count());

        // Trois sauvegardes de novembre : la rotation écrase la plus vieille
        // de NOVEMBRE uniquement, jamais octobre.
        $nov02 = $this->creerRun('2026-11-02 03:00:00');
        $nov03 = $this->creerRun('2026-11-03 03:00:00');
        BackupRun::pruneToLatestSuccessful(BackupRun::RETENTION_PAR_MOIS);

        $this->assertNull(BackupRun::find($nov01->id));
        $this->assertFileDoesNotExist($nov01->metadata['local_path']);
        $this->assertNotNull(BackupRun::find($nov02->id));
        $this->assertNotNull(BackupRun::find($nov03->id));
        $this->assertNotNull(BackupRun::find($oct20->id), 'Octobre toujours intact.');
        $this->assertNotNull(BackupRun::find($oct30->id));
        $this->assertFileExists($oct20->metadata['local_path']);
        $this->assertFileExists($oct30->metadata['local_path']);
        $this->assertSame(4, BackupRun::query()->count());
    }

    public function test_frontieres_mois_et_annee_sont_des_separees(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 03:00:00'));

        // Décembre 2025 : même « 12 » que l'année précédente → bucket distinct.
        $dec2025 = $this->creerRun('2025-12-31 23:50:00');
        // Dernière minute d'octobre : bucket octobre même si près de novembre.
        $oct31 = $this->creerRun('2026-10-31 23:59:00');
        $nov01 = $this->creerRun('2026-11-01 00:00:00');
        // Run démarré en novembre 2025 : bucket « 2025-11 » ≠ « 2026-11 ».
        $nov2025 = $this->creerRun('2025-11-15 02:00:00');

        BackupRun::pruneToLatestSuccessful(BackupRun::RETENTION_PAR_MOIS);

        $this->assertNotNull(BackupRun::find($dec2025->id), 'L année précédente n est jamais touchée.');
        $this->assertFileExists($dec2025->metadata['local_path']);
        $this->assertNotNull(BackupRun::find($oct31->id), 'Octobre clôturé est intouchable.');
        $this->assertFileExists($oct31->metadata['local_path']);
        $this->assertNotNull(BackupRun::find($nov2025->id), 'Novembre 2025 n est pas le bucket courant.');
        $this->assertFileExists($nov2025->metadata['local_path']);
        $this->assertNotNull(BackupRun::find($nov01->id), 'Seul run de novembre 2026 → conservé.');
        $this->assertSame(4, BackupRun::query()->count());
    }

    public function test_echecs_et_lignes_running_ne_cassent_pas_la_rotation(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-05 03:00:00'));

        $oct30 = $this->creerRun('2026-10-30 02:00:00');
        $nov01 = $this->creerRun('2026-11-01 03:00:00');
        $echec = $this->creerRun('2026-11-03 03:00:00', 'failed');
        $running = $this->creerRun('2026-11-04 03:00:00', 'running');
        $running->status = 'running';
        $running->save();

        BackupRun::pruneToLatestSuccessful(BackupRun::RETENTION_PAR_MOIS);

        // Les échecs du mois courant sont épurés (aucun fichier produit), les
        // mois clôturés ne sont jamais touchés, et un run en cours est protégé.
        $this->assertNull(BackupRun::find($echec->id));
        $this->assertNotNull(BackupRun::find($running->id), 'Un run running ne doit jamais être supprimé.');
        $this->assertNotNull(BackupRun::find($oct30->id));
        $this->assertFileExists($oct30->metadata['local_path']);
        $this->assertNotNull(BackupRun::find($nov01->id));
    }

    public function test_echec_du_mois_precedent_jamais_epure(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-05 03:00:00'));

        $echecOct = $this->creerRun('2026-10-28 02:00:00', 'failed');
        $nov01 = $this->creerRun('2026-11-01 03:00:00');
        $nov02 = $this->creerRun('2026-11-02 03:00:00');
        $nov03 = $this->creerRun('2026-11-03 03:00:00');

        BackupRun::pruneToLatestSuccessful(BackupRun::RETENTION_PAR_MOIS);

        $this->assertNotNull(BackupRun::find($echecOct->id), 'Rien du mois clôturé n est épuré, même un échec.');
        $this->assertNull(BackupRun::find($nov01->id));
        $this->assertNotNull(BackupRun::find($nov02->id));
        $this->assertNotNull(BackupRun::find($nov03->id));
    }
}
