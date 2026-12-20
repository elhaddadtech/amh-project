// Préférences d'imprimante par type de document.
// Stockées dans le navigateur (localStorage), donc propres à chaque poste/utilisateur.
// Clé d'un document → imprimante choisie (string) ou null (imprimante par défaut).

const STORAGE_KEY = 'amh_printer_prefs_v1'

export const PRINTER_DOC_TYPES = [
  { key: 'ordre-service', label: 'Ordre de service' },
  { key: 'fiche-installation', label: 'Fiche d’installation' },
  { key: 'certificat-installation', label: 'Certificat d’installation' },
  { key: 'certificat-installation-provisoire', label: 'Certificat provisoire d’installation' },
  { key: 'certificat-verification-periodique', label: 'Certificat de vérification périodique' },
  { key: 'fiche-intervention-vp', label: 'Fiche d’intervention VP' },
  { key: 'fiche-intervention-vai', label: 'Fiche d’intervention VAI' },
  { key: 'rapport-verification', label: 'Rapport de vérification' },
  { key: 'rapport-demande-rejetee', label: 'Rapport de demande rejetée' },
  { key: 'plaquette-installation', label: 'Plaquette d’installation' },
  { key: 'plaquette-controle-vp', label: 'Plaquette de contrôle VP' },
]

function readAll() {
  try {
    if (typeof localStorage === 'undefined') return {}
    const raw = localStorage.getItem(STORAGE_KEY)
    if (!raw) return {}
    const parsed = JSON.parse(raw)
    return parsed && typeof parsed === 'object' ? parsed : {}
  } catch {
    return {}
  }
}

function writeAll(prefs) {
  try {
    if (typeof localStorage === 'undefined') return
    localStorage.setItem(STORAGE_KEY, JSON.stringify(prefs || {}))
  } catch {
    /* ignore */
  }
}

export function getAllPrinterPrefs() {
  return readAll()
}

export function setAllPrinterPrefs(prefs) {
  writeAll(prefs || {})
}

export function getPrinterForDoc(docType) {
  if (!docType) return null
  const prefs = readAll()
  const v = prefs[docType]
  return typeof v === 'string' && v.trim() ? v.trim() : null
}

export function setPrinterForDoc(docType, printerName) {
  if (!docType) return
  const prefs = readAll()
  if (printerName && String(printerName).trim()) {
    prefs[docType] = String(printerName).trim()
  } else {
    delete prefs[docType]
  }
  writeAll(prefs)
}

export function clearPrinterPrefs() {
  try {
    if (typeof localStorage !== 'undefined') localStorage.removeItem(STORAGE_KEY)
  } catch {
    /* ignore */
  }
}