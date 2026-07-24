/** Normalise 12 / 12V / 24 / 24V pour affichage fiche (cases cochées). */
export function normalizeChronoVoltageLabel(v) {
  const raw = String(v ?? '').trim().toUpperCase().replace(/\s/g, '')
  if (raw === '12' || raw === '12V') return '12V'
  if (raw === '24' || raw === '24V') return '24V'
  return null
}
