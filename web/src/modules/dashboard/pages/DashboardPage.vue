<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import { useAuthStore } from '@/modules/auth/stores/authStore'

/** Dashboard: per ora vuota, i riepiloghi arriveranno con i moduli dell'ERP. */
const { t } = useI18n()
const auth = useAuthStore()
</script>

<template>
  <div class="dashboard">
    <div>
      <h1>{{ t('common.dashboard.title') }}</h1>
      <p class="muted">{{ t('common.dashboard.welcome', { name: auth.user?.name ?? '' }) }}</p>
    </div>
    <div class="empty">
      <i class="pi pi-th-large" aria-hidden="true" />
      <strong>{{ t('common.dashboard.emptyTitle') }}</strong>
      <span class="muted">{{ t('common.dashboard.emptyText') }}</span>
    </div>
  </div>
</template>

<style scoped>
.dashboard {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  min-height: 100%;
}

h1 {
  margin: 0 0 0.25rem;
  font-size: 1.625rem;
}

.muted {
  margin: 0;
  font-size: 0.875rem;
  color: var(--p-text-muted-color);
}

.empty {
  min-height: 320px;
  border: 1px dashed var(--app-border);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  text-align: center;
}

.empty i {
  font-size: 2rem;
  color: var(--p-text-muted-color);
}
</style>
