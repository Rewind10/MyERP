<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import ConfirmDialog from 'primevue/confirmdialog'
import ProgressSpinner from 'primevue/progressspinner'
import Toast from 'primevue/toast'

import TopProgressBar from '@/shared/components/TopProgressBar.vue'
import AppLogo from '@/shared/components/AppLogo.vue'
import AuthLayout from '@/layouts/AuthLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'

/**
 * Componente radice: sceglie il layout indicato dalla rotta (meta.layout)
 * e vi mostra la pagina corrente.
 *
 * Finché la prima navigazione non è conclusa (ripristino della sessione in corso,
 * solo se nel browser risulta una sessione) mostra una schermata di avvio
 * invece di una pagina vuota.
 */
const { t } = useI18n()
const route = useRoute()
const layout = computed(() => (route.meta.layout === 'auth' ? AuthLayout : AppLayout))
</script>

<template>
  <TopProgressBar />
  <Toast position="top-right" />
  <ConfirmDialog :style="{ width: 'min(440px, 95vw)' }" />
  <component :is="layout" v-if="route.matched.length">
    <RouterView />
  </component>
  <div v-else class="splash" role="status" :aria-label="t('common.loading')">
    <AppLogo size="md" />
    <ProgressSpinner stroke-width="4" class="spinner" />
  </div>
</template>

<style scoped lang="scss">
.splash {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 1.5rem;

  .spinner {
    width: 40px;
    height: 40px;
  }
}
</style>
