/**
 * Origine HTTP(S) du backend (sans /api), dérivée de VITE_API_URL.
 */
export function apiOriginFromEnv() {
  const base = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api'
  try {
    return new URL(base).origin
  } catch {
    return ''
  }
}

/**
 * Prépare l’URL pour <img> : data URL et http(s) inchangés ;
 * chemins relatifs (/storage/...) préfixés par l’origine API (SPA/Tauri ≠ backend).
 */
export function signatureMediaSrc(src) {
  if (src == null) {
    return null
  }
  const s = String(src).trim()
  if (!s) {
    return null
  }
  if (s.toLowerCase().startsWith('data:')) {
    return s
  }
  if (/^https?:\/\//i.test(s)) {
    return s
  }
  const origin = apiOriginFromEnv()
  if (!origin) {
    return s
  }
  if (s.startsWith('/')) {
    return origin + s
  }
  return `${origin}/${s}`
}
