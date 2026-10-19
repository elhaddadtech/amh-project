<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CentreConfiguration extends Model
{
    public const SINGLETON_ID = 1;
    public const DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT = "MCI/CA AL AI 15/2025\nNM ISO/CEI 17020";
    public const DEFAULT_RAPPORT_VERIFICATION_SEMAC_COLOR = '#00843D';

    private const DOCUMENT_FIELD_PREFIXES = [
        'ordre_service' => 'doc_ordre_service',
        'rapport_verification' => 'doc_rapport_verification',
        'rapport_rejet' => 'doc_rapport_rejet',
        'fiche_installation' => 'doc_fiche_installation',
        'fiche_intervention_vai' => 'doc_fiche_intervention_vai',
        'fiche_intervention_vp' => 'doc_fiche_intervention_vp',
        'certificat_installation' => 'doc_certificat_installation',
        'certificat_vp' => 'doc_certificat_vp',
    ];

    protected $fillable = [
        'centre_nom',
        'agrement_numero',
        'agrement_date',
        'marque_identification',
        'ville',
        'adresse',
        'telephone',
        'email',
        'ice',
        'rc',
        'patente',
        'if_fiscal',
        'cnss',
        'doc_ordre_service_reference',
        'doc_ordre_service_version',
        'doc_rapport_verification_reference',
        'doc_rapport_verification_version',
        'doc_rapport_rejet_reference',
        'doc_rapport_rejet_version',
        'doc_fiche_installation_reference',
        'doc_fiche_installation_version',
        'doc_fiche_intervention_vai_reference',
        'doc_fiche_intervention_vai_version',
        'doc_fiche_intervention_vp_reference',
        'doc_fiche_intervention_vp_version',
        'doc_certificat_installation_reference',
        'doc_certificat_installation_version',
        'doc_certificat_installation_titre',
        'doc_certificat_vp_reference',
        'doc_certificat_vp_version',
        'doc_certificat_vp_titre',
        'rapport_verification_semac_enabled',
        'rapport_verification_semac_text',
        'rapport_verification_semac_text_color',
    ];

    /**
     * @return array<string, string|null>
     */
    public static function defaultAttributes(): array
    {
        return [
            'centre_nom' => 'AMH CONTRÔLE',
            'agrement_numero' => 'M.01.36.34.22',
            'agrement_date' => '24/11/2025',
            'marque_identification' => 'A.M.H.C',
            'ville' => 'TANGER',
            'adresse' => 'Z.I GENAYA LOT 435 RDC GZENAYA',
            'telephone' => '08647402',
            'email' => 'amhcontroltanger@gmail.com',
            'ice' => '002616887000015',
            'rc' => '108613',
            'patente' => '52901877',
            'if_fiscal' => '45993444',
            'cnss' => '2806237',
            'doc_ordre_service_reference' => 'EN-VER -02',
            'doc_ordre_service_version' => '06',
            'doc_rapport_verification_reference' => 'EN-VER-01',
            'doc_rapport_verification_version' => '02',
            'doc_rapport_rejet_reference' => 'EN-VER-REJ',
            'doc_rapport_rejet_version' => '01',
            'doc_fiche_installation_reference' => 'EN-VER-14',
            'doc_fiche_installation_version' => '02',
            'doc_fiche_intervention_vai_reference' => 'EN-VER -03',
            'doc_fiche_intervention_vai_version' => '05',
            'doc_fiche_intervention_vp_reference' => 'EN-VER-12',
            'doc_fiche_intervention_vp_version' => '01',
            'doc_certificat_installation_reference' => 'EN-VER-04',
            'doc_certificat_installation_version' => 'V 01',
            'doc_certificat_installation_titre' => "CERTIFICAT D'INSTALLATION DU CHRONOTACHYGRAPHE",
            'doc_certificat_vp_reference' => 'EN-VER-10',
            'doc_certificat_vp_version' => 'V 01',
            'doc_certificat_vp_titre' => 'Vérification périodique des chronotachygraphe',
            'rapport_verification_semac_enabled' => false,
            'rapport_verification_semac_text' => self::DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT,
            'rapport_verification_semac_text_color' => self::DEFAULT_RAPPORT_VERIFICATION_SEMAC_COLOR,
        ];
    }

    public static function normalizeRapportSemacText(?string $value): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $value));
        if ($text === '' || $text === 'AI 15/2025') {
            return self::DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT;
        }

        $singleLine = preg_replace('/\s+/', ' ', $text) ?: $text;
        if (strcasecmp($singleLine, 'MCI/CA AL AI 15/2025 NM ISO/CEI 17020') === 0) {
            return self::DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT;
        }

        return $text;
    }

    public static function normalizeRapportSemacColor(?string $value): string
    {
        $color = trim((string) $value);

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1
            ? strtoupper($color)
            : self::DEFAULT_RAPPORT_VERIFICATION_SEMAC_COLOR;
    }

    private static ?self $currentInstance = null;

    protected static function booted(): void
    {
        static::saved(static fn() => self::clearStaticCache());
        static::deleted(static fn() => self::clearStaticCache());
    }

    public static function clearStaticCache(): void
    {
        self::$currentInstance = null;
    }

    public static function current(): self
    {
        if (self::$currentInstance !== null) {
            return self::$currentInstance;
        }

        return self::$currentInstance = self::query()->firstOrCreate(
            ['id' => self::SINGLETON_ID],
            self::defaultAttributes(),
        );
    }

    public function agrementFull(): string
    {
        return "Agrément d'installation N° {$this->agrement_numero} du {$this->agrement_date}";
    }

    public function agreeParEtat(): string
    {
        return "Agrée par l'état sous le N°{$this->agrement_numero}";
    }

    public function marqueInstallateurLine(): string
    {
        return "Marque d'identification de l'installateur. {$this->marque_identification}";
    }

    public function marqueIdentificationLine(): string
    {
        return "Marque d'identification : {$this->marque_identification}";
    }

    /**
     * @return array{reference: string, version: string}
     */
    public function document(string $key): array
    {
        $prefix = self::DOCUMENT_FIELD_PREFIXES[$key] ?? null;
        if ($prefix === null) {
            return ['reference' => '', 'version' => ''];
        }

        return [
            'reference' => (string) ($this->{$prefix.'_reference'} ?? ''),
            'version' => (string) ($this->{$prefix.'_version'} ?? ''),
        ];
    }

    public function documentReference(string $key, string $fallback = ''): string
    {
        $value = trim($this->document($key)['reference']);

        return $value !== '' ? $value : $fallback;
    }

    public function documentVersion(string $key, string $fallback = ''): string
    {
        $value = trim($this->document($key)['version']);

        return $value !== '' ? $value : $fallback;
    }

    /**
     * @return array<string, mixed>
     */
    public function documentPayload(string $key, array $extra = []): array
    {
        return array_merge($this->document($key), $extra);
    }
}
