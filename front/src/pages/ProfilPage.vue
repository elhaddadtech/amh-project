<template>
  <div class="text-h5 q-mb-md">Profil</div>
  <q-card flat bordered class="q-pa-md q-mb-md">
    <div class="text-subtitle1 q-mb-md">Informations</div>
    <q-input v-model="profile.nom" outlined dense label="Nom" class="q-mb-sm" />
    <q-input
      v-model="profile.email"
      type="email"
      autocomplete="email"
      outlined
      dense
      label="Email"
      :disable="!canEditEmail"
      :hint="
        canEditEmail
          ? 'Modifiable (admin) — utilisé pour la connexion'
          : 'L’email ne peut être modifié que par un administrateur .'
      "
      class="q-mb-sm"
    />
    <q-input v-model="profile.telephone" outlined dense label="Téléphone" class="q-mb-sm" />
    <div class="text-caption">Rôle : {{ authStore.user?.role_label || authStore.user?.role }}</div>
    <q-btn color="primary" label="Enregistrer" class="q-mt-md" :loading="s1" @click="saveProfile" />
  </q-card>

  <q-card flat bordered class="q-pa-md q-mb-md">
    <div class="text-subtitle1 q-mb-md">Mot de passe</div>
    <q-input v-model="pwd.current_password" type="password" outlined dense label="Actuel" class="q-mb-sm" />
    <q-input v-model="pwd.password" type="password" outlined dense label="Nouveau" class="q-mb-sm" />
    <q-input v-model="pwd.password_confirmation" type="password" outlined dense label="Confirmation" class="q-mb-sm" />
    <q-btn color="secondary" label="Changer le mot de passe" :loading="s2" @click="savePwd" />
  </q-card>

  <q-card flat bordered class="q-pa-md">
    <div class="text-subtitle1 q-mb-md">Signature</div>
    <div class="text-caption text-grey q-mb-sm">
      Signez dans le cadre ci-dessous. Utilisez « Effacer » puis « Enregistrer la signature » pour retirer la signature du compte.
    </div>
    <SignaturePad
      :key="signaturePadKey"
      v-model="signatureData"
      :initial-data-url="signatureInitialUrl"
      :width="signatureCanvasW"
    />
    <div class="row q-gutter-sm q-mt-sm">
      <q-btn color="primary" label="Enregistrer la signature" :loading="s3" @click="saveSig" />
    </div>
  </q-card>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import http from '../api/http'
import { useAuthStore } from '../stores/auth'
import { useNotificationStore } from '../stores/notification'
import SignaturePad from '../components/ui/SignaturePad.vue'

const authStore = useAuthStore()
const notify = useNotificationStore()

const canEditEmail = computed(() => authStore.hasRole('admin'))
const profile = ref({ nom: '', email: '', telephone: '' })
const pwd = ref({ current_password: '', password: '', password_confirmation: '' })
const s1 = ref(false)
const s2 = ref(false)
const s3 = ref(false)
const signaturePadKey = ref(0)
const signatureInitialUrl = ref(null)
const signatureData = ref(null)
const signatureCanvasW = ref(420)

async function hydrateProfile() {
  await authStore.fetchUser()
  const u = authStore.user
  profile.value = { nom: u?.nom || '', email: u?.email || '', telephone: u?.telephone || '' }
  signatureCanvasW.value = typeof window !== 'undefined' ? Math.min(480, Math.max(280, window.innerWidth - 96)) : 420
  signaturePadKey.value += 1
  const sigRaw = u?.signature_data && String(u.signature_data).startsWith('data:image') ? String(u.signature_data) : null
  const sig = isValidDataImage(sigRaw) ? sigRaw : (u?.signature_image_path ? String(u.signature_image_path) : null)
  signatureInitialUrl.value = sig
  signatureData.value = sig
}

onMounted(hydrateProfile)

async function saveProfile() {
  s1.value = true
  try {
    const p = profile.value
    const payload = {
      nom: (p.nom || '').trim(),
      telephone: (p.telephone || '').trim() || null,
    }
    if (canEditEmail.value) {
      payload.email = (p.email || '').trim()
    }
    await http.patch('/user', payload)
    await authStore.fetchUser()
    const u = authStore.user
    profile.value = { nom: u?.nom || '', email: u?.email || '', telephone: u?.telephone || '' }
    notify.success('Profil mis à jour')
  } catch (e) {
    const errs = e?.response?.data?.errors
    let msg = e?.response?.data?.message || 'Erreur'
    if (errs?.email?.[0]) msg = errs.email[0]
    notify.error(msg)
  } finally {
    s1.value = false
  }
}

async function savePwd() {
  s2.value = true
  try {
    await http.put('/user/password', pwd.value)
    pwd.value = { current_password: '', password: '', password_confirmation: '' }
    notify.success('Mot de passe mis à jour')
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    s2.value = false
  }
}

function isValidDataImage(value) {
  if (!value || typeof value !== 'string') return false
  const s = value.trim()
  if (!s.startsWith('data:image/') || !s.includes(';base64,')) return false
  const commaIdx = s.indexOf(',')
  if (commaIdx === -1) return false
  const b64 = s.slice(commaIdx + 1).replace(/\s+/g, '')
  if (!b64) return false
  try {
    atob(b64)
    return true
  } catch {
    return false
  }
}

async function saveSig() {
  const raw = signatureData.value
  const sig =
    raw && typeof raw === 'string' && raw.startsWith('data:image') ? String(raw) : null

  s3.value = true
  try {
    if (isValidDataImage(sig)) {
      await http.post('/user/signature', { signature_data: sig, signature_active: true })
      await authStore.fetchUser()
      const fresh = authStore.user
      const sigRaw =
        fresh?.signature_data && String(fresh.signature_data).startsWith('data:image')
          ? String(fresh.signature_data)
          : null
      const nextSig = isValidDataImage(sigRaw) ? sigRaw : fresh?.signature_image_path || sig
      signatureInitialUrl.value = nextSig
      signatureData.value = nextSig
      notify.success('Signature enregistrée')
      return
    }

    /* Suppression : uniquement si le canevas a été vidé (null), pas si l’image serveur est encore en référence URL. */
    const wantsClear = sig === null && (raw === null || raw === '')

    if (!wantsClear) {
      if (typeof raw === 'string' && raw.startsWith('data:image') && !isValidDataImage(sig)) {
        notify.error('Signature invalide. Effacez le cadre puis enregistrez pour supprimer la signature.')
        return
      }
      notify.info('Aucune nouvelle signature à enregistrer. Utilisez « Effacer » puis enregistrer pour la retirer du compte.')
      return
    }

    await http.delete('/user/signature')
    await authStore.fetchUser()
    signatureInitialUrl.value = null
    signatureData.value = null
    signaturePadKey.value += 1
    notify.success('Signature supprimée')
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur')
  } finally {
    s3.value = false
  }
}

</script>
