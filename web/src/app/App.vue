<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import ConfirmDialog from 'primevue/confirmdialog'
import Toast from 'primevue/toast'

import TopProgressBar from '@/shared/components/TopProgressBar.vue'
import SplashScreen from '@/shared/components/SplashScreen.vue'
import AuthLayout from '@/layouts/AuthLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { useSplashStore, type SplashReason } from '@/core/splash/splashStore'

/**
 * Componente radice: sceglie il layout indicato dalla rotta (meta.layout: auth, public
 * o, se assente, quello dell'area riservata) e vi mostra la pagina corrente.
 *
 * La schermata di avvio (SplashScreen) copre l'applicazione:
 * - finché la prima navigazione non è conclusa (ripristino della sessione in corso,
 *   solo se nel browser risulta una sessione), invece di una pagina vuota;
 * - durante login e logout (splashStore). La pagina sottostante resta montata, così
 *   in caso di errore il modulo di login ricompare con i dati inseriti.
 * Compare e scompare con una dissolvenza.
 */
const route = useRoute()
const splash = useSplashStore()

const layouts = { auth: AuthLayout, public: PublicLayout, app: AppLayout }
const layout = computed(() => layouts[route.meta.layout ?? 'app'])

/** Motivo della schermata di avvio da mostrare, null se nessuna. */
const splashReason = computed<SplashReason | null>(() =>
  route.matched.length ? splash.reason : 'restore',
)
</script>

<template>
  <TopProgressBar />
  <Toast position="top-right" />
  <ConfirmDialog :style="{ width: 'min(440px, 95vw)' }" />
  <component :is="layout" v-if="route.matched.length">
    <RouterView />
  </component>
  <Transition name="splash-fade">
    <SplashScreen v-if="splashReason" :reason="splashReason" />
  </Transition>
</template>

<style scoped>
.splash-fade-enter-active {
  transition: opacity 0.25s ease-out;
}

.splash-fade-leave-active {
  transition: opacity 0.4s ease-in;
}

.splash-fade-enter-from,
.splash-fade-leave-to {
  opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
  .splash-fade-enter-active,
  .splash-fade-leave-active {
    transition: none;
  }
}
</style>
