import http from '../api/http'
import { buildPhotoFilename, resolvePhotoApiEndpoint } from './downloadPhotoFile'

/**
 * Impression directe d'une photo (document de demande, photo véhicule, preuve VAI/VP…).
 *
 * Le rendu se fait dans un iframe isolé (aucun layout de l'app, comme pour les PDF) :
 * l'image est centrée et redimensionnée pour tenir sur une page, puis la boîte
 * d'impression du navigateur / WebView est ouverte.
 *
 * @param {object|null} photo Photo API (id, url, description, chemin_fichier…)
 * @param {{ url?: string, filename?: string, title?: string }} [options]
 * @returns {Promise<boolean>} true si la boîte d'impression a été ouverte.
 */
export async function printPhotoFile(photo = null, options = {}) {
  if (typeof document === 'undefined') return false

  const resolved = await resolvePrintableSource(photo, options)
  const label = String(
    options.title
    || options.filename
    || buildPhotoFilename(photo, { ...options, url: options.url || photo?.url || '' })
    || 'Photo',
  ).trim()

  const frame = document.createElement('iframe')
  frame.setAttribute('aria-hidden', 'true')
  frame.setAttribute('title', label)
  frame.style.cssText =
    'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none;'
  document.body.appendChild(frame)

  let cleanupTimer = null
  const cleanup = () => {
    if (cleanupTimer) {
      clearTimeout(cleanupTimer)
      cleanupTimer = null
    }
    if (frame.parentNode) frame.remove()
    if (resolved.revoke) {
      try {
        URL.revokeObjectURL(resolved.url)
      } catch {
        /* ignore */
      }
    }
  }

  try {
    const doc = frame.contentDocument
    if (!doc) throw new Error("Impression indisponible sur cet appareil.")

    doc.open()
    doc.write(buildPrintHtml(resolved.url, label))
    doc.close()

    const ready = await waitForPrintImage(doc)
    if (!ready) throw new Error("Impossible de préparer l'image pour l'impression.")

    frame.contentWindow?.focus()
    frame.contentWindow?.print()

    /* La boîte d'impression peut rester ouverte longtemps : on ne révoque pas trop tôt. */
    cleanupTimer = setTimeout(cleanup, 60000)
    return true
  } catch (e) {
    cleanup()
    /* Dernier recours : ouvrir l'image dans un nouvel onglet (le navigateur peut l'imprimer). */
    if (!resolved.revoke) {
      try {
        window.open(resolved.url, '_blank', 'noopener')
        return false
      } catch {
        /* ignore */
      }
    }
    throw e
  }
}

const PRINT_CSS = `
  @page { margin: 10mm; }
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; background: #fff; }
  body {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
  }
  img {
    display: block;
    max-width: 100%;
    max-height: 100vh;
    width: auto;
    height: auto;
    object-fit: contain;
  }
  @media print {
    body { min-height: 0; }
  }
`

function buildPrintHtml(src, title) {
  return `<!DOCTYPE html><html><head><meta charset="utf-8"><title>${escapeHtml(title)}</title><style>${PRINT_CSS}</style></head><body><img id="print-photo" src="${escapeHtml(src)}" alt="${escapeHtml(title)}"></body></html>`
}

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
}

function waitForPrintImage(doc, timeoutMs = 10000) {
  return new Promise((resolve) => {
    const img = doc.getElementById('print-photo')
    if (!img) {
      resolve(false)
      return
    }
    if (img.complete) {
      resolve(img.naturalWidth > 0)
      return
    }

    let done = false
    const finish = (ok) => {
      if (done) return
      done = true
      img.removeEventListener('load', onLoad)
      img.removeEventListener('error', onError)
      clearTimeout(timer)
      resolve(ok)
    }
    const onLoad = () => finish(img.naturalWidth > 0)
    const onError = () => finish(false)
    const timer = setTimeout(() => finish(false), timeoutMs)

    img.addEventListener('load', onLoad, { once: true })
    img.addEventListener('error', onError, { once: true })
  })
}

/** Résout la meilleure source imprimable : blob local, URL publique ou fichier API protégé. */
async function resolvePrintableSource(photo, options = {}) {
  const sourceUrl = String(options.url || photo?.url || '').trim()

  if (sourceUrl.startsWith('blob:') || sourceUrl.startsWith('data:')) {
    return { url: sourceUrl, revoke: false }
  }

  const endpoint = resolvePhotoApiEndpoint(photo, sourceUrl)
  if (!endpoint) throw new Error("URL de la photo introuvable.")

  if (/^(https?:)?\/\//i.test(endpoint)) {
    const absolute = endpoint.startsWith('//') ? `${window.location.protocol}${endpoint}` : endpoint
    return { url: absolute, revoke: false }
  }

  const { data } = await http.get(endpoint, {
    responseType: 'blob',
    skipLoadingBar: true,
    headers: { Accept: '*/*' },
  })
  const blob = data instanceof Blob ? data : new Blob([data])
  if (!blob.size) throw new Error('Fichier image vide.')

  return { url: URL.createObjectURL(blob), revoke: true }
}
