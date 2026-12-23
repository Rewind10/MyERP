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

import AppLogo from '@/shared/components/AppLogo.vue'
import DemoLoginButtons from '../components/DemoLoginButtons.vue'
import ProjectPanel from '../components/ProjectPanel.vue'
import { errorMessage } from '@/core/http/errorMessage'
import { useSplashStore } from '@/core/splash/splashStore'
import { useAuthStore } from '../stores/authStore'
import type { DemoAccount } from '../types/auth'

/**
 * Pagina di login.
 *
 * Accesso con email e password oppure, con la modalità demo attiva sul back-end, con i
 * pulsanti "Accedi come…" (DemoLoginButtons). In entrambi i casi l'utente torna alla
 * pagina richiesta in origine (query "redirect"),
 * altrimenti alla dashboard. Gli errori del back-end sono mostrati tramite il loro
 * codice (es. invalid_credentials, login_locked) tradotto in locales/it/errors.json.
 *
 * Durante la verifica delle credenziali e l'ingresso nell'app è visibile la schermata
 * di avvio (splashStore): se il login fallisce la schermata si chiude e il modulo
 * mostra l'errore, altrimenti si chiude sulla pagina di destinazione già caricata.
 */
const { t, te } = useI18n()
const route = useRoute()

const router = useRouter()
const auth = useAuthStore()
const splash = useSplashStore()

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

  const ok = await enter(() => auth.login(email.value.trim(), password.value))
  if (!ok) {
    password.value = ''
  }
}

/** Accesso con l'account demo del ruolo scelto ("Accedi come…"). */
async function demoLogin(role: DemoAccount['role']): Promise<void> {
  error.value = null
  await enter(() => auth.demoLogin(role))
}

/**
 * Esegue un accesso (con password o demo) e, se riesce, apre la pagina richiesta in
 * origine (query "redirect") o la dashboard; in caso di errore lo mostra nel modulo.
 *
 * @returns true se l'accesso è riuscito
 */
async function enter(access: () => Promise<void>): Promise<boolean> {
  loading.value = true
  try {
    await splash.run('login', async () => {
      await access()
      const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
      // Solo percorsi interni: evita redirect verso siti esterni (open redirect).
      await router.replace(redirect.startsWith('/') && !redirect.startsWith('//') ? redirect : '/')
    })
    return true
  } catch (e) {
    error.value = errorMessage(e, t, te)
    return false
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="login-page">
    <div class="app-card login-card">
      <AppLogo size="md" />

      <div class="heading">
        <h1>{{ t('auth.login.title') }}</h1>
        <p class="app-muted">{{ t('auth.login.subtitle') }}</p>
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

      <DemoLoginButtons :disabled="loading" @select="demoLogin" />
    </div>

    <ProjectPanel />
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

// Pagina su due colonne: accesso a sinistra, presentazione del progetto a destra, con la
// stessa altezza. Sul telefono la presentazione va sotto l'accesso.
.login-page {
  width: 100%;
  max-width: calc(800px + 1.75rem);
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.75rem;
  align-items: stretch;

  @include mobile {
    max-width: 400px;
    grid-template-columns: 1fr;
  }
}

.login-card {
  width: 100%;
  // Contenuto centrato in verticale: il riquadro è alto quanto il pannello del progetto.
  justify-content: center;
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
}

.form {
  display: flex;
  flex-direction: column;
  gap: 1rem;

  .field {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;

    label {
      font-size: 0.875rem;
      font-weight: 500;
    }
  }

  .label-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
  }

  // Recupero password fuori dalla versione base: link visibile ma non attivo.
  .forgot {
    font-size: 0.8125rem;
    color: var(--p-text-muted-color);
    cursor: not-allowed;
  }
}
</style>
