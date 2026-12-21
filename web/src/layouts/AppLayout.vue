<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'
import Breadcrumb from 'primevue/breadcrumb'
import Button from 'primevue/button'
import Divider from 'primevue/divider'
import Menu from 'primevue/menu'
import Tag from 'primevue/tag'

import AppLogo from '@/shared/components/AppLogo.vue'
import ThemeControls from '@/shared/components/ThemeControls.vue'
import UserAvatar from '@/shared/components/UserAvatar.vue'
import { navigationFor, type NavigationItem } from '@/app/navigation'
import { pageTitle } from '@/core/navigation/pageTitle'
import { APP_VERSION } from '@/app/version'
import { useAuthStore } from '@/modules/auth/stores/authStore'

/**
 * Layout dell'area riservata.
 *
 * - Barra superiore: pulsante per comprimere il menu, logo, utente (nome, ruolo ed email)
 *   con il menu utente (profilo, aspetto, cambio password, logout).
 * - Menu laterale: voci raggruppate e filtrate per ruolo; compresso mostra solo le icone
 *   (con suggerimento al passaggio del mouse). In fondo la versione dell'applicazione.
 * - Percorso (breadcrumb) sopra il contenuto, dal titolo della rotta (meta.title).
 */
const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const COLLAPSED_KEY = 'myerp.sidebarCollapsed'

/** Legge da localStorage se il menu era compresso (protetto: può non essere disponibile). */
function loadCollapsed(): boolean {
  try {
    return localStorage.getItem(COLLAPSED_KEY) === 'true'
  } catch {
    return false
  }
}

const collapsed = ref(loadCollapsed())

/** Comprime o espande il menu laterale e ricorda la scelta. */
function toggleSidebar(): void {
  collapsed.value = !collapsed.value
  try {
    localStorage.setItem(COLLAPSED_KEY, String(collapsed.value))
  } catch {
    // Preferenza non salvata: vale solo per la sessione corrente.
  }
}

const menu = computed(() => (auth.user ? navigationFor(auth.user.role) : []))

/**
 * Voce del menu attiva: quella della pagina corrente o della sua pagina genitore
 * (il dettaglio di un utente tiene evidenziata la voce "Utenti").
 */
function isActive(item: NavigationItem): boolean {
  const name = typeof item.to === 'object' && 'name' in item.to ? item.to.name : undefined
  return name !== undefined && (name === route.name || name === route.meta.parent)
}

/**
 * Percorso: Home (dashboard), l'eventuale pagina genitore (meta.parent, cliccabile)
 * e la pagina corrente, con il titolo dinamico impostato dalla pagina (pageTitle,
 * es. il nome dell'utente nel dettaglio) o, in sua assenza, quello della rotta.
 */
const breadcrumbHome = computed<MenuItem>(() => ({
  icon: 'pi pi-home',
  label: t('common.layout.home'),
  route: { name: 'dashboard' },
}))
const breadcrumbItems = computed<MenuItem[]>(() => {
  if (route.name === 'dashboard') {
    return []
  }
  const items: MenuItem[] = []
  if (route.meta.parent) {
    const parent = router.resolve({ name: route.meta.parent })
    items.push({
      label: parent.meta.title ? t(parent.meta.title) : '',
      route: { name: route.meta.parent },
    })
  }
  const current = pageTitle.value ?? (route.meta.title ? t(route.meta.title) : null)
  if (current) {
    items.push({ label: current })
  }
  return items
})

/** Menu utente a comparsa. */
const userMenu = ref<InstanceType<typeof Menu> | null>(null)
const userMenuItems = computed<MenuItem[]>(() => [
  {
    label: t('common.layout.changePassword'),
    icon: 'pi pi-key',
    command: () => router.push({ name: 'change-password' }),
  },
  { label: t('common.layout.logout'), icon: 'pi pi-sign-out', command: logout },
])

/** Apre o chiude il menu utente. */
function toggleUserMenu(event: Event): void {
  userMenu.value?.toggle(event)
}

/** Logout e ritorno alla pagina di login (la barra in alto segnala l'attesa). */
async function logout(): Promise<void> {
  await auth.logout().catch(() => undefined)
  await router.push({ name: 'login' })
}
</script>

<template>
  <div class="app-layout">
    <header class="topbar">
      <div class="left">
        <Button
          :icon="collapsed ? 'pi pi-bars' : 'pi pi-align-left'"
          :aria-label="collapsed ? t('common.layout.expandMenu') : t('common.layout.collapseMenu')"
          severity="secondary"
          variant="text"
          rounded
          class="collapse-button"
          @click="toggleSidebar"
        />
        <RouterLink :to="{ name: 'dashboard' }" class="brand">
          <AppLogo />
        </RouterLink>
      </div>

      <button
        v-if="auth.user"
        type="button"
        class="user-button"
        :aria-label="t('common.layout.userMenu')"
        aria-haspopup="true"
        aria-controls="user-menu"
        @click="toggleUserMenu"
      >
        <UserAvatar :name="auth.user.name" />
        <span class="user-text">
          <span class="user-name">{{ auth.user.name }}</span>
          <span class="user-detail">
            {{ t(`common.roles.${auth.user.role}`) }} · {{ auth.user.email }}
          </span>
        </span>
        <i class="pi pi-chevron-down chevron" aria-hidden="true" />
      </button>

      <Menu id="user-menu" ref="userMenu" :model="userMenuItems" popup class="user-menu">
        <template #start>
          <div v-if="auth.user" class="menu-profile">
            <UserAvatar :name="auth.user.name" size="large" />
            <div class="menu-profile-text">
              <strong>{{ auth.user.name }}</strong>
              <span class="app-muted">{{ auth.user.email }}</span>
              <Tag :value="t(`common.roles.${auth.user.role}`)" rounded class="menu-role" />
            </div>
          </div>
          <Divider class="menu-divider" />
          <div class="menu-theme">
            <span class="app-muted">{{ t('common.theme.title') }}</span>
            <ThemeControls />
          </div>
          <Divider class="menu-divider" />
        </template>
      </Menu>
    </header>

    <div class="body">
      <nav class="sidebar" :class="{ collapsed }" :aria-label="t('common.layout.mainMenu')">
        <div v-for="group in menu" :key="group.label" class="group">
          <span v-if="!collapsed" class="group-title">{{ t(group.label) }}</span>
          <RouterLink
            v-for="item in group.items"
            :key="item.label"
            v-tooltip.right="collapsed ? t(item.label) : null"
            :to="item.to"
            class="menu-item"
            :class="{ active: isActive(item) }"
            :aria-label="collapsed ? t(item.label) : undefined"
          >
            <i :class="item.icon" aria-hidden="true" />
            <span v-if="!collapsed">{{ t(item.label) }}</span>
          </RouterLink>
        </div>
        <span class="version">{{ t('common.version', { version: APP_VERSION }) }}</span>
      </nav>

      <main class="content">
        <Breadcrumb
          :home="breadcrumbHome"
          :model="breadcrumbItems"
          :aria-label="t('common.layout.breadcrumb')"
          class="breadcrumb"
        >
          <template #item="{ item, props }">
            <RouterLink v-if="item.route" :to="item.route" v-bind="props.action" class="crumb">
              <i v-if="item.icon" :class="item.icon" aria-hidden="true" />
              <span>{{ item.label }}</span>
            </RouterLink>
            <span v-else class="crumb current">{{ item.label }}</span>
          </template>
        </Breadcrumb>
        <slot />
      </main>
    </div>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.app-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

// Barra superiore
.topbar {
  height: $topbar-height;
  padding: 0 1rem 0 0.75rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  background: var(--app-surface);
  border-bottom: 1px solid var(--app-border);

  .left {
    display: flex;
    align-items: center;
    gap: 0.5rem;
  }

  .brand {
    color: var(--p-text-color);
    text-decoration: none;
  }
}

.user-button {
  display: flex;
  align-items: center;
  gap: 0.625rem;
  min-height: $touch-target;
  padding: 0.25rem 0.75rem 0.25rem 0.25rem;
  border: 1px solid transparent;
  border-radius: 999px;
  background: transparent;
  color: var(--p-text-color);
  font: inherit;
  cursor: pointer;

  &:hover {
    background: var(--p-content-hover-background);
    border-color: var(--app-border);
  }

  @include focus-ring;

  .user-text {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    line-height: 1.2;
  }

  .user-name {
    font-size: 0.875rem;
    font-weight: 600;
  }

  .user-detail {
    font-size: 0.75rem;
    color: var(--p-text-muted-color);
  }

  .chevron {
    font-size: 0.75rem;
    color: var(--p-text-muted-color);
  }
}

// Menu utente
.menu-profile {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem 0.75rem 0.25rem;

  &-text {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.125rem;
    font-size: 0.875rem;
  }
}

.menu-role {
  margin-top: 0.25rem;
}

.menu-theme {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0 0.75rem;
}

.menu-divider {
  margin: 0.5rem 0;
}

// Corpo: menu laterale + contenuto
.body {
  flex: 1;
  display: flex;
  min-height: 0;
}

.sidebar {
  width: $sidebar-width;
  flex-shrink: 0;
  padding: 1rem 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  background: var(--app-surface);
  border-right: 1px solid var(--app-border);
  transition: width 0.2s ease;

  .group {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
  }

  .group-title {
    padding: 0 0.75rem 0.25rem;
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--p-text-muted-color);
  }

  .menu-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    height: $touch-target;
    padding: 0 0.875rem;
    border-radius: $radius-sm;
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--p-text-color);
    text-decoration: none;
    white-space: nowrap;

    i {
      font-size: 1.05rem;
    }

    &:hover {
      background: var(--p-content-hover-background);
    }

    &.active {
      font-weight: 600;
      background: var(--p-highlight-background);
      color: var(--p-highlight-color);
    }
  }

  .version {
    margin-top: auto;
    padding: 0 0.75rem;
    font-size: 0.75rem;
    color: var(--p-text-muted-color);
  }

  // Menu compresso: solo icone, centrate.
  &.collapsed {
    width: $sidebar-width-collapsed;

    .menu-item {
      justify-content: center;
      padding: 0;
    }

    .version {
      padding: 0;
      text-align: center;
    }
  }

  @include reduced-motion {
    transition: none;
  }
}

.content {
  flex: 1;
  min-width: 0;
  padding: 1.25rem 2.5rem 2rem;

  .breadcrumb {
    margin-bottom: 1.25rem;
    padding: 0;
    background: transparent;
  }

  .crumb {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    font-size: 0.875rem;
    color: var(--p-text-muted-color);
    text-decoration: none;

    &.current {
      color: var(--p-text-color);
      font-weight: 500;
    }
  }
}

// Schermi stretti: il menu passa sopra il contenuto, senza testi del profilo nella barra.
@include mobile {
  .body {
    flex-direction: column;
  }

  .collapse-button,
  .user-button .user-text {
    display: none;
  }

  .sidebar,
  .sidebar.collapsed {
    width: auto;
    flex-direction: row;
    align-items: center;
    overflow-x: auto;
    border-right: none;
    border-bottom: 1px solid var(--app-border);

    .group {
      flex-direction: row;
    }

    .group-title,
    .version {
      display: none;
    }
  }

  .content {
    padding: 1rem;
  }
}
</style>
