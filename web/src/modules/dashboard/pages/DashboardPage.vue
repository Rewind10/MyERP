<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Tag from 'primevue/tag'

import SectionCard from '@/shared/components/SectionCard.vue'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import StatCard from '../components/StatCard.vue'
import { useDashboardStats } from '../composables/useDashboardStats'
import { erpModules } from '../data/modules'

/**
 * Dashboard: saluto personale con la data e il ruolo, schede numeriche per il ruolo
 * (admin: articoli attivi, esauriti in sede, rettifiche recenti, ordini da valutare e da
 * spedire; agent: articoli assegnati, esauriti, ordini in corso; operator: ordini da
 * ricevere), profilo dell'utente e stato dei moduli dell'ERP.
 */
const { t, d } = useI18n()
const auth = useAuthStore()
const { stats } = useDashboardStats(auth.user?.role ?? 'operator')

const today = computed(() => d(new Date(), 'dateLong'))

/** Saluto secondo l'ora: buongiorno fino alle 13, buon pomeriggio fino alle 18, poi buonasera. */
const greeting = computed(() => {
  const hour = new Date().getHours()
  const key = hour < 13 ? 'morning' : hour < 18 ? 'afternoon' : 'evening'
  const name = auth.user?.first_name ?? auth.user?.name ?? ''
  return t(`common.dashboard.greeting.${key}`, { name })
})
</script>

<template>
  <div v-if="auth.user" class="dashboard">
    <header class="welcome">
      <div>
        <h1>
          {{ greeting }}
          <span class="wave" aria-hidden="true">👋</span>
        </h1>
        <p class="app-muted">
          <i class="pi pi-calendar" aria-hidden="true" />
          {{ t('common.dashboard.today', { date: today }) }} ·
          {{ t(`common.roleDescriptions.${auth.user.role}`) }}
        </p>
      </div>
      <Tag :value="t(`common.roles.${auth.user.role}`)" icon="pi pi-id-card" rounded />
    </header>

    <div v-if="stats.length" class="stats">
      <StatCard v-for="stat in stats" :key="stat.key" :stat="stat" />
    </div>

    <div class="grid">
      <SectionCard :title="t('common.dashboard.profile.title')" icon="pi pi-user" tone="blue">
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
      </SectionCard>

      <SectionCard
        :title="t('common.dashboard.modules.title')"
        :subtitle="t('common.dashboard.modules.subtitle')"
        icon="pi pi-th-large"
        tone="purple"
      >
        <ul class="modules app-divided">
          <li v-for="module in erpModules" :key="module.key" class="module">
            <span
              class="app-icon-badge app-icon-badge--sm"
              :class="module.available ? `app-tone-${module.tone}` : 'app-icon-badge--neutral'"
              aria-hidden="true"
            >
              <i :class="module.icon" />
            </span>
            <span class="name">{{ t(`common.dashboard.modules.items.${module.key}`) }}</span>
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
      </SectionCard>
    </div>
  </div>
</template>

<style scoped lang="scss">
.dashboard {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.welcome {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1rem;

  h1 {
    margin: 0 0 0.25rem;
    font-size: 1.375rem;
  }

  .wave {
    margin-left: 0.25rem;
  }

  .pi {
    margin-right: 0.375rem;
  }
}

.stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1rem;
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 1.5rem;
  align-items: start;
}

.profile {
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 1rem;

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
}

.modules {
  list-style: none;
  margin: 0;
  padding: 0;

  .module {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.625rem 0;
  }

  .name {
    flex: 1;
    font-size: 0.875rem;
    font-weight: 500;
  }
}
</style>
