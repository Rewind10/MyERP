<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Message from 'primevue/message'
import Password from 'primevue/password'

import { errorMessage } from '@/core/http/errorMessage'
import AppLogo from '@/shared/components/AppLogo.vue'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { useAuthStore } from '../stores/authStore'

/**
 * Pagina "Cambia password".
 *
 * Due casi:
 * - password temporanea (must_change_password): il cambio è obbligatorio, la guardia del
 *   router rimanda qui ogni navigazione e l'unica alternativa è uscire;
 * - cambio volontario dal menu utente: si può annullare e tornare indietro.
 *
 * Le regole della nuova password (lunghezza, maiuscole, numeri, diversa dall'attuale)
 * sono verificate dal back-end: gli errori compaiono sotto i campi. Qui si controlla
 * solo che la conferma coincida, per evitare una richiesta inutile.
 */
const { t, te } = useI18n()
const route = useRoute()
const router = useRouter()
const toast = useToast()
const auth = useAuthStore()
const { errors, clear, apply } = useFormErrors()

const currentPassword = ref('')
const password = ref('')
const confirmation = ref('')
const saving = ref(false)
const error = ref<string | null>(null)

/** Cambio obbligatorio per la password temporanea. */
const forced = computed(() => auth.user?.must_change_password === true)

/** Pagina a cui tornare dopo il cambio (solo percorsi interni). */
function redirectTarget(): string {
  const redirect = route.query.redirect
  return typeof redirect === 'string' && redirect.startsWith('/') ? redirect : '/'
}

async function submit(): Promise<void> {
  error.value = null
  clear()
  if (password.value !== confirmation.value) {
    errors.password_confirmation = t('auth.changePassword.mismatch')
    return
  }

  saving.value = true
  try {
    await auth.changePassword(currentPassword.value, password.value, confirmation.value)
    toast.add({ severity: 'success', summary: t('auth.changePassword.done'), life: 3000 })
    await router.push(redirectTarget())
  } catch (e) {
    if (!apply(e)) {
      error.value = errorMessage(e, t, te)
    }
  } finally {
    saving.value = false
  }
}

/** Annulla il cambio volontario: torna alla pagina precedente o alla dashboard. */
function cancel(): void {
  if (window.history.state?.back) {
    router.back()
  } else {
    router.push({ name: 'dashboard' })
  }
}

/** Con la password temporanea l'unica alternativa al cambio è uscire. */
async function logout(): Promise<void> {
  await auth.logout().catch(() => undefined)
  await router.push({ name: 'login' })
}
</script>

<template>
  <div class="app-card change-password-card">
    <AppLogo size="md" />

    <div class="heading">
      <h1>{{ t('auth.changePassword.title') }}</h1>
      <p class="app-muted">{{ t('auth.changePassword.subtitle') }}</p>
    </div>

    <Message v-if="forced" severity="info" icon="pi pi-info-circle">
      {{ t('auth.changePassword.forced') }}
    </Message>
    <Message v-if="error" severity="error" role="alert">{{ error }}</Message>

    <form class="form" novalidate @submit.prevent="submit">
      <FormField
        :label="t('auth.changePassword.current')"
        input-id="current-password"
        :error="errors.current_password"
        required
      >
        <Password
          v-model="currentPassword"
          input-id="current-password"
          autocomplete="current-password"
          :feedback="false"
          :invalid="!!errors.current_password"
          toggle-mask
          fluid
        />
      </FormField>

      <FormField
        :label="t('auth.changePassword.new')"
        input-id="new-password"
        :error="errors.password"
        :hint="t('auth.changePassword.rules')"
        required
      >
        <Password
          v-model="password"
          input-id="new-password"
          autocomplete="new-password"
          :feedback="false"
          :invalid="!!errors.password"
          toggle-mask
          fluid
        />
      </FormField>

      <FormField
        :label="t('auth.changePassword.confirm')"
        input-id="confirm-password"
        :error="errors.password_confirmation"
        required
      >
        <Password
          v-model="confirmation"
          input-id="confirm-password"
          autocomplete="new-password"
          :feedback="false"
          :invalid="!!errors.password_confirmation"
          toggle-mask
          fluid
        />
      </FormField>

      <div class="actions">
        <Button
          v-if="forced"
          :label="t('auth.changePassword.logout')"
          icon="pi pi-sign-out"
          severity="secondary"
          variant="outlined"
          @click="logout"
        />
        <Button
          v-else
          :label="t('auth.changePassword.cancel')"
          severity="secondary"
          variant="outlined"
          @click="cancel"
        />
        <Button
          type="submit"
          :label="t('auth.changePassword.submit')"
          icon="pi pi-check"
          :loading="saving"
        />
      </div>
    </form>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;

.change-password-card {
  width: 100%;
  max-width: 440px;
  padding: 2.5rem;
  border-radius: $radius-xl;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  box-shadow: 0 10px 30px rgb(0 0 0 / 0.06);

  .heading h1 {
    margin: 0 0 0.375rem;
    font-size: 1.625rem;
  }

  .form {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
  }

  .actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
    margin-top: 0.5rem;
  }
}
</style>
