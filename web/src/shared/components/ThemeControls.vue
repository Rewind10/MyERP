<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'

import { ACCENT_COLORS, useTheme, type AccentColor } from '@/core/theme/useTheme'

/**
 * Controlli del tema: scelta del colore principale e passaggio chiaro/scuro.
 * Usato sia nel layout di login sia in quello dell'area riservata.
 */
const { t } = useI18n()
const { dark, accent, toggleDark, setAccent } = useTheme()

/** Colore di anteprima di ogni pallino: tonalità 500 della palette di Aura. */
const swatch: Record<AccentColor, string> = {
  green: 'var(--p-emerald-500)',
  blue: 'var(--p-blue-500)',
  indigo: 'var(--p-indigo-500)',
}
</script>

<template>
  <div class="theme-controls">
    <div class="accents" role="group" :aria-label="t('common.theme.accentGroup')">
      <button
        v-for="color in ACCENT_COLORS"
        :key="color"
        type="button"
        class="accent"
        :class="{ selected: accent === color }"
        :aria-label="t(`common.theme.accent.${color}`)"
        :aria-pressed="accent === color"
        @click="setAccent(color)"
      >
        <span class="dot" :style="{ background: swatch[color] }" />
      </button>
    </div>
    <Button
      :icon="dark ? 'pi pi-sun' : 'pi pi-moon'"
      :aria-label="dark ? t('common.theme.toggleLight') : t('common.theme.toggleDark')"
      severity="secondary"
      variant="outlined"
      rounded
      @click="toggleDark"
    />
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;

.theme-controls {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.accents {
  display: flex;
}

// Area cliccabile di 44px, pallino visibile di 22px.
.accent {
  width: $touch-target;
  height: $touch-target;
  padding: 0;
  border: none;
  background: transparent;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;

  .dot {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    box-shadow: 0 0 0 2px var(--app-surface);
  }

  &.selected .dot {
    box-shadow:
      0 0 0 2px var(--app-surface),
      0 0 0 4px var(--p-text-color);
  }

  &:focus-visible {
    outline: 2px solid var(--p-primary-color);
    outline-offset: -2px;
    border-radius: 50%;
  }
}
</style>
