import http from '../api/http'

/**
 * Télécharge l’export Excel des demandes avec les mêmes filtres que la liste.
 *
 * @param {Record<string, unknown>} params tab, statut, date_from, date_to, q, scope
 */
export async function downloadDemandesExcel(params = {}) {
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

  const disposition = response.headers?.['content-disposition'] || ''
  const match = /filename="?([^";\n]+)"?/i.exec(disposition)
  const filename = match?.[1]?.trim() || `demandes-export-${new Date().toISOString().slice(0, 10)}.xlsx`

  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename.endsWith('.xlsx') ? filename : `${filename}.xlsx`
  a.rel = 'noopener'
  document.body.appendChild(a)
  a.click()
  a.remove()
  URL.revokeObjectURL(url)
}
