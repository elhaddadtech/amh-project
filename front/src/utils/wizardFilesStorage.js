/**
 * Persistance des fichiers du wizard (Carte grise, Carnet métrologique) dans IndexedDB.
 * Permet de conserver les photos même si l'utilisateur ferme la modale « Nouvelle demande »
 * pour effectuer une autre tâche puis revient.
 */

const DB_NAME = 'amh_wizard_files_db'
const DB_VERSION = 1
const STORE_NAME = 'files'

let dbInstance = null

function openDb() {
  if (dbInstance) return Promise.resolve(dbInstance)
  return new Promise((resolve) => {
    if (typeof window === 'undefined' || !window.indexedDB) {
      resolve(null)
      return
    }
    try {
      const req = window.indexedDB.open(DB_NAME, DB_VERSION)
      req.onupgradeneeded = (e) => {
        const db = e.target.result
        if (!db.objectStoreNames.contains(STORE_NAME)) {
          db.createObjectStore(STORE_NAME, { keyPath: 'id' })
        }
      }
      req.onsuccess = () => {
        dbInstance = req.result
        resolve(dbInstance)
      }
      req.onerror = () => {
        console.warn('IndexedDB inaccessible pour les fichiers wizard:', req.error)
        resolve(null)
      }
    } catch (e) {
      console.warn('Erreur ouverture IndexedDB:', e)
      resolve(null)
    }
  })
}

/**
 * Sauvegarde les photos sélectionnées (File / Blob) dans IndexedDB.
 *
 * @param {string} storageKey Clé d'isolation (ex. 'amh_demande_wizard_modal')
 * @param {object} wizardFiles Objet contenant les paires de photos
 */
export async function saveWizardFiles(storageKey, wizardFiles) {
  if (!wizardFiles || typeof wizardFiles !== 'object') return
  const db = await openDb()
  if (!db) return

  return new Promise((resolve) => {
    try {
      const tx = db.transaction(STORE_NAME, 'readwrite')
      const store = tx.objectStore(STORE_NAME)

      const slots = ['carte_grise_vehicule', 'carnet_metrologique']
      for (const slot of slots) {
        const pair = Array.isArray(wizardFiles[slot]) ? wizardFiles[slot] : [null, null]
        for (let idx = 0; idx < 2; idx++) {
          const file = pair[idx]
          const id = `${storageKey}:${slot}:${idx}`
          if (file instanceof File || file instanceof Blob) {
            store.put({
              id,
              storageKey,
              slot,
              idx,
              blob: file,
              name: file.name || `photo_${slot}_${idx + 1}.jpg`,
              type: file.type || 'image/jpeg',
              lastModified: file.lastModified || Date.now(),
            })
          } else {
            store.delete(id)
          }
        }
      }

      tx.oncomplete = () => resolve(true)
      tx.onerror = () => resolve(false)
    } catch (e) {
      console.warn('Erreur sauvegarde photos wizard dans IndexedDB:', e)
      resolve(false)
    }
  })
}

/**
 * Charge les photos sauvegardées depuis IndexedDB pour une storageKey donnée.
 *
 * @param {string} storageKey
 * @returns {Promise<{carte_grise_vehicule: Array<File|null>, carnet_metrologique: Array<File|null>}>}
 */
export async function loadWizardFiles(storageKey) {
  const result = {
    carte_grise_vehicule: [null, null],
    carnet_metrologique: [null, null],
  }
  const db = await openDb()
  if (!db) return result

  return new Promise((resolve) => {
    try {
      const tx = db.transaction(STORE_NAME, 'readonly')
      const store = tx.objectStore(STORE_NAME)
      const req = store.getAll()

      req.onsuccess = () => {
        const records = req.result || []
        for (const r of records) {
          if (r && r.storageKey === storageKey && result[r.slot] && (r.idx === 0 || r.idx === 1)) {
            if (r.blob) {
              try {
                const file = new File([r.blob], r.name || `photo_${r.idx + 1}.jpg`, {
                  type: r.type || 'image/jpeg',
                  lastModified: r.lastModified || Date.now(),
                })
                result[r.slot][r.idx] = file
              } catch {
                /* fallback si File constructeur non supporté */
                result[r.slot][r.idx] = r.blob
              }
            }
          }
        }
        resolve(result)
      }
      req.onerror = () => resolve(result)
    } catch (e) {
      console.warn('Erreur chargement photos wizard depuis IndexedDB:', e)
      resolve(result)
    }
  })
}

/**
 * Supprime toutes les photos sauvegardées pour cette storageKey (ex. brouillon effacé ou demande créée).
 *
 * @param {string} storageKey
 */
export async function clearWizardFiles(storageKey) {
  const db = await openDb()
  if (!db) return

  return new Promise((resolve) => {
    try {
      const tx = db.transaction(STORE_NAME, 'readwrite')
      const store = tx.objectStore(STORE_NAME)
      const slots = ['carte_grise_vehicule', 'carnet_metrologique']
      for (const slot of slots) {
        for (let idx = 0; idx < 2; idx++) {
          store.delete(`${storageKey}:${slot}:${idx}`)
        }
      }
      tx.oncomplete = () => resolve(true)
      tx.onerror = () => resolve(false)
    } catch {
      resolve(false)
    }
  })
}
