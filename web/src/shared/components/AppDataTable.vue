<script setup lang="ts" generic="T">
import { computed } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import { useI18n } from 'vue-i18n'
import DataTable, { type DataTableRowClickEvent } from 'primevue/datatable'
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
 * - Righe evidenziate al passaggio del mouse; con `rowTo` il clic su una riga apre la
 *   pagina indicata (di solito il dettaglio). I clic su pulsanti, link e menu della riga
 *   non contano: eseguono la propria azione.
 */
const props = withDefaults(
  defineProps<{
    /** Elenco restituito da useServerTable. */
    table: ServerTable<T>
    /** Campo che identifica una riga. */
    dataKey?: string
    /** Colonne dello skeleton durante il primo caricamento. */
    skeletonColumns?: number
    /** Pagina da aprire al clic su una riga (es. il dettaglio). */
    rowTo?: (row: T) => RouteLocationRaw
  }>(),
  { dataKey: 'id', skeletonColumns: 5 },
)

const { t, te } = useI18n()
const router = useRouter()

/** Elementi interattivi di una riga: il clic su di essi non apre la pagina della riga. */
const INTERACTIVE = 'a, button, input, select, textarea, [role="menu"], [role="menuitem"]'

/** Clic su una riga: apre la pagina indicata da rowTo, se non si è cliccato un controllo. */
function onRowClick(event: DataTableRowClickEvent): void {
  const target = event.originalEvent.target
  if (!props.rowTo || (target instanceof Element && target.closest(INTERACTIVE))) {
    return
  }
  router.push(props.rowTo(event.data as T))
}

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

    <div v-else-if="table.loaded" class="app-card table-card" :class="{ clickable: !!rowTo }">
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
        row-hover
        scrollable
        @page="table.onPage"
        @sort="table.onSort"
        @row-click="onRowClick"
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
.table-card {
  // Intestazione: sfondo leggermente diverso, testo piccolo in maiuscolo.
  :deep(.p-datatable-thead > tr > th) {
    padding-top: 0.75rem;
    padding-bottom: 0.75rem;
    background: var(--p-content-hover-background);
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--p-text-muted-color);
  }

  :deep(.p-datatable-tbody > tr > td) {
    padding-top: 0.875rem;
    padding-bottom: 0.875rem;
  }

  :deep(.p-datatable-tbody > tr) {
    transition: background-color 0.15s ease;
  }

  &.clickable :deep(.p-datatable-tbody > tr) {
    cursor: pointer;
  }
}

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
