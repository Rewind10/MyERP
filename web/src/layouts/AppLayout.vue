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
import { useTheme } from '@/core/theme/useTheme'
import { APP_VERSION } from '@/app/version'
import { useAuthStore } from '@/modules/auth/stores/authStore'

/**
 * Layout dell'area riservata, "a pannelli": menu laterale e barra superiore sono
 * riquadri separati, staccati dai bordi, sullo sfondo grigio della pagina.
 *
 * - Menu laterale (a tutta altezza, fisso durante lo scorrimento): logo e pulsante per
 *   comprimerlo, voci raggruppate e filtrate per ruolo; compresso mostra solo le icone
 *   (con suggerimento al passaggio del mouse). In fondo la versione dell'applicazione.
 * - Barra superiore: percorso (breadcrumb) a sinistra; a destra il passaggio chiaro/scuro
 *   e l'utente (nome, ruolo ed email) con il suo menu (profilo, aspetto, cambio password, logout).
 */
const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const { dark, toggleDark } = useTheme()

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
  <div class="app-layout" :class="{ collapsed }">
    <aside class="sidebar panel">
      <div class="sidebar-head">
        <RouterLink :to="{ name: 'dashboard' }" class="brand" :aria-label="t('common.appName')">
          <AppLogo :show-name="!collapsed" />
        </RouterLink>
        <Button
          v-if="!collapsed"
          icon="pi pi-angle-double-left"
          :aria-label="t('common.layout.collapseMenu')"
          severity="secondary"
          variant="text"
          size="small"
          class="collapse-button"
          @click="toggleSidebar"
        />
      </div>
      <Button
        v-if="collapsed"
        v-tooltip.right="t('common.layout.expandMenu')"
        icon="pi pi-angle-double-right"
        :aria-label="t('common.layout.expandMenu')"
        severity="secondary"
        variant="text"
        size="small"
        class="expand-button"
        @click="toggleSidebar"
      />

      <nav class="menu" :aria-label="t('common.layout.mainMenu')">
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
      </nav>
      <span class="version">{{ t('common.version', { version: APP_VERSION }) }}</span>
    </aside>

    <div class="main">
      <header class="topbar panel">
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

        <div class="topbar-actions">
          <button
            v-tooltip.bottom="dark ? t('common.theme.toggleLight') : t('common.theme.toggleDark')"
            type="button"
            class="icon-button"
            :aria-label="dark ? t('common.theme.toggleLight') : t('common.theme.toggleDark')"
            @click="toggleDark"
          >
            <i :class="dark ? 'pi pi-sun' : 'pi pi-moon'" aria-hidden="true" />
          </button>

          <span class="separator" aria-hidden="true" />

          <button
            v-if="auth.user"
            type="button"
            class="user-button"
            :aria-label="t('common.layout.userMenu')"
            aria-haspopup="true"
            aria-controls="user-menu"
            @click="toggleUserMenu"
          >
            <span class="user-text">
              <span class="user-name">{{ auth.user.name }}</span>
              <span class="user-detail">
                {{ t(`common.roles.${auth.user.role}`) }} · {{ auth.user.email }}
              </span>
            </span>
            <UserAvatar :name="auth.user.name" />
          </button>
        </div>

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

      <main class="content">
        <slot />
      </main>
    </div>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

// Pannello del layout: come .app-card, ma senza nascondere ciò che sporge (menu a comparsa).
.panel {
  background: var(--app-surface);
  border: 1px solid var(--app-border);
  border-radius: $radius-lg;
  box-shadow: var(--app-shadow);
}

.app-layout {
  min-height: 100vh;
  display: flex;
  gap: $layout-gap;
  padding: $layout-gap;
}

// Menu laterale: a tutta altezza, fermo mentre la pagina scorre.
.sidebar {
  position: sticky;
  top: $layout-gap;
  width: $sidebar-width;
  height: calc(100vh - #{$layout-gap * 2});
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  transition: width 0.2s ease;

  .sidebar-head {
    height: $topbar-height;
    padding: 0 0.75rem 0 1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid var(--app-border);
  }

  .brand {
    color: var(--app-heading);
    text-decoration: none;
  }

  .expand-button {
    align-self: center;
    margin-top: 0.5rem;
  }

  .menu {
    flex: 1;
    overflow-y: auto;
    padding: 1rem 0.75rem;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
  }

  .group {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
  }

  .group-title {
    padding: 0 0.75rem 0.375rem;
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--app-heading);
  }

  .menu-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    height: 40px;
    padding: 0 0.75rem;
    border-radius: $radius-sm;
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--p-text-muted-color);
    text-decoration: none;
    white-space: nowrap;
    transition:
      background-color 0.15s ease,
      color 0.15s ease;

    i {
      font-size: 1rem;
    }

    &:hover {
      background: var(--p-content-hover-background);
      color: var(--app-heading);
    }

    &.active {
      font-weight: 600;
      background: var(--p-highlight-background);
      color: var(--p-highlight-color);
    }

    @include focus-ring(-2px);
  }

  .version {
    padding: 0.75rem 1rem;
    border-top: 1px solid var(--app-border);
    font-size: 0.75rem;
    color: var(--p-text-muted-color);
  }

  @include reduced-motion {
    transition: none;
  }
}

// Menu compresso: solo icone, centrate.
.collapsed .sidebar {
  width: $sidebar-width-collapsed;

  .sidebar-head {
    justify-content: center;
    padding: 0;
  }

  .menu-item {
    justify-content: center;
    padding: 0;
  }

  .version {
    padding: 0.75rem 0;
    text-align: center;
  }
}

.main {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: $layout-gap;
}

// Barra superiore: percorso a sinistra, tema e utente a destra.
.topbar {
  height: $topbar-height;
  padding: 0 0.75rem 0 1.25rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;

  .breadcrumb {
    min-width: 0;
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
      color: var(--app-heading);
      font-weight: 600;
    }
  }
}

.topbar-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;

  .separator {
    width: 1px;
    height: 24px;
    background: var(--app-border);
  }
}

// Pulsante icona quadrato con bordo.
.icon-button {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--app-border);
  border-radius: $radius-sm;
  background: var(--app-surface);
  color: var(--p-text-muted-color);
  cursor: pointer;

  &:hover {
    background: var(--p-content-hover-background);
    color: var(--app-heading);
  }

  @include focus-ring;
}

.user-button {
  display: flex;
  align-items: center;
  gap: 0.625rem;
  min-height: $touch-target;
  padding: 0.25rem 0.25rem 0.25rem 0.75rem;
  border: 1px solid transparent;
  border-radius: $radius-md;
  background: transparent;
  color: var(--p-text-color);
  font: inherit;
  cursor: pointer;

  &:hover {
    background: var(--p-content-hover-background);
  }

  @include focus-ring;

  .user-text {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    line-height: 1.25;
  }

  .user-name {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--app-heading);
  }

  .user-detail {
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

.content {
  flex: 1;
  min-width: 0;
  padding: 0.5rem 0.25rem 1.5rem;
}

// Schermi stretti: pannelli uno sopra l'altro, menu in orizzontale, niente testi utente.
@include mobile {
  .app-layout {
    flex-direction: column;
    padding: 0.5rem;
    gap: 0.5rem;
  }

  .sidebar,
  .collapsed .sidebar {
    position: static;
    width: auto;
    height: auto;

    .sidebar-head .collapse-button,
    .expand-button,
    .group-title,
    .version {
      display: none;
    }

    .menu {
      flex-direction: row;
      overflow-x: auto;
      padding: 0.5rem;
    }

    .group {
      flex-direction: row;
    }
  }

  .user-button .user-text,
  .topbar .breadcrumb {
    display: none;
  }

  .topbar {
    justify-content: flex-end;
  }
}
</style>
