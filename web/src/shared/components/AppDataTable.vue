<script setup lang="ts" generic="T">
import { computed } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import DataTable, { type DataTableRowClickEvent } from 'primevue/datatable'
import Message from 'primevue/message'

import { errorMessage } from '@/core/http/errorMessage'
import { PER_PAGE_OPTIONS, type ServerTable } from '@/shared/composables/useServerTable'
import SkeletonTable from './skeletons/SkeletonTable.vue'

/**
 * Tabella di un elenco paginato lato server, da usare con useServerTable.
 *
 * - Le colonne (<Column>) si passano nello slot predefinito, come in un DataTable.
 * - Ricerca e filtri si passano nello slot "toolbar": stanno dentro il riquadro, sopra
 *   la tabella, e restano visibili anche durante il primo caricamento. A destra ci sono
 *   "Reimposta filtri" (solo con filtri attivi) e il pulsante per ricaricare l'elenco.
 * - Primo caricamento: skeleton; caricamenti successivi: restano i dati precedenti
 *   e l'avanzamento è segnalato dalla barra in cima alla pagina (nessun overlay).
 * - Paginatore: a sinistra elementi per pagina e riepilogo "1–25 di 120", a destra le pagine.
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

    <div class="app-card table-card" :class="{ clickable: !!rowTo }">
      <div v-if="$slots.toolbar" class="toolbar">
        <div class="toolbar-filters">
          <slot name="toolbar" />
        </div>
        <div class="toolbar-actions">
          <Button
            v-if="table.hasFilters"
            :label="t('common.table.resetFilters')"
            icon="pi pi-filter-slash"
            severity="secondary"
            variant="text"
            size="small"
            @click="table.resetFilters()"
          />
          <button
            v-tooltip.top="t('common.table.refresh')"
            type="button"
            class="app-icon-button"
            :aria-label="t('common.table.refresh')"
            @click="table.reload()"
          >
            <i class="pi pi-refresh" :class="{ 'pi-spin': table.loading }" aria-hidden="true" />
          </button>
        </div>
      </div>

      <SkeletonTable v-if="!table.loaded && !loadError" :columns="skeletonColumns" bare />

      <DataTable
        v-else-if="table.loaded"
        :value="table.rows"
        :data-key="dataKey"
        lazy
        paginator
        :first="table.first"
        :rows="table.query.perPage"
        :total-records="table.total"
        :rows-per-page-options="PER_PAGE_OPTIONS"
        paginator-template="RowsPerPageDropdown CurrentPageReport FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink"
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
@use '@/assets/styles/variables' as *;

.app-data-table {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.table-card {
  .toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem;
    padding: 0.875rem 1.25rem;
    border-bottom: 1px solid var(--app-border);
  }

  .toolbar-filters {
    flex: 1;
    min-width: 0;
  }

  .toolbar-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-left: auto;
  }

  // Intestazione senza sfondo, in grassetto scuro; righe separate da linee sottili.
  :deep(.p-datatable-thead > tr > th) {
    padding: 0.875rem 1rem;
    background: transparent;
    border-color: var(--app-border);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--app-heading);
  }

  :deep(.p-datatable-thead > tr > th:first-child),
  :deep(.p-datatable-tbody > tr > td:first-child) {
    padding-left: 1.25rem;
  }

  :deep(.p-datatable-thead > tr > th:last-child),
  :deep(.p-datatable-tbody > tr > td:last-child) {
    padding-right: 1.25rem;
  }

  :deep(.p-datatable-tbody > tr > td) {
    padding-top: 0.75rem;
    padding-bottom: 0.75rem;
    border-color: var(--app-border);
  }

  :deep(.p-datatable-tbody > tr) {
    transition: background-color 0.15s ease;
  }

  &.clickable :deep(.p-datatable-tbody > tr) {
    cursor: pointer;
  }

  // Paginatore: elementi per pagina e riepilogo a sinistra, pagine a destra in quadratini.
  :deep(.p-paginator) {
    padding: 0.75rem 1.25rem;
    border-top: 1px solid var(--app-border);
    border-radius: 0;
  }

  :deep(.p-paginator-content) {
    width: 100%;
    justify-content: flex-start;
    gap: 0.375rem;
  }

  :deep(.p-paginator-current) {
    margin-right: auto;
    color: var(--p-text-muted-color);
  }

  :deep(.p-paginator-page),
  :deep(.p-paginator-first),
  :deep(.p-paginator-prev),
  :deep(.p-paginator-next),
  :deep(.p-paginator-last) {
    min-width: 2rem;
    height: 2rem;
    border: 1px solid var(--app-border);
    border-radius: $radius-sm;
  }

  :deep(.p-paginator-page.p-paginator-page-selected) {
    border-color: var(--p-primary-color);
    background: var(--p-primary-color);
    color: var(--p-primary-contrast-color);
  }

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
