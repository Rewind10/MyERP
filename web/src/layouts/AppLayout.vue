<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Tag from 'primevue/tag'

import ThemeControls from '@/shared/components/ThemeControls.vue'
import { navigationFor } from '@/app/navigation'
import { useAuthStore } from '@/modules/auth/stores/authStore'

/**
 * Layout dell'area riservata: barra superiore (logo, tema, utente, logout)
 * e menu laterale con le voci consentite al ruolo dell'utente.
 */
const { t } = useI18n()
const router = useRouter()
const auth = useAuthStore()

const menu = computed(() => (auth.user ? navigationFor(auth.user.role) : []))

/** Logout e ritorno alla pagina di login. */
async function logout(): Promise<void> {
  await auth.logout().catch(() => undefined)
  await router.push({ name: 'login' })
}
</script>

<template>
  <div class="app-layout">
    <header class="topbar">
      <div class="brand">
        <span class="logo" aria-hidden="true">M</span>
        <span class="name">{{ t('common.appName') }}</span>
      </div>
      <div class="actions">
        <ThemeControls />
        <div v-if="auth.user" class="user">
          <span class="user-name">{{ auth.user.name }}</span>
          <Tag :value="t(`common.roles.${auth.user.role}`)" rounded />
        </div>
        <Button
          :label="t('common.layout.logout')"
          icon="pi pi-sign-out"
          severity="secondary"
          variant="outlined"
          @click="logout"
        />
      </div>
    </header>
    <div class="body">
      <nav class="sidebar" :aria-label="t('common.layout.mainMenu')">
        <RouterLink
          v-for="item in menu"
          :key="item.label"
          :to="item.to"
          class="menu-item"
          active-class="active"
        >
          <i :class="item.icon" aria-hidden="true" />
          <span>{{ t(item.label) }}</span>
        </RouterLink>
      </nav>
      <main class="content">
        <slot />
      </main>
    </div>
  </div>
</template>

<style scoped>
.app-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.topbar {
  height: 64px;
  padding: 0 1.5rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  background: var(--app-surface);
  border-bottom: 1px solid var(--app-border);
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.logo {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  background: var(--p-primary-color);
  color: var(--p-primary-contrast-color);
}

.name {
  font-size: 1.125rem;
  font-weight: 700;
}

.actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.user {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.875rem;
  font-weight: 600;
}

.body {
  flex: 1;
  display: flex;
  min-height: 0;
}

.sidebar {
  width: 240px;
  flex-shrink: 0;
  padding: 1rem 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  background: var(--app-surface);
  border-right: 1px solid var(--app-border);
}

.menu-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  height: 40px;
  padding: 0 0.75rem;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 500;
  color: var(--p-text-color);
  text-decoration: none;
}

.menu-item:hover {
  background: var(--p-content-hover-background);
}

.menu-item.active {
  font-weight: 600;
  background: var(--p-highlight-background);
  color: var(--p-highlight-color);
}

.content {
  flex: 1;
  min-width: 0;
  padding: 2rem 2.5rem;
}

/* Schermi stretti: il menu passa sopra il contenuto. */
@media (max-width: 768px) {
  .body {
    flex-direction: column;
  }

  .sidebar {
    width: auto;
    flex-direction: row;
    overflow-x: auto;
    border-right: none;
    border-bottom: 1px solid var(--app-border);
  }

  .user-name {
    display: none;
  }

  .content {
    padding: 1.5rem 1rem;
  }
}
</style>
