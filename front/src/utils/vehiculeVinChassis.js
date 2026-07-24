/** Longueur max alignée sur la colonne BDD `vehicules.numero_chassis`. */
export const VIN_CHASSIS_LENGTH = 50

/** Saisie libre (trim + plafond), sans format VIN imposé. */
export function sanitizeChassisVinInput(raw) {
  return String(raw ?? '')
    .trim()
    .slice(0, VIN_CHASSIS_LENGTH)
}

/** Stockage : même nettoyage léger. */
export function normalizeChassisVinForStorage(raw) {
  return sanitizeChassisVinInput(raw)
}

/** @deprecated Conservé pour compat — toujours vrai si non vide après trim. */
export function isVinChassisFormat(normalized) {
  return String(normalized ?? '').trim().length > 0
}
