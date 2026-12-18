<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Avatar from 'primevue/avatar'
import Tag from 'primevue/tag'

import { initials } from '@/shared/utils'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import { erpModules } from '../data/modules'

/**
 * Dashboard: scheda di benvenuto, profilo dell'utente e stato dei moduli dell'ERP.
 * I riepiloghi operativi (ordini, stock) verranno aggiunti con i rispettivi moduli.
 */
const { t, d } = useI18n()
const auth = useAuthStore()

const today = computed(() => d(new Date(), 'dateLong'))
const userInitials = computed(() => initials(auth.user?.name ?? ''))
</script>

<template>
  <div v-if="auth.user" class="dashboard">
    <section class="welcome">
      <Avatar :label="userInitials" shape="circle" size="xlarge" class="avatar" />
      <div class="welcome-text">
        <h1>{{ t('common.dashboard.welcome', { name: auth.user.name }) }}</h1>
        <p class="muted">
          <i class="pi pi-calendar" aria-hidden="true" />
          {{ t('common.dashboard.today', { date: today }) }}
        </p>
      </div>
      <Tag :value="t(`common.roles.${auth.user.role}`)" icon="pi pi-id-card" rounded class="role" />
    </section>

    <div class="grid">
      <section class="card">
        <h2><i class="pi pi-user" aria-hidden="true" />{{ t('common.dashboard.profile.title') }}</h2>
        <dl class="profile">
          <div>
            <dt>{{ t('common.dashboard.profile.email') }}</dt>
            <dd>{{ auth.user.email }}</dd>
          </div>
          <div>
            <dt>{{ t('common.dashboard.profile.role') }}</dt>
            <dd>{{ t(`common.roles.${auth.user.role}`) }}</dd>
          </div>
          <div>
            <dt>{{ t('common.dashboard.profile.permissions') }}</dt>
            <dd>{{ t(`common.roleDescriptions.${auth.user.role}`) }}</dd>
          </div>
        </dl>
      </section>

      <section class="card">
        <h2><i class="pi pi-th-large" aria-hidden="true" />{{ t('common.dashboard.modules.title') }}</h2>
        <p class="muted subtitle">{{ t('common.dashboard.modules.subtitle') }}</p>
        <ul class="modules">
          <li v-for="module in erpModules" :key="module.key" class="module">
            <span class="module-icon" :class="{ available: module.available }">
              <i :class="module.icon" aria-hidden="true" />
            </span>
            <span class="module-name">{{ t(`common.dashboard.modules.items.${module.key}`) }}</span>
            <Tag
              :value="
                module.available
                  ? t('common.dashboard.modules.available')
                  : t('common.dashboard.modules.upcoming')
              "
              :severity="module.available ? 'success' : 'secondary'"
              rounded
            />
          </li>
        </ul>
      </section>
    </div>
  </div>
</template>

<style scoped>
.dashboard {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.welcome {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 1.25rem;
  padding: 1.5rem;
  border-radius: 12px;
  background: var(--app-surface);
  border: 1px solid var(--app-border);
}

.avatar {
  background: var(--p-primary-color);
  color: var(--p-primary-contrast-color);
  font-weight: 600;
}

.welcome-text {
  flex: 1;
  min-width: 220px;
}

h1 {
  margin: 0 0 0.25rem;
  font-size: 1.5rem;
}

.muted {
  margin: 0;
  font-size: 0.875rem;
  color: var(--p-text-muted-color);
}

.muted .pi {
  margin-right: 0.375rem;
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 1.5rem;
  align-items: start;
}

.card {
  padding: 1.5rem;
  border-radius: 12px;
  background: var(--app-surface);
  border: 1px solid var(--app-border);
}

h2 {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin: 0 0 1rem;
  font-size: 1rem;
}

h2 .pi {
  color: var(--p-primary-color);
}

.subtitle {
  margin: -0.5rem 0 1rem;
}

.profile {
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

dt {
  font-size: 0.75rem;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--p-text-muted-color);
}

dd {
  margin: 0.25rem 0 0;
  font-size: 0.9375rem;
}

.modules {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
}

.module {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.625rem 0;
}

.module + .module {
  border-top: 1px solid var(--app-border);
}

.module-icon {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--p-content-hover-background);
  color: var(--p-text-muted-color);
}

.module-icon.available {
  background: var(--p-highlight-background);
  color: var(--p-highlight-color);
}

.module-name {
  flex: 1;
  font-size: 0.875rem;
  font-weight: 500;
}
</style>
