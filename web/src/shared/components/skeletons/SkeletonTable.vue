<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Skeleton from 'primevue/skeleton'

/**
 * Sagoma di caricamento di una tabella: intestazione e righe con il numero di colonne indicato.
 * Pensata per gli elenchi dei prossimi moduli (ordini, articoli, stock…).
 */
const props = withDefaults(
  defineProps<{
    /** Numero di righe. */
    rows?: number
    /** Numero di colonne. */
    columns?: number
  }>(),
  { rows: 8, columns: 5 },
)

const { t } = useI18n()

/** Griglia con una colonna di uguale larghezza per ogni colonna della tabella. */
const gridStyle = { gridTemplateColumns: `repeat(${props.columns}, minmax(0, 1fr))` }
</script>

<template>
  <div class="skeleton-table" role="status" :aria-label="t('common.loading')">
    <div class="line header" :style="gridStyle">
      <Skeleton v-for="column in columns" :key="column" height="0.9rem" />
    </div>
    <div v-for="row in rows" :key="row" class="line" :style="gridStyle">
      <Skeleton
        v-for="column in columns"
        :key="column"
        height="0.9rem"
        :width="column === 1 ? '60%' : '80%'"
      />
    </div>
  </div>
</template>

<style scoped>
.skeleton-table {
  background: var(--app-surface);
  border: 1px solid var(--app-border);
  border-radius: 12px;
  overflow: hidden;
}

.line {
  display: grid;
  gap: 1.5rem;
  align-items: center;
  padding: 1rem 1.5rem;
}

.line + .line {
  border-top: 1px solid var(--app-border);
}

.header {
  background: var(--p-content-hover-background);
}
</style>
