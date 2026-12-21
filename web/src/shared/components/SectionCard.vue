<script setup lang="ts">
/**
 * Sezione in un riquadro (.app-card) con titolo e icona opzionali.
 *
 * - Variante normale: titolo e contenuto con margine interno.
 * - Variante "flush": titolo in una barra separata da una linea e contenuto senza
 *   margine, per elenchi di righe che gestiscono da sé la propria spaziatura.
 */
withDefaults(
  defineProps<{
    /** Titolo della sezione (testo già tradotto). */
    title?: string
    /** Icona PrimeIcons del titolo. */
    icon?: string
    /** Sottotitolo sotto il titolo (testo già tradotto). */
    subtitle?: string
    /** Contenuto senza margine interno, con il titolo in una barra separata. */
    flush?: boolean
  }>(),
  { flush: false },
)
</script>

<template>
  <section class="app-card section-card" :class="{ 'section-card--flush': flush }">
    <div v-if="title" class="head">
      <h2 class="app-section-title">
        <i v-if="icon" :class="icon" aria-hidden="true" />
        {{ title }}
      </h2>
      <p v-if="subtitle" class="app-muted subtitle">{{ subtitle }}</p>
    </div>
    <div class="body">
      <slot />
    </div>
  </section>
</template>

<style scoped lang="scss">
.section-card {
  .head {
    padding: 1.5rem 1.5rem 0;
  }

  .subtitle {
    margin-top: 0.5rem;
  }

  .body {
    padding: 1rem 1.5rem 1.5rem;
  }

  &--flush {
    .head {
      padding: 1rem 1.5rem;
      border-bottom: 1px solid var(--app-border);
    }

    .body {
      padding: 0;
    }
  }
}
</style>
