export const SAVE_CANCELLED_CODE = 'SAVE_CANCELLED'

export function isSaveCancelledError(error) {
  return error?.code === SAVE_CANCELLED_CODE || error?.name === 'AbortError'
}

function normalizeExtension(ext) {
  if (!ext) return ''
  const s = String(ext).trim()
  return s ? (s.startsWith('.') ? s : `.${s}`) : ''
}

function filenameWithExtension(filename, extensions = []) {
  const base = String(filename || 'document').trim() || 'document'
  const normalizedExtensions = extensions.map(normalizeExtension).filter(Boolean)
  if (normalizedExtensions.length === 0) return base
  const lower = base.toLowerCase()
  if (normalizedExtensions.some((ext) => lower.endsWith(ext.toLowerCase()))) return base
  return `${base}${normalizedExtensions[0]}`
}

function saveWithDownloadAnchor(blob, filename) {
  const url = URL.createObjectURL(blob)
  try {
    const a = document.createElement('a')
    a.href = url
    a.download = filename
    a.rel = 'noopener'
    document.body.appendChild(a)
    a.click()
    a.remove()
  } finally {
    setTimeout(() => URL.revokeObjectURL(url), 5000)
  }
}

function buildPickerTypes({ description, mimeType, extensions }) {
  const normalizedExtensions = extensions.map(normalizeExtension).filter(Boolean)
  if (!mimeType || normalizedExtensions.length === 0) return undefined
  return [{
    description: description || 'Fichier',
    accept: { [mimeType]: normalizedExtensions },
  }]
}

export async function saveBlobAsFile(blob, filename, options = {}) {
  const saver = await createBlobFileSaver(filename, {
    ...options,
    mimeType: options.mimeType || blob?.type,
  })
  if (saver.cancelled) return saver
  await saver.save(blob)
  return { method: saver.method, filename: saver.filename }
}

export async function createBlobFileSaver(filename, options = {}) {
  const extensions = Array.isArray(options.extensions) ? options.extensions : []
  const safeFilename = filenameWithExtension(filename, extensions)
  const pickerTypes = buildPickerTypes({
    description: options.description,
    mimeType: options.mimeType,
    extensions,
  })

  if (
    typeof window !== 'undefined' &&
    typeof window.showSaveFilePicker === 'function' &&
    window.isSecureContext !== false
  ) {
    try {
      const handle = await window.showSaveFilePicker({
        suggestedName: safeFilename,
        types: pickerTypes,
        excludeAcceptAllOption: false,
      })
      return {
        method: 'picker',
        filename: handle.name || safeFilename,
        async save(blob) {
          const writable = await handle.createWritable()
          await writable.write(blob)
          await writable.close()
        },
      }
    } catch (error) {
      if (isSaveCancelledError(error)) {
        return { method: 'picker', filename: safeFilename, cancelled: true }
      }
      console.warn('Save picker unavailable, falling back to browser download.', error)
    }
  }

  return {
    method: 'download',
    filename: safeFilename,
    save(blob) {
      saveWithDownloadAnchor(blob, safeFilename)
    },
  }
}
