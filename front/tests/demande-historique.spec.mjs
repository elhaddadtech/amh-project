import { describe, it, expect, vi, beforeAll } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import fs from 'node:fs'
import path from 'node:path'

const payload = JSON.parse(
  fs.readFileSync(path.join(__dirname, 'fixtures', 'payload_171.json'), 'utf8'),
)

vi.mock('../src/api/http', () => ({
  default: {
    get: vi.fn(async () => ({ data: { data: payload, meta: {} } })),
    post: vi.fn(),
  },
  getApiErrorMessage: (e, fallback) => fallback || 'Erreur',
}))

vi.mock('vue-router', () => ({
  useRoute: () => ({ query: {} }),
  useRouter: () => ({ replace: vi.fn() }),
}))

import DemandeHistoriquePage from '../src/pages/DemandeHistoriquePage.vue'
import { useAuthStore } from '../src/stores/auth'

describe('DemandeHistoriquePage — rendu interventions', () => {
  beforeAll(() => {
    setActivePinia(createPinia())
  })

  it('affiche les sections Installateur / Vérificateur sans erreur de rendu', async () => {
    const errors = []
    const pinia = createPinia()
    const wrapper = mount(DemandeHistoriquePage, {
      global: {
        plugins: [pinia],
        config: {
          errorHandler(err, instance, info) {
            errors.push(err)
            console.log('ERR at', info, '\n', err?.stack || err)
          },
          warnHandler(msg) {
            if (/error/i.test(msg)) errors.push(new Error('WARN: ' + msg))
          },
        },
      },
    })

    const auth = useAuthStore()
    auth.user = { email: 'superadmin@amh.local', role: 'super_admin', nom: 'Audit' }

    // Passer par la vraie recherche (http.get mocké renvoie le payload 171)
    const vm = wrapper.vm
    vm.search = '171'
    await vm.searchHistory()
    await new Promise((r) => setTimeout(r, 20))

    const html = wrapper.html()
    console.log('--- ERREURS CAPTUREES:', errors.length)
    errors.forEach((e) => console.log('ERR:', e?.message || e))

    expect(errors).toEqual([])
    expect(html).toContain('Installateur')
    expect(html).toContain('Vérificateur')
    expect(html).toContain('#933')
    expect(html).toContain('#936')
    expect(html).toContain('réponses (16)')
  })
})
