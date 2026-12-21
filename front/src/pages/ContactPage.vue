<template>
  <q-page class="contact-page q-pa-md q-pa-lg-lg">
    <div class="contact-container">
      <!-- En-tête -->
      <div class="contact-hero q-mb-lg">
        <div class="row items-center q-gutter-md no-wrap">
          <div class="contact-hero-icon">
            <q-icon name="forum" size="30px" />
          </div>
          <div>
            <div class="contact-hero-title">Contact &amp; Suggestions</div>
            <div class="contact-hero-sub">
              Une idée, une proposition ou une réclamation ? Écrivez-nous, votre message arrive directement à l'équipe du Developpement.
            </div>
          </div>
        </div>
      </div>

      <div class="row q-col-gutter-lg">
        <!-- Coordonnées -->
        <div class="col-12 col-md-4">
          <q-card flat bordered class="contact-info-card q-mb-md">
            <div class="contact-card-title">
              <q-icon name="call" size="20px" />
              <span>Nous appeler</span>
            </div>
            <a href="tel:+212775504195" class="contact-line">
              <div class="contact-line-icon tone-primary">
                <q-icon name="smartphone" size="20px" />
              </div>
              <div>
                <div class="contact-line-label">Téléphone</div>
                <div class="contact-line-value">+212 7 75 50 41 95</div>
              </div>
            </a>
            <a href="tel:+212667650809" class="contact-line">
              <div class="contact-line-icon tone-success">
                <q-icon name="phone_iphone" size="20px" />
              </div>
              <div>
                <div class="contact-line-label">Téléphone</div>
                <div class="contact-line-value">+212 6 67 65 08 09</div>
              </div>
            </a>
          </q-card>

          <q-card flat bordered class="contact-info-card q-mb-md">
            <div class="contact-card-title">
              <q-icon name="mail" size="20px" />
              <span>Nous écrire</span>
            </div>
            <a href="mailto:elhaddadtech@gmail.com" class="contact-line">
              <div class="contact-line-icon tone-info">
                <q-icon name="alternate_email" size="20px" />
              </div>
              <div>
                <div class="contact-line-label">E-mail</div>
                <div class="contact-line-value contact-line-value--email">elhaddadtech@gmail.com</div>
              </div>
            </a>
          </q-card>

          <q-card flat bordered class="contact-tip-card">
            <div class="row items-start q-gutter-sm no-wrap">
              <q-icon name="lightbulb" size="20px" class="contact-tip-icon q-mt-xs" />
              <div class="text-body2">
                Décrivez votre demande avec le plus de détails possible (page concernée, action effectuée, résultat attendu).
                Plus votre message est précis, plus vite nous pourrons vous aider.
              </div>
            </div>
          </q-card>
        </div>

        <!-- Formulaire -->
        <div class="col-12 col-md-8">
          <q-card v-if="sent" flat bordered class="contact-form-card contact-success">
            <div class="contact-success-icon">
              <q-icon name="check_circle" size="48px" />
            </div>
            <div class="contact-success-title">Message envoyé !</div>
            <div class="contact-success-text">
              Merci pour votre contribution. Votre message a bien été transmis à l'équipe du Development.
            </div>
            <q-btn
              color="primary"
              no-caps
              unelevated
              icon="edit"
              label="Envoyer un autre message"
              class="q-mt-md"
              @click="resetForm"
            />
          </q-card>

          <q-card v-else flat bordered class="contact-form-card">
            <div class="contact-card-title contact-card-title--lg">
              <q-icon name="edit_note" size="22px" />
              <span>Votre message</span>
            </div>

            <q-form ref="formRef" class="contact-form" @submit.prevent="submit">
              <!-- Type -->
              <div class="contact-field-label">Type de demande <span class="text-negative">*</span></div>
              <div class="row q-col-gutter-sm q-mb-md">
                <div v-for="t in typeOptions" :key="t.value" class="col-12 col-sm-4">
                  <div
                    class="contact-type-card"
                    :class="[`contact-type-card--${t.value}`, { 'contact-type-card--active': form.type === t.value }]"
                    role="button"
                    tabindex="0"
                    :aria-pressed="form.type === t.value"
                    @click="form.type = t.value"
                    @keydown.enter.prevent="form.type = t.value"
                    @keydown.space.prevent="form.type = t.value"
                  >
                    <q-icon :name="t.icon" size="24px" class="contact-type-icon" />
                    <div class="contact-type-label">{{ t.label }}</div>
                    <div class="contact-type-desc">{{ t.desc }}</div>
                  </div>
                </div>
              </div>

              <!-- Sujet -->
              <div class="contact-field-label">Sujet <span class="text-negative">*</span></div>
              <q-input
                v-model="form.sujet"
                outlined
                dense
                maxlength="150"
                counter
                placeholder="Résumé court de votre demande"
                class="q-mb-sm"
                :rules="[(v) => !!(v && v.trim()) || 'Le sujet est obligatoire.']"
                lazy-rules
              />

              <!-- Message -->
              <div class="contact-field-label q-mt-md">Message <span class="text-negative">*</span></div>
              <q-input
                v-model="form.message"
                type="textarea"
                outlined
                autogrow
                input-style="min-height: 150px; max-height: 320px;"
                maxlength="5000"
                counter
                placeholder="Expliquez votre idée, votre proposition ou votre réclamation…"
                class="q-mb-sm"
                :rules="[
                  (v) => !!(v && v.trim()) || 'Le message est obligatoire.',
                  (v) => (v && v.trim().length >= 10) || 'Le message doit contenir au moins 10 caractères.',
                ]"
                lazy-rules
              />

              <!-- Téléphone optionnel -->
              <div class="contact-field-label q-mt-md">Téléphone (optionnel)</div>
              <q-input
                v-model="form.telephone"
                outlined
                dense
                maxlength="30"
                placeholder="+212 6 00 00 00 00"
                class="q-mb-md"
              >
                <template #prepend>
                  <q-icon name="phone" />
                </template>
              </q-input>

              <!-- Expéditeur -->
              <div class="contact-sender q-mb-lg">
                <div class="contact-sender-title">
                  <q-icon name="person" size="16px" />
                  <span>Envoyé en tant que</span>
                </div>
                <div class="row q-col-gutter-sm">
                  <div class="col-12 col-sm-6">
                    <div class="contact-sender-label">Nom</div>
                    <div class="contact-sender-value">{{ authStore.user?.nom || '—' }}</div>
                  </div>
                  <div class="col-12 col-sm-6">
                    <div class="contact-sender-label">Rôle</div>
                    <div class="contact-sender-value">{{ roleLabel }}</div>
                  </div>
                  <div class="col-12">
                    <div class="contact-sender-label">E-mail</div>
                    <div class="contact-sender-value">{{ authStore.user?.email || '—' }}</div>
                  </div>
                </div>
              </div>

              <div class="row items-center justify-between q-gutter-sm">
                <div class="text-caption contact-required-note">
                  Les champs marqués <span class="text-negative">*</span> sont obligatoires.
                </div>
                <q-btn
                  type="submit"
                  color="primary"
                  unelevated
                  no-caps
                  icon="send"
                  label="Envoyer le message"
                  :loading="sending"
                  :disable="sending"
                  class="contact-submit-btn"
                />
              </div>
            </q-form>
          </q-card>
        </div>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import http from '../api/http'
import { useAuthStore } from '../stores/auth'
import { useNotificationStore } from '../stores/notification'

const authStore = useAuthStore()
const notify = useNotificationStore()

const formRef = ref(null)
const sending = ref(false)
const sent = ref(false)

const form = reactive({
  type: 'proposition',
  sujet: '',
  message: '',
  telephone: '',
})

const typeOptions = [
  {
    value: 'idee',
    label: 'Idée',
    desc: 'Une amélioration à proposer',
    icon: 'lightbulb',
  },
  {
    value: 'proposition',
    label: 'Proposition',
    desc: 'Une suggestion concrète',
    icon: 'auto_awesome',
  },
  {
    value: 'reclamation',
    label: 'Réclamation',
    desc: 'Un problème à corriger',
    icon: 'report_problem',
  },
]

const roleLabel = computed(() => {
  const u = authStore.user
  if (!u) return '—'
  const map = {
    admin: 'Administrateur',
    dv: 'ADV',
    super_admin: 'Super administrateur',
    rts: 'RTC',
    sous_rts: 'S-RTC',
  }
  return u.role_label || map[u.role] || u.role || '—'
})

function resetForm() {
  form.type = 'proposition'
  form.sujet = ''
  form.message = ''
  form.telephone = ''
  sent.value = false
  setTimeout(() => formRef.value?.resetValidation?.(), 0)
}

async function submit() {
  if (sending.value) return
  const valid = await formRef.value?.validate?.()
  if (valid === false) return

  sending.value = true
  try {
    const { data } = await http.post('/contact', {
      type: form.type,
      sujet: form.sujet.trim(),
      message: form.message.trim(),
      telephone: form.telephone.trim() || null,
    })
    sent.value = true
    notify.success(data?.message || 'Votre message a bien été envoyé. Merci !')
  } catch (e) {
    notify.error(e?.response?.data?.message || "L'envoi du message a échoué. Réessayez plus tard.")
  } finally {
    sending.value = false
  }
}
</script>

<style scoped>
.contact-page {
  background: transparent;
}

.contact-container {
  max-width: 1120px;
  margin: 0 auto;
}

.contact-hero {
  background: linear-gradient(135deg, #ea580c 0%, #f97316 55%, #fb923c 100%);
  border-radius: 16px;
  padding: 24px 26px;
  color: #ffffff;
  box-shadow: 0 10px 24px rgba(249, 115, 22, 0.24);
}

.contact-hero-icon {
  width: 56px;
  height: 56px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.18);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.contact-hero-title {
  font-size: 1.5rem;
  font-weight: 700;
  line-height: 1.2;
}

.contact-hero-sub {
  font-size: 0.92rem;
  opacity: 0.94;
  margin-top: 4px;
}

.contact-info-card,
.contact-tip-card,
.contact-form-card {
  border-radius: 14px;
  border: 1px solid var(--border, #e5e7eb);
  background: var(--bg-secondary, #ffffff);
  color: var(--text-primary, #1f2937);
}

.contact-info-card,
.contact-tip-card {
  padding: 18px;
}

.contact-tip-card {
  background: var(--status-warning-soft, #fef3c7);
  border-color: var(--status-warning-border, #fcd34d);
  color: var(--text-primary, #1f2937);
}

.contact-tip-icon {
  color: var(--status-warning, #f59e0b);
  flex-shrink: 0;
}

.contact-card-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
  font-size: 0.95rem;
  color: var(--text-primary, #1f2937);
  margin-bottom: 12px;
}

.contact-card-title--lg {
  font-size: 1.08rem;
  margin-bottom: 18px;
}

.contact-line {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px;
  margin: 0 -6px;
  border-radius: 10px;
  text-decoration: none;
  color: inherit;
  transition: background 0.15s ease;
}

.contact-line:hover {
  background: var(--bg-hover, #f1f5f9);
}

.contact-line-icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.tone-primary {
  background: var(--status-warning-soft, #fef3c7);
  color: var(--status-warning, #f59e0b);
}

.tone-success {
  background: var(--status-success-soft, #d1fae5);
  color: var(--status-success, #10b981);
}

.tone-info {
  background: rgba(2, 132, 199, 0.12);
  color: var(--q-info, #0284c7);
}

:global(body.body--dark) .tone-info {
  background: rgba(56, 189, 248, 0.16);
}

.contact-line-label {
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  color: var(--text-secondary, #4b5563);
  font-weight: 600;
}

.contact-line-value {
  font-size: 0.95rem;
  font-weight: 600;
  color: var(--text-primary, #111827);
}

.contact-line-value--email {
  word-break: break-all;
}

.contact-form-card {
  padding: 24px;
}

.contact-field-label {
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--text-primary, #374151);
  margin-bottom: 6px;
}

.contact-type-card {
  border: 2px solid var(--border, #e5e7eb);
  border-radius: 12px;
  padding: 14px 12px;
  text-align: center;
  cursor: pointer;
  background: var(--bg-secondary, #ffffff);
  color: var(--text-primary, #1f2937);
  transition: border-color 0.15s ease, background 0.15s ease, transform 0.12s ease, box-shadow 0.15s ease;
  user-select: none;
  height: 100%;
}

.contact-type-card:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.contact-type-card:focus-visible {
  outline: 2px solid var(--q-primary, #f97316);
  outline-offset: 2px;
}

.contact-type-card--idee {
  --type-color: var(--status-warning, #f59e0b);
  --type-bg: var(--status-warning-soft, #fffbeb);
}

.contact-type-card--proposition {
  --type-color: var(--q-info, #0284c7);
  --type-bg: rgba(2, 132, 199, 0.1);
}

:global(body.body--dark) .contact-type-card--proposition {
  --type-color: #38bdf8;
  --type-bg: rgba(56, 189, 248, 0.14);
}

.contact-type-card--reclamation {
  --type-color: var(--status-error, #dc2626);
  --type-bg: var(--status-error-soft, #fef2f2);
}

.contact-type-card--active {
  border-color: var(--type-color);
  background: var(--type-bg);
}

.contact-type-icon {
  color: var(--type-color);
}

.contact-type-label {
  font-weight: 700;
  font-size: 0.95rem;
  margin-top: 6px;
  color: var(--type-color);
}

.contact-type-desc {
  font-size: 0.75rem;
  color: var(--text-secondary, #6b7280);
  margin-top: 2px;
  line-height: 1.3;
}

.contact-sender {
  background: var(--bg-main, #f8fafc);
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 12px;
  padding: 14px 16px;
}

.contact-sender-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  color: var(--text-secondary, #6b7280);
  margin-bottom: 10px;
}

.contact-sender-label {
  font-size: 0.72rem;
  color: var(--text-secondary, #6b7280);
  text-transform: uppercase;
  letter-spacing: 0.3px;
  font-weight: 600;
}

.contact-sender-value {
  font-size: 0.92rem;
  font-weight: 600;
  color: var(--text-primary, #1f2937);
  word-break: break-word;
}

.contact-required-note {
  color: var(--text-secondary, #6b7280);
}

.contact-submit-btn {
  min-width: 200px;
  font-weight: 600;
}

.contact-success {
  text-align: center;
  padding: 48px 24px;
}

.contact-success-icon {
  color: var(--status-success, #16a34a);
}

.contact-success-title {
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--text-primary, #111827);
  margin-top: 10px;
}

.contact-success-text {
  color: var(--text-secondary, #6b7280);
  margin-top: 6px;
}

@media (max-width: 599px) {
  .contact-hero {
    padding: 18px;
  }
  .contact-hero-title {
    font-size: 1.2rem;
  }
  .contact-form-card {
    padding: 16px;
  }
  .contact-submit-btn {
    width: 100%;
  }
}
</style>
