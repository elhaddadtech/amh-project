<?php

namespace Tests\Feature;

use App\Models\Demande;
use App\Services\DemandeListExportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class ExporterDemandesCommandTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'export_test', 'database.connections.export_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        $this->directory = storage_path('framework/testing/export-'.Str::uuid());
        File::ensureDirectoryExists($this->directory);

        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            $table->string('numero_demande')->unique();
            $table->unsignedInteger('type_demande_id')->nullable();
            $table->unsignedInteger('client_id')->nullable();
            $table->unsignedInteger('vehicule_id')->nullable();
            $table->unsignedInteger('chronotachygraphe_id')->nullable();
            $table->dateTime('date_demande');
            $table->string('numero_certificat')->nullable();
            $table->string('numero_certificat_provisoire')->nullable();
            $table->string('wizard_metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('demande_types', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('libelle');
        });
        foreach (['clients', 'vehicules', 'chronotachygraphes'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->softDeletes();
            });
        }
        Schema::create('interventions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('demande_id');
            $table->date('date_intervention');
        });
        Schema::create('rejets_demande', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('demande_id');
        });
        DB::table('demande_types')->insert(['id' => 1, 'code' => 'autre', 'libelle' => 'Autre']);

        // Plus d'un lot et un ordre ODS opposé à celui des ID.
        $rows = [];
        for ($id = 1; $id <= 505; $id++) {
            $rows[] = $this->requestRow($id, sprintf('%04d/2026', 506 - $id), '2026-09-02 12:00:00');
        }
        $rows[] = $this->requestRow(506, '0800/2026', '2026-08-31 23:59:59');
        $rows[] = $this->requestRow(507, '0801/2026', '2026-10-01 00:00:00');
        $rows[] = array_merge($this->requestRow(508, '0802/2026', '2026-09-02 12:00:00'), [
            'deleted_at' => '2026-09-03 12:00:00',
        ]);
        DB::table('demandes')->insert($rows);
        DB::table('interventions')->insert(['demande_id' => 1, 'date_intervention' => '2026-10-05']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        DB::purge('export_test');
        parent::tearDown();
    }

    public function test_csv_matches_list_order_across_chunks_and_preserves_database(): void
    {
        $before = DB::table('demandes')->orderBy('id')->get()->toJson();
        $path = $this->directory.'/export.csv';
        $this->artisan('demandes:export', [
            '--from' => '01/09/2026', '--to' => '30/09/2026', '--output' => $path,
        ])->assertSuccessful();

        $rows = $this->readCsv($path);
        $this->assertCount(506, $rows);
        $this->assertSame('DATE', $rows[0][0]);
        $this->assertSame('02/09/2026', $rows[1][0]);
        $certificates = array_column(array_slice($rows, 1), 1);
        $this->assertSame(array_map(fn ($id) => sprintf('%04d /26', $id + 1000), range(1, 505)), $certificates);
        $this->assertSame($before, DB::table('demandes')->orderBy('id')->get()->toJson());
    }

    public function test_streamed_excel_uses_the_same_rows_and_order_as_csv(): void
    {
        $service = app(DemandeListExportService::class);
        $query = Demande::query()->whereDate('date_demande', '2026-09-02');
        $csv = $this->directory.'/expected.csv';
        $service->writeFile($query, $csv);

        $response = $service->streamXlsx($query);
        ob_start();
        try {
            $response->sendContent();
            $content = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $xlsx = $this->directory.'/stream.xlsx';
        File::put($xlsx, $content);
        $rows = $this->readXlsx($xlsx);

        $this->assertSame(array_slice($this->readCsv($csv), 1), $rows);
        $this->assertStringContainsString('application/vnd.openxmlformats', $response->headers->get('Content-Type'));
    }

    public function test_certificates_match_display_priority_format_and_asterisk(): void
    {
        DB::table('demandes')->where('id', 1)->update([
            'numero_certificat' => 'CERT-2026-0012 *', 'numero_certificat_provisoire' => 'CERT- 9999 /2026',
        ]);
        DB::table('demandes')->where('id', 2)->update([
            'numero_certificat' => null, 'numero_certificat_provisoire' => 'CERT- 0045 /2026',
        ]);
        DB::table('demandes')->where('id', 3)->update(['numero_certificat' => null]);
        $path = $this->directory.'/certificates.csv';
        app(DemandeListExportService::class)->writeFile(Demande::query()->whereIn('id', [1, 2, 3]), $path);
        $rows = $this->readCsv($path);
        $this->assertSame(['0012 /26 *', '0045 /26', '—'], array_column(array_slice($rows, 1), 1));
    }

    public function test_date_bounds_are_inclusive_and_output_extension_selects_xlsx(): void
    {
        DB::table('demandes')->where('id', 1)->update(['date_demande' => '2026-09-01 00:00:00']);
        DB::table('demandes')->where('id', 2)->update(['date_demande' => '2026-09-30 23:59:59']);
        $path = $this->directory.'/period.xlsx';
        $this->artisan('demandes:export', [
            '--from' => '2026-09-01', '--to' => '2026-09-30', '--output' => $path,
        ])->assertSuccessful();
        $rows = $this->readXlsx($path);
        $this->assertCount(505, $rows);
        $this->assertSame('01/09/2026', $rows[0][0]);
        $this->assertSame('30/09/2026', $rows[1][0]);
    }

    public function test_invalid_parameters_do_not_create_a_file(): void
    {
        $path = $this->directory.'/invalid.csv';
        foreach ([['31/02/2026', '30/09/2026'], ['30/09/2026', '01/09/2026'], ['', '']] as [$from, $to]) {
            $this->artisan('demandes:export', ['--from' => $from, '--to' => $to, '--output' => $path])->assertFailed();
        }
        $this->assertFileDoesNotExist($path);
        $this->artisan('demandes:export', [
            '--from' => '01/09/2026', '--to' => '30/09/2026', '--output' => $this->directory.'/invalid.txt',
        ])->assertFailed();
        $this->assertFileDoesNotExist($this->directory.'/invalid.txt');
    }

    public function test_years_and_numeric_sequences_match_list_order(): void
    {
        DB::table('demandes')->whereNotIn('id', [1, 2, 3])->delete();
        DB::table('demandes')->where('id', 1)->update(['numero_demande' => '0002/2027']);
        DB::table('demandes')->where('id', 2)->update(['numero_demande' => '0009/2026']);
        DB::table('demandes')->where('id', 3)->update(['numero_demande' => '0010/2026']);
        $path = $this->directory.'/years.csv';
        app(DemandeListExportService::class)->writeFile(Demande::query()->whereIn('id', [1, 2, 3]), $path);
        $this->assertSame(['1001 /26', '1003 /26', '1002 /26'], array_column(array_slice($this->readCsv($path), 1), 1));
    }

    public function test_standalone_script_corrects_legacy_export_without_new_service_methods(): void
    {
        require_once base_path('scripts/export-demandes-corrige.php');
        // Ancienne interface uniquement : pas de writeFile(), ni de applyListOrdering().
        $legacy = new class
        {
            private function headers(): array
            {
                return ['DATE', "N D'ORDRE INTERVENTION", 'Type', 'Propriétaire', 'Immatriculation', 'MA', 'Série', 'W', 'L'];
            }

            private function row(Demande $demande): array
            {
                // Anciennes date/priorité certificat erronées ; les autres colonnes sont préservées.
                return ['05/10/2026', '9999 /26', 'VP', 'PROPRIÉTAIRE', '9583-D-40', 'MA001', '000123', '4401', '3361'];
            }
        };
        DB::table('demandes')->where('id', 1)->update(['numero_certificat_provisoire' => 'CERT- 9999 /2026']);
        $before = DB::table('demandes')->orderBy('id')->get()->toJson();
        $exporter = new \AmhStandaloneDemandeExporter($legacy);
        $csv = $this->directory.'/standalone.csv';
        $this->assertSame(505, $exporter->export('01/09/2026', '30/09/2026', $csv));
        $rows = $this->readCsv($csv);
        $this->assertSame(['02/09/2026', '1001 /26', 'VP', 'PROPRIÉTAIRE', '9583-D-40', 'MA001', '000123', '4401', '3361'], $rows[1]);
        $this->assertSame(array_map(fn ($id) => sprintf('%04d /26', $id + 1000), range(1, 505)), array_column(array_slice($rows, 1), 1));

        $xlsx = $this->directory.'/standalone.xlsx';
        $this->assertSame(505, $exporter->export('2026-09-01', '2026-09-30', $xlsx));
        $this->assertSame(array_slice($rows, 1), $this->readXlsx($xlsx));
        $this->assertSame($before, DB::table('demandes')->orderBy('id')->get()->toJson());
    }

    public function test_standalone_script_works_with_installed_export_and_formats_old_certificates(): void
    {
        require_once base_path('scripts/export-demandes-corrige.php');
        $exporter = new \AmhStandaloneDemandeExporter(app(DemandeListExportService::class));
        $path = $this->directory.'/installed-service.csv';
        $this->assertSame(505, $exporter->export('01/09/2026', '30/09/2026', $path));
        $this->assertSame('1001 /26', $this->readCsv($path)[1][1]);
        foreach ([
            'CERT-2026-0012 *' => '0012 /26 *',
            'CERT- 0045 /2026' => '0045 /26',
            '0045 /26' => '0045 /26',
            '' => '—',
        ] as $raw => $expected) {
            $this->assertSame($expected, \AmhStandaloneDemandeExporter::formatCertificate($raw));
        }
    }

    private function requestRow(int $id, string $ods, string $date): array
    {
        return [
            'id' => $id, 'numero_demande' => $ods, 'type_demande_id' => 1,
            'date_demande' => $date, 'numero_certificat' => sprintf('CERT- %04d /2026', $id + 1000),
            'created_at' => $date, 'updated_at' => $date, 'deleted_at' => null,
        ];
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        // BOM UTF-8 attendu pour conserver les accents dans Excel.
        $this->assertSame("\xEF\xBB\xBF", fread($handle, 3));
        $rows = [];
        while (($row = fgetcsv($handle, 0, ';', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    private function readXlsx(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        $rows = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $values = $row->toArray();
                    if (preg_match('#^\d{2}/\d{2}/\d{4}$#', (string) ($values[0] ?? ''))) {
                        $rows[] = $values;
                    }
                }
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }
}
