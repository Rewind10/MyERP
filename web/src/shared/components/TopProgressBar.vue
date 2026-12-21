<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'

import { isRequestPending } from '@/core/http/requestProgress'

/**
 * Barra di avanzamento sottile in cima alla pagina, nel colore principale del tema.
 *
 * Compare automaticamente durante qualsiasi richiesta HTTP (tranne quelle "silent"):
 * - all'inizio parte da un piccolo valore e avanza sempre più lentamente verso il 90%,
 *   dando l'idea dell'avanzamento senza conoscere la durata reale;
 * - al termine di tutte le richieste arriva al 100% e scompare.
 * Con "riduci movimento" attivo nel sistema la barra non scorre: resta ferma finché
 * le richieste non terminano.
 */
const progress = ref(0)
const visible = ref(false)

let trickleTimer: ReturnType<typeof setInterval> | null = null
let hideTimer: ReturnType<typeof setTimeout> | null = null

const reducedMotion =
  typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches

/** Ferma l'avanzamento progressivo. */
function stopTrickle(): void {
  if (trickleTimer !== null) {
    clearInterval(trickleTimer)
    trickleTimer = null
  }
}

/** Avvia la barra: parte dal 10% e avanza di una frazione della distanza dal 90%. */
function start(): void {
  if (hideTimer !== null) {
    clearTimeout(hideTimer)
    hideTimer = null
  }
  visible.value = true
  progress.value = Math.max(progress.value, reducedMotion ? 90 : 10)
  if (!reducedMotion && trickleTimer === null) {
    trickleTimer = setInterval(() => {
      progress.value += (90 - progress.value) * 0.1
    }, 200)
  }
}

/** Completa la barra e la nasconde dopo la transizione. */
function finish(): void {
  stopTrickle()
  progress.value = 100
  hideTimer = setTimeout(() => {
    visible.value = false
    progress.value = 0
    hideTimer = null
  }, 300)
}

watch(isRequestPending, (pending) => (pending ? start() : finish()))

onBeforeUnmount(() => {
  stopTrickle()
  if (hideTimer !== null) {
    clearTimeout(hideTimer)
  }
})
</script>

<template>
  <div class="track" :class="{ visible }" aria-hidden="true">
    <div class="bar" :style="{ transform: `scaleX(${progress / 100})` }" />
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.track {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  z-index: 1000;
  pointer-events: none;
  opacity: 0;
  transition: opacity 0.3s ease;

  &.visible {
    opacity: 1;
  }

  .bar {
    height: 100%;
    background: var(--p-primary-color);
    box-shadow: 0 0 8px var(--p-primary-color);
    transform-origin: left;
    transition: transform 0.2s ease;
  }

  @include reduced-motion {
    &,
    .bar {
      transition: none;
    }
  }
}
</style>
