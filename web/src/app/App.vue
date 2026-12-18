<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import Toast from 'primevue/toast'

import TopProgressBar from '@/shared/components/TopProgressBar.vue'

import AuthLayout from '@/layouts/AuthLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'

/**
 * Componente radice: sceglie il layout indicato dalla rotta (meta.layout)
 * e vi mostra la pagina corrente.
 */
const route = useRoute()
const layout = computed(() => (route.meta.layout === 'auth' ? AuthLayout : AppLayout))
</script>

<template>
  <TopProgressBar />
  <Toast position="top-right" />
  <component :is="layout" v-if="route.matched.length">
    <RouterView />
  </component>
</template>
