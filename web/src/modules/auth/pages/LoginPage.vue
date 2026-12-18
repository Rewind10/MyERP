<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import InputGroup from 'primevue/inputgroup'
import InputGroupAddon from 'primevue/inputgroupaddon'
import InputText from 'primevue/inputtext'
import Password from 'primevue/password'
import Message from 'primevue/message'

import { errorMessage } from '@/core/http/errorMessage'
import { useAuthStore } from '../stores/authStore'

/**
 * Pagina di login.
 *
 * Dopo il login l'utente torna alla pagina richiesta in origine (query "redirect"),
 * altrimenti alla dashboard. Gli errori del back-end sono mostrati tramite il loro
 * codice (es. invalid_credentials, login_locked) tradotto in locales/it/errors.json.
 */
const { t, te } = useI18n()
const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const email = ref('')
const password = ref('')
const loading = ref(false)
const error = ref<string | null>(null)

/** Invia le credenziali e, se corrette, entra nell'area riservata. */
async function submit(): Promise<void> {
  error.value = null

  if (!email.value.trim() || !password.value) {
    error.value = t('auth.login.required')
    return
  }

  loading.value = true
  try {
    await auth.login(email.value.trim(), password.value)
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
    // Solo percorsi interni: evita redirect verso siti esterni (open redirect).
    await router.replace(redirect.startsWith('/') && !redirect.startsWith('//') ? redirect : '/')
  } catch (e) {
    error.value = errorMessage(e, t, te)
    password.value = ''
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="card">
    <div class="brand">
      <span class="logo" aria-hidden="true">M</span>
      <span class="name">{{ t('common.appName') }}</span>
    </div>

    <div class="heading">
      <h1>{{ t('auth.login.title') }}</h1>
      <p>{{ t('auth.login.subtitle') }}</p>
    </div>

    <Message v-if="error" severity="error" role="alert">{{ error }}</Message>

    <form class="form" novalidate @submit.prevent="submit">
      <div class="field">
        <label for="email">{{ t('auth.login.email') }}</label>
        <InputGroup>
          <InputGroupAddon>
            <i class="pi pi-envelope" aria-hidden="true" />
          </InputGroupAddon>
          <InputText
            id="email"
            v-model="email"
            type="email"
            autocomplete="username"
            :placeholder="t('auth.login.emailPlaceholder')"
          />
        </InputGroup>
      </div>

      <div class="field">
        <div class="label-row">
          <label for="password">{{ t('auth.login.password') }}</label>
          <span class="forgot" :title="t('auth.login.forgotPasswordUnavailable')" aria-disabled="true">
            {{ t('auth.login.forgotPassword') }}
          </span>
        </div>
        <InputGroup>
          <InputGroupAddon>
            <i class="pi pi-lock" aria-hidden="true" />
          </InputGroupAddon>
          <Password
            v-model="password"
            input-id="password"
            autocomplete="current-password"
            :feedback="false"
            toggle-mask
          />
        </InputGroup>
      </div>

      <Button
        type="submit"
        :label="t('auth.login.submit')"
        icon="pi pi-sign-in"
        icon-pos="right"
        :loading="loading"
        fluid
      />
    </form>
  </div>
</template>

<style scoped>
.card {
  width: 100%;
  max-width: 400px;
  padding: 2.5rem;
  border-radius: 16px;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  background: var(--app-surface);
  border: 1px solid var(--app-border);
  box-shadow: 0 10px 30px rgb(0 0 0 / 0.06);
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.logo {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.125rem;
  font-weight: 700;
  background: var(--p-primary-color);
  color: var(--p-primary-contrast-color);
}

.name {
  font-size: 1.25rem;
  font-weight: 700;
}

.heading h1 {
  margin: 0 0 0.375rem;
  font-size: 1.625rem;
}

.heading p {
  margin: 0;
  font-size: 0.875rem;
  color: var(--p-text-muted-color);
}

.form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.375rem;
}

.field label {
  font-size: 0.875rem;
  font-weight: 500;
}

.label-row {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
}

/* Recupero password fuori dalla versione base: link visibile ma non attivo. */
.forgot {
  font-size: 0.8125rem;
  color: var(--p-text-muted-color);
  cursor: not-allowed;
}
</style>
