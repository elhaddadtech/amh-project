<template>
  <q-dialog
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
    position="top"
    transition-show="fade"
    transition-hide="fade"
  >
    <q-card class="global-search-card q-pa-none">
      <div class="q-pa-sm row items-center q-gutter-sm">
        <q-icon name="search" size="22px" color="primary" class="q-ml-xs" />
        <q-input
          ref="inputRef"
          v-model="term"
          dense
          flat
          borderless
          autofocus
          class="col"
          placeholder="Rechercher demandes, clients, immatriculations…"
          @keyup.esc="$emit('update:modelValue', false)"
        />
        <q-spinner v-if="loading" color="primary" size="20px" />
        <q-btn flat dense round icon="close" size="sm" @click="$emit('update:modelValue', false)" />
      </div>
      <q-separator />
      <q-scroll-area class="global-search-results">
        <div v-if="term.trim().length < 2" class="text-caption text-grey-6 q-pa-md text-center">
          Saisissez au moins 2 caractères.
        </div>
        <template v-else>
          <q-list v-if="results.demandes.length" separator>
            <q-item-label header class="text-caption text-weight-bold">Demandes</q-item-label>
            <q-item
              v-for="d in results.demandes"
              :key="`d-${d.id}`"
              clickable
              v-ripple
              @click="goDemande(d)"
            >
              <q-item-section avatar>
                <q-avatar size="30px" color="primary" text-color="white" icon="assignment" />
              </q-item-section>
              <q-item-section>
                <q-item-label>{{ d.numero_ordre_service || d.numero_demande || `#${d.id}` }}</q-item-label>
                <q-item-label caption>
                  {{ d.proprietaire || d.client_nom || '—' }} · {{ d.immatriculation || '—' }} · {{ d.statut }}
                </q-item-label>
              </q-item-section>
            </q-item>
          </q-list>

          <q-list v-if="results.clients.length" separator>
            <q-item-label header class="text-caption text-weight-bold">Clients</q-item-label>
            <q-item
              v-for="c in results.clients"
              :key="`c-${c.id}`"
              clickable
              v-ripple
              @click="goClient(c)"
            >
              <q-item-section avatar>
                <q-avatar size="30px" color="teal" text-color="white" icon="person" />
              </q-item-section>
              <q-item-section>
                <q-item-label>{{ c.nom }}</q-item-label>
                <q-item-label caption>{{ [c.cin, c.telephone].filter(Boolean).join(' · ') || '—' }}</q-item-label>
              </q-item-section>
            </q-item>
          </q-list>

          <q-list v-if="results.vehicules.length" separator>
            <q-item-label header class="text-caption text-weight-bold">Véhicules</q-item-label>
            <q-item
              v-for="v in results.vehicules"
              :key="`v-${v.id}`"
              clickable
              v-ripple
              @click="goVehicule(v)"
            >
              <q-item-section avatar>
                <q-avatar size="30px" color="orange" text-color="white" icon="directions_car" />
              </q-item-section>
              <q-item-section>
                <q-item-label>{{ v.immatriculation || '—' }} — {{ v.marque || '' }}</q-item-label>
                <q-item-label caption>
                  {{ v.proprietaire || v.client_nom || '—' }} · {{ v.numero_chassis || '—' }}
                </q-item-label>
              </q-item-section>
            </q-item>
          </q-list>

          <div v-if="!loading && !hasAny" class="text-caption text-grey-6 q-pa-md text-center">
            Aucun résultat pour « {{ term.trim() }} ».
          </div>
        </template>
      </q-scroll-area>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import http from '../../api/http'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue'])

const router = useRouter()
const term = ref('')
const loading = ref(false)
const inputRef = ref(null)
const results = ref({ demandes: [], clients: [], vehicules: [] })
let timer = null
let seq = 0

const hasAny = computed(
  () =>
    results.value.demandes.length > 0 ||
    results.value.clients.length > 0 ||
    results.value.vehicules.length > 0,
)

async function runSearch(q) {
  const mySeq = ++seq
  loading.value = true
  try {
    const { data } = await http.get('/search', {
      params: { q },
      skipLoadingBar: true,
      skipErrorNotify: true,
    })
    if (mySeq !== seq) return
    results.value = {
      demandes: Array.isArray(data?.demandes) ? data.demandes : [],
      clients: Array.isArray(data?.clients) ? data.clients : [],
      vehicules: Array.isArray(data?.vehicules) ? data.vehicules : [],
    }
  } catch {
    if (mySeq === seq) results.value = { demandes: [], clients: [], vehicules: [] }
  } finally {
    if (mySeq === seq) loading.value = false
  }
}

watch(term, (val) => {
  if (timer) clearTimeout(timer)
  const q = String(val ?? '').trim()
  if (q.length < 2) {
    seq += 1
    loading.value = false
    results.value = { demandes: [], clients: [], vehicules: [] }
    return
  }
  timer = setTimeout(() => runSearch(q), 250)
})

watch(
  () => props.modelValue,
  (open) => {
    if (open) {
      term.value = ''
      results.value = { demandes: [], clients: [], vehicules: [] }
      nextTick(() => inputRef.value?.focus())
    }
  },
)

function close() {
  emit('update:modelValue', false)
}

function goDemande(d) {
  close()
  router.push({ path: '/demandes', query: { demande_id: String(d.id) } })
}

function goClient(c) {
  close()
  router.push({ path: '/clients', query: { search: c.nom || '' } })
}

function goVehicule(v) {
  close()
  router.push({ path: '/clients', query: { search: v.immatriculation || '' } })
}
</script>

<style scoped>
.global-search-card {
  width: min(680px, 94vw);
  max-width: 94vw;
}
.global-search-results {
  height: min(60vh, 460px);
}
</style>
