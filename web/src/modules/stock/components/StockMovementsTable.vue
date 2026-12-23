<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Column from 'primevue/column'
import DatePicker from 'primevue/datepicker'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Tag from 'primevue/tag'

import AppDataTable from '@/shared/components/AppDataTable.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useQuantity } from '@/shared/composables/useQuantity'
import { useServerTable } from '@/shared/composables/useServerTable'
import { useTableFilter } from '@/shared/composables/useTableFilter'
import { stockApi } from '../api/stockApi'
import { ADJUSTMENT_REASONS, MOVEMENT_TYPES, type StockMovement } from '../types/stock'

/**
 * Registro dei movimenti di magazzino, in sola lettura, in due modalità:
 *
 * - pagina "Movimenti" (nessuna proprietà): stato nell'URL, ricerca per articolo e filtri
 *   per ubicazione, tipo, causale e periodo;
 * - scheda "Movimenti" di un articolo (`articleId`): lo storico di quell'articolo, con lo
 *   stato in memoria (non tocca l'URL della pagina).
 *
 * Ogni riga mostra data, ubicazione, tipo con causale, variazione con segno (verde in
 * aumento, rossa in diminuzione), giacenza risultante, nota e autore.
 */
const props = defineProps<{
  /** Articolo di cui mostrare i movimenti (scheda del dettaglio). */
  articleId?: number | null
}>()

const { t, d } = useI18n()
const { formatQuantity } = useQuantity()

const forArticle = props.articleId != null

const table = useServerTable<StockMovement>({
  fetch: (query) =>
    stockApi.movements({
      ...query,
      filters: forArticle ? { ...query.filters, article_id: String(props.articleId) } : query.filters,
    }),
  filterKeys: forArticle ? [] : ['search', 'location', 'type', 'reason', 'date_from', 'date_to'],
  syncUrl: !forArticle,
})

const search = useDebouncedFilter(table, 'search')
const locationFilter = useTableFilter(table, 'location')
const typeFilter = useTableFilter(table, 'type')
const reasonFilter = useTableFilter(table, 'reason')

const locationOptions = [
  { label: t('stock.location.headquarters'), value: 'headquarters' },
  { label: t('stock.location.hubs'), value: 'hubs' },
]
const typeOptions = MOVEMENT_TYPES.map((type) => ({ label: t(`stock.types.${type}`), value: type }))
const reasonOptions = ADJUSTMENT_REASONS.map((reason) => ({
  label: t(`stock.reasons.${reason}`),
  value: reason,
}))

/** Data locale nel formato dei filtri (AAAA-MM-GG). */
function toIsoDate(date: Date): string {
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${date.getFullYear()}-${month}-${day}`
}

/** Valore del DatePicker in modalità intervallo. */
type PeriodValue = Date | Date[] | (Date | null)[] | null | undefined

/** Periodo: un intervallo di date collegato ai filtri date_from e date_to dell'URL. */
const period = computed<PeriodValue>({
  get: () => {
    const { date_from: from, date_to: to } = table.query.filters
    if (!from) return null
    return [new Date(`${from}T00:00:00`), to ? new Date(`${to}T00:00:00`) : null]
  },
  set: (value) => {
    const [from, to] = Array.isArray(value) ? value : [value ?? null]
    // Con il solo inizio scelto l'intervallo è ancora aperto: si filtra su quel giorno.
    table.setFilters({
      date_from: from ? toIsoDate(from) : null,
      date_to: from ? toIsoDate(to ?? from) : null,
    })
  },
})

/**
 * Variazione con segno nell'unità dell'articolo ("+12 PZ", "−3,5 KG"). I movimenti che
 * cambiano solo l'impegnato (es. accettazione di un rifornimento) lo indicano esplicitamente.
 */
function change(movement: StockMovement): string {
  if (!movement.article) return ''
  const onlyReserved = Number(movement.on_hand_change) === 0
  const value = Number(onlyReserved ? movement.reserved_change : movement.on_hand_change)
  const text = `${value > 0 ? '+' : '−'}${formatQuantity(Math.abs(value), movement.article.unit.decimals, movement.article.unit.code)}`
  return onlyReserved ? t('stock.movements.reservedChange', { quantity: text }) : text
}
</script>

<template>
  <AppDataTable :table="table" :skeleton-columns="forArticle ? 6 : 7">
    <template v-if="!forArticle" #toolbar>
      <div class="app-filters">
        <IconField class="search">
          <InputIcon class="pi pi-search" />
          <InputText
            v-model="search"
            :placeholder="t('stock.levels.searchPlaceholder')"
            :aria-label="t('common.actions.search')"
            fluid
          />
        </IconField>
        <Select
          v-model="locationFilter"
          :options="locationOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('stock.location.all')"
          :aria-label="t('stock.location.all')"
          show-clear
          class="filter"
        />
        <Select
          v-model="typeFilter"
          :options="typeOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('stock.movements.allTypes')"
          :aria-label="t('stock.movements.allTypes')"
          show-clear
          class="filter"
        />
        <Select
          v-model="reasonFilter"
          :options="reasonOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('stock.movements.allReasons')"
          :aria-label="t('stock.movements.allReasons')"
          show-clear
          class="filter"
        />
        <DatePicker
          v-model="period"
          selection-mode="range"
          :manual-input="false"
          :placeholder="t('stock.movements.period')"
          :aria-label="t('stock.movements.period')"
          date-format="dd/mm/yy"
          show-icon
          show-button-bar
          class="filter period"
        />
      </div>
    </template>

    <Column field="created_at" :header="t('stock.fields.date')" sortable>
      <template #body="{ data }">
        <span class="date">{{ d(new Date(data.created_at), 'long') }}</span>
      </template>
    </Column>

    <Column v-if="!forArticle" :header="t('stock.fields.article')">
      <template #body="{ data }">
        <div v-if="data.article" class="app-cell-stack">
          <RouterLink
            :to="{ name: 'article-detail', params: { id: data.article.id }, query: { tab: 'movements' } }"
            class="app-row-link"
          >
            {{ data.article.name }}
          </RouterLink>
          <span class="app-code">{{ data.article.sku }}</span>
        </div>
      </template>
    </Column>

    <Column :header="t('stock.fields.location')">
      <template #body="{ data }">
        <Tag
          v-if="data.location === 'headquarters'"
          :value="t('stock.location.headquarters')"
          icon="pi pi-home"
          severity="info"
          rounded
        />
        <div v-else class="app-cell-stack">
          <strong>{{ data.agent?.name }}</strong>
          <span v-if="data.warehouse" class="app-muted">
            <i class="pi pi-building" aria-hidden="true" /> {{ data.warehouse.name }}
          </span>
        </div>
      </template>
    </Column>

    <Column :header="t('stock.fields.type')">
      <template #body="{ data }">
        <div class="app-cell-stack">
          <Tag
            :value="t(`stock.types.${data.type}`)"
            :severity="data.type === 'adjustment' ? 'warn' : 'secondary'"
            rounded
          />
          <span v-if="data.reason" class="app-muted">{{ t(`stock.reasons.${data.reason}`) }}</span>
        </div>
      </template>
    </Column>

    <Column :header="t('stock.fields.change')">
      <template #body="{ data }">
        <strong
          :class="
            Number(data.on_hand_change) === 0 ? 'app-muted' : Number(data.on_hand_change) > 0 ? 'increase' : 'decrease'
          "
        >
          {{ change(data) }}
        </strong>
      </template>
    </Column>

    <Column :header="t('stock.fields.after')">
      <template #body="{ data }">
        {{ data.article ? formatQuantity(data.on_hand_after, data.article.unit.decimals, data.article.unit.code) : '' }}
      </template>
    </Column>

    <Column :header="t('stock.fields.noteAndUser')">
      <template #body="{ data }">
        <div class="app-cell-stack">
          <span v-if="data.note">{{ data.note }}</span>
          <span class="app-muted">{{ data.user?.name ?? t('stock.movements.system') }}</span>
        </div>
      </template>
    </Column>
  </AppDataTable>
</template>

<style scoped lang="scss">
.date {
  white-space: nowrap;
}

.increase {
  color: var(--p-green-600);
}

.decrease {
  color: var(--p-red-500);
}

.period {
  min-width: 15rem;
}
</style>
