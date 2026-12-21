<script setup lang="ts">
/**
 * Intestazione di una pagina di dettaglio: immagine (slot "media": avatar o icona),
 * titolo, sottotitolo, informazioni brevi (slot "meta": stato, ruolo, codice…)
 * e azioni a destra (slot "actions").
 */
defineProps<{
  /** Titolo (testo già tradotto o dato, es. il nome dell'utente). */
  title: string
  /** Sottotitolo opzionale. */
  subtitle?: string
}>()
</script>

<template>
  <header class="app-card detail-header">
    <div class="main">
      <div v-if="$slots.media" class="media">
        <slot name="media" />
      </div>
      <div class="text">
        <h1>{{ title }}</h1>
        <p v-if="subtitle" class="app-muted">{{ subtitle }}</p>
        <div v-if="$slots.meta" class="meta">
          <slot name="meta" />
        </div>
      </div>
    </div>
    <div v-if="$slots.actions" class="actions">
      <slot name="actions" />
    </div>
  </header>
</template>

<style scoped lang="scss">
.detail-header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 1rem 2rem;
  padding: 1.5rem;

  .main {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    min-width: 0;
  }

  .text {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
    min-width: 0;
  }

  h1 {
    margin: 0;
    font-size: 1.5rem;
  }

  .meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem;
    margin-top: 0.25rem;
  }

  .actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
  }
}
</style>
