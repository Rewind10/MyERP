<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'

import AppLogo from '@/shared/components/AppLogo.vue'
import LayoutFooter from '@/shared/components/LayoutFooter.vue'
import ThemeControls from '@/shared/components/ThemeControls.vue'
import { useAuthStore } from '@/modules/auth/stores/authStore'

/**
 * Layout delle pagine pubbliche di contenuto (es. "Tecnologie e architettura"):
 * barra superiore con logo e titolo della pagina (meta.title), link di ritorno e
 * controlli del tema; contenuto a tutta larghezza; piè di pagina comune.
 *
 * Il link di ritorno dipende dalla sessione: all'applicazione per chi ha già effettuato
 * l'accesso, alla pagina di accesso per gli altri.
 */
const { t } = useI18n()
const route = useRoute()
const auth = useAuthStore()

const back = computed(() =>
  auth.isAuthenticated
    ? { to: { name: 'dashboard' }, label: t('common.layout.backToApp') }
    : { to: { name: 'login' }, label: t('common.layout.backToLogin') },
)
</script>

<template>
  <div class="public-layout">
    <header class="top">
      <div class="brand">
        <AppLogo size="sm" />
        <span v-if="route.meta.title" class="title">{{ t(route.meta.title) }}</span>
      </div>
      <div class="actions">
        <RouterLink :to="back.to" class="back">
          <i class="pi pi-arrow-left" aria-hidden="true" />
          {{ back.label }}
        </RouterLink>
        <ThemeControls />
      </div>
    </header>
    <main class="content">
      <slot />
    </main>
    <LayoutFooter />
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.public-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;

  .top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.25rem 2rem;
  }

  .brand {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-width: 0;

    .title {
      padding-left: 0.75rem;
      border-left: 1px solid var(--app-border);
      font-weight: 600;
      color: var(--p-text-muted-color);
    }
  }

  .actions {
    display: flex;
    align-items: center;
    gap: 1.25rem;
  }

  .back {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--p-primary-color);
    text-decoration: none;

    &:hover {
      text-decoration: underline;
    }

    @include focus-ring;
  }

  .content {
    flex: 1;
    padding: 0 2rem 1rem;
  }

  @include mobile {
    .top {
      flex-wrap: wrap;
      padding: 1rem;
    }

    .brand .title {
      display: none;
    }

    .content {
      padding: 0 1rem 1rem;
    }
  }
}
</style>
