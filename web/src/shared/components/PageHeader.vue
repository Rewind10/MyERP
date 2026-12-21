<script setup lang="ts">
/**
 * Intestazione di pagina: piastrella con l'icona della sezione (facoltativa), titolo,
 * sottotitolo e spazio per i pulsanti (slot "actions"), che su schermi stretti vanno
 * a capo sotto il titolo.
 */
defineProps<{
  /** Titolo della pagina (testo già tradotto). */
  title: string
  /** Sottotitolo opzionale (testo già tradotto). */
  subtitle?: string
  /** Icona PrimeIcons della sezione. */
  icon?: string
  /** Tonalità della piastrella: blue, orange, purple, teal, green, red, slate. */
  tone?: string
}>()
</script>

<template>
  <header class="page-header">
    <div class="heading">
      <span
        v-if="icon"
        class="app-icon-badge"
        :class="tone ? `app-tone-${tone}` : undefined"
        aria-hidden="true"
      >
        <i :class="icon" />
      </span>
      <div>
        <h1>{{ title }}</h1>
        <p v-if="subtitle" class="app-muted">{{ subtitle }}</p>
      </div>
    </div>
    <div v-if="$slots.actions" class="actions">
      <slot name="actions" />
    </div>
  </header>
</template>

<style scoped lang="scss">
.page-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;

  .heading {
    display: flex;
    align-items: center;
    gap: 0.875rem;
  }

  h1 {
    margin: 0 0 0.125rem;
  }

  .actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
  }
}
</style>
