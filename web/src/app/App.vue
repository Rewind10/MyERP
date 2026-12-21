<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import ConfirmDialog from 'primevue/confirmdialog'
import Toast from 'primevue/toast'

import TopProgressBar from '@/shared/components/TopProgressBar.vue'
import SplashScreen from '@/shared/components/SplashScreen.vue'
import AuthLayout from '@/layouts/AuthLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'

/**
 * Componente radice: sceglie il layout indicato dalla rotta (meta.layout)
 * e vi mostra la pagina corrente.
 *
 * Finché la prima navigazione non è conclusa (ripristino della sessione in corso,
 * solo se nel browser risulta una sessione) mostra la schermata di avvio (SplashScreen)
 * invece di una pagina vuota.
 */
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
  <SplashScreen v-else />
</template>
