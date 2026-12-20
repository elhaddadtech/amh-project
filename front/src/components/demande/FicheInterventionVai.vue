<template>
  <div id="fiche-intervention-vai-print-root" class="fiai-root">
    <div v-if="loading" class="flex flex-center q-pa-lg">
      <q-spinner color="primary" size="40px" />
    </div>

    <template v-else-if="p">
      <div class="fiai-sheet fiai-page1">
        <table class="fiai-border fiai-header-grid">
          <tbody>
            <tr>
              <td class="fiai-header-logo">
                <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" class="fiai-header-logo-img" />
              </td>
              <td class="fiai-header-title-col">
                <div class="fiai-header-title-stack">
                  <div class="fiai-header-smq-row">SYSTEME DE MANAGEMENT DE LA QUALITE</div>
                  <div class="fiai-header-main-title-row">FICHE D'INTERVENTION VERIFICATION APRES INSTALLATION</div>
                </div>
              </td>
              <td class="fiai-header-meta-col">
                <div class="fiai-header-meta-stack">
                  <div class="fiai-header-meta-ref">{{ fiaiDocReference }}</div>
                  <div class="fiai-header-meta-version">Version : {{ fiaiDocVersion }}</div>
                  <div class="fiai-header-meta-page" v-html="fiaiPage1Html" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-fields-row">
          <tbody>
            <tr>
              <td class="fiai-field-cell"><strong>N° :</strong> <span class="fiai-ul">{{ fieldUl(p.entete?.numero) }}</span></td>
              <td class="fiai-field-cell"><strong>Ordre de servie N° :</strong> <span class="fiai-ul">{{ fieldUl(p.entete?.numero_ordre_service) }}</span></td>
              <td class="fiai-field-cell"><strong>Intervenant :</strong> <span class="fiai-ul">{{ fieldUl(p.entete?.intervenant) }}</span></td>
            </tr>
            <tr>
              <td class="fiai-field-cell" colspan="3">
                <strong>Présence de conflit d'intérêt :</strong>
                <span class="fiai-mono">{{ mConflit.oui }} OUI*</span>
                <span class="fiai-mono fiai-ml">{{ mConflit.non }} NON</span>
                <div class="fiai-footnote">*Remplir le formulaire de déclaration de conflit d'intérêt</div>
              </td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-vehicule-grid">
          <thead>
            <tr><th colspan="4" class="fiai-section-in-table">IDENTIFICATION VEHICULE</th></tr>
          </thead>
          <tbody>
            <tr>
              <th class="fiai-th-cell">MARQUE</th>
              <td class="fiai-td-val"><span class="fiai-ul">{{ fieldUl(p.vehicule?.marque) }}</span></td>
              <th class="fiai-th-cell">N° CHASSIS</th>
              <td class="fiai-td-val"><span class="fiai-ul">{{ fieldUl(p.vehicule?.numero_chassis) }}</span></td>
            </tr>
            <tr>
              <th class="fiai-th-cell">TYPE</th>
              <td class="fiai-td-val"><span class="fiai-ul">{{ fieldUl(p.vehicule?.type) }}</span></td>
              <th class="fiai-th-cell">KILOMETRAGE</th>
              <td class="fiai-td-val"><span class="fiai-ul">{{ fieldUl(p.vehicule?.kilometrage) }}</span></td>
            </tr>
            <tr>
              <th class="fiai-th-cell">IMMATRICULATION</th>
              <td class="fiai-td-val"><span class="fiai-ul">{{ fieldUl(p.vehicule?.immatriculation) }}</span></td>
              <th class="fiai-th-cell">DATE DE MEC</th>
              <td class="fiai-td-val"><span class="fiai-ul">{{ fieldUl(formatDateFr(p.vehicule?.date_mec)) }}</span></td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border">
          <thead>
            <tr><th colspan="4" class="fiai-section-in-table">CONDITIONS D'ESSAI</th></tr>
            <tr class="fiai-subhead-row">
              <th class="fiai-th-cell fiai-col-crit">Critère</th>
              <th class="fiai-th-sub">Conforme</th>
              <th class="fiai-th-sub">Non Conforme</th>
              <th class="fiai-th-cell">Observation</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, idx) in conditionsRows" :key="'ce-' + idx" :class="{ 'fiai-alt-row': idx % 2 === 1 }">
              <td class="fiai-td-cell">{{ row.libelle }}</td>
              <td class="fiai-td-check">{{ row.conforme_oui ? '\u2612' : '\u2610' }}</td>
              <td class="fiai-td-check">{{ row.conforme_non ? '\u2612' : '\u2610' }}</td>
              <td class="fiai-td-cell"><span class="fiai-ul fiai-ul-fill">{{ fieldUl(row.observations) }}</span></td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-pneu-grid">
          <tbody>
            <tr>
              <th class="fiai-th-row fiai-pneu-usure-label">PRESSION DES<br>PNEUS</th>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(pneuPression.ag, 'Bar') }}</span></td>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(pneuPression.ad, 'Bar') }}</span></td>
              <th class="fiai-th-row fiai-pneu-side-label">G</th>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(pneuPression.arg, 'Bar') }}</span></td>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(pneuPression.ard, 'Bar') }}</span></td>
              <th class="fiai-th-row fiai-pneu-side-label">D</th>
            </tr>
            <tr v-for="ui in 4" :key="'us-' + ui" :class="{ 'fiai-alt-row': ui % 2 === 0 }">
              <th v-if="ui === 1" rowspan="4" class="fiai-th-row fiai-pneu-usure-label">USURE DES PNEUS</th>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(pneuUsureRow(ui - 1).ag, 'mm') }}</span></td>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(pneuUsureRow(ui - 1).ad, 'mm') }}</span></td>
              <th v-if="ui === 1" rowspan="4" class="fiai-th-row fiai-pneu-side-label">G</th>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(pneuUsureRow(ui - 1).arg, 'mm') }}</span></td>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(pneuUsureRow(ui - 1).ard, 'mm') }}</span></td>
              <th v-if="ui === 1" rowspan="4" class="fiai-th-row fiai-pneu-side-label">D</th>
            </tr>
            <tr>
              <td class="fiai-pneu-marque-cell" colspan="7">
                <strong>MARQUE PNEU :</strong> <span class="fiai-ul fiai-ul-lg">{{ fieldUl(pneus.marque) }}</span>
                <span class="fiai-pneu-sep fiai-pneu-sep-wide">|</span>
                <strong>REF :</strong> <span class="fiai-ul fiai-ul-lg">{{ fieldUl(pneus.reference) }}</span>
              </td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-chrono-block">
          <thead>
            <tr><th colspan="3" class="fiai-section-in-table">IDENTIFICATION DU CHRONOTACHYGRAPHE</th></tr>
          </thead>
          <tbody>
            <tr>
              <td class="fiai-td-cell"><strong>MARQUE :</strong> <span class="fiai-ul">{{ fieldUl(p.chronotachygraphe?.marque) }}</span></td>
              <td class="fiai-td-cell"><strong>TYPE :</strong> <span class="fiai-ul">{{ fieldUl(p.chronotachygraphe?.type) }}</span></td>
              <td class="fiai-td-cell"><strong>V.MAX :</strong> <span class="fiai-ul">{{ fieldUl(chronoVmaxRaw) }}</span> KM/H</td>
            </tr>
            <tr>
              <td class="fiai-td-cell"><strong>N° SERIE :</strong> <span class="fiai-ul">{{ fieldUl(p.chronotachygraphe?.numero_serie) }}</span></td>
              <td class="fiai-td-cell"><strong>ANNEE :</strong> <span class="fiai-ul">{{ fieldUl(p.chronotachygraphe?.annee_fabrication) }}</span></td>
              <td class="fiai-td-cell"></td>
            </tr>
            <tr>
              <td class="fiai-td-cell">
                <strong>VOLTAGE :</strong>
                <span class="fiai-mono">{{ chronoVoltage12 }} 12V</span>
                <span class="fiai-mono fiai-ml">{{ chronoVoltage24 }} 24V</span>
              </td>
              <td class="fiai-td-cell" colspan="2"><strong>N° HOMO/MA :</strong> <span class="fiai-ul">{{ fieldUl(p.chronotachygraphe?.numero_homologation) }}</span></td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-controle-chrono-table">
          <colgroup>
            <col class="fiai-col-element-col" />
            <col class="fiai-col-check-col" />
            <col class="fiai-col-check-col" />
          </colgroup>
          <thead>
            <tr><th colspan="3" class="fiai-section-in-table">CONTROLE DU CHRONOTACHYGRAPHE</th></tr>
            <tr class="fiai-subhead-row">
              <th rowspan="2" class="fiai-th-cell fiai-col-element">ÉLÉMENT</th>
              <th colspan="2" class="fiai-th-sub fiai-etat-head">ETAT</th>
            </tr>
            <tr class="fiai-subhead-row">
              <th class="fiai-th-sub">OK</th>
              <th class="fiai-th-sub">NOK</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, idx) in controleChronoRows" :key="'cc-' + idx" :class="{ 'fiai-alt-row': idx % 2 === 1 }">
              <td class="fiai-td-cell fiai-td-element">{{ row.element }}</td>
              <td class="fiai-td-check">{{ marksOkNok(row.conforme_ok).ok }}</td>
              <td class="fiai-td-check">{{ marksOkNok(row.conforme_ok).nok }}</td>
            </tr>
            <tr>
              <td class="fiai-td-cell fiai-td-element"><strong>MESURE TEMPERATURE (°C) :</strong></td>
              <td class="fiai-td-cell fiai-td-check" colspan="2">
                <span class="fiai-ul fiai-ul-md">{{ fieldUl(p.temperature_controle) }}</span>
              </td>
            </tr>
            <tr>
              <td class="fiai-td-cell fiai-td-element"><strong>DEPOSE POUR ECHANGE STANDARD</strong></td>
              <td class="fiai-td-check">{{ mDepose.oui }}</td>
              <td class="fiai-td-check">{{ mDepose.non }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="fiai-sheet fiai-page2 fiai-page-break">
        <table class="fiai-border fiai-header-grid">
          <tbody>
            <tr>
              <td class="fiai-header-logo">
                <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" class="fiai-header-logo-img" />
              </td>
              <td class="fiai-header-title-col">
                <div class="fiai-header-title-stack">
                  <div class="fiai-header-smq-row">SYSTEME DE MANAGEMENT DE LA QUALITE</div>
                  <div class="fiai-header-main-title-row">FICHE D'INTERVENTION VERIFICATION APRES INSTALLATION</div>
                </div>
              </td>
              <td class="fiai-header-meta-col">
                <div class="fiai-header-meta-stack">
                  <div class="fiai-header-meta-ref">{{ fiaiDocReference }}</div>
                  <div class="fiai-header-meta-version">Version : {{ fiaiDocVersion }}</div>
                  <div class="fiai-header-meta-page" v-html="fiaiPage2Html" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-eq-block fiai-eq-block-page2">
          <tbody>
            <tr>
              <th rowspan="4" class="fiai-eq-title">EQUIPEMENTS UTILISES</th>
              <td v-for="(eq, ci) in equipementsMatrix[0]" :key="'eq2-0-' + ci" class="fiai-eq-cell">
                <template v-if="eq">{{ eq.code }} <span class="fiai-mono">{{ eq.utilise ? '\u2612' : '\u2610' }}</span></template>
              </td>
            </tr>
            <tr v-for="(eqRow, ri) in equipementsMatrix.slice(1)" :key="'eq2-row-' + ri">
              <td v-for="(eq, ci) in eqRow" :key="'eq2-' + ri + '-' + ci" class="fiai-eq-cell">
                <template v-if="eq">{{ eq.code }} <span class="fiai-mono">{{ eq.utilise ? '\u2612' : '\u2610' }}</span></template>
              </td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-compat-table">
          <colgroup>
            <col class="fiai-compat-col-label" />
            <col class="fiai-compat-col-check" />
            <col class="fiai-compat-col-check" />
          </colgroup>
          <thead>
            <tr class="fiai-subhead-row">
              <th class="fiai-th-cell">Libellé</th>
              <th class="fiai-th-sub">Oui</th>
              <th class="fiai-th-sub">Non</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="fiai-td-cell fiai-compat-label">Compatibilité 2400 imp/km &lt; k et/ou W &lt; 35000 imp/km</td>
              <td class="fiai-td-check">{{ mCompat.oui }}</td>
              <td class="fiai-td-check">{{ mCompat.non }}</td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border">
          <tbody>
            <tr>
              <td class="fiai-td-cell">
                <span class="fiai-mono">{{ p.refus_checked ? '\u2612' : '\u2610' }}</span>
                <strong>Refus pour incompatibilité métrologique (Motif) :*</strong>
                <span class="fiai-ul fiai-ul-xl">{{ fieldUl(p.refus_incompatibilite) }}</span>
              </td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-compat-table">
          <colgroup>
            <col class="fiai-compat-col-label" />
            <col class="fiai-compat-col-check" />
            <col class="fiai-compat-col-check" />
          </colgroup>
          <tbody>
            <tr>
              <td class="fiai-td-cell fiai-accred-label">Inspection sous accréditation</td>
              <td class="fiai-td-check"><span class="fiai-mono">{{ mAccred.oui }}</span> Oui</td>
              <td class="fiai-td-check"><span class="fiai-mono">{{ mAccred.non }}</span> Non</td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-disk-table">
          <colgroup>
            <col class="fiai-disk-col-ctrl" span="5" />
            <col class="fiai-disk-col-valeur" />
            <col class="fiai-disk-col-ecart" />
            <col class="fiai-disk-col-mid" />
            <col class="fiai-disk-col-last" />
          </colgroup>
          <thead>
            <tr><th colspan="9" class="fiai-section-in-table fiai-disk-title">CONTROLE DE DISQUE</th></tr>
            <tr>
              <td colspan="3" class="fiai-km-cell"><strong>Kilométrage avant le cycle (km)</strong></td>
              <td class="fiai-km-cell fiai-km-val"><span class="fiai-ul fiai-ul-md">{{ fieldUl(cd?.kilometrage_avant) }}</span></td>
              <td colspan="3" class="fiai-km-cell"><strong>Kilométrage après le cycle (km)</strong></td>
              <td colspan="2" class="fiai-km-cell fiai-km-val"><span class="fiai-ul fiai-ul-md">{{ fieldUl(cd?.kilometrage_apres) }}</span></td>
            </tr>
            <tr class="fiai-subhead-row">
              <th colspan="5" rowspan="2" class="fiai-th-cell">CONTROLE</th>
              <th rowspan="2" class="fiai-th-cell">VALEUR (s/jr)</th>
              <th rowspan="2" class="fiai-th-cell">ECART</th>
              <th colspan="2" class="fiai-th-sub fiai-etat-head">CONFORMITE</th>
            </tr>
            <tr class="fiai-subhead-row">
              <th class="fiai-th-sub">OUI</th>
              <th class="fiai-th-sub">NON</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <th colspan="5" class="fiai-th-row">Dérive d'horloge (s)</th>
              <td class="fiai-td-mid"><span class="fiai-ul">-</span></td>
              <td :class="horlogeEcartCellClass"><span class="fiai-ul">{{ fieldUl(h?.ecart) }}</span></td>
              <td class="fiai-td-check">{{ mHorloge.oui }}</td>
              <td class="fiai-td-check">{{ mHorloge.non }}</td>
            </tr>
            <tr>
              <th colspan="5" class="fiai-th-row">Distance (km)</th>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUl(dist?.valeur) }}</span></td>
              <td class="fiai-td-mid">
                <span class="fiai-ul">{{ fieldUl(dist?.ecart != null && dist?.ecart !== '' ? `${dist.ecart}` : null) }}</span>
              </td>
              <td class="fiai-td-check">{{ mDist.oui }}</td>
              <td class="fiai-td-check">{{ mDist.non }}</td>
            </tr>
            <tr class="fiai-subhead-row">
              <th colspan="3" class="fiai-th-sub fiai-etat-head">Vitesse (Km/h)</th>
              <th class="fiai-th-sub">Durée (min)</th>
              <th class="fiai-th-sub">Activité</th>
              <th colspan="4" class="fiai-disk-grey">&nbsp;</th>
            </tr>
            <tr v-for="(row, idx) in testsActiviteRows" :key="'ta-' + idx" :class="{ 'fiai-alt-row': idx % 2 === 1 }">
              <template v-if="speedDisplay(row).mode === 'simple'">
                <td colspan="3" class="fiai-td-mid"><span :class="speedCellClass(speedDisplay(row).value, row)">{{ speedDisplay(row).value }}</span></td>
              </template>
              <template v-else>
                <td class="fiai-td-mid"><span :class="speedCellClass(speedDisplay(row).values[0], row)">{{ speedDisplay(row).values[0] || '\u00a0' }}</span></td>
                <td class="fiai-td-mid"><span :class="speedCellClass(speedDisplay(row).values[1], row)">{{ speedDisplay(row).values[1] || '\u00a0' }}</span></td>
                <td class="fiai-td-mid"><span :class="speedCellClass(speedDisplay(row).values[2], row)">{{ speedDisplay(row).values[2] || '\u00a0' }}</span></td>
              </template>
              <td class="fiai-td-mid">{{ row.duree_min ?? '3' }}</td>
              <td class="fiai-td-mid">{{ activiteFicheLabel(row) }}</td>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(row.valeur_mesuree, 'km/h') }}</span></td>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ activityEcartDisplay(row.ecart) }}</span></td>
              <td class="fiai-td-check">{{ marksOuiNon(row.conforme).oui }}</td>
              <td class="fiai-td-check">{{ marksOuiNon(row.conforme).non }}</td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border">
          <thead>
            <tr><th colspan="4" class="fiai-section-in-table">ESSAIS METROLOGIQUES</th></tr>
          </thead>
          <tbody>
            <tr>
              <td class="fiai-td-cell">Si L ≥ 2400</td>
              <td class="fiai-td-cell" colspan="2">La mesure se fait sur Banc à rouleaux</td>
              <td class="fiai-td-cell"><strong>L =</strong> <span class="fiai-ul">{{ fieldUl(em.l) }}</span></td>
            </tr>
            <tr>
              <td class="fiai-td-cell">Si L &lt; 2400</td>
              <td class="fiai-td-cell" colspan="3">Mesurer L sur piste : (Ld + Lg) / 2</td>
            </tr>
            <tr>
              <td class="fiai-td-cell"><strong>Ld :</strong> <span class="fiai-ul">{{ fieldUl(em.ld) }}</span></td>
              <td class="fiai-td-cell"><strong>Lg :</strong> <span class="fiai-ul">{{ fieldUl(em.lg) }}</span></td>
              <td class="fiai-td-cell" colspan="2"><strong>Lm (mm) :</strong> <span class="fiai-ul">{{ fieldUl(em.lm) }}</span></td>
            </tr>
            <tr>
              <td class="fiai-td-cell"><strong>W1 :</strong> <span class="fiai-ul">{{ fieldUl(em.w1) }}</span></td>
              <td class="fiai-td-cell"><strong>W2 :</strong> <span class="fiai-ul">{{ fieldUl(em.w2) }}</span></td>
              <td class="fiai-td-cell"><strong>W3 :</strong> <span class="fiai-ul">{{ fieldUl(em.w3) }}</span></td>
              <td class="fiai-td-cell"><strong>W :</strong> <span class="fiai-ul">{{ fieldUl(em.w) }}</span></td>
            </tr>
            <tr>
              <td class="fiai-td-cell" colspan="4"><strong>k :</strong> <span class="fiai-ul fiai-ul-md">{{ fieldUl(em.k) }}</span></td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-test1000">
          <thead>
            <tr>
              <th colspan="5" class="fiai-section-in-table">
                TEST 1000 m — Sur banc à rouleaux à 50 km/h (±5 km/h)
              </th>
            </tr>
            <tr class="fiai-subhead-row">
              <th rowspan="2" class="fiai-th-cell">Vitesse Banc</th>
              <th rowspan="2" class="fiai-th-cell">Vitesse Chrono</th>
              <th rowspan="2" class="fiai-th-cell">Ecart</th>
              <th colspan="2" class="fiai-th-sub fiai-etat-head">Conformité</th>
            </tr>
            <tr class="fiai-subhead-row">
              <th class="fiai-th-sub">Oui</th>
              <th class="fiai-th-sub">Non</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(t1000.vitesse_banc_kmh, 'km/h') }}</span></td>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(t1000.vitesse_chrono_kmh, 'km/h') }}</span></td>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(t1000.ecart_vitesse_kmh, 'km/h') }}</span></td>
              <td class="fiai-td-check">{{ mTest1000.oui }}</td>
              <td class="fiai-td-check">{{ mTest1000.non }}</td>
            </tr>
            <tr class="fiai-subhead-row">
              <th class="fiai-th-sub">Distance Banc</th>
              <th class="fiai-th-sub">Distance Chrono</th>
              <th class="fiai-th-sub">Ecart</th>
              <th class="fiai-th-sub">Oui</th>
              <th class="fiai-th-sub">Non</th>
            </tr>
            <tr>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(t1000.distance_banc_m, 'm') }}</span></td>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(t1000.distance_chrono_m, 'm') }}</span></td>
              <td class="fiai-td-mid"><span class="fiai-ul">{{ fieldUlUnit(t1000.ecart_pct, '%') }}</span></td>
              <td class="fiai-td-check">{{ mTest1000Dist.oui }}</td>
              <td class="fiai-td-check">{{ mTest1000Dist.non }}</td>
            </tr>
          </tbody>
        </table>

        <table class="fiai-border fiai-visa-table">
          <tbody>
            <tr>
              <td class="fiai-visa-cell fiai-visa-title">
                <strong>Visa Vérificateur :</strong> <span class="fiai-ul fiai-ul-lg">{{ fieldUl(p.validation?.visa_verificateur_nom) }}</span>
              </td>
            </tr>
            <tr>
              <td class="fiai-visa-cell">
                <strong>Date :</strong> <span class="fiai-ul fiai-ul-md">{{ fieldUl(formatDateFr(p.validation?.visa_verificateur_date)) }}</span>
                <div v-if="p.validation?.visa_verificateur_signature" class="fiai-sig-slot">
                  <SignatureImg
                    :src="p.validation.visa_verificateur_signature"
                    class="fiai-sig-img amh-report-signature-img"
                  />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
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

function marksOkNok(conformeOk) {
  if (conformeOk === true) return { ok: '\u2612', nok: '\u2610' }
  if (conformeOk === false) return { ok: '\u2610', nok: '\u2612' }
  return { ok: '\u2610', nok: '\u2610' }
}

const cd = computed(() => p.value?.controle_disque ?? {})
const h = computed(() => cd.value.horloge ?? {})
const dist = computed(() => cd.value.distance ?? {})
const em = computed(() => p.value?.essais_metrologiques ?? {})
const t1000 = computed(() => p.value?.test_1000m ?? {})
const pneus = computed(() => p.value?.pneus ?? {})

const mHorloge = computed(() => marksOuiNon(h.value.conforme))
const mDist = computed(() => marksOuiNon(dist.value.conforme))
const mTest1000 = computed(() => marksOuiNon(t1000.value.conforme_vitesse ?? null))
const mTest1000Dist = computed(() => marksOuiNon(t1000.value.conforme_distance ?? null))

const horlogeEcartCellClass = computed(() => {
  const e = h.value?.ecart
  const empty = e === null || e === undefined || e === ''
  return empty ? 'fiai-td-mid fiai-disk-ecart-black' : 'fiai-td-mid'
})

const pneuPression = computed(() => {
  const pr = pneus.value.pression ?? {}
  return {
    ag: pr.ag ?? null,
    ad: pr.ad ?? null,
    arg: pr.arg ?? null,
    ard: pr.ard ?? null,
    g: null,
    d: null,
  }
})

function pneuUsureRow(rowIdx) {
  return pneuUsureFicheRow(pneus.value.usure, rowIdx)
}

const mConflit = computed(() => {
  const v = p.value?.entete?.conflit_interet
  if (v === true) return { oui: '\u2612', non: '\u2610' }
  if (v === false) return { oui: '\u2610', non: '\u2612' }
  return { oui: '\u2610', non: '\u2610' }
})

const mDepose = computed(() => marksOuiNon(p.value?.depose_echange_standard))
const mCompat = computed(() => marksOuiNon(p.value?.compatibilite_etalonnage))
const mAccred = computed(() => {
  const v = p.value?.inspection_sous_accreditation
  if (v === true) return { oui: '\u2612', non: '\u2610' }
  if (v === false) return { oui: '\u2610', non: '\u2612' }
  return { oui: '\u2610', non: '\u2610' }
})

const conditionsRows = computed(() => {
  const raw = Array.isArray(p.value?.conditions_essai) ? p.value.conditions_essai : []
  return raw.length ? raw : [{ libelle: '—', conforme_oui: false, conforme_non: false, observations: null }]
})

const controleChronoRows = computed(() => {
  const raw = Array.isArray(p.value?.controle_chronotachygraphe) ? p.value.controle_chronotachygraphe : []
  return raw.length ? raw : [{ element: '—', conforme_ok: null }]
})

const equipementsMatrix = computed(() => {
  const matrix = p.value?.equipements_matrix
  if (Array.isArray(matrix) && matrix.length) return matrix
  const layout = [[1, 5, 8, 12], [2, 6, 9, 13], [3, 7, 10, 14], [4, null, 11, 15]]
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

const testsActiviteRows = computed(() => {
  const raw = Array.isArray(p.value?.tests_activite) ? p.value.tests_activite : []
  return raw.length
    ? raw
    : [{ vitesse_simple: '—', vitesse_cols: {}, duree_min: 3, activite: '—', conforme: null }]
})

function speedCell(row, colIdx) {
  if (row.vitesse_simple != null && row.vitesse_simple !== '') {
    return colIdx === 0 ? String(row.vitesse_simple) : ''
  }
  const cols = row.vitesse_cols || {}
  const v = cols[String(colIdx)] ?? cols[colIdx]
  return v != null && v !== '' ? String(v) : ''
}

function speedRowSimple(row) {
  const s = row.vitesse_simple
  if (s != null && s !== '') return String(s)
  return null
}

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
  return s === traitee ? 'fiai-speed-treated' : ''
}

function speedDisplay(row) {
  const simple = speedRowSimple(row)
  if (simple && SPEED_TRIPLE_BY_SIMPLE[simple]) {
    return { mode: 'triple', values: SPEED_TRIPLE_BY_SIMPLE[simple] }
  }
  if (simple) {
    return { mode: 'simple', value: simple }
  }
  const values = [0, 1, 2].map((i) => speedCell(row, i))
  if (values[0] && !values[1] && !values[2]) {
    return { mode: 'triple', values: SPEED_TRIPLE_FIRST_ROW }
  }
  return { mode: 'triple', values }
}

function activiteFicheLabel(row) {
  const a = String(row?.activite ?? '').trim()
  if (!a || a === '—') return '\u00a0'
  if (/^repos$/i.test(a) || a.startsWith('Repos')) return 'Repos'
  return 'Conduite'
}

const chronoVmaxRaw = computed(() => {
  const v = p.value?.chronotachygraphe?.v_max
  if (v === null || v === undefined || v === '') return null
  return String(v)
})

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

const chronoVoltageLabel = computed(() => normalizeChronoVoltageLabel(p.value?.chronotachygraphe?.voltage))
const chronoVoltage12 = computed(() => (chronoVoltageLabel.value === '12V' ? '\u2612' : '\u2610'))
const chronoVoltage24 = computed(() => (chronoVoltageLabel.value === '24V' ? '\u2612' : '\u2610'))

const fiaiDocReference = computed(() => {
  const d = p.value?.document
  return String(d?.reference ?? 'EN-VER -03').trim() || 'EN-VER -03'
})
const fiaiDocVersion = computed(() => {
  const d = p.value?.document
  return String(d?.version ?? '05').trim() || '05'
})
function fiaiPageHtml(n, total = 2) {
  return `Page ${n} sur ${total}`.replace(/(\d+)/g, '<strong>$1</strong>')
}
const fiaiPage1Html = computed(() => fiaiPageHtml(1))
const fiaiPage2Html = computed(() => fiaiPageHtml(2))

async function load() {
  const id = props.demandeId
  if (id === undefined || id === null || id === '') return
  const stored = demandeStore.getDemandeDocument(id, 'fiche-intervention-vai')
  if (stored != null) {
    p.value = stored
    loading.value = false
    return
  }
  const url = `/demandes/${id}/fiche-intervention-vai`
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
    if (seed == null && p.value == null) notify.error(e?.response?.data?.message || 'Impossible de charger la fiche d’intervention VAI.')
  } finally {
    loading.value = false
  }
}

watch(() => [props.demandeId, props.refreshKey], () => load(), { immediate: true })
</script>

<style scoped lang="scss">
/* EN-VER-03 — design aligné sur le PDF (fiche-intervention-vai.blade.php)
   Police, tailles et couleurs modifiables ici (palette cohérente avec le logo AMH) */
.fiai-root {
  --fiai-font-family: Calibri, 'Calibri (Corps)', 'Segoe UI', Arial, Helvetica, sans-serif;
  --fiai-fs-body: 9.8pt;
  --fiai-fs-small: 9.8pt;
  --fiai-fs-section: 9.8pt;
  --fiai-fs-title: 13pt;
  --fiai-fs-subtitle: 11pt;
  --fiai-fs-smq: 9pt;
  --fiai-fs-meta: 9pt;
  --fiai-fs-check: 9.8pt;
  --fiai-pad-cell: 1.4px 3px;
  --fiai-pad-sheet: 3mm 5mm;
  --fiai-border: 1px solid #222222;
  --fiai-sec-bg: #dbeafe;
  --fiai-sec-text: #1e3a8a;
  --fiai-sub-bg: #eff6ff;
  --fiai-sub-text: #1e3a8a;
  --fiai-alt-bg: #f8fafc;
  --fiai-label-bg: #f1f5f9;
  --fiai-label-text: #0f172a;
  --fiai-val-text: #000000;

  font-family: var(--fiai-font-family);
  font-size: var(--fiai-fs-body);
  line-height: 1.05;
  color: var(--fiai-val-text);
  width: 100%;
}

.fiai-sheet {
  width: min(100%, 210mm);
  max-width: 210mm;
  height: 297mm;
  min-height: 297mm;
  overflow: hidden;
  margin: 0 auto 12px;
  padding: var(--fiai-pad-sheet);
  box-sizing: border-box;
  background: #fff;
  border: 1px solid #ccc;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
}

.fiai-page1,
.fiai-page2 {
  display: flex;
  flex-direction: column;
}

.fiai-page1 .fiai-controle-chrono-table,
.fiai-page2 .fiai-visa-table {
  flex: 1 1 auto;
  height: 100%;
}

.fiai-page-break {
  page-break-before: always;
  break-before: page;
}

.fiai-border {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  margin-top: 3px;
}

.fiai-border th,
.fiai-border td {
  border: var(--fiai-border);
  vertical-align: middle;
  padding: var(--fiai-pad-cell);
  font-size: var(--fiai-fs-small);
}

.fiai-header-grid td {
  padding: 0.45px 2px;
}

.fiai-header-grid td.fiai-header-title-col,
.fiai-header-grid td.fiai-header-meta-col {
  padding: 0;
}

.fiai-header-logo {
  width: 34%;
  vertical-align: middle !important;
  text-align: center;
  line-height: 0;
  padding: 2mm 4mm;
}

.fiai-header-logo-img {
  display: block;
  margin: 0 auto;
  width: 58mm;
  max-width: 94%;
  height: auto;
  max-height: 28mm;
  object-fit: contain;
}

.fiai-header-title-col {
  width: 46%;
  padding: 0;
  vertical-align: top !important;
}

.fiai-header-meta-col {
  width: 20%;
  padding: 0;
  vertical-align: top !important;
}

.fiai-header-title-stack {
  width: 100%;
  text-align: center;
}

.fiai-header-smq-row,
.fiai-header-meta-ref {
  font-size: var(--fiai-fs-meta);
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  padding: 3px 4px;
  line-height: 1.05;
  border-bottom: 0.5pt solid #000;
}

.fiai-header-smq-row {
  text-align: center;
}

.fiai-header-main-title-row {
  font-family: Calibri, "Segoe UI", Arial, Helvetica, sans-serif;
  font-size: var(--fiai-fs-title);
  font-weight: 700;
  text-transform: uppercase;
  padding: 5px 4px 6px;
  line-height: 1.1;
}

.fiai-header-meta-stack {
  width: 100%;
}

.fiai-header-meta-ref,
.fiai-header-meta-version,
.fiai-header-meta-page {
  text-align: center;
  font-size: var(--fiai-fs-meta);
  font-weight: 700;
}

.fiai-header-meta-version,
.fiai-header-meta-page {
  padding: 3px 3px;
}

.fiai-header-meta-version {
  border-bottom: 0.5pt solid #000;
}


.fiai-field-cell {
  width: 33.33%;
  font-size: var(--fiai-fs-body);
}

.fiai-vehicule-grid th:nth-child(1),
.fiai-vehicule-grid td:nth-child(1),
.fiai-vehicule-grid th:nth-child(3),
.fiai-vehicule-grid td:nth-child(3) {
  width: 18%;
}

.fiai-vehicule-grid th:nth-child(2),
.fiai-vehicule-grid td:nth-child(2),
.fiai-vehicule-grid th:nth-child(4),
.fiai-vehicule-grid td:nth-child(4) {
  width: 32%;
}

.fiai-td-val {
  min-height: 6mm;
}

.fiai-section-in-table {
  background: var(--fiai-sec-bg);
  color: var(--fiai-sec-text);
  font-weight: 700;
  text-align: center;
  text-transform: uppercase;
  font-size: var(--fiai-fs-section);
  padding: 2px 6px;
}

.fiai-subhead-row th {
  background: var(--fiai-sub-bg);
  color: var(--fiai-sub-text);
  font-weight: 700;
  text-align: center;
}

.fiai-th-cell {
  background: var(--fiai-label-bg);
  color: var(--fiai-label-text);
  font-weight: 700;
  text-align: left;
}

.fiai-th-sub {
  background: var(--fiai-sub-bg);
  color: var(--fiai-sub-text);
  font-weight: 700;
  text-align: center;
}

.fiai-th-gap,
.fiai-gap-cell {
  width: 2%;
  border-left: 0 !important;
  border-right: 0 !important;
  background: #fff;
}

.fiai-alt-row td,
.fiai-alt-row th.fiai-th-row {
  background: var(--fiai-alt-bg);
}

.fiai-col-crit {
  width: 42%;
}

.fiai-col-element {
  width: 82%;
}

.fiai-controle-chrono-table col.fiai-col-element-col {
  width: 82%;
}

.fiai-controle-chrono-table col.fiai-col-check-col {
  width: 9%;
}

.fiai-controle-chrono-table .fiai-th-sub,
.fiai-controle-chrono-table .fiai-td-check {
  min-width: 10mm;
  width: 9%;
}

.fiai-controle-chrono-table th,
.fiai-controle-chrono-table td {
  min-height: 6.2mm;
  height: 6.2mm;
}

.fiai-etat-head {
  text-align: center;
}

.fiai-controle-chrono-table .fiai-col-element,
.fiai-controle-chrono-table .fiai-td-element {
  white-space: nowrap;
  font-size: 7.8pt;
}

.fiai-td-check {
  text-align: center;
  width: 8%;
  font-size: var(--fiai-fs-check);
}

.fiai-mono {
  font-family: Calibri, "Segoe UI", Arial, Helvetica, sans-serif;
  font-size: var(--fiai-fs-check);
}

.fiai-ml {
  margin-left: 6px;
}

.fiai-ul {
  display: inline-block;
  min-width: 32px;
  vertical-align: baseline;
  padding: 0 2px;
}

.fiai-ul-md { min-width: 48px; }
.fiai-ul-sm { min-width: 22px; margin: 0 2px; }
.fiai-ul-lg { min-width: 90px; }
.fiai-ul-xl { min-width: 180px; }
.fiai-ul-fill { min-width: 60%; }

.fiai-footnote {
  font-family: "Trebuchet MS", Arial, Helvetica, sans-serif;
  font-size: 9.8pt;
  font-weight: 700;
  font-style: normal;
  text-align: center;
  margin-top: 2px;
}

.fiai-pneu-marque-cell {
  padding: 3px 6px;
}

.fiai-pneu-sep-wide {
  margin: 0 12px;
}

.fiai-th-row {
  font-weight: 700;
  text-align: left;
  background: var(--fiai-alt-bg);
}

.fiai-pneu-usure-label {
  vertical-align: middle;
  line-height: 1.2;
}

.fiai-pneu-side-label {
  vertical-align: middle;
  text-align: center;
  background: var(--fiai-sub-bg);
  font-weight: 700;
}

.fiai-td-mid {
  text-align: center;
}

.fiai-disk-title {
  background: #bdd7ee;
}

.fiai-disk-table col.fiai-disk-col-ctrl {
  width: 11%;
}

.fiai-disk-table col.fiai-disk-col-valeur,
.fiai-disk-table col.fiai-disk-col-ecart {
  width: 12%;
}

.fiai-disk-table col.fiai-disk-col-mid {
  width: 10%;
}

.fiai-disk-table col.fiai-disk-col-last {
  width: 10%;
}

.fiai-disk-table .fiai-th-row {
  white-space: nowrap;
}

.fiai-disk-grey {
  background: #bfbfbf;
  padding: 0;
}

.fiai-disk-ecart-black {
  background: #000;
  color: #000;
}

.fiai-speed-treated {
  color: #008000;
  font-weight: 700;
}

.fiai-compat-table col.fiai-compat-col-label {
  width: 84%;
}

.fiai-compat-table col.fiai-compat-col-check {
  width: 8%;
}

.fiai-compat-table .fiai-compat-label {
  white-space: nowrap;
  font-size: 8pt;
}

.fiai-compat-table .fiai-accred-label {
  white-space: nowrap;
  font-family: "Trebuchet MS", Arial, Helvetica, sans-serif;
  font-size: 9.4pt;
  font-weight: 700;
}

.fiai-td-label {
  font-weight: 700;
  text-align: center;
  background: var(--fiai-sub-bg);
}

.fiai-eq-title {
  width: 28%;
  text-align: left;
  background: #fff;
  font-weight: 700;
  vertical-align: middle;
}

.fiai-eq-cell {
  text-align: center;
  font-size: var(--fiai-fs-small);
}

.fiai-eq-block-page2 .fiai-eq-cell {
  width: 18%;
}

.fiai-km-cell {
  font-size: var(--fiai-fs-small);
}

.fiai-km-val {
  text-align: center;
}

.fiai-visa-cell {
  min-height: 38mm;
  padding: 18px 8px;
}

.fiai-visa-title {
  text-align: center;
  font-family: "Trebuchet MS", Arial, Helvetica, sans-serif;
  font-size: 9.4pt;
  font-weight: 700;
}

.fiai-sig-slot {
  display: flex;
  justify-content: center;
  align-items: center;
  text-align: center;
  margin-top: 12px;
  min-height: 70px;
  width: 100%;
}

.fiai-sig-img {
  display: block;
  margin: 0 auto;
  max-height: 86px;
  max-width: 280px;
  object-fit: contain;
}

@media (max-width: 768px) {
  .fiai-root {
    --fiai-fs-body: 8pt;
    --fiai-fs-small: 8pt;
    --fiai-fs-title: 12pt;
    --fiai-fs-subtitle: 10pt;
    --fiai-pad-sheet: 8mm;
  }

  .fiai-field-cell {
    display: block;
    width: 100%;
  }
}

@media print {
  .fiai-root {
    --fiai-pad-sheet: 20mm;
  }

  .fiai-sheet {
    border: none;
    margin: 0;
    box-shadow: none;
    page-break-inside: avoid;
  }

  .fiai-section-in-table,
  .fiai-subhead-row th,
  .fiai-th-cell,
  .fiai-th-sub,
  .fiai-alt-row td {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .fiai-root,
  .fiai-root * {
    font-family: Calibri, "Calibri (Corps)", "Segoe UI", Arial, Helvetica, sans-serif !important;
    font-size: 13px !important;
  }

  .fiai-root {
    font-size: 13px !important;
  }

  .fiai-root :where(.fiai-header-main-title-row) {
    font-size: 13.5px !important;
    font-weight: 800 !important;
  }
}
</style>
