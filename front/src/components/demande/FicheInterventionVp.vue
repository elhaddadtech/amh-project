<template>
  <div id="fiche-intervention-vp-print-root" class="fiv-root">
    <div v-if="loading" class="flex flex-center q-pa-lg">
      <q-spinner color="primary" size="40px" />
    </div>

    <template v-else-if="p">
      <div class="fiv-sheet fiv-page1">
        <table class="fiv-border fiv-header-grid">
          <tbody>
            <tr>
              <td class="fiv-header-logo">
                <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" class="fiv-header-logo-img" />
              </td>
              <td class="fiv-header-title-col">
                <div class="fiv-header-title-stack">
                  <div class="fiv-header-smq-row">SYSTEME DE MANAGEMENT DE LA QUALITE</div>
                  <div class="fiv-header-main-title-row">FICHE D'INTERVENTION VERIFICATION PERIODIQUE</div>
                </div>
              </td>
              <td class="fiv-header-meta-col">
                <div class="fiv-header-meta-stack">
                  <div class="fiv-header-meta-ref">{{ fivDocReference }}</div>
                  <div class="fiv-header-meta-version">Version : {{ fivDocVersion }}</div>
                  <div class="fiv-header-meta-page" v-html="fivPage1Html" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border fiv-fields-row">
          <tbody>
            <tr>
              <td class="fiv-field-cell"><strong>N° :</strong> <span class="fiv-ul">{{ fieldUl(p.entete?.numero) }}</span></td>
              <td class="fiv-field-cell"><strong>Ordre de service N° :</strong> <span class="fiv-ul">{{ fieldUl(p.entete?.numero_ordre_service) }}</span></td>
              <td class="fiv-field-cell"><strong>Intervenant :</strong> <span class="fiv-ul">{{ fieldUl(p.entete?.intervenant) }}</span></td>
            </tr>
            <tr>
              <td class="fiv-field-cell" colspan="3">
                <strong>Présence de conflit d'intérêt :</strong>
                <span class="fiv-mono">{{ mConflit.oui }} OUI*</span>
                <span class="fiv-mono fiv-ml">{{ mConflit.non }} NON</span>
                <div class="fiv-footnote">*Remplir le formulaire de déclaration de conflit d'intérêt</div>
              </td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border fiv-criteres-table fiv-page1-grow">
          <colgroup>
            <col class="fiv-crit-col-point" />
            <col class="fiv-crit-col-check" />
            <col class="fiv-crit-col-check" />
            <col class="fiv-crit-col-obs" />
          </colgroup>
          <thead>
            <tr><th colspan="4" class="fiv-section-in-table">CRITERES A VERIFIER POUR VERIFICATION PERIODIQUE</th></tr>
            <tr class="fiv-subhead-row">
              <th rowspan="2" class="fiv-th-cell fiv-col-point">Points de Contrôle</th>
              <th colspan="2" class="fiv-th-sub fiv-etat-head">Conforme</th>
              <th rowspan="2" class="fiv-th-cell">Observations</th>
            </tr>
            <tr class="fiv-subhead-row">
              <th class="fiv-th-sub">Oui</th>
              <th class="fiv-th-sub">Non</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, idx) in criteresRows" :key="'c-' + idx" :class="{ 'fiv-alt-row': idx % 2 === 1 }">
              <td class="fiv-td-cell fiv-point-label">{{ row.point_controle }}</td>
              <td class="fiv-td-check">
                <template v-if="row.refus_row">{{ row.refus_checked ? '\u2612' : '\u2610' }}</template>
                <template v-else>{{ marksOuiNon(row.conforme).oui }}</template>
              </td>
              <td class="fiv-td-check">
                <template v-if="row.refus_row">&nbsp;</template>
                <template v-else>{{ marksOuiNon(row.conforme).non }}</template>
              </td>
              <td class="fiv-td-cell">{{ row.observations || '\u00a0' }}</td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border fiv-eq-block">
          <thead>
            <tr><th colspan="4" class="fiv-section-in-table">EQUIPEMENTS UTILISES</th></tr>
          </thead>
          <tbody>
            <tr v-for="(eqRow, ri) in equipementsMatrix" :key="'eq-' + ri">
              <td v-for="(eq, ci) in eqRow" :key="'eqc-' + ri + '-' + ci" class="fiv-eq-cell">
                <template v-if="eq">
                  {{ eq.code }} <span class="fiv-mono">{{ eq.utilise ? '\u2612' : '\u2610' }}</span>
                </template>
              </td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border fiv-vehicule-grid">
          <thead>
            <tr><th colspan="4" class="fiv-section-in-table">IDENTIFICATION VEHICULE</th></tr>
          </thead>
          <tbody>
            <tr>
              <th class="fiv-th-cell">MARQUE</th>
              <td class="fiv-td-val"><span class="fiv-ul">{{ fieldUl(p.vehicule?.marque) }}</span></td>
              <th class="fiv-th-cell">N° CHASSIS</th>
              <td class="fiv-td-val"><span class="fiv-ul">{{ fieldUl(p.vehicule?.numero_chassis) }}</span></td>
            </tr>
            <tr>
              <th class="fiv-th-cell">TYPE</th>
              <td class="fiv-td-val"><span class="fiv-ul">{{ fieldUl(p.vehicule?.type) }}</span></td>
              <th class="fiv-th-cell">KILOMETRAGE</th>
              <td class="fiv-td-val"><span class="fiv-ul">{{ fieldUl(p.vehicule?.kilometrage) }}</span></td>
            </tr>
            <tr>
              <th class="fiv-th-cell">IMMATRICULATION</th>
              <td class="fiv-td-val"><span class="fiv-ul">{{ fieldUl(p.vehicule?.immatriculation) }}</span></td>
              <th class="fiv-th-cell">DATE DE MEC</th>
              <td class="fiv-td-val"><span class="fiv-ul">{{ fieldUl(formatDateFr(p.vehicule?.date_mec)) }}</span></td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border">
          <thead>
            <tr><th colspan="4" class="fiv-section-in-table">CONDITIONS D'ESSAI</th></tr>
            <tr class="fiv-subhead-row">
              <th class="fiv-th-cell fiv-col-crit">Critère</th>
              <th class="fiv-th-sub">Conforme</th>
              <th class="fiv-th-sub">Non Conforme</th>
              <th class="fiv-th-cell">Observation</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, idx) in conditionsRows" :key="'ce-' + idx" :class="{ 'fiv-alt-row': idx % 2 === 1 }">
              <td class="fiv-td-cell">{{ row.libelle }}</td>
              <td class="fiv-td-check">{{ row.conforme_oui ? '\u2612' : '\u2610' }}</td>
              <td class="fiv-td-check">{{ row.conforme_non ? '\u2612' : '\u2610' }}</td>
              <td class="fiv-td-cell"><span class="fiv-ul fiv-ul-fill">{{ fieldUl(row.observations) }}</span></td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border fiv-pneu-grid">
          <tbody>
            <tr>
              <th class="fiv-th-row fiv-pneu-usure-label">PRESSION DES<br>PNEUS</th>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(pneuPression.ag, 'Bar') }}</span></td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(pneuPression.ad, 'Bar') }}</span></td>
              <th class="fiv-th-row fiv-pneu-side-label">G</th>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(pneuPression.arg, 'Bar') }}</span></td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(pneuPression.ard, 'Bar') }}</span></td>
              <th class="fiv-th-row fiv-pneu-side-label">D</th>
            </tr>
            <tr v-for="ui in 4" :key="'us-' + ui" :class="{ 'fiv-alt-row': ui % 2 === 0 }">
              <th v-if="ui === 1" rowspan="4" class="fiv-th-row fiv-pneu-usure-label">USURE DES PNEUS</th>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(pneuUsureRow(ui - 1).ag, 'mm') }}</span></td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(pneuUsureRow(ui - 1).ad, 'mm') }}</span></td>
              <th v-if="ui === 1" rowspan="4" class="fiv-th-row fiv-pneu-side-label">G</th>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(pneuUsureRow(ui - 1).arg, 'mm') }}</span></td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(pneuUsureRow(ui - 1).ard, 'mm') }}</span></td>
              <th v-if="ui === 1" rowspan="4" class="fiv-th-row fiv-pneu-side-label">D</th>
            </tr>
            <tr>
              <td class="fiv-pneu-marque-cell" colspan="7">
                <strong>MARQUE PNEU :</strong> <span class="fiv-ul fiv-ul-lg">{{ fieldUl(pneus.marque) }}</span>
                <span class="fiv-pneu-sep fiv-pneu-sep-wide">|</span>
                <strong>REF :</strong> <span class="fiv-ul fiv-ul-lg">{{ fieldUl(pneus.reference) }}</span>
              </td>
            </tr>
          </tbody>
        </table>

        <div class="fiv-page1-tail">
        <table class="fiv-border fiv-chrono-block page1-chrono">
          <colgroup>
            <col class="fiv-chrono-col" />
            <col class="fiv-chrono-col" />
            <col class="fiv-chrono-col" />
          </colgroup>
          <thead>
            <tr><th colspan="3" class="fiv-section-in-table">IDENTIFICATION DU CHRONOTACHYGRAPHE</th></tr>
          </thead>
          <tbody>
            <tr>
              <td class="fiv-td-cell"><strong>MARQUE :</strong> <span class="fiv-ul">{{ fieldUl(p.chronotachygraphe?.marque) }}</span></td>
              <td class="fiv-td-cell"><strong>TYPE/MODÈLE :</strong> <span class="fiv-ul">{{ fieldUl(p.chronotachygraphe?.type) }}</span></td>
              <td class="fiv-td-cell"><strong>V.MAX :</strong> <span class="fiv-ul">{{ fieldUl(chronoVmaxRaw) }}</span> km/h</td>
            </tr>
            <tr>
              <td class="fiv-td-cell"><strong>N° SERIE :</strong> <span class="fiv-ul">{{ fieldUl(p.chronotachygraphe?.numero_serie) }}</span></td>
              <td class="fiv-td-cell" colspan="2"><strong>ANNEE de fabrication :</strong> <span class="fiv-ul">{{ fieldUl(p.chronotachygraphe?.annee_fabrication) }}</span></td>
            </tr>
            <tr>
              <td class="fiv-td-cell">
                <strong>VOLTAGE :</strong>
                <span class="fiv-mono">{{ chronoVoltage12 }} 12V</span>
                <span class="fiv-mono fiv-ml">{{ chronoVoltage24 }} 24V</span>
              </td>
              <th class="fiv-th-cell fiv-chrono-label">N° HOMO/MA</th>
              <td class="fiv-td-val"><span class="fiv-ul fiv-ul-lg">{{ fieldUl(p.chronotachygraphe?.numero_homologation) }}</span></td>
            </tr>
            <tr>
              <th class="fiv-th-cell fiv-chrono-label">MESURE TEMPERATURE (°C)</th>
              <td class="fiv-td-val" colspan="2"><span class="fiv-ul fiv-ul-md">{{ fieldUl(p.temperature_controle) }}</span></td>
            </tr>
          </tbody>
        </table>
        </div>
      </div>

      <div class="fiv-sheet fiv-page2 fiv-page-break">
        <table class="fiv-border fiv-header-grid">
          <tbody>
            <tr>
              <td class="fiv-header-logo">
                <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" class="fiv-header-logo-img" />
              </td>
              <td class="fiv-header-title-col">
                <div class="fiv-header-title-stack">
                  <div class="fiv-header-smq-row">SYSTEME DE MANAGEMENT DE LA QUALITE</div>
                  <div class="fiv-header-main-title-row">FICHE D'INTERVENTION VERIFICATION PERIODIQUE</div>
                </div>
              </td>
              <td class="fiv-header-meta-col">
                <div class="fiv-header-meta-stack">
                  <div class="fiv-header-meta-ref">{{ fivDocReference }}</div>
                  <div class="fiv-header-meta-version">Version : {{ fivDocVersion }}</div>
                  <div class="fiv-header-meta-page" v-html="fivPage2Html" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border fiv-compat-table">
          <colgroup>
            <col class="fiv-compat-col-label" />
            <col class="fiv-compat-col-check" />
            <col class="fiv-compat-col-check" />
          </colgroup>
          <tbody>
            <tr>
              <td class="fiv-td-cell fiv-accred-label">Inspection sous accréditation</td>
              <td class="fiv-td-check"><span class="fiv-mono">{{ mAccred.oui }}</span> Oui</td>
              <td class="fiv-td-check"><span class="fiv-mono">{{ mAccred.non }}</span> Non</td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border fiv-disk-table page2-disk">
          <colgroup>
            <col class="fiv-disk-col-ctrl" span="5" />
            <col class="fiv-disk-col-valeur" />
            <col class="fiv-disk-col-ecart" />
            <col class="fiv-disk-col-mid" />
            <col class="fiv-disk-col-last" />
          </colgroup>
          <thead>
            <tr><th colspan="9" class="fiv-section-in-table fiv-disk-title">CONTROLE DE DISQUE</th></tr>
            <tr>
              <td colspan="3" class="fiv-km-cell"><strong>Kilométrage avant le cycle (km)</strong></td>
              <td class="fiv-km-cell fiv-km-val"><span class="fiv-ul fiv-ul-md">{{ fieldUl(cd?.kilometrage_avant) }}</span></td>
              <td colspan="3" class="fiv-km-cell"><strong>Kilométrage après le cycle (km)</strong></td>
              <td colspan="2" class="fiv-km-cell fiv-km-val"><span class="fiv-ul fiv-ul-md">{{ fieldUl(cd?.kilometrage_apres) }}</span></td>
            </tr>
            <tr class="fiv-subhead-row">
              <th colspan="5" rowspan="2" class="fiv-th-cell">CONTROLE</th>
              <th rowspan="2" class="fiv-th-cell">VALEUR (s/jr)</th>
              <th rowspan="2" class="fiv-th-cell">ECART</th>
              <th colspan="2" class="fiv-th-sub fiv-etat-head">CONFORMITE</th>
            </tr>
            <tr class="fiv-subhead-row">
              <th class="fiv-th-sub">OUI</th>
              <th class="fiv-th-sub">NON</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <th colspan="5" class="fiv-th-row">Dérive d'horloge (s)</th>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUl(horlogeValeurAffichee) }}</span></td>
              <td :class="horlogeEcartCellClass"><span class="fiv-ul">{{ fieldUl(h?.ecart) }}</span></td>
              <td class="fiv-td-check">{{ mHorloge.oui }}</td>
              <td class="fiv-td-check">{{ mHorloge.non }}</td>
            </tr>
            <tr>
              <th colspan="5" class="fiv-th-row">Distance (km)</th>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUl(dist?.valeur) }}</span></td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUl(dist?.ecart) }}</span></td>
              <td class="fiv-td-check">{{ mDist.oui }}</td>
              <td class="fiv-td-check">{{ mDist.non }}</td>
            </tr>
            <tr class="fiv-subhead-row">
              <th colspan="3" class="fiv-th-sub fiv-etat-head">Vitesse (Km/h)</th>
              <th class="fiv-th-sub">Durée (min)</th>
              <th class="fiv-th-sub">Activité</th>
              <th colspan="4" class="fiv-disk-grey">&nbsp;</th>
            </tr>
            <tr v-for="(row, idx) in activityRows" :key="'act-' + idx" :class="{ 'fiv-alt-row': idx % 2 === 1 }">
              <template v-if="speedDisplay(row).mode === 'simple'">
                <td colspan="3" class="fiv-td-mid"><span :class="speedCellClass(speedDisplay(row).value, row)">{{ speedDisplay(row).value }}</span></td>
              </template>
              <template v-else>
                <td class="fiv-td-mid"><span :class="speedCellClass(speedDisplay(row).values[0], row)">{{ speedDisplay(row).values[0] || '\u00a0' }}</span></td>
                <td class="fiv-td-mid"><span :class="speedCellClass(speedDisplay(row).values[1], row)">{{ speedDisplay(row).values[1] || '\u00a0' }}</span></td>
                <td class="fiv-td-mid"><span :class="speedCellClass(speedDisplay(row).values[2], row)">{{ speedDisplay(row).values[2] || '\u00a0' }}</span></td>
              </template>
              <td class="fiv-td-mid">{{ row.duree_min ?? '3' }}</td>
              <td class="fiv-td-mid">{{ activiteFicheLabel(row) }}</td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(row.valeur_mesuree, 'km/h') }}</span></td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ activityEcartDisplay(row.ecart) }}</span></td>
              <td class="fiv-td-check">{{ marksOuiNon(row.conforme).oui }}</td>
              <td class="fiv-td-check">{{ marksOuiNon(row.conforme).non }}</td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border">
          <thead>
            <tr><th colspan="4" class="fiv-section-in-table">MESURE DE LA CIRCONFERENCE EFFECTIVE</th></tr>
          </thead>
          <tbody>
            <tr>
              <td class="fiv-td-cell">Si L ≥ 2400</td>
              <td class="fiv-td-cell" colspan="2">La mesure se fait sur Banc à rouleau</td>
              <td class="fiv-td-cell"><strong>L (mm) :</strong> <span class="fiv-ul">{{ fieldUl(circ.l) }}</span></td>
            </tr>
            <tr>
              <td class="fiv-td-cell">Si L &lt; 2400</td>
              <td class="fiv-td-cell" colspan="3">Mesurer L sur piste : (Ld + Lg) / 2</td>
            </tr>
            <tr>
              <td class="fiv-td-cell"><strong>Ld :</strong> <span class="fiv-ul">{{ fieldUl(circ.ld) }}</span></td>
              <td class="fiv-td-cell"><strong>Lg :</strong> <span class="fiv-ul">{{ fieldUl(circ.lg) }}</span></td>
              <td class="fiv-td-cell" colspan="2"><strong>Lm (mm) :</strong> <span class="fiv-ul">{{ fieldUl(circ.lm) }}</span></td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border">
          <thead>
            <tr><th colspan="3" class="fiv-section-in-table">ANCIENNES PARAMETRES D'INSTALLATION</th></tr>
          </thead>
          <tbody>
            <tr>
              <td class="fiv-td-cell"><strong>W (imp/km) :</strong> <span class="fiv-ul">{{ fieldUl(anc.w) }}</span></td>
              <td class="fiv-td-cell"><strong>k (imp/km) :</strong> <span class="fiv-ul">{{ fieldUl(anc.k) }}</span></td>
              <td class="fiv-td-cell"><strong>L (mm) :</strong> <span class="fiv-ul">{{ fieldUl(anc.l) }}</span></td>
            </tr>
          </tbody>
        </table>

        <table class="fiv-border fiv-test1000">
          <thead>
            <tr>
              <th colspan="5" class="fiv-section-in-table">
                TEST 1000 m (Sur banc à rouleaux à une vitesse de 50 km/h (±5 km/h))
              </th>
            </tr>
            <tr class="fiv-subhead-row">
              <th rowspan="2" class="fiv-th-cell">Vitesse Banc</th>
              <th rowspan="2" class="fiv-th-cell">Vitesse Chrono</th>
              <th rowspan="2" class="fiv-th-cell">Ecart</th>
              <th colspan="2" class="fiv-th-sub fiv-etat-head">Conformité</th>
            </tr>
            <tr class="fiv-subhead-row">
              <th class="fiv-th-sub">Oui</th>
              <th class="fiv-th-sub">Non</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(t1000.vitesse_banc_kmh, 'km/h') }}</span></td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(t1000.vitesse_chrono_kmh, 'km/h') }}</span></td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(t1000.ecart_vitesse_kmh, 'km/h') }}</span></td>
              <td class="fiv-td-check">{{ mTest1000.oui }}</td>
              <td class="fiv-td-check">{{ mTest1000.non }}</td>
            </tr>
            <tr class="fiv-subhead-row">
              <th class="fiv-th-sub">Distance Banc</th>
              <th class="fiv-th-sub">Distance Chrono</th>
              <th class="fiv-th-sub">Ecart</th>
              <th class="fiv-th-sub">Oui</th>
              <th class="fiv-th-sub">Non</th>
            </tr>
            <tr>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(t1000.distance_banc_m, 'm') }}</span></td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(t1000.distance_chrono_m, 'm') }}</span></td>
              <td class="fiv-td-mid"><span class="fiv-ul">{{ fieldUlUnit(t1000.ecart_pct, '%') }}</span></td>
              <td class="fiv-td-check">{{ mTest1000Dist.oui }}</td>
              <td class="fiv-td-check">{{ mTest1000Dist.non }}</td>
            </tr>
          </tbody>
        </table>

        <div class="fiv-page2-tail">
        <table class="fiv-border fiv-validation-table fiv-page2-last page2-validation">
          <colgroup>
            <col class="fiv-validation-col-label" />
            <col />
          </colgroup>
          <thead>
            <tr><th colspan="2" class="fiv-section-in-table">VALIDATION</th></tr>
          </thead>
          <tbody>
            <tr>
              <th class="fiv-th-cell fiv-validation-label">Vérificateur</th>
              <td class="fiv-td-val"><span class="fiv-ul fiv-ul-lg">{{ fieldUl(p.validation?.visa_verificateur_nom) }}</span></td>
            </tr>
            <tr>
              <th class="fiv-th-cell fiv-validation-label">DATE</th>
              <td class="fiv-td-val"><span class="fiv-ul fiv-ul-md">{{ fieldUl(formatDateFr(p.validation?.visa_verificateur_date)) }}</span></td>
            </tr>
            <tr>
              <th class="fiv-th-cell fiv-validation-label">SIGNATURE</th>
              <td class="fiv-td-val fiv-sig-cell">
                <div v-if="p.validation?.visa_verificateur_signature" class="fiv-sig-slot">
                  <SignatureImg
                    :src="p.validation.visa_verificateur_signature"
                    class="fiv-sig-img amh-report-signature-img"
                  />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import http from '../../api/http'
import { fetchDemandeReportDataCached, getCachedDemandeReportData, invalidateDemandeReportDataCache } from '../../utils/demandeReportDataCache'
import { useNotificationStore } from '../../stores/notification'
import { useDemandeStore } from '../../stores/demande'
import { formatDateFr } from '../../utils/demandeListDisplay'
import { formatDecimalField, formatSignedDecimalField } from '../../utils/decimalInput'
import { pneuUsureFicheRow } from '../../utils/usurePneus'
import { normalizeChronoVoltageLabel } from '../../utils/chronoVoltage'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../../utils/centreAssets'
import SignatureImg from '../ui/SignatureImg.vue'

const props = defineProps({
  demandeId: { type: [String, Number], required: true },
  refreshKey: { type: [Number, String], default: 0 },
})

const notify = useNotificationStore()
const demandeStore = useDemandeStore()
const loading = ref(false)
const p = ref(null)

function marksOuiNon(conforme) {
  if (conforme === true) return { oui: '\u2612', non: '\u2610' }
  if (conforme === false) return { oui: '\u2610', non: '\u2612' }
  return { oui: '\u2610', non: '\u2610' }
}

const cd = computed(() => p.value?.controle_disque ?? {})
const h = computed(() => cd.value.horloge ?? {})
const dist = computed(() => cd.value.distance ?? {})
const circ = computed(() => p.value?.circonference ?? {})
const anc = computed(() => p.value?.anciens_parametres ?? {})
const t1000 = computed(() => p.value?.test_1000m ?? {})
const pneus = computed(() => p.value?.pneus ?? {})

const mHorloge = computed(() => marksOuiNon(h.value.conforme))
const mDist = computed(() => marksOuiNon(dist.value.conforme))
const mTest1000 = computed(() => marksOuiNon(t1000.value.conforme_vitesse ?? null))
const mTest1000Dist = computed(() => marksOuiNon(t1000.value.conforme_distance ?? null))

const horlogeValeurAffichee = computed(() => {
  const v = h.value?.valeur
  if (v !== null && v !== undefined && v !== '') return v
  return '2min/jr'
})

const horlogeEcartCellClass = computed(() => {
  const e = h.value?.ecart
  const empty = e === null || e === undefined || e === ''
  return empty ? 'fiv-td-mid fiv-disk-ecart-black' : 'fiv-td-mid'
})

const mConflit = computed(() => {
  const v = p.value?.entete?.conflit_interet
  if (v === true) return { oui: '\u2612', non: '\u2610' }
  if (v === false) return { oui: '\u2610', non: '\u2612' }
  return { oui: '\u2610', non: '\u2610' }
})

const mAccred = computed(() => {
  const v = p.value?.inspection_sous_accreditation
  if (v === true) return { oui: '\u2612', non: '\u2610' }
  if (v === false) return { oui: '\u2610', non: '\u2612' }
  return { oui: '\u2610', non: '\u2610' }
})

const criteresRows = computed(() => {
  const raw = Array.isArray(p.value?.criteres_vp) ? p.value.criteres_vp : []
  return raw.length ? raw : [{ point_controle: '—', conforme: null, observations: null, refus_row: false, refus_checked: false }]
})

const conditionsRows = computed(() => {
  const raw = Array.isArray(p.value?.conditions_essai) ? p.value.conditions_essai : []
  return raw.length ? raw : [{ libelle: '—', conforme_oui: false, conforme_non: false, observations: null }]
})

const equipementsMatrix = computed(() => {
  const matrix = p.value?.equipements_matrix
  if (Array.isArray(matrix) && matrix.length) return matrix
  const layout = [[1, 5, 8, 11], [2, 6, 9, 12], [3, 7, 10, 13], [4, null, null, null]]
  const byCode = {}
  for (const eq of Array.isArray(p.value?.equipements) ? p.value.equipements : []) {
    byCode[eq.code] = eq
  }
  return layout.map((nums) =>
    nums.map((n) => {
      if (n == null) return null
      const code = `AMH:${String(n).padStart(3, '0')}`
      return byCode[code] ?? { code, utilise: false }
    })
  )
})

const activityRows = computed(() => {
  const raw = Array.isArray(cd.value.tests_activite) ? cd.value.tests_activite : []
  return raw.length ? raw : [{ vitesse_simple: '—', vitesse_cols: {}, duree_min: 3, activite: '—', valeur_mesuree: null, ecart: null, conforme: null }]
})

const pneuPression = computed(() => {
  const pr = pneus.value.pression ?? {}
  return { ag: pr.ag ?? null, ad: pr.ad ?? null, arg: pr.arg ?? null, ard: pr.ard ?? null }
})

function pneuUsureRow(rowIdx) {
  return pneuUsureFicheRow(pneus.value.usure, rowIdx)
}

const chronoVmaxRaw = computed(() => {
  const v = p.value?.chronotachygraphe?.v_max
  if (v === null || v === undefined || v === '') return null
  return String(v)
})

const SPEED_TRIPLE_BY_SIMPLE = {
  70: ['70', '80', '100'],
  100: ['100', '120', '160'],
}
const SPEED_TRIPLE_FIRST_ROW = ['125', '140', '180']

function speedCellClass(speed, row) {
  const s = speed == null || speed === '' ? '' : String(speed)
  if (!s) return ''
  const traitee = row?.vitesse_traitee != null && row.vitesse_traitee !== '' ? String(row.vitesse_traitee) : null
  if (!traitee) return ''
  return s === traitee ? 'fiv-speed-treated' : ''
}

function speedDisplay(row) {
  const simple = row?.vitesse_simple != null && row?.vitesse_simple !== '' ? String(row.vitesse_simple) : null
  if (simple && SPEED_TRIPLE_BY_SIMPLE[simple]) return { mode: 'triple', values: SPEED_TRIPLE_BY_SIMPLE[simple] }
  if (simple) return { mode: 'simple', value: simple }
  const cols = row?.vitesse_cols || {}
  const values = [cols['0'] ?? cols[0] ?? '', cols['1'] ?? cols[1] ?? '', cols['2'] ?? cols[2] ?? ''].map((v) => (v == null ? '' : String(v)))
  if (values[0] && !values[1] && !values[2]) return { mode: 'triple', values: SPEED_TRIPLE_FIRST_ROW }
  return { mode: 'triple', values }
}

function activiteFicheLabel(row) {
  const a = String(row?.activite ?? '').trim()
  if (!a || a === '—') return '\u00a0'
  if (/^repos$/i.test(a) || a.startsWith('Repos')) return 'Repos'
  return 'Conduite'
}

function fieldUl(v) {
  if (v === null || v === undefined || v === '' || v === '—') return '\u00a0'
  const s = formatDecimalField(v)
  return s !== '' ? s : String(v)
}

function fieldUlUnit(v, unit) {
  if (v === null || v === undefined || v === '' || v === '—') return '\u00a0'
  const s = formatDecimalField(v)
  return `${s !== '' ? s : String(v)} ${unit}`
}

function activityEcartDisplay(v) {
  if (v === null || v === undefined || v === '') return '\u00a0'
  const s = formatSignedDecimalField(v)
  return s ? `${s} km/h` : '\u00a0'
}

const fivDocReference = computed(() => {
  const d = p.value?.document
  return String(d?.reference ?? 'EN-VER-12').trim() || 'EN-VER-12'
})
const fivDocVersion = computed(() => {
  const d = p.value?.document
  return String(d?.version ?? '01').trim() || '01'
})
function fivPageHtml(n, total = 2) {
  return `Page ${n} sur ${total}`.replace(/(\d+)/g, '<strong>$1</strong>')
}
const fivPage1Html = computed(() => fivPageHtml(1))
const fivPage2Html = computed(() => fivPageHtml(2))

const chronoVoltageLabel = computed(() => normalizeChronoVoltageLabel(p.value?.chronotachygraphe?.voltage))
const chronoVoltage12 = computed(() => (chronoVoltageLabel.value === '12V' ? '\u2612' : '\u2610'))
const chronoVoltage24 = computed(() => (chronoVoltageLabel.value === '24V' ? '\u2612' : '\u2610'))

async function load() {
  const id = props.demandeId
  if (id === undefined || id === null || id === '') return
  const stored = demandeStore.getDemandeDocument(id, 'fiche-intervention-vp')
  if (stored != null) {
    p.value = stored
    loading.value = false
    return
  }
  const url = `/demandes/${id}/fiche-intervention-vp`
  const seed = getCachedDemandeReportData(url)
  if (seed != null) {
    p.value = seed
    loading.value = false
  } else if (p.value == null) {
    loading.value = true
  }
  try {
    invalidateDemandeReportDataCache(url)
    const data = await fetchDemandeReportDataCached(http, `${url}?_=${Date.now()}`)
    p.value = data
  } catch (e) {
    if (seed == null && p.value == null) notify.error(e?.response?.data?.message || 'Impossible de charger la fiche d’intervention VP.')
  } finally {
    loading.value = false
  }
}

watch(() => [props.demandeId, props.refreshKey], () => load(), { immediate: true })
</script>

<style scoped lang="scss">
.fiv-root {
  --fiv-fs-body: 9pt;
  --fiv-fs-small: 8.5pt;
  --fiv-fs-title: 12pt;
  --fiv-fs-meta: 8.5pt;
  --fiv-fs-check: 8.5pt;
  --fiv-pad-cell: 2px 3px;
  --fiv-pad-sheet: 6mm 8mm;
  --fiv-border: 1px solid #222;
  --fiv-sec-bg: #d9d9d9;
  --fiv-sub-bg: #ececec;
  --fiv-alt-bg: #f7f7f7;

  font-family: Calibri, "Segoe UI", Arial, Helvetica, sans-serif;
  font-size: var(--fiv-fs-body);
  line-height: 1.1;
  color: #000;
  width: 100%;
}

.fiv-sheet {
  width: min(100%, 210mm);
  max-width: 210mm;
  height: 297mm;
  min-height: 297mm;
  overflow: hidden;
  margin: 0 auto 12px;
  padding: var(--fiv-pad-sheet);
  box-sizing: border-box;
  background: #fff;
  border: 1px solid #ccc;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
}

.fiv-page1,
.fiv-page2 {
  display: flex;
  flex-direction: column;
}

.fiv-page1-grow {
  flex: 1 1 auto;
}

.fiv-page1-tail {
  flex: 1 1 auto;
  display: flex;
  flex-direction: column;
  min-height: 0;
}

.fiv-page1-tail .fiv-chrono-block {
  flex: 1 1 auto;
  height: 100%;
}

.fiv-page1-tail .fiv-chrono-block tbody tr:last-child td,
.fiv-page1-tail .fiv-chrono-block tbody tr:last-child th {
  padding-top: 6px;
  padding-bottom: 6px;
}

.fiv-page2 .fiv-disk-table {
  flex: 0 0 auto;
}

.fiv-page2-tail {
  flex: 1 1 auto;
  display: flex;
  flex-direction: column;
  min-height: 0;
}

.fiv-page2-tail .fiv-validation-table {
  flex: 0 0 auto;
  height: auto;
}

.fiv-page2-tail .fiv-sig-cell {
  min-height: 56px;
  max-height: 72px;
  height: auto;
}

.fiv-page-break {
  page-break-before: always;
  break-before: page;
}

.fiv-border {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  margin-top: 3px;
}

.fiv-border th,
.fiv-border td {
  border: var(--fiv-border);
  vertical-align: middle;
  padding: var(--fiv-pad-cell);
  font-size: var(--fiv-fs-small);
}

.fiv-header-logo {
  width: 34%;
  vertical-align: middle !important;
  text-align: center;
  line-height: 0;
  padding: 1mm 3mm;
}

.fiv-header-logo-img {
  display: block;
  margin: 0 auto;
  width: 48mm;
  max-width: 94%;
  height: auto;
  max-height: 22mm;
  object-fit: contain;
}

.fiv-header-title-col { width: 46%; padding: 0; vertical-align: top !important; }
.fiv-header-meta-col { width: 20%; padding: 0; vertical-align: top !important; }
.fiv-header-title-stack, .fiv-header-meta-stack { width: 100%; text-align: center; }

.fiv-header-smq-row,
.fiv-header-meta-ref {
  font-size: var(--fiv-fs-meta);
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  padding: 3px 4px;
  border-bottom: 0.5pt solid #000;
}

.fiv-header-main-title-row {
  font-family: Calibri, "Segoe UI", Arial, Helvetica, sans-serif;
  font-size: var(--fiv-fs-title);
  font-weight: 700;
  text-transform: uppercase;
  padding: 5px 4px 6px;
  line-height: 1.1;
}

.fiv-header-meta-version,
.fiv-header-meta-page {
  text-align: center;
  font-size: var(--fiv-fs-meta);
  font-weight: 700;
  padding: 3px 3px;
}

.fiv-header-meta-version { border-bottom: 0.5pt solid #000; }

.fiv-field-cell { width: 33.33%; }
.fiv-footnote {
  font-family: "Trebuchet MS", Arial, Helvetica, sans-serif;
  font-size: 10pt;
  font-weight: 700;
  text-align: center;
  margin-top: 2px;
}

.fiv-section-in-table {
  background: var(--fiv-sec-bg);
  font-weight: 700;
  text-align: center;
  text-transform: uppercase;
  padding: 2px 6px;
}

.fiv-subhead-row th {
  background: var(--fiv-sub-bg);
  font-weight: 700;
  text-align: center;
}

.fiv-th-cell { background: var(--fiv-sub-bg); font-weight: 700; text-align: left; }
.fiv-th-sub { background: var(--fiv-sub-bg); font-weight: 700; text-align: center; }

.fiv-criteres-table col.fiv-crit-col-point {
  width: 48%;
}

.fiv-criteres-table col.fiv-crit-col-check {
  width: 10%;
}

.fiv-criteres-table .fiv-col-point {
  white-space: nowrap;
}

.fiv-criteres-table .fiv-point-label {
  font-size: 8.2pt;
}

.fiv-page1 .fiv-criteres-table tbody td,
.fiv-page1 .fiv-criteres-table tbody th {
  padding-top: 2.5px;
  padding-bottom: 2.5px;
}

.fiv-page2 .fiv-disk-table td,
.fiv-page2 .fiv-disk-table th {
  padding-top: 2px;
  padding-bottom: 2px;
}

.fiv-etat-head {
  text-align: center;
}

.fiv-vehicule-grid th:nth-child(1),
.fiv-vehicule-grid td:nth-child(1),
.fiv-vehicule-grid th:nth-child(3),
.fiv-vehicule-grid td:nth-child(3) {
  width: 18%;
}

.fiv-vehicule-grid th:nth-child(2),
.fiv-vehicule-grid td:nth-child(2),
.fiv-vehicule-grid th:nth-child(4),
.fiv-vehicule-grid td:nth-child(4) {
  width: 32%;
}

.fiv-alt-row td,
.fiv-alt-row th.fiv-th-row { background: var(--fiv-alt-bg); }

.fiv-td-check { text-align: center; width: 8%; font-size: var(--fiv-fs-check); }
.fiv-td-mid { text-align: center; }
.fiv-ul {
  display: inline-block;
  min-width: 32px;
  vertical-align: baseline;
  padding: 0 2px;
}
.fiv-ul-md { min-width: 48px; }
.fiv-ul-lg { min-width: 90px; }
.fiv-ul-fill { min-width: 60%; }

.fiv-mono { font-family: Calibri, "Segoe UI", Arial, Helvetica, sans-serif; font-size: var(--fiv-fs-check); }
.fiv-ml { margin-left: 6px; }

.fiv-eq-cell { text-align: center; width: 25%; }

.fiv-th-row {
  font-weight: 700;
  text-align: left;
  background: var(--fiv-alt-bg);
}

.fiv-chrono-block col.fiv-chrono-col { width: 33.33%; }
.fiv-chrono-block .fiv-td-cell,
.fiv-chrono-block .fiv-td-val { text-align: left; }
.fiv-chrono-block .fiv-chrono-label { white-space: nowrap; }

.fiv-pneu-usure-label { vertical-align: middle; line-height: 1.2; }
.fiv-pneu-side-label { vertical-align: middle; text-align: center; background: var(--fiv-sub-bg); font-weight: 700; }
.fiv-pneu-marque-cell { padding: 3px 6px; }
.fiv-pneu-sep-wide { margin: 0 12px; }

.fiv-compat-table col.fiv-compat-col-label { width: 84%; }
.fiv-compat-table col.fiv-compat-col-check { width: 8%; }
.fiv-accred-label {
  white-space: nowrap;
  font-family: "Trebuchet MS", Arial, Helvetica, sans-serif;
  font-size: 9.4pt;
  font-weight: 700;
}

.fiv-validation-table col.fiv-validation-col-label { width: 22%; }
.fiv-validation-table .fiv-validation-label { white-space: nowrap; }

.fiv-validation-table,
.fiv-page2-last {
  page-break-inside: avoid;
}

.fiv-sig-cell {
  min-height: 56px;
  vertical-align: middle;
}

.fiv-sig-slot {
  display: flex;
  justify-content: center;
  align-items: center;
  margin-top: 2px;
  min-height: 48px;
  max-height: 68px;
  width: 100%;
}

.fiv-sig-img {
  display: block;
  margin: 0 auto;
  max-height: 60px;
  max-width: 220px;
  object-fit: contain;
}

.fiv-disk-title { background: #bdd7ee; }

.fiv-disk-table col.fiv-disk-col-ctrl { width: 11%; }
.fiv-disk-table col.fiv-disk-col-valeur,
.fiv-disk-table col.fiv-disk-col-ecart { width: 12%; }
.fiv-disk-table col.fiv-disk-col-mid,
.fiv-disk-table col.fiv-disk-col-last { width: 10%; }

.fiv-disk-table .fiv-th-row { white-space: nowrap; }

.fiv-km-cell { font-size: var(--fiv-fs-check); }
.fiv-km-val { text-align: center; }

.fiv-disk-grey { background: #bfbfbf; padding: 0; }
.fiv-disk-ecart-black { background: #000; color: #000; }
.fiv-speed-treated { color: #008000; font-weight: 700; }

@media print {
  .fiv-sheet {
    border: none;
    margin: 0;
    box-shadow: none;
    page-break-inside: avoid;
  }

  .fiv-root,
  .fiv-root * {
    font-family: Calibri, "Calibri (Corps)", "Segoe UI", Arial, Helvetica, sans-serif !important;
    font-size: 13px !important;
  }

  .fiv-root {
    font-size: 13px !important;
  }

  .fiv-root :where(.fiv-header-main-title-row) {
    font-size: 13.5px !important;
    font-weight: 800 !important;
  }
}
</style>
