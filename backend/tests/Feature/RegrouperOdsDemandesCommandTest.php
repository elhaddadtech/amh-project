<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegrouperOdsDemandesCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'regroup_test', 'database.connections.regroup_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);

        Schema::create('vehicules', function (Blueprint $table) {
            $table->id();
            $table->string('immatriculation')->nullable();
        });
        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            $table->string('numero_demande')->unique();
            $table->unsignedInteger('vehicule_id')->nullable();
            $table->dateTime('date_demande')->nullable();
            $table->string('numero_ordre_service');
            $table->string('statut');
            $table->text('wizard_metadata');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('demande_numero_sequences', function (Blueprint $table) {
            $table->unsignedInteger('annee')->primary();
            $table->unsignedInteger('last_num');
            $table->timestamps();
        });
        Schema::create('interventions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('demande_id');
            $table->text('payload');
        });

        DB::table('vehicules')->insert([
            ['id' => 1, 'immatriculation' => '9583-D-40'],
            ['id' => 2, 'immatriculation' => '1111-A-40'],
            ['id' => 3, 'immatriculation' => ' 9583-d-40 '],
        ]);
        $rows = [
            [1, 219, '2026-08-31 09:00:00', 1],
            [2, 220, '2026-09-01 09:00:00', 1],
            [3, 221, '2026-09-01 10:00:00', 2],
            [4, 232, '2026-09-02 09:00:00', 1],
            [5, 233, '2026-09-02 10:00:00', 2],
            [6, 249, '2026-09-02 17:00:00', 3],
            [7, 250, '2026-09-03 09:00:00', 2],
        ];
        foreach ($rows as [$id, $sequence, $date, $vehicle]) {
            DB::table('demandes')->insert([
                'id' => $id, 'numero_demande' => sprintf('%04d/2026', $sequence),
                'vehicule_id' => $vehicle, 'date_demande' => $date,
                'numero_ordre_service' => sprintf('%04d/2026', 1000 + $id),
                'statut' => $id === 6 ? 'brouillon' : 'validee',
                'wizard_metadata' => json_encode(['prestation_codes' => [$id === 6 ? 'vp' : 'vai']]),
                'created_at' => $date, 'updated_at' => $date,
            ]);
        }
        DB::table('interventions')->insert(['demande_id' => 4, 'payload' => '{"technicien":"Ahmed"}']);
        DB::table('demande_numero_sequences')->insert([
            'annee' => 2026, 'last_num' => 250,
            'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-09-03 09:00:00',
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('regroup_test');
        parent::tearDown();
    }

    public function test_it_groups_same_day_and_plate_and_changes_only_numbers(): void
    {
        $before = $this->snapshot();
        $this->runCommand(true)->assertSuccessful();

        $expected = $before;
        foreach ([4 => 222, 5 => 224, 6 => 223, 7 => 225] as $id => $number) {
            $expected['demandes'][$id - 1]['numero_demande'] = sprintf('%04d/2026', $number);
        }
        $this->assertSame($expected, $this->snapshot());
        $this->assertSame(225, DB::table('demande_numero_sequences')->value('last_num'));

        // Une deuxième application conserve le même ordre et les mêmes données.
        $counter = (array) DB::table('demande_numero_sequences')->first();
        $this->runCommand(true)->assertSuccessful();
        $this->assertSame($expected, $this->snapshot());
        $this->assertSame($counter, (array) DB::table('demande_numero_sequences')->first());
    }

    public function test_simulation_preserves_all_data_and_counter(): void
    {
        $before = $this->snapshot();
        $counter = (array) DB::table('demande_numero_sequences')->first();
        $this->runCommand(false)->assertSuccessful();
        $this->assertSame($before, $this->snapshot());
        $this->assertSame($counter, (array) DB::table('demande_numero_sequences')->first());
    }

    public function test_reserved_number_collision_cancels_everything(): void
    {
        DB::table('demandes')->where('id', 7)->update([
            'numero_demande' => '0222/26', 'deleted_at' => '2026-09-04 09:00:00',
        ]);
        $before = $this->snapshot();
        $this->runCommand(true)->assertFailed();
        $this->assertSame($before, $this->snapshot());
        $this->assertSame(250, DB::table('demande_numero_sequences')->value('last_num'));
    }

    public function test_failure_during_final_updates_rolls_back_all_changes(): void
    {
        DB::unprepared("CREATE TRIGGER reject_regroup BEFORE UPDATE ON demandes
            WHEN NEW.id = 6 AND NEW.numero_demande = '0223/2026'
            BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        $before = $this->snapshot();
        $this->runCommand(true)->assertFailed();
        $this->assertSame($before, $this->snapshot());
        $this->assertSame(250, DB::table('demande_numero_sequences')->value('last_num'));
    }

    public function test_invalid_date_and_invalid_request_number_do_not_write(): void
    {
        $before = $this->snapshot();
        $this->artisan('demandes:regroup-ods', ['from' => '31/02/2026', '--execute' => true])->assertFailed();
        $this->assertSame($before, $this->snapshot());

        DB::table('demandes')->where('id', 6)->update(['numero_demande' => 'invalid']);
        $before = $this->snapshot();
        $this->runCommand(true)->assertFailed();
        $this->assertSame($before, $this->snapshot());
    }

    public function test_year_boundary_uses_independent_sequences(): void
    {
        DB::table('demandes')->where('id', 7)->update([
            'numero_demande' => '0100/2027', 'date_demande' => '2027-01-01 09:00:00',
        ]);
        $this->runCommand(true)->assertSuccessful();
        $this->assertSame('0100/2027', DB::table('demandes')->where('id', 7)->value('numero_demande'));
        $this->assertSame(100, DB::table('demande_numero_sequences')->where('annee', 2027)->value('last_num'));
        $this->assertSame(224, DB::table('demande_numero_sequences')->where('annee', 2026)->value('last_num'));
    }

    public function test_missing_plates_are_separate_groups(): void
    {
        DB::table('vehicules')->whereIn('id', [1, 3])->update(['immatriculation' => null]);
        $this->runCommand(true)->assertSuccessful();
        $this->assertSame('0222/2026', DB::table('demandes')->where('id', 4)->value('numero_demande'));
        $this->assertSame('0223/2026', DB::table('demandes')->where('id', 5)->value('numero_demande'));
        $this->assertSame('0224/2026', DB::table('demandes')->where('id', 6)->value('numero_demande'));
    }

    public function test_no_requests_is_a_no_op(): void
    {
        $before = $this->snapshot();
        $this->artisan('demandes:regroup-ods', ['from' => '2028-01-01', '--execute' => true])->assertSuccessful();
        $this->assertSame($before, $this->snapshot());
        $this->assertSame(250, DB::table('demande_numero_sequences')->value('last_num'));
    }

    private function runCommand(bool $execute)
    {
        return $this->artisan('demandes:regroup-ods', ['from' => '01/09/2026', '--execute' => $execute]);
    }

    private function snapshot(): array
    {
        $snapshot = [];
        foreach (['demandes', 'vehicules', 'interventions'] as $table) {
            $snapshot[$table] = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        }

        return $snapshot;
    }
}
