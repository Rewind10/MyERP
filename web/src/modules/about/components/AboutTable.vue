<script setup lang="ts">
import { computed } from 'vue'

import { useAboutContent } from '../composables/useAboutContent'
import AboutText from './AboutText.vue'

/**
 * Tabella di sola lettura: intestazioni da <source>.headers.<colonna>,
 * righe da <source>.rows (un oggetto per riga, con un campo per colonna).
 */
const props = withDefaults(
  defineProps<{
    source: string
    /** Campi da mostrare, nell'ordine delle colonne. */
    columns: string[]
    /** Prima colonna a spaziatura fissa (nomi di classi, permessi, codici). */
    monoFirst?: boolean
  }>(),
  { monoFirst: false },
)

const { t, records } = useAboutContent()
const rows = computed(() => records(`${props.source}.rows`))
</script>

<template>
  <div class="about-table">
    <table>
      <thead>
        <tr>
          <th v-for="column in columns" :key="column" scope="col">
            {{ t(`${source}.headers.${column}`) }}
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(row, index) in rows" :key="index">
          <td
            v-for="(column, position) in columns"
            :key="column"
            :class="{ mono: monoFirst && position === 0 }"
          >
            <AboutText :text="row[column] ?? ''" />
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;

.about-table {
  border: 1px solid var(--app-border);
  border-radius: $radius-md;
  overflow-x: auto;

  table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.8125rem;
  }

  th,
  td {
    padding: 0.5625rem 0.875rem;
    text-align: left;
    vertical-align: top;
    line-height: 1.5;
    border-bottom: 1px solid var(--app-border);
  }

  tbody tr:last-child td {
    border-bottom: 0;
  }

  th {
    background: var(--p-content-hover-background);
    color: var(--p-text-muted-color);
    font-size: 0.75rem;
    font-weight: 600;
  }

  td:first-child {
    color: var(--app-heading);
    font-weight: 600;
    white-space: nowrap;
  }

  .mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.78125rem;
    font-weight: 500;
  }
}
</style>
