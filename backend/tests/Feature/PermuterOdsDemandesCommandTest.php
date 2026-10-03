<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PermuterOdsDemandesCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Base isolée : aucune migration ni écriture dans la base de l'application.
        config(['database.default' => 'ods_test', 'database.connections.ods_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]]);

        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            $table->string('numero_demande')->unique();
            $table->string('numero_ordre_service')->nullable()->unique();
            $table->string('statut');
            $table->text('wizard_metadata');
            $table->timestamps();
            $table->softDeletes();
        });

        foreach (['0456/2026', '0455 /2026', '0457/2026'] as $index => $ods) {
            DB::table('demandes')->insert([
                'id' => $index + 1,
                'numero_demande' => $ods,
                'numero_ordre_service' => sprintf('%04d/2026', $index + 1298),
                'statut' => $index === 0 ? 'brouillon' : 'validee',
                'wizard_metadata' => json_encode(['prestation_codes' => [$index === 0 ? 'vp' : 'vai']]),
                'created_at' => '2026-09-29 08:00:00',
                'updated_at' => '2026-09-29 12:00:00',
            ]);
        }
    }

    protected function tearDown(): void
    {
        DB::purge('ods_test');
        parent::tearDown();
    }

    public function test_it_swaps_only_ods_preserving_every_other_column_and_other_requests(): void
    {
        $before = $this->snapshot();

        $this->artisan('demandes:swap-ods', ['ods1' => '0456/26', 'ods2' => '0455/2026', '--execute' => true])
            ->assertSuccessful();

        $expected = $before;
        $expected[0]['numero_demande'] = $before[1]['numero_demande'];
        $expected[1]['numero_demande'] = $before[0]['numero_demande'];
        $this->assertSame($expected, $this->snapshot());
    }

    public function test_simulation_does_not_write(): void
    {
        $before = $this->snapshot();

        $this->artisan('demandes:swap-ods', ['ods1' => '0456 /26', 'ods2' => '0455/26'])
            ->assertSuccessful();

        $this->assertSame($before, $this->snapshot());
    }

    public function test_invalid_identical_and_missing_numbers_do_not_write(): void
    {
        $before = $this->snapshot();

        foreach ([['invalid', '0455/26'], ['0456/26', '0456/2026'], ['0456/26', '9999/26']] as [$ods1, $ods2]) {
            $this->artisan('demandes:swap-ods', ['ods1' => $ods1, 'ods2' => $ods2, '--execute' => true])
                ->assertFailed();
            $this->assertSame($before, $this->snapshot());
        }
    }

    public function test_ambiguous_numbers_do_not_write(): void
    {
        DB::table('demandes')->where('id', 3)->update(['numero_demande' => '0456/26']);
        $before = $this->snapshot();

        $this->artisan('demandes:swap-ods', ['ods1' => '0456/26', 'ods2' => '0455/26', '--execute' => true])
            ->assertFailed();

        $this->assertSame($before, $this->snapshot());
    }

    public function test_deleted_requests_are_not_modified(): void
    {
        DB::table('demandes')->where('id', 2)->update(['deleted_at' => '2026-09-30 08:00:00']);
        $before = $this->snapshot();

        $this->artisan('demandes:swap-ods', ['ods1' => '0456/26', 'ods2' => '0455/26', '--execute' => true])
            ->assertFailed();

        $this->assertSame($before, $this->snapshot());
    }

    public function test_failed_swap_rolls_back_both_numbers(): void
    {
        DB::unprepared("CREATE TRIGGER reject_swap BEFORE UPDATE ON demandes
            WHEN NEW.id = 1 AND NEW.numero_demande = '0455 /2026'
            BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        $before = $this->snapshot();

        $this->artisan('demandes:swap-ods', ['ods1' => '0456/26', 'ods2' => '0455/26', '--execute' => true])
            ->assertFailed();

        $this->assertSame($before, $this->snapshot());
    }

    private function snapshot(): array
    {
        return DB::table('demandes')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
    }
}
