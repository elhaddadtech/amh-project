export const DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT = 'MCI/CA AL AI 15/2025\nNM ISO/CEI 17020'
export const DEFAULT_RAPPORT_VERIFICATION_SEMAC_COLOR = '#00843D'

export function normalizeRapportVerificationSemacText(value) {
  const raw = String(value ?? '').replace(/\r\n/g, '\n').replace(/\r/g, '\n').trim()
  if (!raw || raw === 'AI 15/2025') {
    return DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT
  }

  const singleLine = raw.replace(/\s+/g, ' ')
  if (singleLine.toUpperCase() === 'MCI/CA AL AI 15/2025 NM ISO/CEI 17020') {
    return DEFAULT_RAPPORT_VERIFICATION_SEMAC_TEXT
  }

  return raw
}

export function rapportVerificationSemacLines(value) {
  return normalizeRapportVerificationSemacText(value)
    .split('\n')
    .map((line) => line.trim())
    .filter(Boolean)
}

export function normalizeRapportVerificationSemacColor(value) {
  const color = String(value ?? '').trim()
  return /^#[0-9a-f]{6}$/i.test(color) ? color.toUpperCase() : DEFAULT_RAPPORT_VERIFICATION_SEMAC_COLOR
}
