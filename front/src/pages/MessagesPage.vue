<template>
  <div class="messenger-page" :class="narrowScreen ? 'q-pa-sm' : 'q-pa-md'">
    <div
      class="messenger-shell row no-wrap items-stretch"
      :class="{ 'messenger-shell--narrow': narrowScreen }"
    >
      <aside
        v-show="!narrowScreen || sidebarVisible"
        class="messenger-sidebar"
      >
        <div class="messenger-sidebar-inner">
          <div class="messenger-toolbar column q-gutter-sm q-mb-md">
            <div class="row items-center no-wrap">
              <div class="text-h6 text-weight-medium ellipsis col">Messages</div>
            </div>
            <div class="row items-center q-gutter-xs wrap">
              <q-btn
                unelevated
                no-caps
                color="primary"
                size="sm"
                label="Nouvelle conversation"
                @click="openNewConversationDialog"
              />
              <q-btn outline no-caps color="primary" size="sm" @click="openBroadcastsDialog">
                Diffusions
                <q-badge
                  v-if="mailboxStore.broadcastUnreadCount > 0"
                  color="negative"
                  rounded
                  floating
                  class="messenger-broadcast-unread-dot"
                />
              </q-btn>
              <q-btn
                v-if="canSendBroadcast"
                outline
                no-caps
                color="secondary"
                size="sm"
                label="Envoyer à tous"
                icon="campaign"
                @click="openBroadcastSendDialog"
              />
              <q-btn
                v-if="canDeleteConversations"
                outline
                no-caps
                color="warning"
                size="sm"
                :label="bulkSelectMode ? 'Annuler sélection' : 'Sélection multiple'"
                :icon="bulkSelectMode ? 'close' : 'checklist'"
                @click="toggleBulkSelectMode"
              />
              <q-btn
                v-if="canDeleteConversations && bulkSelectMode"
                outline
                no-caps
                color="negative"
                size="sm"
                icon="cleaning_services"
                :disable="!selectedConversationIds.length || deletingBulkConversations"
                :loading="deletingBulkConversations"
                :label="`Supprimer sélection (${selectedConversationIds.length})`"
                @click="confirmDeleteSelectedConversations"
              />
              <q-btn
                v-if="canDeleteConversations"
                outline
                no-caps
                color="warning"
                size="sm"
                icon="cleaning_services"
                label="Nettoyage"
                @click="openPruneDialog"
              />
              <q-btn
                v-if="canDeleteConversations"
                outline
                no-caps
                color="negative"
                size="sm"
                icon="delete_sweep"
                label="Supprimer tout"
                :loading="deletingAllConversations"
                @click="confirmDeleteAllConversations"
              />
            </div>
          </div>

          <q-input
            v-model="listSearchInput"
            dense
            outlined
            clearable
            placeholder="Rechercher…"
            class="q-mb-md"
            @update:model-value="onSearchInput"
          >
            <template #prepend>
              <q-icon name="search" />
            </template>
          </q-input>

          <div v-if="messenger.listLoading" class="flex flex-center q-pa-lg">
            <q-spinner color="primary" size="40px" />
          </div>
          <q-scroll-area v-else class="messenger-conv-list">
            <div v-if="!messenger.conversations.length" class="text-grey q-pa-md text-center">
              Aucune conversation. Démarrez-en une pour cette demande.
            </div>
            <q-list separator class="messenger-conv-qlist">
              <q-item
                v-for="c in messenger.conversations"
                :key="c.id"
                clickable
                v-ripple
                :active="messenger.activeId === c.id"
                active-class="messenger-conv-item--active"
                class="messenger-conv-item rounded-borders q-mb-xs"
                @click="selectConversation(c)"
              >
                <q-item-section avatar>
                  <q-avatar :color="c.is_group ? 'secondary' : 'primary'" text-color="white" size="40px">
                    <q-icon :name="c.is_group ? 'group' : 'person'" />
                  </q-avatar>
                </q-item-section>
                <q-item-section>
                  <q-item-label class="text-weight-medium ellipsis">
                    {{ c.display_title }}
                  </q-item-label>
                  <q-item-label caption class="ellipsis">
                    {{ c.subtitle || `Demande ${c.numero_demande ?? c.demande_id}` }}
                  </q-item-label>
                  <q-item-label caption class="ellipsis text-grey-7">
                    <span v-if="c.preview">{{ c.preview }}</span>
                    <span v-else class="text-italic">Aucun message</span>
                  </q-item-label>
                  <q-item-label caption v-if="c.preview_at" class="text-grey-6">
                    {{ formatDate(c.preview_at) }}
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-checkbox
                    v-if="canDeleteConversations && bulkSelectMode"
                    :model-value="selectedConversationIds.includes(Number(c.id))"
                    dense
                    color="primary"
                    @click.stop
                    @update:model-value="onToggleConversationSelection(c.id, $event)"
                  />
                  <q-badge
                    v-if="c.unread_count > 0"
                    color="negative"
                    rounded
                    :label="c.unread_count > 99 ? '99+' : String(c.unread_count)"
                  />
                  <q-btn
                    v-if="canDeleteConversations && !bulkSelectMode"
                    flat
                    round
                    dense
                    size="sm"
                    color="negative"
                    icon="delete"
                    class="q-mt-xs"
                    @click.stop="confirmDeleteConversation(c)"
                  >
                    <q-tooltip>Supprimer la conversation</q-tooltip>
                  </q-btn>
                </q-item-section>
              </q-item>
            </q-list>
          </q-scroll-area>
        </div>
      </aside>

      <main
        v-show="!narrowScreen || !sidebarVisible"
        class="messenger-thread column"
      >
        <template v-if="!messenger.activeId">
          <div class="messenger-empty flex flex-center column q-pa-xl text-grey col">
            <q-icon name="chat" size="64px" class="q-mb-md" color="grey-5" />
            <div class="text-h6 q-mb-xs">Sélectionnez une conversation</div>
            <div class="text-body2 text-center" style="max-width: 360px">
              Vos échanges liés aux demandes apparaissent ici (messages directs ou groupes).
            </div>
          </div>
        </template>

        <template v-else>
          <div class="messenger-thread-inner column col">
            <div
              class="messenger-thread-header row items-start"
              :class="[narrowScreen ? 'q-pa-sm' : 'q-pa-md', { 'messenger-thread-header--narrow': narrowScreen }]"
            >
              <q-btn
                v-if="narrowScreen"
                flat
                round
                dense
                icon="arrow_back"
                class="q-mr-sm"
                @click="backToList"
              />
              <div class="col min-w-0 messenger-thread-meta">
                <div
                  class="row q-gutter-xs q-mb-xs"
                  :class="narrowScreen ? 'items-start wrap' : 'items-center no-wrap q-gutter-sm'"
                >
                  <div
                    v-if="messenger.conversation?.numero_demande"
                    class="text-weight-bold text-primary messenger-thread-demand"
                    :class="narrowScreen ? 'text-body2' : 'text-subtitle1 ellipsis'"
                  >
                    Demande #{{ messenger.conversation.numero_demande }}
                  </div>
                  <q-badge
                    v-if="messenger.conversation?.is_group"
                    color="secondary"
                    align="middle"
                    label="Groupe"
                    class="messenger-thread-badge"
                  />
                  <q-badge
                    v-if="messenger.conversation?.is_demande_default"
                    outline
                    color="primary"
                    :label="narrowScreen ? 'Auto' : 'Équipe auto'"
                    class="messenger-thread-badge"
                  />
                  <q-badge
                    v-if="participantCount > 0"
                    color="grey-7"
                    :class="narrowScreen ? '' : 'q-ml-xs'"
                    :label="`${participantCount} participant${participantCount > 1 ? 's' : ''}`"
                    class="messenger-thread-badge"
                  />
                </div>
                <div
                  class="text-weight-medium messenger-thread-title"
                  :class="narrowScreen ? 'text-body2' : 'text-body1 ellipsis'"
                >
                  {{ messenger.conversation?.display_title || '…' }}
                </div>
                <div v-if="viewerRoleLine" class="text-caption text-grey-7 q-mt-xs">
                  Rôle : {{ viewerRoleLine }}
                </div>
              </div>
              <q-btn
                v-if="messenger.conversation?.is_group"
                outline
                no-caps
                dense
                color="primary"
                label="Ajouter participants"
                :class="narrowScreen ? 'full-width q-mt-sm' : 'col-shrink'"
                @click="openAddParticipantsDialog"
              />
            </div>

            <q-separator />

            <q-scroll-area ref="threadScrollRef" class="messenger-messages col">
              <div class="column q-gutter-sm" :class="narrowScreen ? 'q-pa-sm' : 'q-pa-md'">
                <div v-if="canLoadOlder" class="row justify-center q-mb-sm">
                  <q-btn
                    flat
                    dense
                    no-caps
                    color="primary"
                    :loading="loadingOlder"
                    label="Messages plus anciens"
                    @click="loadOlder"
                  />
                </div>
                <div v-if="messenger.detailLoading" class="flex flex-center q-pa-lg col">
                  <q-spinner color="primary" size="36px" />
                </div>
                <template v-else>
                  <div
                    v-if="!messenger.messages.length"
                    class="text-grey text-center q-py-xl"
                  >
                    Aucun message — écrivez le premier ci-dessous.
                  </div>
                  <q-chat-message
                    v-for="m in messenger.messages"
                    :key="m.id"
                    :name="messageAuthorLabel(m)"
                    :text="[m.message || '']"
                    :sent="isMine(m)"
                    :stamp="formatDate(m.created_at)"
                    :bg-color="isMine(m) ? 'primary' : messengerBubbleOther"
                    :text-color="isMine(m) ? 'white' : 'dark'"
                    :size="narrowScreen ? 'sm' : 'md'"
                    class="messenger-bubble"
                  />
                </template>
              </div>
            </q-scroll-area>

            <div
              class="messenger-composer"
              :class="[{ 'messenger-composer--narrow': narrowScreen }, narrowScreen ? 'q-pa-sm' : 'q-pa-md']"
            >
              <div class="row q-col-gutter-sm items-end messenger-composer-row">
                <div class="col messenger-composer-input">
                  <q-input
                    v-model="draft"
                    type="textarea"
                    autogrow
                    outlined
                    dense
                    placeholder="Votre message…"
                    :maxlength="65535"
                    @keydown.enter.exact.prevent="maybeSendOnEnter"
                  />
                </div>
                <div class="col-auto messenger-composer-actions">
                  <q-btn
                    unelevated
                    no-caps
                    color="primary"
                    label="Envoyer"
                    icon="send"
                    :disable="!draftTrimmed"
                    :loading="messenger.sending"
                    class="messenger-send-btn"
                    @click="sendDraft"
                  />
                </div>
              </div>
            </div>
          </div>
        </template>
      </main>
    </div>

    <q-dialog v-model="newConvOpen" persistent>
      <q-card style="min-width: 320px; max-width: 520px" class="messenger-dialog">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Nouvelle conversation</div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>
        <q-card-section class="q-gutter-md">
          <q-select
            v-model="newConv.demandeId"
            :options="demandeOptions"
            option-value="id"
            option-label="label"
            emit-value
            map-options
            clearable
            use-input
            input-debounce="300"
            label="Demande"
            outlined
            dense
            hint="Le numéro de demande est choisi ici — pas besoin de le saisir dans le message."
            @filter="filterDemandes"
            @update:model-value="onNewConvDemandeChange"
          >
            <template #no-option>
              <q-item>
                <q-item-section class="text-grey">Aucun résultat</q-item-section>
              </q-item>
            </template>
          </q-select>

          <q-toggle
            v-if="canCreateCustomGroup"
            v-model="newConv.isGroup"
            label="Conversation de groupe (hors équipe automatique)"
            color="primary"
          />
          <q-banner v-else rounded dense class="bg-grey-2 text-caption">
            Les groupes personnalisés sont réservés aux profils administrateur ou ADV. Les autres utilisateurs utilisent
            la conversation d’équipe par demande.
          </q-banner>

          <q-input
            v-if="newConv.isGroup"
            v-model="newConv.groupName"
            outlined
            dense
            label="Nom du groupe"
            :rules="[(v) => (newConv.isGroup ? !!(v && v.trim()) : true) || 'Requis']"
          />

          <q-select
            v-model="newConv.participantIds"
            :options="newConvMessagableOptions"
            multiple
            use-chips
            emit-value
            map-options
            option-value="id"
            :option-label="(u) => `${u.nom} (${u.role_label || u.role})`"
            :disable="!newConv.demandeId"
            outlined
            dense
            label="Participants"
            :hint="
              newConv.isGroup
                ? 'Ajoutez une ou plusieurs personnes ayant accès à la demande.'
                : 'Choisissez exactement une autre personne.'
            "
          />
        </q-card-section>
        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat no-caps label="Annuler" v-close-popup />
          <q-btn unelevated no-caps color="primary" label="Créer" :loading="creatingConv" @click="submitNewConversation" />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="addPartOpen">
      <q-card style="min-width: 320px; max-width: 480px" class="messenger-dialog">
        <q-card-section class="text-h6">Ajouter des participants</q-card-section>
        <q-card-section>
          <q-select
            v-model="addPartIds"
            :options="addPartOptions"
            multiple
            use-chips
            emit-value
            map-options
            option-value="id"
            :option-label="(u) => `${u.nom} (${u.role_label || u.role})`"
            outlined
            dense
            label="Utilisateurs"
          />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat no-caps label="Annuler" v-close-popup />
          <q-btn unelevated no-caps color="primary" label="Ajouter" :loading="addingParts" @click="submitAddParticipants" />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="broadcastsOpen" persistent>
      <q-card style="width: min(92vw, 680px)" class="messenger-dialog">
        <q-card-section class="row items-center">
          <div class="text-h6">Diffusions générales</div>
          <q-space />
          <q-btn
            v-if="canDeleteBroadcasts"
            flat
            no-caps
            dense
            color="warning"
            :icon="broadcastBulkSelectMode ? 'close' : 'checklist'"
            :label="broadcastBulkSelectMode ? 'Annuler sélection' : 'Sélection multiple'"
            class="q-mr-sm"
            @click="toggleBroadcastBulkSelectMode"
          />
          <q-btn
            v-if="canDeleteBroadcasts && broadcastBulkSelectMode"
            flat
            no-caps
            dense
            color="negative"
            icon="delete_sweep"
            :label="`Supprimer sélection (${selectedBroadcastIds.length})`"
            :disable="!selectedBroadcastIds.length || deletingBulkBroadcasts"
            :loading="deletingBulkBroadcasts"
            class="q-mr-sm"
            @click="confirmDeleteSelectedBroadcasts"
          />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>
        <q-card-section class="q-pt-none">
          <div v-if="broadcastsLoading" class="flex flex-center q-pa-md">
            <q-spinner color="primary" />
          </div>
          <q-list v-else separator bordered class="rounded-borders">
            <q-item v-if="!broadcastsList.length">
              <q-item-section class="text-grey text-center">Aucune diffusion pour l’instant.</q-item-section>
            </q-item>
            <q-expansion-item
              v-for="b in broadcastsList"
              :key="b.id"
              dense
              :header-class="b.is_unread ? 'text-weight-medium' : ''"
              @show="onBroadcastExpand(b)"
            >
              <template #header>
                <q-item-section>
                  <q-item-label>{{ b.sujet }}</q-item-label>
                  <q-item-label caption>{{ b.expediteur?.nom }} · {{ formatDate(b.sent_at) }}</q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-checkbox
                    v-if="canDeleteBroadcasts && broadcastBulkSelectMode"
                    :model-value="selectedBroadcastIds.includes(Number(b.id))"
                    dense
                    color="primary"
                    @click.stop
                    @update:model-value="onToggleBroadcastSelection(b.id, $event)"
                  />
                  <q-badge v-if="b.is_unread" color="negative" rounded label="Nouveau" />
                  <q-btn
                    v-if="canDeleteBroadcasts && !broadcastBulkSelectMode"
                    flat
                    round
                    dense
                    size="sm"
                    color="negative"
                    icon="delete"
                    class="q-ml-sm"
                    @click.stop="confirmDeleteBroadcast(b)"
                  >
                    <q-tooltip>Supprimer cette diffusion</q-tooltip>
                  </q-btn>
                </q-item-section>
              </template>
              <q-card flat class="q-pa-sm">
                <div class="text-body2 whitespace-pre-wrap">{{ b.message }}</div>
              </q-card>
            </q-expansion-item>
          </q-list>
        </q-card-section>
      </q-card>
    </q-dialog>

    <q-dialog v-model="broadcastSendOpen" persistent>
      <q-card style="width: min(92vw, 640px)" class="messenger-dialog">
        <q-card-section class="text-h6">Diffusion à tous les utilisateurs actifs</q-card-section>
        <q-card-section class="q-gutter-md">
          <q-input v-model="broadcastForm.sujet" outlined dense label="Sujet" maxlength="255" />
          <q-input v-model="broadcastForm.message" type="textarea" autogrow outlined label="Message" maxlength="65535" />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat no-caps label="Annuler" v-close-popup />
          <q-btn
            unelevated
            no-caps
            color="primary"
            label="Envoyer"
            :disable="!broadcastForm.sujet.trim() || !broadcastForm.message.trim()"
            :loading="broadcastSending"
            @click="submitBroadcast"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="pruneOpen" persistent>
      <q-card style="width: min(92vw, 560px)" class="messenger-dialog">
        <q-card-section class="text-h6">Nettoyage des conversations</q-card-section>
        <q-card-section class="q-gutter-md">
          <q-select
            v-model="pruneForm.olderThanDays"
            :options="pruneDaysOptions"
            emit-value
            map-options
            option-label="label"
            option-value="value"
            outlined
            dense
            label="Supprimer les conversations plus anciennes que"
          />
          <q-toggle
            v-model="pruneForm.emptyOnly"
            color="primary"
            label="Supprimer uniquement les conversations vides (sans message)"
          />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat no-caps label="Annuler" v-close-popup />
          <q-btn
            unelevated
            no-caps
            color="warning"
            icon="cleaning_services"
            label="Lancer le nettoyage"
            :loading="pruningConversations"
            @click="submitPruneConversations"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, onActivated, onDeactivated, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useAuthStore } from '../stores/auth'
import { useMailboxStore } from '../stores/mailbox'
import { useMessengerStore } from '../stores/messenger'
import { useDemandeStore } from '../stores/demande'
import { useNotificationStore } from '../stores/notification'
import { useDataRefreshListener } from '../composables/useDataRefreshListener'

const MESSENGER_POLL_MS = Number(import.meta.env.VITE_MESSENGER_POLL_MS) || 12000

const $q = useQuasar()
const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const mailboxStore = useMailboxStore()
const messenger = useMessengerStore()
const demandeStore = useDemandeStore()
const notify = useNotificationStore()

const narrowScreen = computed(() => $q.screen.lt.md)
const sidebarVisible = ref(true)

const listSearchInput = ref('')
let searchDebounce = null
let messengerPollTimer = null

const threadScrollRef = ref(null)
const draft = ref('')
const draftTrimmed = computed(() => (draft.value || '').trim())

const loadingOlder = ref(false)

const newConvOpen = ref(false)
const creatingConv = ref(false)
const demandeOptions = ref([])
const newConv = ref({
  demandeId: null,
  isGroup: false,
  groupName: '',
  participantIds: [],
})

const addPartOpen = ref(false)
const addPartIds = ref([])
const addingParts = ref(false)

const broadcastsOpen = ref(false)
const broadcastsLoading = ref(false)
const broadcastsList = ref([])
const broadcastSendOpen = ref(false)
const broadcastForm = ref({ sujet: '', message: '' })
const broadcastSending = ref(false)
const deletingAllConversations = ref(false)
const deletingBulkConversations = ref(false)
const bulkSelectMode = ref(false)
const selectedConversationIds = ref([])
const deletingBulkBroadcasts = ref(false)
const broadcastBulkSelectMode = ref(false)
const selectedBroadcastIds = ref([])
const pruneOpen = ref(false)
const pruningConversations = ref(false)
const pruneForm = ref({
  olderThanDays: 30,
  emptyOnly: true,
})
const pruneDaysOptions = [
  { label: '7 jours', value: 7 },
  { label: '15 jours', value: 15 },
  { label: '30 jours', value: 30 },
  { label: '60 jours', value: 60 },
  { label: '90 jours', value: 90 },
  { label: '180 jours', value: 180 },
  { label: '365 jours', value: 365 },
]

const canSendBroadcast = computed(() => authStore.hasRole(['admin', 'dv']))
const canCreateCustomGroup = computed(() => authStore.hasRole(['admin', 'dv']))
const canDeleteConversations = computed(() => authStore.hasRole('admin'))
const canDeleteBroadcasts = computed(() => authStore.hasRole(['admin', 'dv']))

const participantCount = computed(() => {
  const p = messenger.conversation?.participants
  return Array.isArray(p) ? p.length : 0
})

const messengerBubbleOther = computed(() => ($q.dark.isActive ? 'grey-9' : 'grey-3'))

const viewerRoleLine = computed(() => authStore.user?.role_label || authStore.user?.role || '')

const canLoadOlder = computed(() => {
  const p = messenger.oldestLoadedPage
  return typeof p === 'number' && p > 1 && !messenger.detailLoading
})

const newConvMessagableOptions = computed(() => {
  const list = mailboxStore.messagables || []
  return list.filter((u) => Number(u.id) !== Number(authStore.user?.id))
})

const existingParticipantIdSet = computed(() => {
  const parts = messenger.conversation?.participants || []
  return new Set(parts.map((p) => Number(p.user_id)))
})

const addPartOptions = computed(() =>
  newConvMessagableOptions.value.filter((u) => !existingParticipantIdSet.value.has(Number(u.id))),
)

function formatDate(iso) {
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

function isMine(m) {
  return Number(m?.user?.id) === Number(authStore.user?.id)
}

function messageAuthorLabel(m) {
  if (isMine(m)) return 'Moi'
  const rl = m.user?.role_label || m.user?.role
  return rl ? `${m.user?.nom || '—'} (${rl})` : m.user?.nom || '—'
}

function scrollThreadToBottom() {
  nextTick(() => {
    const sa = threadScrollRef.value
    if (!sa) return
    const t = sa.getScrollTarget()
    sa.setScrollPosition('vertical', t.scrollHeight, 250)
  })
}

function stopMessengerPoll() {
  if (messengerPollTimer != null) {
    clearInterval(messengerPollTimer)
    messengerPollTimer = null
  }
}

function startMessengerPoll() {
  stopMessengerPoll()
  messengerPollTimer = window.setInterval(() => {
    void refreshMessengerLive()
  }, MESSENGER_POLL_MS)
}

async function refreshMessengerLive() {
  if (typeof document !== 'undefined' && document.visibilityState === 'hidden') {
    return
  }
  try {
    await messenger.fetchList(messenger.listSearch || listSearchInput.value || '', { silent: true })
    if (messenger.activeId) {
      const prevLastId = messenger.messages[messenger.messages.length - 1]?.id
      await messenger.refreshActiveThread()
      const newLastId = messenger.messages[messenger.messages.length - 1]?.id
      if (newLastId !== prevLastId) {
        scrollThreadToBottom()
      }
    }
    await mailboxStore.fetchUnreadCount()
  } catch {
    /* ignore */
  }
}

async function loadDemandesOptions(term = '') {
  await demandeStore.fetchList({ q: term || undefined, per_page: 50 })
  const list = demandeStore.list || []
  demandeOptions.value = list.map((d) => ({
    id: d.id,
    label: `${d.numero_demande ?? d.id}${d.statut ? ` — ${d.statut}` : ''}`,
  }))
}

function filterDemandes(val, update) {
  update(() => {
    void loadDemandesOptions(val)
  })
}

function onSearchInput() {
  if (searchDebounce != null) clearTimeout(searchDebounce)
  searchDebounce = window.setTimeout(() => {
    void messenger.fetchList(listSearchInput.value || '', { silent: true })
  }, 320)
}

async function selectConversation(c) {
  if (messenger.activeId === c.id) {
    if (narrowScreen.value) sidebarVisible.value = false
    if (String(route.query.conversation || '') !== String(c.id)) {
      void router.replace({ path: route.path, query: { ...route.query, conversation: String(c.id) } })
    }
    return
  }
  try {
    await messenger.openConversation(c.id)
    if (narrowScreen.value) sidebarVisible.value = false
    await router.replace({
      path: route.path,
      query: { ...route.query, conversation: String(c.id) },
    })
    scrollThreadToBottom()
    await mailboxStore.fetchUnreadCount()
  } catch (e) {
    notify.error(e.response?.data?.message ?? 'Impossible d’ouvrir la conversation.')
  }
}

function backToList() {
  sidebarVisible.value = true
  const q = { ...route.query }
  delete q.conversation
  void router.replace({ path: route.path, query: q })
}

async function loadOlder() {
  if (!canLoadOlder.value || loadingOlder.value) return
  loadingOlder.value = true
  try {
    await messenger.prependOlderMessages()
  } catch (e) {
    notify.error(e.response?.data?.message ?? 'Chargement impossible.')
  } finally {
    loadingOlder.value = false
  }
}

async function sendDraft() {
  const text = draftTrimmed.value
  if (!text || !messenger.activeId) return
  try {
    await messenger.sendMessage(messenger.activeId, text)
    draft.value = ''
    scrollThreadToBottom()
    await mailboxStore.fetchUnreadCount()
  } catch (e) {
    notify.error(e.response?.data?.message ?? 'Envoi échoué.')
  }
}

function maybeSendOnEnter(e) {
  if (e.shiftKey) return
  void sendDraft()
}

function openNewConversationDialog() {
  newConv.value = {
    demandeId: route.query.demande_id != null && route.query.demande_id !== '' ? Number(route.query.demande_id) : null,
    isGroup: false,
    groupName: '',
    participantIds: [],
  }
  newConvOpen.value = true
  if (newConv.value.demandeId) {
    void onNewConvDemandeChange(newConv.value.demandeId)
  }
}

async function openDefaultConversationForDemande(demandeId) {
  try {
    const summary = await messenger.ensureDefaultConversation(demandeId)
    if (summary?.id) {
      await selectConversation(summary)
    }
  } catch (e) {
    notify.error(e.response?.data?.message ?? 'Impossible de préparer la conversation d’équipe.')
  }
}

async function openBroadcastsDialog() {
  broadcastsOpen.value = true
  broadcastsLoading.value = true
  try {
    broadcastsList.value = await messenger.fetchBroadcasts()
  } catch (e) {
    notify.error(e.response?.data?.message ?? 'Impossible de charger les diffusions.')
    broadcastsList.value = []
  } finally {
    broadcastsLoading.value = false
  }
}

function openBroadcastSendDialog() {
  broadcastForm.value = { sujet: '', message: '' }
  broadcastSendOpen.value = true
}

async function onBroadcastExpand(b) {
  if (!b?.is_unread) return
  try {
    await messenger.markBroadcastRead(b.id)
    b.is_unread = false
    b.read_at = new Date().toISOString()
    await mailboxStore.fetchUnreadCount()
  } catch {
    /* ignore */
  }
}

async function submitBroadcast() {
  const sujet = broadcastForm.value.sujet.trim()
  const message = broadcastForm.value.message.trim()
  if (!sujet || !message) return
  broadcastSending.value = true
  try {
    await messenger.sendBroadcast({ sujet, message })
    broadcastSendOpen.value = false
    notify.success('Diffusion envoyée à tous les utilisateurs actifs.')
    await mailboxStore.fetchUnreadCount()
  } catch (e) {
    notify.error(e.response?.data?.message ?? 'Envoi impossible.')
  } finally {
    broadcastSending.value = false
  }
}

async function onNewConvDemandeChange(id) {
  newConv.value.participantIds = []
  if (!id) {
    mailboxStore.messagables = []
    return
  }
  try {
    await mailboxStore.fetchMessagables(id)
  } catch (e) {
    notify.error(e.response?.data?.message ?? 'Impossible de charger les contacts.')
  }
}

async function submitNewConversation() {
  const dId = newConv.value.demandeId
  if (!dId) {
    notify.warning('Choisissez une demande.')
    return
  }
  const ids = Array.isArray(newConv.value.participantIds)
    ? [...new Set(newConv.value.participantIds.map((x) => Number(x)))].filter((x) => x > 0)
    : []
  if (newConv.value.isGroup) {
    if (!newConv.value.groupName?.trim()) {
      notify.warning('Indiquez un nom de groupe.')
      return
    }
    if (ids.length < 1) {
      notify.warning('Ajoutez au moins un participant.')
      return
    }
  } else if (ids.length !== 1) {
    notify.warning('Pour un message direct, choisissez exactement un interlocuteur.')
    return
  }

  creatingConv.value = true
  try {
    const { summary } = await messenger.createConversation({
      demande_id: dId,
      is_group: newConv.value.isGroup,
      name: newConv.value.isGroup ? newConv.value.groupName.trim() : null,
      participant_ids: ids,
    })
    newConvOpen.value = false
    if (summary?.id) {
      await selectConversation(summary)
    }
    notify.success('Conversation prête.')
    await mailboxStore.fetchUnreadCount()
  } catch (e) {
    notify.error(e.response?.data?.message ?? 'Création impossible.')
  } finally {
    creatingConv.value = false
  }
}

function openAddParticipantsDialog() {
  addPartIds.value = []
  if (messenger.conversation?.demande_id) {
    void mailboxStore.fetchMessagables(messenger.conversation.demande_id)
  }
  addPartOpen.value = true
}

async function submitAddParticipants() {
  const cid = messenger.activeId
  if (!cid) return
  const ids = (addPartIds.value || []).map((x) => Number(x)).filter((x) => x > 0)
  if (!ids.length) {
    notify.warning('Sélectionnez au moins une personne.')
    return
  }
  addingParts.value = true
  try {
    await messenger.addParticipants(cid, ids)
    addPartOpen.value = false
    notify.success('Participants ajoutés.')
    await messenger.openConversation(cid)
  } catch (e) {
    notify.error(e.response?.data?.message ?? 'Ajout impossible.')
  } finally {
    addingParts.value = false
  }
}

function toggleBulkSelectMode() {
  bulkSelectMode.value = !bulkSelectMode.value
  selectedConversationIds.value = []
}

function onToggleConversationSelection(conversationId, checked) {
  const id = Number(conversationId)
  if (!id) return
  const set = new Set(selectedConversationIds.value)
  if (checked) set.add(id)
  else set.delete(id)
  selectedConversationIds.value = [...set]
}

function confirmDeleteConversation(conversation) {
  if (!canDeleteConversations.value || !conversation?.id) return
  $q.dialog({
    title: 'Supprimer la conversation',
    message: `Confirmer la suppression de « ${conversation.display_title || `#${conversation.id}`} » ?`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      const wasActive = Number(messenger.activeId) === Number(conversation.id)
      await messenger.deleteConversation(conversation.id)
      if (wasActive) {
        const q = { ...route.query }
        delete q.conversation
        await router.replace({ path: route.path, query: q })
      }
      notify.success('Conversation supprimée.')
      await mailboxStore.fetchUnreadCount()
    } catch (e) {
      notify.error(e?.response?.data?.message ?? 'Suppression impossible.')
    }
  })
}

function confirmDeleteAllConversations() {
  if (!canDeleteConversations.value || deletingAllConversations.value) return
  $q.dialog({
    title: 'Supprimer toutes les conversations',
    message: 'Cette action supprimera toutes les conversations de la messagerie. Continuer ?',
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Tout supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    deletingAllConversations.value = true
    try {
      const data = await messenger.deleteAllConversations()
      const q = { ...route.query }
      delete q.conversation
      await router.replace({ path: route.path, query: q })
      notify.success(data?.message || 'Toutes les conversations ont été supprimées.')
      await mailboxStore.fetchUnreadCount()
    } catch (e) {
      notify.error(e?.response?.data?.message ?? 'Suppression globale impossible.')
    } finally {
      deletingAllConversations.value = false
    }
  })
}

function confirmDeleteSelectedConversations() {
  if (!canDeleteConversations.value || deletingBulkConversations.value || !selectedConversationIds.value.length) return
  $q.dialog({
    title: 'Supprimer la sélection',
    message: `Supprimer ${selectedConversationIds.value.length} conversation(s) sélectionnée(s) ?`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    deletingBulkConversations.value = true
    try {
      const ids = [...selectedConversationIds.value]
      const wasActiveDeleted = messenger.activeId && ids.includes(Number(messenger.activeId))
      const data = await messenger.deleteManyConversations(ids)
      selectedConversationIds.value = []
      bulkSelectMode.value = false
      if (wasActiveDeleted) {
        const q = { ...route.query }
        delete q.conversation
        await router.replace({ path: route.path, query: q })
      }
      notify.success(data?.message || 'Conversations supprimées.')
      await mailboxStore.fetchUnreadCount()
    } catch (e) {
      notify.error(e?.response?.data?.message ?? 'Suppression multiple impossible.')
    } finally {
      deletingBulkConversations.value = false
    }
  })
}

function openPruneDialog() {
  if (!canDeleteConversations.value) return
  pruneOpen.value = true
}

async function submitPruneConversations() {
  if (!canDeleteConversations.value || pruningConversations.value) return
  pruningConversations.value = true
  try {
    const data = await messenger.pruneConversations({
      olderThanDays: Number(pruneForm.value.olderThanDays || 30),
      emptyOnly: !!pruneForm.value.emptyOnly,
    })
    pruneOpen.value = false
    if (messenger.activeId && !messenger.conversations.some((c) => Number(c.id) === Number(messenger.activeId))) {
      const q = { ...route.query }
      delete q.conversation
      await router.replace({ path: route.path, query: q })
      messenger.clearDetail()
    }
    notify.success(`${data?.deleted_count ?? 0} conversation(s) supprimée(s).`)
    await mailboxStore.fetchUnreadCount()
  } catch (e) {
    notify.error(e?.response?.data?.message ?? 'Nettoyage impossible.')
  } finally {
    pruningConversations.value = false
  }
}

function confirmDeleteBroadcast(broadcast) {
  if (!canDeleteBroadcasts.value || !broadcast?.id) return
  $q.dialog({
    title: 'Supprimer la diffusion',
    message: `Supprimer la diffusion « ${broadcast.sujet || `#${broadcast.id}`} » ?`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await messenger.deleteBroadcast(broadcast.id)
      broadcastsList.value = broadcastsList.value.filter((x) => Number(x.id) !== Number(broadcast.id))
      notify.success('Diffusion supprimée.')
      await mailboxStore.fetchUnreadCount()
    } catch (e) {
      notify.error(e?.response?.data?.message ?? 'Suppression de la diffusion impossible.')
    }
  })
}

function toggleBroadcastBulkSelectMode() {
  broadcastBulkSelectMode.value = !broadcastBulkSelectMode.value
  selectedBroadcastIds.value = []
}

function onToggleBroadcastSelection(broadcastId, checked) {
  const id = Number(broadcastId)
  if (!id) return
  const set = new Set(selectedBroadcastIds.value)
  if (checked) set.add(id)
  else set.delete(id)
  selectedBroadcastIds.value = [...set]
}

function confirmDeleteSelectedBroadcasts() {
  if (!canDeleteBroadcasts.value || deletingBulkBroadcasts.value || !selectedBroadcastIds.value.length) return
  $q.dialog({
    title: 'Supprimer diffusions sélectionnées',
    message: `Supprimer ${selectedBroadcastIds.value.length} diffusion(s) sélectionnée(s) ?`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    deletingBulkBroadcasts.value = true
    try {
      const ids = [...selectedBroadcastIds.value]
      const data = await messenger.deleteManyBroadcasts(ids)
      broadcastsList.value = broadcastsList.value.filter((b) => !ids.includes(Number(b.id)))
      selectedBroadcastIds.value = []
      broadcastBulkSelectMode.value = false
      notify.success(data?.message || 'Diffusions supprimées.')
      await mailboxStore.fetchUnreadCount()
    } catch (e) {
      notify.error(e?.response?.data?.message ?? 'Suppression multiple des diffusions impossible.')
    } finally {
      deletingBulkBroadcasts.value = false
    }
  })
}

watch(
  () => route.query.conversation,
  async (q) => {
    const id = q != null && q !== '' ? Number(q) : null
    if (!id || Number.isNaN(id)) {
      if (narrowScreen.value) sidebarVisible.value = true
      messenger.clearDetail()
      return
    }
    if (messenger.activeId === id && messenger.conversation) return
    try {
      await messenger.openConversation(id)
      if (narrowScreen.value) sidebarVisible.value = false
      scrollThreadToBottom()
      await mailboxStore.fetchUnreadCount()
    } catch {
      messenger.clearDetail()
      const q = { ...route.query }
      delete q.conversation
      void router.replace({ path: route.path, query: q })
      notify.error('Conversation introuvable.')
    }
  },
  { immediate: true },
)

watch(
  () => route.query.demande_id,
  async (q) => {
    const id = q != null && q !== '' ? Number(q) : null
    if (!id || Number.isNaN(id)) {
      return
    }
    await loadDemandesOptions('')
    if (!demandeOptions.value.some((o) => o.id === id)) {
      try {
        const d = await demandeStore.fetchOne(id)
        if (d?.id) {
          demandeOptions.value = [
            { id: d.id, label: `${d.numero_demande ?? d.id}${d.statut ? ` — ${d.statut}` : ''}` },
            ...demandeOptions.value.filter((o) => o.id !== id),
          ]
        }
      } catch {
        /* ignore */
      }
    }

    const hasConv = route.query.conversation != null && String(route.query.conversation) !== ''
    if (!hasConv) {
      await openDefaultConversationForDemande(id)
    }
  },
  { immediate: true },
)

watch(narrowScreen, (n) => {
  if (!n) sidebarVisible.value = true
})

onMounted(async () => {
  await loadDemandesOptions('')
  await messenger.fetchList('')
  await mailboxStore.fetchUnreadCount()
  startMessengerPoll()
})

onActivated(() => {
  startMessengerPoll()
})

onDeactivated(() => {
  stopMessengerPoll()
})

onUnmounted(() => {
  stopMessengerPoll()
})

useDataRefreshListener(async () => {
  await refreshMessengerLive()
})
</script>

<style scoped>
.messenger-page {
  display: flex;
  flex-direction: column;
  min-height: calc(100vh - 120px);
  min-height: calc(100dvh - 120px);
}

/* Point visible même sans libellé numérique sur le badge Quasar */
.messenger-broadcast-unread-dot {
  min-width: 10px;
  min-height: 10px;
  padding: 0;
  box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.85);
}

.messenger-shell {
  flex: 1 1 auto;
  min-height: min(720px, calc(100vh - 100px));
  min-height: min(720px, calc(100dvh - 100px));
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 12px;
  overflow: hidden;
  background: var(--bg-secondary, #fff);
}

.messenger-shell--narrow.messenger-shell {
  min-height: 0;
  flex: 1 1 auto;
  max-height: calc(100vh - 120px);
  max-height: calc(100dvh - 120px);
}

.body--dark .messenger-shell {
  background: var(--bg-secondary, #1e293b);
}

.messenger-sidebar {
  width: 100%;
  max-width: 400px;
  flex: 0 0 34%;
  min-width: 280px;
  border-right: 1px solid var(--border, #e5e7eb);
  display: flex;
  flex-direction: column;
}

.messenger-shell--narrow .messenger-sidebar {
  max-width: none;
  flex: 1 1 auto;
  min-width: 0;
  border-right: none;
}

.messenger-sidebar-inner {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: min(680px, calc(100vh - 120px));
  padding: 12px;
}

.messenger-conv-list {
  flex: 1;
  min-height: 200px;
}
.messenger-conv-qlist {
  padding: 0;
}

.messenger-conv-item {
  border: 1px solid transparent;
}
.messenger-conv-item--active {
  border-color: var(--q-primary);
  background: var(--bg-hover, rgba(0, 0, 0, 0.04));
}

.messenger-thread {
  display: flex;
  flex-direction: column;
  flex: 1 1 auto;
  min-width: 0;
  min-height: min(680px, calc(100vh - 120px));
  min-height: min(680px, calc(100dvh - 120px));
}

.messenger-shell--narrow .messenger-thread {
  max-height: 100%;
  min-height: 0;
}

.messenger-thread-inner {
  flex: 1 1 auto;
  min-height: 0;
  overflow: hidden;
}

.messenger-thread-header {
  flex-shrink: 0;
}

.messenger-thread-header--narrow {
  flex-wrap: wrap;
  row-gap: 6px;
}

.messenger-thread-meta {
  min-width: 0;
  flex: 1 1 auto;
  max-width: 100%;
}

.messenger-thread-header--narrow .messenger-thread-meta {
  flex: 1 1 calc(100% - 48px);
  min-width: 0;
}

.messenger-thread-demand {
  min-width: 0;
  line-height: 1.3;
}

.messenger-thread-header--narrow .messenger-thread-demand {
  word-break: break-word;
}

.messenger-thread-badge {
  flex-shrink: 0;
}

.messenger-thread-title {
  min-width: 0;
  word-break: break-word;
}

.messenger-shell {
  overflow-x: hidden;
}

.messenger-shell--narrow .messenger-bubble :deep(.q-message-text) {
  word-break: break-word;
  overflow-wrap: anywhere;
}

.messenger-shell--narrow .messenger-bubble :deep(.q-message-name) {
  white-space: normal;
  word-break: break-word;
}

.messenger-composer--narrow {
  padding-bottom: calc(8px + env(safe-area-inset-bottom, 0px));
}

.messenger-messages {
  flex: 1 1 0%;
  min-height: 0;
  min-width: 0;
}

.messenger-shell--narrow .messenger-messages {
  min-height: 120px;
}

.messenger-bubble {
  max-width: 100%;
}

.messenger-composer {
  flex-shrink: 0;
  border-top: 1px solid var(--border, #e5e7eb);
  background: var(--bg-secondary, #fff);
}

.body--dark .messenger-composer {
  background: var(--bg-secondary, #1e293b);
}

.messenger-composer--narrow .messenger-composer-row {
  flex-direction: column;
  align-items: stretch;
}

.messenger-composer--narrow .messenger-composer-input,
.messenger-composer--narrow .messenger-composer-actions {
  width: 100%;
  max-width: 100%;
}

.messenger-composer--narrow .messenger-send-btn {
  width: 100%;
}

.min-w-0 {
  min-width: 0;
}

.messenger-toolbar {
  gap: 8px;
}

.messenger-dialog {
  background: var(--bg-secondary, #fff);
}

.body--dark .messenger-dialog {
  background: var(--bg-secondary, #1e293b);
}
</style>
