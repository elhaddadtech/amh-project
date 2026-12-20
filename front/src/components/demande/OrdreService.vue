<template>
  <div id="ordre-service-print-root" class="ordre-service-root">
    <div v-if="!hideToolbar" class="ordre-service-toolbar no-print row items-center justify-end q-mb-md">
      <ReportPdfActionsBar
        :download-loading="pdfDownloadLoading"
        :print-loading="pdfPrintLoading"
        :download-disabled="loading || !payload || pdfPrintLoading"
        :print-disabled="loading || !payload || pdfDownloadLoading"
        download-tooltip="Télécharger l’ordre de service au format PDF"
        print-tooltip="Imprimer l’ordre de service (PDF)"
        @download="onDownloadPdf"
        @print="onPrintPdf"
      />
    </div>

    <div v-if="loading" class="flex flex-center q-pa-lg">
      <q-spinner color="primary" size="40px" />
    </div>

    <div v-else-if="payload" class="ordre-service-sheet">
      <!-- En-tête maquette : 3 colonnes, bordures internes (milieu 2 rangées, droite 3 rangées) -->
      <table class="os-border os-header-grid" aria-hidden="true">
        <colgroup>
          <col class="os-header-col-logo" />
          <col class="os-header-col-center" />
          <col class="os-header-col-meta" />
        </colgroup>
        <tbody>
          <tr>
            <td class="os-header-logo" rowspan="3">
              <div class="os-header-logo-wrap">
                <img :src="centreAssetUrl(CENTRE_ASSET_KEYS.appLogo)" alt="AMH contrôle" class="os-header-logo-img" />
              </div>
            </td>
            <td class="os-header-smq-cell">SYSTEME DE MANAGEMENT DE LA QUALITE</td>
            <td class="os-header-meta-cell">{{ docReference }}</td>
          </tr>
          <tr>
            <td class="os-header-title-cell" rowspan="2">Ordre de service</td>
            <td class="os-header-meta-cell">Version : {{ docVersion }}</td>
          </tr>
          <tr>
            <td class="os-header-meta-cell">Page&nbsp;<strong>1</strong>&nbsp;sur&nbsp;<strong>1</strong></td>
          </tr>
        </tbody>
      </table>

      <div class="os-id-lines">
        <div class="os-id-line">
          <strong>ORDRE DE SERVICE N° :</strong>
          <span class="os-fill">{{ payload.ordre_service }}</span>
        </div>
        <div class="os-id-line">
          <strong>Date :</strong>
          <span class="os-fill">{{ formatDateFr(payload.date) }}</span>
        </div>
      </div>

      <!-- Client + Véhicule côte à côte -->
      <table class="os-border os-cv-outer" aria-label="Client et véhicule">
        <thead>
          <tr>
            <th colspan="2" class="os-th-section">INFORMATION CLIENT</th>
            <th colspan="2" class="os-th-section">INFORMATION VEHICULE</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, idx) in clientVehiculeRows" :key="`cv-${idx}`">
            <th class="os-th-label">{{ row.client.k }}</th>
            <td class="os-td-val">{{ row.client.v }}</td>
            <th class="os-th-label">{{ row.vehicule.k }}</th>
            <td class="os-td-val">{{ row.vehicule.v }}</td>
          </tr>
        </tbody>
      </table>

      <!-- Bloc DEMANDE CLIENT (tableau unique + séparateurs entre sous-blocs) -->
      <table class="os-border os-block" aria-label="Demande client">
        <tbody>
          <tr>
            <td colspan="2" class="os-th-section">DEMANDE CLIENT</td>
          </tr>
          <tr>
            <td colspan="2" class="os-pad">
              <strong>Prestation demandée :</strong>
              <span class="os-mono">
                {{ mark(prestationMark.installation) }} Installation
                &nbsp; {{ mark(prestationMark.vai) }} VAI
                &nbsp; {{ mark(prestationMark.vp) }} VP
              </span>
            </td>
          </tr>
          <tr>
            <td colspan="2" class="os-sep-row" aria-hidden="true"><div class="os-sep-line" /></td>
          </tr>
          <tr>
            <td colspan="2" class="os-pad">
              <strong>Exigences spécifiques du client :</strong>
              <div class="os-dotted-block">{{ payload.exigences_client || 'RAS' }}</div>
              <div class="os-dotted-block os-dotted-empty">&nbsp;</div>
            </td>
          </tr>
          <tr>
            <td colspan="2" class="os-sep-row" aria-hidden="true"><div class="os-sep-line" /></td>
          </tr>
          <tr>
            <td colspan="2" class="os-th-section">Étude de faisabilité de la demande / OBSERVATIONS</td>
          </tr>
          <tr>
            <td class="os-pad os-fais-width valign-top">
              <div class="os-line-gap"><strong>Ressources disponibles :</strong> {{ ynLine(ef.ressources_disponibles, true) }}</div>
              <div class="os-line-gap"><strong>File d’attente :</strong> {{ queueLine() }}</div>
              <div v-if="fileAttenteClientsPhrase" class="os-line-gap os-queue-detail">— {{ fileAttenteClientsPhrase }}</div>
              <div class="os-line-gap"><strong>Mode de paiement :</strong> {{ ef.mode_paiement }}</div>
              <div class="os-line-gap"><strong>Modalités de paiement :</strong> {{ ef.modalites_paiement }}</div>
            </td>
            <td class="os-pad os-obs-cell valign-top">
              <div class="os-obs-title">OBSERVATIONS</div>
              <div class="os-obs-area">{{ observationsText }}</div>
            </td>
          </tr>
          <tr>
            <td colspan="2" class="os-sep-row" aria-hidden="true"><div class="os-sep-line" /></td>
          </tr>
          <tr>
            <td colspan="2" class="os-th-section">Conditions contractuelles</td>
          </tr>
          <tr>
            <td colspan="2" class="os-pad os-conditions">
              <ul class="os-ul">
                <li>
                  <strong>Référentiel réglementaire appliqué :</strong> Arrêté 2399-20
                </li>
                <li>
                  <strong>Procédure appliquée :</strong>
                  <span class="os-mono">
                    {{ mark(procedureMark.inst) }} Inst
                    &nbsp; {{ mark(procedureMark.vai) }} VAI
                    &nbsp; {{ mark(procedureMark.vp) }} VP
                  </span>
                </li>
                <li>
                  <strong>Transmission du rapport d’inspection :</strong>
                  <span class="os-mono">{{ ynLine(cc.transmission_rapport, true) }}</span>
                </li>
                <li>
                  <strong>Impartialité et confidentialité :</strong>
                  le traitement de cette demande est réalisé dans le respect des règles d’impartialité et de confidentialité
                  prévues par les conditions générales de vente et la politique qualité AMH.
                </li>
              </ul>
            </td>
          </tr>
          <tr>
            <td colspan="2" class="os-sep-row" aria-hidden="true"><div class="os-sep-line" /></td>
          </tr>
          <tr>
            <td colspan="2" class="os-th-section">Présence de conflit d’intérêt ADV</td>
          </tr>
          <tr>
            <td colspan="2" class="os-pad">
              <span class="os-mono">
                <strong>OUI* :</strong> {{ mark(payload.conflit_interet === true) }}
                &nbsp;&nbsp;&nbsp;
                <strong>NON :</strong> {{ mark(payload.conflit_interet === false) }}
              </span>
              <div class="os-footnote">* remplir le formulaire de déclaration de conflit d’intérêt</div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Chronotachygraphe : grille 4 colonnes (comme formulaire papier) -->
      <table v-if="payload.chronotachygraphe" class="os-border os-block os-chrono" aria-label="Chronotachygraphe">
        <thead>
          <tr>
            <th colspan="4" class="os-th-section">INFORMATION CHRONOTACHYGRAPHE</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <th class="os-chrono-th">Marque</th>
            <td class="os-td-val">{{ chrono.marque }}</td>
            <th class="os-chrono-th">Date de fabrication</th>
            <td class="os-td-val">{{ chrono.annee_fabrication }}</td>
          </tr>
          <tr>
            <th class="os-chrono-th">Type</th>
            <td class="os-td-val">{{ chrono.type }}</td>
            <th class="os-chrono-th">V max</th>
            <td class="os-td-val">{{ chronoVmaxDisplay }}</td>
          </tr>
          <tr>
            <th class="os-chrono-th">N° de série</th>
            <td class="os-td-val">{{ chrono.numero_serie }}</td>
            <th class="os-chrono-th">N° homologation</th>
            <td class="os-td-val">{{ chrono.numero_homologation }}</td>
          </tr>
          <tr>
            <td colspan="4" class="os-pad os-chrono-note">
              <span class="os-diamond" aria-hidden="true">◆</span>
              <strong>
                Validation interne préalable de la faisabilité effectuée et attestée par le Visa du Responsable ADV ci-dessous
                (analyse des exigences du client, des ressources disponibles et des délais de réalisation).
              </strong>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Validation (texte AR + FR uniquement) -->
      <table class="os-border os-block os-validation" aria-label="Validation">
        <thead>
          <tr>
            <th colspan="2" class="os-th-section">Validation de la demande</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td colspan="2" class="os-pad os-validation-cell">
              <div class="os-val-block os-val-ar" dir="rtl" lang="ar">
                <p class="os-val-p">
                  أقرّ أنا الموقّع(ة) أسفله
                  <span class="os-val-name-line" dir="ltr" lang="fr">{{ clientNameForForm }}</span>
                  بأنني اطّلعت على نتائج الفحص و(أوافق/أرفض) الخدمة المقترحة.
                </p>
                <p class="os-val-checks-ar os-mono">
                  <span class="os-val-check-item">{{ mark(validationClientAccord === true) }} الموافقة على إنجاز الطلب</span>
                  <span class="os-val-check-item">{{ mark(validationClientAccord === false) }} رفض إنجاز الطلب</span>
                </p>
                <p class="os-val-p os-val-note-ar">
                  ملاحظة
                  <span class="os-dots-block os-dots-block--ar">{{ val.commentaire || '\u00a0' }}</span>
                </p>
              </div>

              <div class="os-val-divider" role="presentation" />

              <div class="os-val-block os-val-fr">
                <p class="os-val-p">
                  Je soussigné(e)
                  <span class="os-val-name-line">{{ clientNameForForm }}</span>
                  , déclare avoir pris connaissance des résultats du contrôle et
                  <template v-if="validationClientAccord === true"><strong>accepte</strong></template>
                  <template v-else-if="validationClientAccord === false"><strong>refuse</strong></template>
                  <template v-else>(accepte / refuse)</template>
                  la prestation proposée.
                </p>
                <div class="os-val-fr-checks os-mono">
                  <span class="os-val-check-item">{{ mark(validationClientAccord === true) }} Accord pour la réalisation de la demande</span>
                  <span class="os-val-check-item">{{ mark(validationClientAccord === false) }} Refus de la réalisation de la demande</span>
                </div>
                <p class="os-val-p os-val-comment-fr">
                  <strong>Commentaire :</strong>
                  <span class="os-dots-block">{{ val.commentaire || '\u00a0' }}</span>
                </p>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Visas : tableau séparé pour une impression fiable (A4) -->
      <div class="os-print-tail">
        <table class="os-border os-block os-visa-table" aria-label="Visas et signatures">
          <tbody>
            <tr>
              <td class="os-pad os-half-sign valign-top os-visa-cell">
                <div class="os-visa-title">Visa du Responsable ADV</div>
                <div class="os-visa-date-row">
                  <strong>Date :</strong>
                  <span class="os-date-fill">{{ visaDateOrDots(sig.responsable_adv_date) }}</span>
                </div>
                <div class="os-sig-slot">
                  <SignatureImg
                    v-if="sig.responsable_adv"
                    :src="sig.responsable_adv"
                    class="os-sig-img amh-report-signature-img"
                  />
                  <span v-else class="os-sig-placeholder">Signature</span>
                </div>
              </td>
              <td class="os-pad os-half-sign valign-top os-visa-cell">
                <div class="os-visa-title">Visa du client :</div>
                <div class="os-visa-date-row">
                  <strong>Date :</strong>
                  <span class="os-date-fill">{{ visaDateOrDots(sig.client_date) }}</span>
                </div>
                <div class="os-sig-slot">
                  <SignatureImg
                    v-if="sig.client"
                    :src="sig.client"
                    class="os-sig-img amh-report-signature-img"
                  />
                  <span v-else class="os-sig-placeholder">Signature</span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <footer class="os-doc-footer">
          <p class="os-doc-footer-p">
            Un formulaire de réclamation et d’appel clients est disponible, comme précisé dans la note d’information.
          </p>
          <p class="os-doc-footer-p">
            Toute réclamation ou recours sera traité selon la procédure PR-SMQ-04, accessible sur demande.
          </p>
          <p class="os-doc-footer-p os-doc-footer-p--last">
            Les inspections sont effectuées conformément à l’arrêté 2399-20 et aux procédures PR-VER-01, PR-VER-02.
          </p>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useQuasar } from 'quasar'
import http from '../../api/http'
import { fetchDemandeReportDataCached, getCachedDemandeReportData } from '../../utils/demandeReportDataCache'
import { useNotificationStore } from '../../stores/notification'
import { useDemandeStore } from '../../stores/demande'
import {
  createPdfFileSaver,
  fetchOrdreServicePdfBlob,
  ensurePrinterSelected,
  printPdfBlobInHiddenFrame,
} from '../../utils/ordreServicePdfActions'
import { getPrinterForDoc, setPrinterForDoc } from '../../utils/printerPreferences'
import { CENTRE_ASSET_KEYS, centreAssetUrl } from '../../utils/centreAssets'
import SignatureImg from '../ui/SignatureImg.vue'
import ReportPdfActionsBar from './ReportPdfActionsBar.vue'

const props = defineProps({
  demandeId: { type: [String, Number], required: true },
  /** Masquer la barre (ex. modale qui fournit son propre bouton Imprimer) */
  hideToolbar: { type: Boolean, default: false },
})

const notify = useNotificationStore()
const demandeStore = useDemandeStore()
const $q = useQuasar()
const loading = ref(false)
const pdfDownloadLoading = ref(false)
const pdfPrintLoading = ref(false)
const payload = ref(null)

const ef = computed(() => payload.value?.etude_faisabilite ?? {})
const cc = computed(() => payload.value?.conditions_contractuelles ?? {})
const docReference = computed(() => String(payload.value?.document?.reference || 'EN-VER -02').trim() || 'EN-VER -02')
const docVersion = computed(() => String(payload.value?.document?.version || '06').trim() || '06')

const prestationMark = computed(() => {
  const p = payload.value
  const codes = Array.isArray(p?.prestation_codes) ? p.prestation_codes : null
  if (codes && codes.length) {
    return {
      installation: codes.includes('installation'),
      vai: codes.includes('vai'),
      vp: codes.includes('vp'),
    }
  }
  const c = p?.prestation_code ?? ''
  return {
    installation: c === 'installation',
    vai: c === 'vai',
    vp: c === 'vp',
  }
})

const procedureMark = computed(() => {
  const proc = cc.value?.procedure_appliquee ?? ''
  return {
    inst: proc === 'Inst' || proc === 'Inst+VAI',
    vai: proc === 'VAI' || proc === 'Inst+VAI',
    vp: proc === 'VP',
  }
})
const val = computed(() => payload.value?.validation ?? {})

/** true / false / null uniquement — évite qu’une valeur ambiguë du JSON affiche « refuse » par défaut. */
const validationClientAccord = computed(() => {
  const a = val.value?.accord
  if (a === true) return true
  if (a === false) return false
  return null
})
const sig = computed(() => payload.value?.signatures ?? {})
const chrono = computed(() => payload.value?.chronotachygraphe ?? {})

const clientNameForForm = computed(() => {
  const n = (payload.value?.client?.nom || '').trim()
  return n || '……………………………………………………'
})

const chronoVmaxDisplay = computed(() => {
  const v = chrono.value?.v_max
  if (v === null || v === undefined || v === '') {
    return '—'
  }
  return `${v} km/h`
})

function fileAttentePhraseFromEf(efObj) {
  const n = efObj?.file_attente_nombre
  if (efObj?.file_attente !== true || n == null || n === '' || Number(n) < 1) return ''
  const num = Math.floor(Number(n))
  if (num === 1) return '1 client en attente'
  return `${num} clients en attente`
}

const fileAttenteClientsPhrase = computed(() => fileAttentePhraseFromEf(ef.value))

const observationsText = computed(() => {
  const parts = []
  const phrase = fileAttentePhraseFromEf(ef.value)
  if (phrase) parts.push(`— ${phrase}`)
  const d = (ef.value.file_attente_detail || '').trim()
  if (d) parts.push(d)
  if (ef.value.file_attente === true && !phrase && !d) {
    parts.push('File d’attente : oui.')
  }
  return parts.length ? parts.join('\n') : ' '
})

const clientRows = computed(() => {
  const c = payload.value?.client
  if (!c) return []
  return [
    { k: 'Nom du client', v: c.nom },
    { k: 'CIN / ICE', v: c.cin_ice },
    { k: 'Adresse', v: c.adresse },
    { k: 'Personne à contacter si besoin :', v: c.contact },
    { k: 'Tél.', v: c.telephone },
    { k: 'E-mail', v: c.email },
  ]
})

const vehiculeRows = computed(() => {
  const v = payload.value?.vehicule
  if (!v) return []
  return [
    { k: 'Marque / Modèle', v: v.marque_modele || `${v.marque} / ${v.type}` },
    { k: 'Propriétaire du véhicule', v: v.proprietaire },
    { k: 'Immatriculation', v: v.immatriculation },
    { k: 'N° du châssis', v: v.numero_chassis },
    { k: 'Date de MEC', v: v.date_mec },
    { k: 'Kilométrage', v: v.kilometrage || 'RAS' },
  ]
})

const clientVehiculeRows = computed(() => {
  const cRows = Array.isArray(clientRows.value) ? clientRows.value : []
  const vRows = Array.isArray(vehiculeRows.value) ? vehiculeRows.value : []
  const max = Math.max(cRows.length, vRows.length)
  const blank = { k: '—', v: '—' }
  return Array.from({ length: max }, (_, i) => ({
    client: cRows[i] || blank,
    vehicule: vRows[i] || blank,
  }))
})

function mark(on) {
  return on ? '☒' : '☐'
}

function ynLine(value, yesFirst) {
  if (value === true) {
    return yesFirst ? '☒ Oui   ☐ Non' : '☐ Oui   ☒ Non'
  }
  if (value === false) {
    return yesFirst ? '☐ Oui   ☒ Non' : '☒ Oui   ☐ Non'
  }
  return '☐ Oui   ☐ Non'
}

function queueLine() {
  const fa = ef.value.file_attente
  if (fa === true) return '☐ Non   ☒ Oui'
  if (fa === false) return '☒ Non   ☐ Oui'
  return '☐ Non   ☐ Oui'
}

function formatDateFr(iso) {
  if (!iso) return '—'
  const [y, m, d] = iso.split('-')
  if (!y || !m || !d) return iso
  return `${d}/${m}/${y}`
}

/** Ligne date sur papier : date formatée ou zone pointillée vide (impression). */
function visaDateOrDots(iso) {
  if (iso) return formatDateFr(iso)
  return '\u00a0'
}

function pdfFileName() {
  const raw = String(payload.value?.ordre_service ?? props.demandeId ?? 'document')
  return `ordre-service-${raw.replace(/[^a-zA-Z0-9_.-]+/g, '-')}.pdf`
}

async function onDownloadPdf() {
  if (pdfDownloadLoading.value || pdfPrintLoading.value || !payload.value) return
  pdfDownloadLoading.value = true
  try {
    const saver = await createPdfFileSaver(pdfFileName())
    if (saver.cancelled) {
      notify.info('Enregistrement annulé.')
      return
    }
    const blob = await fetchOrdreServicePdfBlob(http, props.demandeId, { fresh: true })
    await saver.save(blob)
    notify.success('PDF enregistré')
  } catch (e) {
    notify.error(e?.message || e?.response?.data?.message || 'Impossible de générer le PDF')
  } finally {
    pdfDownloadLoading.value = false
  }
}

async function onPrintPdf() {
  if (pdfDownloadLoading.value || pdfPrintLoading.value || !payload.value) return
  pdfPrintLoading.value = true
  try {
    // PDF déjà mis en cache (préchauffé au chargement) → impression immédiate.
    // Le cache serveur est invalidé automatiquement si la demande a changé (updated_at).
    const printerCheck = await ensurePrinterSelected($q, getPrinterForDoc('ordre-service'))
    if (printerCheck.cancelled) return
    if (printerCheck.printerName) setPrinterForDoc('ordre-service', printerCheck.printerName)
    const blob = await fetchOrdreServicePdfBlob(http, props.demandeId)
    await printPdfBlobInHiddenFrame(blob, { printerName: printerCheck.printerName })
  } catch (e) {
    notify.error(e?.message || e?.response?.data?.message || 'Impossible d’imprimer le PDF')
  } finally {
    pdfPrintLoading.value = false
  }
}

async function load() {
  const id = props.demandeId
  if (id === undefined || id === null || id === '') return
  // Données déjà présentes dans le store Pinia (chargées avec le détail) → affichage immédiat.
  const stored = demandeStore.getDemandeDocument(id, 'ordre-service')
  if (stored != null) {
    payload.value = stored
    loading.value = false
    return
  }
  const url = `/demandes/${id}/ordre-service`
  // Affichage immédiat si déjà en cache (pas d'attente).
  const seed = getCachedDemandeReportData(url)
  if (seed != null) {
    payload.value = seed
    loading.value = false
  } else if (payload.value == null) {
    loading.value = true
  }
  try {
    const data = await fetchDemandeReportDataCached(http, url)
    payload.value = data
    fetchOrdreServicePdfBlob(http, id).catch(() => {})
  } catch (e) {
    if (seed == null && payload.value == null) {
      notify.error(e?.response?.data?.message || 'Impossible de charger l’ordre de service.')
    }
  } finally {
    loading.value = false
  }
}

watch(
  () => props.demandeId,
  () => load(),
  { immediate: true },
)
</script>

<style scoped lang="scss">
.ordre-service-root {
  /* =========================================================================
   * VARIABLES DE PERSONNALISATION RAPIDE (Format A4, Polices, Couleurs)
   * Valeurs identiques à celles du PDF (backend/resources/views/pdf/ordre-service.blade.php)
   * ========================================================================= */
  --os-font-family: Calibri, 'Calibri (Corps)', Arial, Helvetica, sans-serif;
  --os-font-size-base: 9.75pt;
  --os-font-size-title: 16pt;
  --os-font-size-smq: 10pt;
  --os-font-size-meta: 9.5pt;
  --os-font-size-os_id: 11.5pt;
  --os-font-size-section: 14pt;
  --os-font-size-label: 9.75pt;
  --os-font-size-value: 9.75pt;
  --os-font-size-arabic: 9.5pt;
  --os-font-size-legal: 6pt;
  --os-color-section-bg: #dbeafe;
  --os-color-section-text: #1e3a8a;
  --os-color-header-bg: #eff6ff;
  --os-color-meta-text: #334155;
  --os-color-label-bg: #f8fafc;
  --os-color-label-text: #1e293b;
  --os-color-val-text: #060606;
  --os-color-border: #94a3b8;

  font-family: var(--os-font-family);
  font-size: var(--os-font-size-base);
  line-height: 1.16;
  color: var(--os-color-val-text);
}

/* A4 portrait — marges identiques au PDF (5mm / 4.5mm / 3.5mm / 4.5mm) */
.ordre-service-sheet {
  width: 100%;
  max-width: 210mm;
  margin: 0 auto;
  padding: 5mm 4.5mm 3.5mm 4.5mm;
  box-sizing: border-box;
  background: #fff;
  border: 1px solid #bdbdbd;
}

.os-border {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.os-border th,
.os-border td {
  border: 1px solid var(--os-color-border, #94a3b8);
  vertical-align: top;
}

.os-header-grid {
  table-layout: fixed;
}

.os-header-col-logo {
  width: 22%;
}

.os-header-col-center {
  width: 48%;
}

.os-header-col-meta {
  width: 30%;
}

/* ----- En-tête ----- */
.os-header-grid td {
  padding: 2px 4px;
}

.os-header-logo {
  vertical-align: middle !important;
  text-align: center;
  padding: 1mm 2mm !important;
  background: #ffffff;
}

.os-header-logo-wrap {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 14mm;
}

.os-header-logo-img {
  display: block;
  width: 34mm;
  max-width: 95%;
  height: auto;
  max-height: 12.5mm;
  object-fit: contain;
  margin: 0 auto;
}

/* Ligne 1 milieu : SMQ, corps normal, capitales (maquette papier). */
.os-header-smq-cell {
  text-align: center;
  vertical-align: middle !important;
  font-size: var(--os-font-size-smq, 10pt);
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.02em;
  line-height: 1.12;
  background: var(--os-color-header-bg, #eff6ff);
  color: var(--os-color-section-text, #1e3a8a);
}

/* Lignes 2–3 milieu : titre, gras, centré verticalement dans la cellule fusionnée. */
.os-header-title-cell {
  text-align: center;
  vertical-align: middle !important;
  font-size: var(--os-font-size-title, 16pt);
  font-weight: 800;
  text-transform: uppercase;
  line-height: 1.12;
  background: var(--os-color-header-bg, #eff6ff);
  color: var(--os-color-section-text, #1e3a8a);
}

/* Colonne droite : une cellule par ligne (bordures horizontales visibles). */
.os-header-meta-cell {
  text-align: center;
  vertical-align: middle !important;
  font-size: var(--os-font-size-meta, 9.5pt);
  line-height: 1.15;
  font-weight: 400;
  background: var(--os-color-header-bg, #eff6ff);
  color: var(--os-color-meta-text, #334155);
}

.os-header-meta-cell strong {
  font-weight: 700;
  color: var(--os-color-val-text, #060606);
}

/* ----- N° + date ----- */
.os-id-lines {
  margin: 0.5px 0;
  padding: 0.5px 6px;
  background: var(--os-color-header-bg, #eff6ff);
  border: 1px solid #cbd5e1;
  border-left: 3.5px solid #1e40af;
  font-size: var(--os-font-size-os_id, 11.5pt);
}

.os-id-line {
  display: flex;
  align-items: baseline;
  gap: 6px;
  margin-bottom: 2px;
}

.os-id-line strong {
  color: var(--os-color-section-text, #1e3a8a);
}

.os-fill {
  flex: 1;
  border-bottom: 1px dotted #333;
  min-height: 1.1em;
  padding: 0 4px;
}

.os-fill-inline {
  border-bottom: 1px dotted #333;
  padding: 0 6px;
  font-weight: 600;
}

/* ----- Client / véhicule ----- */
.os-fill,
.os-fill-inline,
.os-td-val,
.os-pad,
.os-dotted-block,
.os-obs-area,
.os-line-gap,
.os-queue-detail,
.os-conditions,
.os-chrono-note,
.os-val-fr,
.os-val-name-line,
.os-dots-block:not(.os-dots-block--ar),
.os-date-fill,
.os-visa-title {
  text-transform: uppercase;
}

.os-val-ar,
.os-val-ar * {
  text-transform: none;
}

.os-cv-outer {
  margin-bottom: 0;
}

.os-cv-cell {
  width: 50%;
  padding: 0;
  vertical-align: top;
}

.os-inner-full {
  width: 100%;
  border-collapse: collapse;
  height: 100%;
}



/* Titre de section — règle UNIQUE pour tous les titres (une seule modification
   s'applique à tous : INFORMATION CLIENT, DEMANDE CLIENT, Étude de faisabilité,
   Conditions contractuelles, Conflit d'intérêt, CHRONOTACHYGRAPHE, Validation) */
.os-th-section {
  background: var(--os-color-section-bg, #dbeafe);
  color: var(--os-color-section-text, #1e3a8a);
  font-weight: 700;
  font-size: var(--os-font-size-section, 14pt);
  text-transform: uppercase;
  padding: 0 2px;
  text-align: center;
  vertical-align: middle;
  line-height: 1.05;
  letter-spacing: 0.02em;
}

.os-th-label {
  width: 42%;
  background: var(--os-color-label-bg, #f8fafc);
  color: var(--os-color-label-text, #1e293b);
  font-weight: 700;
  font-size: var(--os-font-size-label, 9.75pt);
  padding: 1px 3px;
  text-align: left;
}

.os-td-val {
  background: #ffffff;
  color: var(--os-color-val-text, #060606);
  font-size: var(--os-font-size-value, 9.75pt);
  padding: 1px 3px;
}

.os-block {
  margin-top: 0;
}

.os-pad {
  padding: 1px 3px;
  font-size: var(--os-font-size-value, 9.75pt);
}

.valign-top {
  vertical-align: top;
}

.os-line-gap {
  margin-bottom: 2px;
}

.os-queue-detail {
  padding-left: 2px;
  font-size: var(--os-font-size-value, 9.25pt);
  color: var(--os-color-val-text, #060606);
}

.os-dotted-block {
  margin-top: 2px;
  min-height: 1.1em;
  border-bottom: 1px dotted #333;
  font-size: var(--os-font-size-value, 9.25pt);
}

.os-dotted-empty {
  margin-top: 2px;
}

/* Séparateurs horizontaux dans DEMANDE CLIENT */
.os-sep-row td {
  padding: 0 !important;
  border-top: none;
  border-bottom: none;
  vertical-align: middle;
}

.os-sep-line {
  display: block;
  margin: 2px 5px;
  border: 0;
  border-top: 1px solid var(--os-color-border, #94a3b8);
  height: 0;
}

.os-fais-width {
  width: 58%;
}

.os-obs-cell {
  width: 42%;
  border-left: 1px solid var(--os-color-border, #94a3b8);
}

.os-obs-title {
  font-weight: 700;
  font-size: 9pt;
  margin-bottom: 1px;
  text-align: center;
  color: #1e3a8a;
}

.os-obs-area {
  min-height: 10px;
  max-height: 36px;
  overflow: hidden;
  font-size: 9pt;
  line-height: 1.18;
  white-space: pre-wrap;
  border: 1px dashed var(--os-color-border, #94a3b8);
  padding: 2px 4px;
  background: var(--os-color-label-bg, #f8fafc);
}

.os-conditions {
  padding-top: 0;
  padding-bottom: 0;
}

.os-ul {
  margin: 0;
  padding-left: 1.1em;
}

.os-ul li {
  margin-bottom: 0.5px;
  line-height: 1.2;
}

.os-footnote {
  font-size: 7.6pt;
  font-style: italic;
  margin-top: 1px;
  color: #64748b;
}

.os-mono {
  font-family: 'Courier New', Courier, monospace;
}

/* ----- Chrono : 4 colonnes (libellé | valeur | libellé | valeur) ----- */
.os-chrono .os-td-val {
  width: 26%;
  vertical-align: middle;
}

.os-chrono-th {
  width: 14%;
  background: var(--os-color-label-bg, #f8fafc);
  font-weight: 700;
  font-size: var(--os-font-size-label, 9.25pt);
  padding: 1px 4px;
  text-align: left;
  vertical-align: middle;
}

.os-chrono-note {
  font-size: var(--os-font-size-value, 9.25pt);
  line-height: 1.16;
  background: #ffffff;
}

.os-diamond {
  color: #1565c0;
  margin-right: 4px;
  font-size: var(--os-font-size-value, 9.25pt);
}

/* ----- Validation (bloc unique FR + AR) ----- */
.os-validation-cell {
  vertical-align: top;
  padding-top: 2.5px !important;
  padding-bottom: 2.5px !important;
}

.os-val-block {
  font-size: var(--os-font-size-value, 9.25pt);
  line-height: 1.14;
  color: #000;
}

.os-val-ar {
  font-family: 'Segoe UI', 'Traditional Arabic', 'Noto Sans Arabic', 'Arial Unicode MS', serif;
  font-size: var(--os-font-size-arabic, 9.5pt);
  line-height: 1.18;
  direction: rtl;
  unicode-bidi: isolate;
  text-align: right;
}

.os-val-p {
  margin: 0 0 1px;
}

.os-val-name-line {
  direction: ltr;
  unicode-bidi: isolate;
  border-bottom: 1px dotted #333;
  padding: 0 6px 2px;
  min-width: 10em;
  display: inline-block;
  font-weight: 700;
  margin: 0 4px;
  vertical-align: baseline;
}

.os-val-checks-ar {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 8px;
  justify-content: flex-end;
  margin-bottom: 2px;
}

.os-val-check-item {
  white-space: nowrap;
}

.os-val-note-ar {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: flex-end;
  gap: 6px;
  margin-bottom: 0 !important;
}

.os-val-divider {
  border-top: 1px solid #cbd5e1;
  margin: 2px 0;
}

.os-val-fr-checks {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: flex-start;
  gap: 2px 4px;
  margin: 2px 0 3px;
}

.os-val-comment-fr {
  margin-bottom: 0 !important;
}

.os-val-comment-fr strong {
  margin-right: 6px;
}

.os-dots-block {
  display: block;
  min-height: 1.1em;
  margin-top: 2px;
  border-bottom: 1px dotted #333;
  word-break: break-word;
  padding: 2px 4px 1px;
}

.os-val-note-ar .os-dots-block--ar {
  flex: 1 1 180px;
  min-width: 120px;
  margin-top: 0;
  text-align: right;
}

.os-val-comment-fr .os-dots-block {
  margin-top: 2px;
}

.os-half-sign {
  width: 50%;
}

.os-visa-title {
  font-weight: 700;
  font-size: 9.25pt;
  margin-bottom: 1px;
  color: #1e293b;
}

.os-visa-date {
  font-size: 9.25pt;
  margin-bottom: 2px;
}

.os-print-tail {
  margin-top: -1px;
}

.os-visa-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.os-visa-cell {
  width: 50%;
  vertical-align: top;
}

.os-visa-date-row {
  display: flex;
  align-items: baseline;
  gap: 6px;
  font-size: 9.25pt;
  margin-bottom: 1.5px;
}

.os-date-fill {
  flex: 1;
  min-height: 1.25em;
  border-bottom: 1px dotted #475569;
  font-weight: 500;
}

.os-sig-slot {
  height: 72px;
  min-height: 72px;
  border: 1px dashed #64748b;
  background: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2px 4px;
  text-align: center;
}

.os-sig-img {
  display: block;
  margin: 0 auto;
  width: auto;
  height: 64px;
  max-height: 64px;
  max-width: 92%;
  object-fit: contain;
}

.os-sig-placeholder {
  color: #94a3b8;
  font-size: 9pt;
  font-style: italic;
}

.os-doc-footer {
  margin-top: 1.5px;
  padding: 0;
  font-size: var(--os-font-size-legal, 6.5pt);
  font-style: italic;
  text-align: center;
  line-height: 1;
  color: #64748b;
}

.os-doc-footer-p {
  margin: 0 0 1px;
}

.os-doc-footer-p--last {
  margin-bottom: 0;
}

@media print {
  /* Une seule page A4 — typographie professionnelle, claire et lisible pour remise au client */
  @page {
    size: A4 portrait;
    margin: 5mm 4.5mm 3.5mm 4.5mm;
  }

  .no-print {
    display: none !important;
  }

  .ordre-service-root {
    font-family: Calibri, 'Calibri (Corps)', Arial, Helvetica, sans-serif !important;
    font-size: 9.25pt !important;
    line-height: 1.16 !important;
    background: #fff !important;
    color: #060606 !important;
    overflow: visible !important;
    height: auto !important;
    max-height: none !important;
  }

  .ordre-service-sheet {
    max-width: none;
    width: 100%;
    margin: 0;
    padding: 0 !important;
    border: none;
    overflow: visible !important;
    page-break-after: avoid;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .os-header-grid td {
    padding: 2px 4px !important;
  }

  .os-header-title-cell {
    font-size: 16pt !important;
    font-weight: 800 !important;
    text-transform: uppercase !important;
    line-height: 1.12 !important;
    color: #1e3a8a !important;
    background: #eff6ff !important;
  }

  .os-header-smq-cell {
    font-size: 10pt !important;
    font-weight: 700 !important;
    line-height: 1.12 !important;
    color: #1e3a8a !important;
    background: #eff6ff !important;
  }

  .os-header-meta-cell {
    font-size: 9.5pt !important;
    line-height: 1.15 !important;
    color: #334155 !important;
    background: #eff6ff !important;
  }

  .os-header-logo-img {
    width: 34mm !important;
    max-width: 95% !important;
    max-height: 12.5mm !important;
  }

  .os-header-logo-wrap {
    min-height: 14mm !important;
  }

  .os-id-lines {
    margin: 0.5px 0 !important;
    padding: 0.5px 6px !important;
    font-size: 11.5pt !important;
    line-height: 1.14 !important;
    background: #eff6ff !important;
    border: 1px solid #cbd5e1 !important;
    border-left: 3.5px solid #1e40af !important;
    border-radius: 0 !important;
  }

  .os-id-line {
    margin-bottom: 1px !important;
  }

  .os-pad {
    padding: 1px 3px !important;
    font-size: 9.75pt !important;
    line-height: 1.12 !important;
  }

  .os-th-label,
  .os-td-val {
    padding: 1px 3px !important;
    font-size: 9.75pt !important;
    line-height: 1.12 !important;
  }

  .os-th-section {
    font-size: 14pt !important;
    padding: 0 2px !important;
    text-align: center !important;
    vertical-align: middle !important;
    line-height: 1.05 !important;
    background: #dbeafe !important;
    color: #1e3a8a !important;
  }

  .os-th-label {
    font-size: 9.75pt !important;
    background: #f8fafc !important;
    color: #1e293b !important;
  }

  .os-td-val {
    font-size: 9.75pt !important;
    background: #ffffff !important;
    color: #060606 !important;
  }

  .os-ul li {
    margin-bottom: 0.5px !important;
    line-height: 1.2 !important;
  }

  .os-line-gap {
    margin-bottom: 2px !important;
  }

  .os-sep-line {
    margin: 2px 5px !important;
    border-top-color: #94a3b8 !important;
  }

  .os-obs-area {
    min-height: 10px !important;
    max-height: 36px !important;
    padding: 2px 4px !important;
    font-size: 9pt !important;
    line-height: 1.18 !important;
    background: #f8fafc !important;
    border-color: #94a3b8 !important;
  }

  .os-obs-title {
    font-size: 9pt !important;
    font-weight: 800 !important;
    margin-bottom: 1px !important;
    color: #1e3a8a !important;
  }

  .os-chrono-note {
    padding: 2px 4px !important;
    font-size: 9pt !important;
    line-height: 1.18 !important;
    print-color-adjust: exact;
    -webkit-print-color-adjust: exact;
  }

  .os-chrono-th {
    padding: 1px 4px !important;
    font-size: 9.25pt !important;
    background: #f8fafc !important;
  }

  .os-validation-cell {
    padding: 2.5px 5px !important;
  }

  .os-val-block {
    font-size: 9.25pt !important;
    line-height: 1.14 !important;
  }

  .os-val-ar,
  .os-val-ar .os-val-p,
  .os-val-checks-ar,
  .os-val-note-ar {
    font-family: 'Segoe UI', 'Traditional Arabic', 'Noto Sans Arabic', 'Arial Unicode MS', Tahoma, serif !important;
    font-size: 9.5pt !important;
    direction: rtl !important;
    unicode-bidi: isolate !important;
    text-align: right !important;
    line-height: 1.18 !important;
  }

  .os-val-name-line {
    direction: ltr !important;
    unicode-bidi: isolate !important;
    font-family: Calibri, 'Calibri (Corps)', Arial, Helvetica, sans-serif !important;
  }

  .os-val-p {
    margin: 0 0 1px !important;
  }

  .os-val-checks-ar {
    gap: 4px 8px !important;
    margin-bottom: 2px !important;
  }

  .os-val-fr-checks {
    gap: 4px 8px !important;
    margin: 2px 0 3px !important;
  }

  .os-val-divider {
    margin: 2px 0 3px !important;
  }

  .os-dots-block {
    min-height: 1.1em !important;
    margin-top: 2px !important;
  }

  .os-sig-slot {
    height: 76px !important;
    min-height: 76px !important;
    padding: 2px 4px !important;
    text-align: center !important;
    border-color: #64748b !important;
    background: #ffffff !important;
  }

  .os-sig-img {
    display: block !important;
    margin: 0 auto !important;
    width: auto !important;
    max-height: 68px !important;
    height: 68px !important;
    max-width: 92% !important;
  }

  .os-visa-title {
    font-size: 9.25pt !important;
    font-weight: 800 !important;
    margin-bottom: 1px !important;
    color: #1e293b !important;
  }

  .os-visa-date-row {
    font-size: 9.25pt !important;
    margin-bottom: 1.5px !important;
  }

  .os-doc-footer {
    margin-top: 1.5px !important;
    padding: 0 !important;
    font-size: 6.5pt !important;
    line-height: 1 !important;
    color: #64748b !important;
    page-break-inside: avoid;
    break-inside: avoid;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .os-doc-footer-p {
    margin-bottom: 1px !important;
  }

  .os-visa-table {
    page-break-inside: avoid;
    break-inside: avoid;
  }

  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
    color-adjust: exact !important;
  }

  .os-th-section {
    background: #dbeafe !important;
    color: #1e3a8a !important;
    text-align: center !important;
    vertical-align: middle !important;
    padding: 0 2px !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }

  .os-th-label {
    background: #f8fafc !important;
    color: #1e293b !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }

  .os-td-val {
    background: #ffffff !important;
    color: #060606 !important;
  }

  .os-header-smq-cell {
    background: #eff6ff !important;
    color: #1e3a8a !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }

  .os-header-title-cell {
    background: #eff6ff !important;
    color: #1e3a8a !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }

  .os-id-lines {
    background: #eff6ff !important;
    border-left: 3.5px solid #1e40af !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }

  .os-date-fill {
    border-bottom-color: #475569 !important;
    min-height: 1em !important;
  }

  .os-footnote {
    font-size: 6.5pt !important;
    margin-top: 2px !important;
  }
}
</style>

<!-- Impression navigateur (Ctrl+P) : complément si l’utilisateur n’utilise pas le PDF -->
<style lang="scss">
@media print {
  html.print-ordre-service-only #ordre-service-print-root,
  html.print-ordre-service-only #ordre-service-print-root .ordre-service-sheet,
  html.print-ordre-service-only #ordre-service-print-root .os-print-tail {
    visibility: visible !important;
    display: block !important;
    overflow: visible !important;
    max-height: none !important;
    height: auto !important;
  }

  html.print-ordre-service-only #ordre-service-print-root table {
    break-inside: auto;
  }

  html.print-ordre-service-only #ordre-service-print-root .os-visa-table,
  html.print-ordre-service-only #ordre-service-print-root .os-doc-footer {
    break-inside: avoid;
    page-break-inside: avoid;
  }

  html.print-ordre-service-only #ordre-service-print-root,
  html.print-ordre-service-only #ordre-service-print-root *:not(.os-val-ar):not(.os-val-ar *) {
    font-family: Calibri, "Calibri (Corps)", "Segoe UI", Arial, Helvetica, sans-serif !important;
    font-size: 13px !important;
  }

  html.print-ordre-service-only #ordre-service-print-root .os-val-ar,
  html.print-ordre-service-only #ordre-service-print-root .os-val-ar .os-val-p,
  html.print-ordre-service-only #ordre-service-print-root .os-val-checks-ar,
  html.print-ordre-service-only #ordre-service-print-root .os-val-note-ar {
    font-family: 'Segoe UI', 'Traditional Arabic', 'Noto Sans Arabic', 'Arial Unicode MS', Tahoma, serif !important;
    direction: rtl !important;
    unicode-bidi: isolate !important;
    text-align: right !important;
  }

  html.print-ordre-service-only #ordre-service-print-root .os-val-name-line {
    font-family: Calibri, "Calibri (Corps)", Arial, Helvetica, sans-serif !important;
    direction: ltr !important;
    unicode-bidi: isolate !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
  }

  html.print-ordre-service-only #ordre-service-print-root {
    font-size: 13px !important;
  }

  html.print-ordre-service-only #ordre-service-print-root :where(.os-header-title, .os-title, .os-section-title, h1, h2) {
    font-size: 13.5px !important;
    font-weight: 800 !important;
  }
}
</style>
