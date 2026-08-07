import http from '../api/http'
import { createBlobFileSaver } from './saveBlobAsFile'

/**
 * Télécharge l’export Excel des demandes avec les mêmes filtres que la liste.
 *
 * @param {Record<string, unknown>} params tab, statut, date_from, date_to, q, scope
 */
export async function downloadDemandesExcel(params = {}) {
  const fallbackFilename = `demandes-export-${new Date().toISOString().slice(0, 10)}.xlsx`
  const saver = await createBlobFileSaver(fallbackFilename, {
    description: 'Fichier Excel',
    mimeType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    extensions: ['.xlsx'],
  })
  if (saver.cancelled) return saver

  const response = await http.get('/demandes/export/excel', {
    params,
    responseType: 'blob',
    skipLoadingBar: true,
  })

  const blob = response.data instanceof Blob
    ? response.data
    : new Blob([response.data], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      })

  await saver.save(blob)
  return { method: saver.method, filename: saver.filename }
}
