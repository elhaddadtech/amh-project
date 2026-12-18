<template>
  <q-dialog
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
    persistent
  >
    <q-card style="min-width: 360px; max-width: 560px; width: 100%">
      <q-card-section class="row items-center q-gutter-sm">
        <q-icon name="send" color="primary" size="24px" />
        <div class="text-subtitle1 text-weight-bold">Envoyer les documents au client</div>
      </q-card-section>
      <q-separator />
      <q-card-section class="column q-gutter-sm">
        <div class="text-caption text-grey-7">
          Le client : {{ demande?.client?.nom || '—' }}
        </div>
        <div>
          <q-btn-toggle
            v-model="channel"
            no-caps
            unelevated
            toggle-color="primary"
            color="grey-2"
            text-color="grey-8"
            :options="[
              { label: 'E-mail', value: 'email', icon: 'email' },
              { label: 'WhatsApp', value: 'whatsapp', icon: 'chat' },
            ]"
          />
        </div>
        <div class="text-subtitle2">Documents à envoyer</div>
        <div class="row q-gutter-sm">
          <q-checkbox v-model="types" val="ods" label="Ordre de service" />
          <q-checkbox v-model="types" val="rapport_verification" label="Rapport de vérification" />
          <q-checkbox v-model="types" val="certificat" label="Certificat" />
        </div>
        <q-input
          v-if="channel === 'email'"
          v-model="email"
          outlined
          dense
          type="email"
          label="E-mail du client"
        />
        <q-input
          v-else
          v-model="phone"
          outlined
          dense
          label="Téléphone du client (WhatsApp)"
        />
        <div class="text-caption text-grey-7">
          Les liens envoyés sont signés et valables 7 jours.
        </div>
      </q-card-section>
      <q-card-actions align="right">
        <q-btn flat label="Annuler" :disable="sending" @click="$emit('update:modelValue', false)" />
        <q-btn
          unelevated
          color="primary"
          icon="send"
          label="Envoyer"
          :loading="sending"
          :disable="!types.length"
          @click="sendDocuments"
        />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch } from 'vue'
import http from '../../api/http'
import { useNotificationStore } from '../../stores/notification'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  demande: { type: Object, default: null },
})
const emit = defineEmits(['update:modelValue'])

const notify = useNotificationStore()
const channel = ref('email')
const types = ref(['ods'])
const email = ref('')
const phone = ref('')
const sending = ref(false)

function resetDefaults() {
  channel.value = 'email'
  types.value = ['ods']
  email.value = props.demande?.client?.email || ''
  phone.value = props.demande?.client?.telephone || ''
}

watch(
  () => props.modelValue,
  (open) => {
    if (open) resetDefaults()
  },
  { immediate: true },
)

async function sendDocuments() {
  if (!props.demande?.id || sending.value) return
  sending.value = true
  try {
    const { data } = await http.post(`/demandes/${props.demande.id}/envoyer-documents`, {
      channel: channel.value,
      documents: types.value,
      email: channel.value === 'email' ? email.value : undefined,
      phone: channel.value === 'whatsapp' ? phone.value : undefined,
    })
    if (channel.value === 'whatsapp' && data?.whatsapp_url) {
      window.open(data.whatsapp_url, '_blank', 'noopener')
    }
    notify.success(data?.message || 'Documents envoyés au client.')
    emit('update:modelValue', false)
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Envoi des documents impossible.')
  } finally {
    sending.value = false
  }
}
</script>
