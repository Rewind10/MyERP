<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'

import { ROLE_APPEARANCE } from '@/shared/roleAppearance'
import { authApi } from '../api/authApi'
import type { DemoAccount } from '../types/auth'

/**
 * Pulsanti "Accedi come…" della pagina di login: un pulsante per ogni account demo
 * (ruolo, icona e nome dell'utente), con la descrizione del ruolo al passaggio del mouse.
 *
 * Gli account arrivano dal back-end (GET /auth/demo-accounts): con la modalità demo spenta,
 * o se la chiamata non riesce, il componente non mostra nulla. Al clic emette il ruolo
 * scelto: l'accesso vero e proprio lo esegue la pagina, come per il login con password.
 */
defineProps<{
  /** Pulsanti disattivati durante un accesso in corso. */
  disabled?: boolean
}>()

const emit = defineEmits<{
  select: [role: DemoAccount['role']]
}>()

const { t } = useI18n()
const accounts = ref<DemoAccount[]>([])

onMounted(async () => {
  try {
    const response = await authApi.demoAccounts()
    accounts.value = response.enabled ? response.accounts : []
  } catch {
    accounts.value = []
  }
})

/** Testo d'aiuto di un pulsante: ruolo e descrizione del ruolo. */
function hint(account: DemoAccount): string {
  return t('auth.login.demoHint', {
    role: t(`common.roles.${account.role}`),
    description: t(`common.roleDescriptions.${account.role}`),
  })
}
</script>

<template>
  <div v-if="accounts.length" class="demo-login">
    <div class="separator">
      <span>{{ t('auth.login.demoTitle') }}</span>
    </div>
    <div class="buttons">
      <button
        v-for="account in accounts"
        :key="account.role"
        type="button"
        class="demo-button"
        :disabled="disabled"
        :title="hint(account)"
        :aria-label="hint(account)"
        @click="emit('select', account.role)"
      >
        <span
          class="app-icon-badge app-icon-badge--sm"
          :class="`app-tone-${ROLE_APPEARANCE[account.role].tone}`"
          aria-hidden="true"
        >
          <i :class="ROLE_APPEARANCE[account.role].icon" />
        </span>
        <strong>{{ t(`common.roles.${account.role}`) }}</strong>
        <small>{{ account.name }}</small>
      </button>
    </div>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.demo-login {
  display: flex;
  flex-direction: column;
  gap: 0.875rem;
}

// Separatore con il testo al centro: "—— oppure prova la demo come ——".
.separator {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  font-size: 0.8125rem;
  color: var(--p-text-muted-color);

  &::before,
  &::after {
    content: '';
    flex: 1;
    border-top: 1px solid var(--app-border);
  }
}

.buttons {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
  gap: 0.5rem;
}

.demo-button {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
  min-width: 0;
  padding: 0.75rem 0.5rem;
  border: 1px solid var(--app-border);
  border-radius: $radius-md;
  background: var(--app-surface);
  color: var(--app-heading);
  font: inherit;
  cursor: pointer;
  transition:
    border-color 0.2s ease,
    background 0.2s ease,
    transform 0.2s ease;

  .app-icon-badge {
    margin-bottom: 0.25rem;
  }

  strong {
    font-size: 0.8125rem;
  }

  small {
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 0.6875rem;
    color: var(--p-text-muted-color);
  }

  &:hover:not(:disabled) {
    border-color: var(--p-primary-color);
    background: var(--p-content-hover-background);
    transform: translateY(-1px);
  }

  &:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }

  @include focus-ring;

  @include reduced-motion {
    transition: none;

    &:hover:not(:disabled) {
      transform: none;
    }
  }
}
</style>
