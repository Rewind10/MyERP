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
    /** Senza riquadro: per mostrarla dentro un riquadro che c'è già (AppDataTable). */
    bare?: boolean
  }>(),
  { rows: 8, columns: 5, bare: false },
)

const { t } = useI18n()

/** Griglia con una colonna di uguale larghezza per ogni colonna della tabella. */
const gridStyle = { gridTemplateColumns: `repeat(${props.columns}, minmax(0, 1fr))` }
</script>

<template>
  <div
    class="app-divided skeleton-table"
    :class="{ 'app-card': !bare }"
    role="status"
    :aria-label="t('common.loading')"
  >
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

<style scoped lang="scss">
.skeleton-table {
  .line {
    display: grid;
    gap: 1.5rem;
    align-items: center;
    padding: 1rem 1.5rem;
  }

  .header {
    padding-top: 0.875rem;
    padding-bottom: 0.875rem;
  }
}
</style>
