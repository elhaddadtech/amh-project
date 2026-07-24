/** Listes chronotachygraphe (étape 3 wizard) — doublons retirés. */

export const CHRONO_MARQUES = ['KIENZLE', 'VEEDER-ROOT', 'SARA ELECTRONIQUE']

export const CHRONO_V_MAX = [125, 140, 180]

const dedupe = (arr) => [...new Set(arr.map((s) => String(s).trim()).filter(Boolean))]

const KIENZLE_TYPES = dedupe([
  '1318-02',
  '1318-06',
  '1318-06.15',
  '131824',
  '131825',
  '1318-26.70 42',
  '131827',
  '1318-xxx',
  '1324-1323',
  '1324',
  'MTCO 1324',
  '1324-xxx',
  'MTCO 1390',
])

const VEEDER_TYPES = dedupe([
  'KH 8404',
  'KH 8406',
  'KG 8404',
  'KG 8406',
  'KG 8456',
  'SG 8406',
  'HA 8406',
  '8400 xx',
  '8400-xxx',
  '2404',
  '2406',
  '2404 KGA',
  '2406 KGA',
  '2406 KHA',
  '2406 KAA',
  '2416 KAA',
  '2416 VAA',
  '2400xx',
  'Séries 2400',
  '24xx xxx',
  '240xx xxx',
])

const SARA_TYPES = dedupe(['SE 2306 xxx'])

export const CHRONO_TYPES_BY_MARQUE = {
  KIENZLE: KIENZLE_TYPES,
  'VEEDER-ROOT': VEEDER_TYPES,
  'SARA ELECTRONIQUE': SARA_TYPES,
}

const KIENZLE_HOM = dedupe([
  'MA 1001',
  'MA 1008',
  'MA 1013',
  'MA 1005',
  'MA 1009',
  'MA 1018',
  'MA 1004',
  'MA 0004/C/07',
  'MA 0001/C/07',
  'MA 2.77.13',
  'MA 2.78.13',
  'MA 2.69.10',
  'MA 1014',
  'MA 1015',
  'MA 1022',
  'MA 2.59.07',
  'MA 2.65.08',
  'MA 0003/C/07',
  'MA 2.79.13',
  'MA 2.80.13',
  'MA 1036',
  'MA 1038',
])

const VEEDER_HOM = dedupe([
  'MA1007',
  'MA 1024',
  'MA 1002',
  'MA 1006',
  'MA 1003',
  'MA 1011',
  'MA 1012',
  'MA 1017',
  'MA 2.61.07',
  'MA 2.81.13',
  'MA 2.82.13',
  'MA1021',
  'MA1020',
  'MA 1028',
  'MA 1029',
  'MA 1025',
  'MA 1027',
  'MA 2.71.11',
  'MA 1030',
  'MA 2.67.09',
])

const SARA_HOM = dedupe(['MA 2.83.15'])

export const CHRONO_HOMOLOGATION_BY_MARQUE = {
  KIENZLE: KIENZLE_HOM,
  'VEEDER-ROOT': VEEDER_HOM,
  'SARA ELECTRONIQUE': SARA_HOM,
}

export function chronoTypesForMarque(marque) {
  return CHRONO_TYPES_BY_MARQUE[marque] ?? []
}

export function chronoHomologationForMarque(marque) {
  return CHRONO_HOMOLOGATION_BY_MARQUE[marque] ?? []
}
