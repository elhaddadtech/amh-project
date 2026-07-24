import { useChronoReferencesStore } from '../stores/chronoReferences'

/** Compatibilité : lisons toujours l’état Pinia (listes actives après fetch API). */
export function getChronoMarquesList() {
  return useChronoReferencesStore().wizardMarques
}

export function getChronoVmaxList() {
  return useChronoReferencesStore().wizardVMax
}

export function chronoTypesForMarqueCached(marque) {
  const k = String(marque ?? '').trim()
  return useChronoReferencesStore().wizardTypesByMarque[k] ?? []
}

export function chronoHomologationForMarqueCached(marque) {
  const k = String(marque ?? '').trim()
  return useChronoReferencesStore().wizardHomologationsByMarque[k] ?? []
}

export function ensureChronoReferencesLoaded() {
  return useChronoReferencesStore().fetchWizardReferences(false)
}

/** Invalide le cache wizard (ex. avant rechargement après admin). */
export function resetChronoReferencesCache() {
  useChronoReferencesStore().invalidateWizardReferences()
}

/**
 * Aligne une marque issue du serveur sur l’entrée canonique de la liste wizard (casse / espaces).
 * Si la liste n’est pas encore chargée ou aucune correspondance : retourne la chaîne trimée d’origine.
 */
export function resolveChronoMarqueForWizard(raw) {
  const s = String(raw ?? '').trim()
  if (!s) return ''
  const list = getChronoMarquesList()
  if (!Array.isArray(list) || list.length === 0) return s
  if (list.includes(s)) return s
  const lower = s.toLowerCase()
  const hit = list.find((m) => String(m ?? '').trim().toLowerCase() === lower)
  return hit != null ? String(hit) : s
}
