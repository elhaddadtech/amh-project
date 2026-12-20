import { fetchDemandeReportDataCached } from './demandeReportDataCache'
import {
  prefetchOrdreServicePdfBlob,
  prefetchCertificatInstallationPdfBlob,
  prefetchCertificatVerificationPeriodiquePdfBlob,
  prefetchCertificatInstallationProvisoirePdfBlob,
  prefetchFicheInstallationPdfBlob,
  prefetchFicheInterventionVpPdfBlob,
  prefetchFicheInterventionVaiPdfBlob,
  prefetchRapportVerificationPdfBlob,
  prefetchRapportDemandeRejeteePdfBlob,
  fetchPlaquetteControleVpHtml,
  fetchPlaquetteInstallationHtml,
} from './ordreServicePdfActions'
import {
  demandeSupportsRapportVerification,
  demandeRapportVerificationAccessible,
  demandeSupportsFicheInstallation,
  demandeFicheInstallationAccessible,
  demandeSupportsFicheInterventionVai,
  demandeFicheInterventionVaiAccessible,
  demandeSupportsFicheInterventionVp,
  demandeFicheInterventionVpAccessible,
  demandeSupportsCertificatInstallation,
  demandeCertificatInstallationAccessible,
  demandeCertificatInstallationProvisoireAccessible,
  demandeCertificatVerificationPeriodiqueAccessible,
  demandeSupportsRapportDemandeRejetee,
  demandeRapportDemandeRejeteeAccessible,
  demandeSupportsPlaquetteInstallation,
  demandeVpPrestationSeule,
  demandeInstallationPrestationSeule,
  isDemandeNonConforme,
  test1000mEstConforme,
} from './demandeListDisplay'

/**
 * Préchauffe en arrière-plan les données JSON et PDF de tous les documents
 * accessibles d'une demande.
 *
 * @param {import('axios').AxiosInstance} http
 * @param {object} d demande (ligne de liste ou détail)
 * @param {{ canViewOrdreService?: boolean }} [options]
 */
export function prefetchDemandeDocuments(http, d, options = {}) {
  if (!d || !d.id) return
  const id = d.id
  const canView = options.canViewOrdreService !== false
  if (canView) {
    fetchDemandeReportDataCached(http, `/demandes/${id}/ordre-service`).catch(() => {})
    prefetchOrdreServicePdfBlob(http, id)
  }
  if (demandeRapportVerificationAccessible(d) && !isDemandeNonConforme(d) && demandeSupportsRapportVerification(d)) {
    fetchDemandeReportDataCached(http, `/demandes/${id}/rapport-verification`).catch(() => {})
    prefetchRapportVerificationPdfBlob(http, id)
  }
  if (demandeRapportDemandeRejeteeAccessible(d) && demandeSupportsRapportDemandeRejetee(d)) {
    fetchDemandeReportDataCached(http, `/demandes/${id}/rapport-demande-rejetee`).catch(() => {})
    prefetchRapportDemandeRejeteePdfBlob(http, id)
  }
  if (demandeFicheInstallationAccessible(d) && demandeSupportsFicheInstallation(d)) {
    fetchDemandeReportDataCached(http, `/demandes/${id}/fiche-installation`).catch(() => {})
    prefetchFicheInstallationPdfBlob(http, id)
  }
  if (demandeFicheInterventionVaiAccessible(d) && demandeSupportsFicheInterventionVai(d)) {
    fetchDemandeReportDataCached(http, `/demandes/${id}/fiche-intervention-vai`).catch(() => {})
    prefetchFicheInterventionVaiPdfBlob(http, id)
  }
  if (demandeFicheInterventionVpAccessible(d) && demandeSupportsFicheInterventionVp(d)) {
    fetchDemandeReportDataCached(http, `/demandes/${id}/fiche-intervention-vp`).catch(() => {})
    prefetchFicheInterventionVpPdfBlob(http, id)
  }
  if (demandeCertificatInstallationAccessible(d) && demandeSupportsCertificatInstallation(d)) {
    fetchDemandeReportDataCached(http, `/demandes/${id}/certificat-installation`).catch(() => {})
    prefetchCertificatInstallationPdfBlob(http, id)
  }
  if (demandeCertificatInstallationProvisoireAccessible(d) && demandeInstallationPrestationSeule(d)) {
    fetchDemandeReportDataCached(http, `/demandes/${id}/certificat-installation-provisoire`).catch(() => {})
    prefetchCertificatInstallationProvisoirePdfBlob(http, id)
  }
  if (demandeCertificatVerificationPeriodiqueAccessible(d) && demandeVpPrestationSeule(d)) {
    fetchDemandeReportDataCached(http, `/demandes/${id}/certificat-verification-periodique`).catch(() => {})
    prefetchCertificatVerificationPeriodiquePdfBlob(http, id)
  }
  if (demandeSupportsPlaquetteInstallation(d) && !isDemandeNonConforme(d) && test1000mEstConforme(d)) {
    fetchPlaquetteInstallationHtml(http, id, { embed: true, fresh: false }).catch(() => {})
  }
  if (demandeVpPrestationSeule(d)) {
    fetchPlaquetteControleVpHtml(http, id, { embed: true, fresh: false }).catch(() => {})
  }
}
