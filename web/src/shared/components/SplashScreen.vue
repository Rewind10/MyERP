<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import { APP_VERSION } from '@/app/version'

/**
 * Schermata di avvio a tutto schermo, mostrata mentre l'applicazione ripristina la
 * sessione (solo se nel browser risulta un accesso precedente: vedi App.vue).
 *
 * Composizione: sfondo con due aloni sfumati nel colore principale, il marchio "M"
 * che "respira" circondato da un anello che ruota, nome e sottotitolo, una barra di
 * avanzamento indeterminata e la versione in basso. Con "riduci movimento" attivo nel
 * sistema le animazioni si fermano e resta una composizione statica.
 */
const { t } = useI18n()
</script>

<template>
  <div class="splash" role="status" :aria-label="t('common.splash.restoring')">
    <span class="glow glow--one" aria-hidden="true" />
    <span class="glow glow--two" aria-hidden="true" />

    <div class="content">
      <div class="emblem" aria-hidden="true">
        <span class="ring" />
        <span class="mark">M</span>
      </div>

      <div class="text">
        <span class="name">{{ t('common.appName') }}</span>
        <span class="tagline">{{ t('common.splash.tagline') }}</span>
      </div>

      <div class="progress" aria-hidden="true">
        <span class="bar" />
      </div>
      <span class="status">{{ t('common.splash.restoring') }}</span>
    </div>

    <span class="version">{{ t('common.version', { version: APP_VERSION }) }}</span>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.splash {
  position: fixed;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  background: var(--app-background);
}

// Aloni sfumati nel colore principale, che si spostano lentamente.
.glow {
  position: absolute;
  width: 520px;
  height: 520px;
  border-radius: 50%;
  background: var(--p-primary-color);
  filter: blur(120px);
  opacity: 0.18;
  animation: drift 12s ease-in-out infinite alternate;

  &--one {
    top: -180px;
    left: -140px;
  }

  &--two {
    right: -160px;
    bottom: -200px;
    opacity: 0.12;
    animation-delay: -6s;
  }
}

.content {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1.25rem;
  animation: fade-in 0.4s ease-out both;
}

// Marchio con anello rotante.
.emblem {
  position: relative;
  width: 96px;
  height: 96px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.ring {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  background: conic-gradient(
    from 0deg,
    transparent 0deg,
    color-mix(in srgb, var(--p-primary-color) 15%, transparent) 120deg,
    var(--p-primary-color) 300deg,
    transparent 360deg
  );
  // Si lascia visibile solo il bordo dell'anello.
  mask: radial-gradient(farthest-side, transparent calc(100% - 4px), #000 calc(100% - 3px));
  animation: spin 1.4s linear infinite;
}

.mark {
  width: 64px;
  height: 64px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 18px;
  background: linear-gradient(
    135deg,
    var(--p-primary-color),
    color-mix(in srgb, var(--p-primary-color) 70%, #000)
  );
  color: var(--p-primary-contrast-color);
  font-size: 1.875rem;
  font-weight: 800;
  box-shadow: 0 12px 28px color-mix(in srgb, var(--p-primary-color) 35%, transparent);
  animation: breathe 2.4s ease-in-out infinite;
}

.text {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
}

.name {
  font-size: 1.75rem;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--app-heading);
}

.tagline {
  font-size: 0.875rem;
  color: var(--p-text-muted-color);
}

// Barra indeterminata: un segmento che scorre avanti e indietro.
.progress {
  position: relative;
  width: 180px;
  height: 4px;
  overflow: hidden;
  border-radius: 999px;
  background: color-mix(in srgb, var(--p-primary-color) 15%, transparent);

  .bar {
    position: absolute;
    top: 0;
    left: 0;
    width: 40%;
    height: 100%;
    border-radius: 999px;
    background: var(--p-primary-color);
    animation: slide 1.2s ease-in-out infinite;
  }
}

.status {
  font-size: 0.8125rem;
  color: var(--p-text-muted-color);
}

.version {
  position: absolute;
  bottom: 1.5rem;
  font-size: 0.75rem;
  color: var(--p-text-muted-color);
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes breathe {
  0%,
  100% {
    transform: scale(1);
  }

  50% {
    transform: scale(1.06);
  }
}

@keyframes slide {
  0% {
    transform: translateX(-100%);
  }

  100% {
    transform: translateX(250%);
  }
}

@keyframes drift {
  to {
    transform: translate(60px, 40px) scale(1.1);
  }
}

@keyframes fade-in {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
}

@include reduced-motion {
  .glow,
  .ring,
  .mark,
  .content,
  .progress .bar {
    animation: none;
  }

  .progress .bar {
    left: 30%;
  }
}
</style>
