<script setup lang="ts">
/**
 * Sezione in un riquadro (.app-card) con titolo e icona opzionali.
 *
 * Il titolo, se presente, sta in una barra separata da una linea, con l'icona in una
 * piastrella piccola nella tonalità indicata (`tone`, predefinita il colore principale).
 * - Variante normale: contenuto con margine interno.
 * - Variante "flush": contenuto senza margine, per elenchi di righe che gestiscono da sé
 *   la propria spaziatura.
 */
withDefaults(
  defineProps<{
    /** Titolo della sezione (testo già tradotto). */
    title?: string
    /** Icona PrimeIcons del titolo. */
    icon?: string
    /** Tonalità della piastrella dell'icona: blue, orange, purple, teal, green, red, slate. */
    tone?: string
    /** Sottotitolo sotto il titolo (testo già tradotto). */
    subtitle?: string
    /** Contenuto senza margine interno. */
    flush?: boolean
  }>(),
  { flush: false },
)
</script>

<template>
  <section class="app-card section-card" :class="{ 'section-card--flush': flush }">
    <div v-if="title" class="head">
      <span
        v-if="icon"
        class="app-icon-badge app-icon-badge--sm"
        :class="tone ? `app-tone-${tone}` : undefined"
        aria-hidden="true"
      >
        <i :class="icon" />
      </span>
      <div class="head-text">
        <h2 class="app-section-title">{{ title }}</h2>
        <p v-if="subtitle" class="app-muted">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="head-actions">
        <slot name="actions" />
      </div>
    </div>
    <div class="body">
      <slot />
    </div>
  </section>
</template>

<style scoped lang="scss">
.section-card {
  .head {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--app-border);
  }

  .head-text {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
  }

  .head-actions {
    display: flex;
    gap: 0.5rem;
  }

  .body {
    padding: 1.25rem 1.5rem 1.5rem;
  }

  &--flush .body {
    padding: 0;
  }
}
</style>
