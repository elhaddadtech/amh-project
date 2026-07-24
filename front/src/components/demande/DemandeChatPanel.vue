<template>
  <q-card flat bordered class="demande-chat-panel">
    <q-expansion-item
      v-model="panelExpanded"
      expand-separator
      dense
      class="demande-chat-expansion"
    >
      <template #header>
        <q-item-section avatar>
          <q-icon name="forum" color="primary" size="md" />
        </q-item-section>
        <q-item-section>
          <q-item-label class="text-subtitle2 text-weight-medium">Discussion sur la demande</q-item-label>
          <q-item-label v-if="!panelExpanded && messageCountLabel" caption>
            {{ messageCountLabel }}
          </q-item-label>
        </q-item-section>
        <q-item-section side>
          <q-btn
            flat
            dense
            no-caps
            size="sm"
            color="primary"
            icon="chat"
            label="Messagerie équipe"
            @click.stop="goTeamMessenger"
          />
        </q-item-section>
      </template>

      <q-card-section class="q-pt-sm q-pb-md">
      <div v-if="loading" class="flex flex-center q-py-lg">
        <q-spinner color="primary" size="32px" />
      </div>
      <template v-else>
        <q-scroll-area ref="scrollAreaRef" class="demande-chat-scroll">
          <div class="q-pa-sm column q-gutter-sm">
            <div v-if="!messages.length" class="text-caption text-grey text-center q-py-md">
              Aucun message pour l’instant. Envoyez le premier ci-dessous.
            </div>
            <template v-for="m in messages" :key="m.id">
              <div class="chat-message-wrap">
                <q-chat-message
                  :name="m.expediteur?.nom || '—'"
                  :text="[m.message]"
                  :sent="Number(m.expediteur?.id) === Number(authStore.user?.id)"
                  :stamp="chatStamp(m)"
                  :bg-color="
                    Number(m.expediteur?.id) === Number(authStore.user?.id) ? 'primary' : 'grey-3'
                  "
                  :text-color="
                    Number(m.expediteur?.id) === Number(authStore.user?.id) ? 'white' : 'dark'
                  "
                  size="sm"
                />
                <div
                  class="row q-mt-xs q-mb-xs"
                  :class="
                    Number(m.expediteur?.id) === Number(authStore.user?.id)
                      ? 'justify-end'
                      : 'justify-start'
                  "
                >
                  <q-btn
                    v-if="canReplyToDemandeMessage(m)"
                    flat
                    dense
                    no-caps
                    size="sm"
                    color="primary"
                    icon="reply"
                    :label="replyButtonLabel(m)"
                    @click.stop="startReplyTo(m)"
                  />
                </div>
              </div>
            </template>
          </div>
        </q-scroll-area>

        <q-separator class="q-my-md" />

        <q-banner v-if="replyingTo" rounded class="bg-blue-1 q-mb-sm" dense>
          <template #avatar><q-icon name="reply" color="primary" /></template>
          <div class="text-body2">
            <span class="text-weight-medium">Réponse</span>
            à {{ replyBannerName(replyingTo) }}
            <span v-if="replySnippet(replyingTo)" class="block text-caption q-mt-xs text-grey-8 ellipsis-2-lines">{{
              replySnippet(replyingTo)
            }}</span>
          </div>
          <template #action>
            <q-btn flat dense no-caps color="grey-8" label="Annuler" @click="cancelReply" />
          </template>
        </q-banner>

        <q-select
          v-model="selectedRecipientIds"
          :options="messagableOptions"
          option-value="id"
          :option-label="(u) => `${u.nom} (${u.role_label || u.role})`"
          emit-value
          map-options
          multiple
          use-chips
          stack-label
          outlined
          dense
          label="Destinataire(s)"
          class="q-mb-sm"
          :loading="loadingMessagables"
        />

        <q-input
          ref="inputRef"
          v-model="composerText"
          type="textarea"
          outlined
          label="Votre message"
          placeholder="Saisissez votre message…"
          autogrow
          :input-style="{ minHeight: '72px', maxHeight: '220px' }"
          class="q-mb-sm"
        />

        <div class="row justify-end">
          <q-btn
            color="primary"
            unelevated
            no-caps
            label="Envoyer"
            icon="send"
            :disable="!canSend"
            :loading="sending"
            @click="sendMessage"
          />
        </div>
      </template>
      </q-card-section>
    </q-expansion-item>
  </q-card>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import http from '../../api/http'
import { useAuthStore } from '../../stores/auth'
import { useMailboxStore } from '../../stores/mailbox'
import { useNotificationStore } from '../../stores/notification'

const props = defineProps({
  demandeId: { type: Number, required: true },
  /** Panneau ouvert au chargement (défaut : replié). */
  defaultExpanded: { type: Boolean, default: false },
})

const authStore = useAuthStore()
const mailboxStore = useMailboxStore()
const notify = useNotificationStore()
const router = useRouter()

const panelExpanded = ref(props.defaultExpanded)
const loading = ref(true)
const sending = ref(false)
const loadingMessagables = ref(false)
const messages = ref([])
const messagableOptions = ref([])
const selectedRecipientIds = ref([])
const composerText = ref('')
const replyingTo = ref(null)
const scrollAreaRef = ref(null)
const inputRef = ref(null)

const canSend = computed(
  () =>
    selectedRecipientIds.value.length > 0 &&
    composerText.value.trim().length > 0 &&
    !sending.value,
)

const messageCountLabel = computed(() => {
  const n = messages.value.length
  if (loading.value) return 'Chargement…'
  if (n === 0) return 'Aucun message'
  return n === 1 ? '1 message' : `${n} messages`
})

function formatStamp(iso) {
  if (!iso) return ''
  try {
    return new Date(iso).toLocaleString('fr-FR', {
      dateStyle: 'short',
      timeStyle: 'short',
    })
  } catch {
    return String(iso)
  }
}

function labelForUserId(id) {
  const n = Number(id)
  const u = messagableOptions.value.find((x) => Number(x.id) === n)
  if (u) return u.nom
  const fromMsg = messages.value.find(
    (m) => Number(m.expediteur?.id) === n || (m.destinataire_ids || []).map(Number).includes(n),
  )
  if (fromMsg?.expediteur && Number(fromMsg.expediteur.id) === n) {
    return fromMsg.expediteur.nom
  }
  return `#${n}`
}

function chatStamp(m) {
  const t = formatStamp(m.created_at)
  const ids = m.destinataire_ids || []
  if (!ids.length) return t
  const names = ids.map((id) => labelForUserId(id)).join(', ')
  return `${t} · À : ${names}`
}

const myId = () => Number(authStore.user?.id)

function canReplyToDemandeMessage(m) {
  const ex = Number(m?.expediteur?.id)
  if (!ex || Number.isNaN(ex)) return false
  if (ex !== myId()) return true
  const ids = (m.destinataire_ids || []).map(Number).filter((id) => id > 0 && id !== myId())
  return ids.length > 0
}

function replyButtonLabel(m) {
  return Number(m?.expediteur?.id) === myId() ? 'Relancer les destinataires' : 'Répondre'
}

function replyBannerName(m) {
  if (Number(m?.expediteur?.id) === myId()) {
    const ids = (m.destinataire_ids || []).map(Number).filter((id) => id !== myId())
    if (ids.length === 1) return labelForUserId(ids[0])
    if (ids.length > 1) return `${ids.length} destinataires`
    return '…'
  }
  return m.expediteur?.nom || '…'
}

function replySnippet(m) {
  const t = String(m?.message || '').replace(/\s+/g, ' ').trim()
  if (!t) return ''
  return t.length > 160 ? `${t.slice(0, 160)}…` : t
}

function goTeamMessenger() {
  void router.push({ path: '/messages', query: { demande_id: String(props.demandeId) } })
}

function startReplyTo(m) {
  panelExpanded.value = true
  replyingTo.value = m
  if (Number(m?.expediteur?.id) === myId()) {
    selectedRecipientIds.value = [...new Set((m.destinataire_ids || []).map(Number).filter((id) => id > 0 && id !== myId()))]
  } else {
    selectedRecipientIds.value = [Number(m.expediteur.id)]
  }
  nextTick(() => inputRef.value?.focus?.())
}

function cancelReply() {
  replyingTo.value = null
}

function buildMessageWithReply(baseText) {
  const rt = replyingTo.value
  if (!rt) return baseText
  const who = replyBannerName(rt)
  const when = formatStamp(rt.created_at)
  const snippet = replySnippet(rt)
  return `↪︎ En réponse à ${who} (${when}) :\n> ${snippet}\n\n${baseText}`
}

function scrollToBottom() {
  nextTick(() => {
    const sa = scrollAreaRef.value
    if (!sa) return
    const target = sa.getScrollTarget()
    const top = target.scrollHeight
    sa.setScrollPosition('vertical', top, 220)
  })
}

async function loadMessagables() {
  loadingMessagables.value = true
  try {
    const { data } = await http.get(`/demandes/${props.demandeId}/messagables`, {
      skipLoadingBar: true,
    })
    messagableOptions.value = Array.isArray(data.data) ? data.data : []
  } catch {
    messagableOptions.value = []
    notify.error('Impossible de charger les destinataires.')
  } finally {
    loadingMessagables.value = false
  }
}

async function loadMessages() {
  try {
    const { data } = await http.get(`/demandes/${props.demandeId}/demande-messages`, {
      skipLoadingBar: true,
    })
    messages.value = Array.isArray(data.data) ? data.data : []
  } catch {
    messages.value = []
    notify.error('Impossible de charger la discussion.')
  }
  await nextTick()
  scrollToBottom()
}

async function markConversationRead() {
  try {
    await http.post(
      `/demandes/${props.demandeId}/demande-messages/lu`,
      {},
      { skipLoadingBar: true },
    )
    await mailboxStore.fetchUnreadCount()
  } catch {
    /* ignore */
  }
}

async function bootstrap() {
  loading.value = true
  try {
    await Promise.all([loadMessagables(), loadMessages()])
    void markConversationRead()
  } finally {
    loading.value = false
    await nextTick()
    scrollToBottom()
  }
}

async function sendMessage() {
  if (!canSend.value) return
  panelExpanded.value = true
  sending.value = true
  try {
    const body = buildMessageWithReply(composerText.value.trim())
    await http.post(
      `/demandes/${props.demandeId}/demande-messages`,
      {
        destinataire_ids: selectedRecipientIds.value.map(Number),
        message: body,
      },
      { skipLoadingBar: true },
    )
    composerText.value = ''
    replyingTo.value = null
    await loadMessages()
    await mailboxStore.fetchUnreadCount()
    notify.success('Message envoyé')
    inputRef.value?.focus?.()
  } catch (e) {
    notify.error(e.response?.data?.message ?? 'Envoi impossible')
  } finally {
    sending.value = false
  }
}

watch(
  () => props.demandeId,
  (id) => {
    if (id) {
      nextTick(() => {
        void bootstrap()
      })
    }
  },
  { immediate: true },
)

watch(
  messages,
  () => {
    scrollToBottom()
  },
  { deep: true },
)
</script>

<style scoped>
.demande-chat-panel {
  border-color: var(--border, #e5e7eb) !important;
  background: var(--bg-secondary, #fff);
}
.body--dark .demande-chat-panel {
  background: var(--bg-secondary, #1e293b);
}
.demande-chat-expansion :deep(.q-item) {
  min-height: 48px;
}
.demande-chat-expansion :deep(.q-expansion-item__content) {
  padding: 0;
}
.demande-chat-scroll {
  height: min(42vh, 360px);
  border-radius: 8px;
  border: 1px solid var(--border2, rgba(0, 0, 0, 0.08));
}
.body--dark .demande-chat-scroll {
  border-color: rgba(255, 255, 255, 0.12);
}
.chat-message-wrap {
  max-width: 100%;
}
.ellipsis-2-lines {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
