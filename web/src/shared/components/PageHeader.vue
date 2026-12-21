<script setup lang="ts">
/**
 * Intestazione di pagina: titolo, sottotitolo opzionale e spazio per i pulsanti
 * (slot "actions"), che su schermi stretti vanno a capo sotto il titolo.
 */
defineProps<{
  /** Titolo della pagina (testo già tradotto). */
  title: string
  /** Sottotitolo opzionale (testo già tradotto). */
  subtitle?: string
}>()
</script>

<template>
  <header class="page-header">
    <div>
      <h1>{{ title }}</h1>
      <p v-if="subtitle" class="app-muted">{{ subtitle }}</p>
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
  align-items: flex-start;
  gap: 1rem;

  h1 {
    margin: 0 0 0.125rem;
    font-size: 1.375rem;
  }

  .actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
  }
}
</style>
