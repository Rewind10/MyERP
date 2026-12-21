<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Tag from 'primevue/tag'

import SectionCard from '@/shared/components/SectionCard.vue'
import UserAvatar from '@/shared/components/UserAvatar.vue'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import { erpModules } from '../data/modules'

/**
 * Dashboard: scheda di benvenuto, profilo dell'utente e stato dei moduli dell'ERP.
 * I riepiloghi operativi (ordini, stock) verranno aggiunti con i rispettivi moduli.
 */
const { t, d } = useI18n()
const auth = useAuthStore()

const today = computed(() => d(new Date(), 'dateLong'))
</script>

<template>
  <div v-if="auth.user" class="dashboard">
    <section class="app-card welcome">
      <UserAvatar :name="auth.user.name" size="xlarge" />
      <div class="welcome-text">
        <h1>{{ t('common.dashboard.welcome', { name: auth.user.name }) }}</h1>
        <p class="app-muted">
          <i class="pi pi-calendar" aria-hidden="true" />
          {{ t('common.dashboard.today', { date: today }) }}
        </p>
      </div>
      <Tag :value="t(`common.roles.${auth.user.role}`)" icon="pi pi-id-card" rounded />
    </section>

    <div class="grid">
      <SectionCard :title="t('common.dashboard.profile.title')" icon="pi pi-user">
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
      >
        <ul class="modules app-divided">
          <li v-for="module in erpModules" :key="module.key" class="module">
            <span
              class="app-icon-badge app-icon-badge--sm"
              :class="{ 'app-icon-badge--neutral': !module.available }"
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
  align-items: center;
  flex-wrap: wrap;
  gap: 1.25rem;
  padding: 1.5rem;

  .welcome-text {
    flex: 1;
    min-width: 220px;
  }

  h1 {
    margin: 0 0 0.25rem;
    font-size: 1.5rem;
  }

  .pi {
    margin-right: 0.375rem;
  }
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
