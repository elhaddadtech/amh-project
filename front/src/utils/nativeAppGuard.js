/**
 * Comportement « application native » (EXE Tauri / APK Capacitor).
 *
 * L'interface ne doit pas se comporter comme une page web ouverte dans un
 * navigateur : pas de menu contextuel (clic droit / appui long), pas de
 * sélection de texte, pas de copie accidentelle (Ctrl+C / Ctrl+A / Ctrl+X),
 * pas d'outils de développement.
 *
 * La saisie reste normale dans les champs (input, textarea, select,
 * contenteditable) : sélection au clavier, copier/coller, menu contextuel.
 * Les boutons « copier » internes à l'application utilisent
 * `withNativeCopyAllowed()` pour continuer à fonctionner.
 *
 * Sans effet hors application native (navigateur) et en développement.
 */

const EDITABLE_SELECTOR = [
  'input',
  'textarea',
  'select',
  '[contenteditable="true"]',
  '[contenteditable=""]',
].join(', ')

function isNativeShell() {
  if (typeof window === 'undefined') return false
  if (window.__TAURI__) return true

  const capacitor = window.Capacitor
  if (!capacitor) return false

  if (capacitor.isNative === true) return true

  if (typeof capacitor.isNativePlatform === 'function' && capacitor.isNativePlatform()) {
    return true
  }

  const platform =
    typeof capacitor.getPlatform === 'function' ? capacitor.getPlatform() : capacitor.platform

  return Boolean(platform && platform !== 'web')
}

function isEditableTarget(target) {
  if (!target || typeof target.closest !== 'function') return false
  const field = target.closest(EDITABLE_SELECTOR)
  if (!field) return false
  if (field.disabled) return false
  if ('readOnly' in field && field.readOnly) return false
  return true
}

function copyAllowed() {
  return window.__amhAllowCopy === true
}

/**
 * Autorise temporairement la copie programmée par l'application
 * (navigator.clipboard ou document.execCommand('copy')).
 */
export function withNativeCopyAllowed(callback) {
  if (typeof window === 'undefined') return callback()
  const previous = window.__amhAllowCopy === true
  window.__amhAllowCopy = true
  try {
    return callback()
  } finally {
    window.__amhAllowCopy = previous
  }
}

export function installNativeAppGuard(options = {}) {
  if (typeof window === 'undefined' || typeof document === 'undefined') return
  if (!isNativeShell()) return
  if (import.meta.env.DEV && options.force !== true) return

  document.documentElement.classList.add('native-app')

  const shouldIgnore = (event) => copyAllowed() || isEditableTarget(event.target)

  document.addEventListener(
    'contextmenu',
    (event) => {
      if (shouldIgnore(event)) return
      event.preventDefault()
    },
    { capture: true },
  )

  document.addEventListener(
    'selectstart',
    (event) => {
      if (shouldIgnore(event)) return
      event.preventDefault()
    },
    { capture: true },
  )

  for (const type of ['copy', 'cut']) {
    document.addEventListener(
      type,
      (event) => {
        if (shouldIgnore(event)) return
        event.preventDefault()
      },
      { capture: true },
    )
  }

  document.addEventListener(
    'dragstart',
    (event) => {
      if (shouldIgnore(event)) return
      event.preventDefault()
    },
    { capture: true },
  )

  document.addEventListener(
    'keydown',
    (event) => {
      if (copyAllowed()) return

      const key = String(event.key || '').toLowerCase()
      const mod = event.ctrlKey || event.metaKey
      const editable = isEditableTarget(event.target)

      // Copier / couper / tout sélectionner hors champ de saisie.
      if (mod && !event.shiftKey && !event.altKey && ['a', 'c', 'x'].includes(key) && !editable) {
        event.preventDefault()
        return
      }

      // Outils de développement et rechargement de la page.
      const devtools =
        event.key === 'F12' ||
        (mod && event.shiftKey && ['i', 'j', 'c'].includes(key)) ||
        (mod && key === 'u')
      const reload = event.key === 'F5' || (mod && !event.shiftKey && key === 'r')

      if (devtools || reload) {
        event.preventDefault()
      }
    },
    { capture: true },
  )
}
