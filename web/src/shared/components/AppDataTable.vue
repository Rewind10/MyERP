<script setup lang="ts" generic="T">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import DataTable from 'primevue/datatable'
import Message from 'primevue/message'

import { errorMessage } from '@/core/http/errorMessage'
import { PER_PAGE_OPTIONS, type ServerTable } from '@/shared/composables/useServerTable'
import SkeletonTable from './skeletons/SkeletonTable.vue'

/**
 * Tabella di un elenco paginato lato server, da usare con useServerTable.
 *
 * - Le colonne (<Column>) si passano nello slot predefinito, come in un DataTable.
 * - Primo caricamento: skeleton; caricamenti successivi: restano i dati precedenti
 *   e l'avanzamento è segnalato dalla barra in cima alla pagina (nessun overlay).
 * - Paginatore con scelta degli elementi per pagina e riepilogo "1–25 di 120".
 * - Ordinamento su una colonna alla volta; il terzo clic torna all'ordine predefinito.
 * - Errore di caricamento: messaggio sopra la tabella.
 */
const props = withDefaults(
  defineProps<{
    /** Elenco restituito da useServerTable. */
    table: ServerTable<T>
    /** Campo che identifica una riga. */
    dataKey?: string
    /** Colonne dello skeleton durante il primo caricamento. */
    skeletonColumns?: number
  }>(),
  { dataKey: 'id', skeletonColumns: 5 },
)

const { t, te } = useI18n()

/**
 * Testo del riepilogo: i segnaposto {first}, {last} e {totalRecords} sono di PrimeVue,
 * quindi si passano come parametri per non farli interpretare a vue-i18n.
 */
const reportTemplate = computed(() =>
  t('common.table.report', { first: '{first}', last: '{last}', total: '{totalRecords}' }),
)

const loadError = computed(() =>
  props.table.error ? errorMessage(props.table.error, t, te) : null,
)
</script>

<template>
  <div class="app-data-table">
    <Message v-if="loadError" severity="error" role="alert">
      {{ t('common.table.loadError') }} {{ loadError }}
    </Message>

    <SkeletonTable v-if="!table.loaded && !loadError" :columns="skeletonColumns" />

    <div v-else-if="table.loaded" class="app-card">
      <DataTable
        :value="table.rows"
        :data-key="dataKey"
        lazy
        paginator
        :first="table.first"
        :rows="table.query.perPage"
        :total-records="table.total"
        :rows-per-page-options="PER_PAGE_OPTIONS"
        paginator-template="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown CurrentPageReport"
        :current-page-report-template="reportTemplate"
        :sort-field="table.sortField"
        :sort-order="table.sortOrder"
        removable-sort
        scrollable
        @page="table.onPage"
        @sort="table.onSort"
      >
        <slot />
        <template #empty>
          <div class="empty">
            <i class="pi pi-inbox" aria-hidden="true" />
            <span>{{ t('common.table.empty') }}</span>
          </div>
        </template>
      </DataTable>
    </div>
  </div>
</template>

<style scoped lang="scss">
.app-data-table {
  display: flex;
  flex-direction: column;
  gap: 1rem;

  .empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
    padding: 2rem 0;
    color: var(--p-text-muted-color);

    .pi {
      font-size: 1.5rem;
    }
  }
}
</style>
