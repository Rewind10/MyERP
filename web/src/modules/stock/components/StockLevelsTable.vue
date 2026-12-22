<script setup lang="ts">
import { computed, onMounted, shallowRef } from 'vue'
import { useI18n } from 'vue-i18n'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Tag from 'primevue/tag'
import ToggleButton from 'primevue/togglebutton'

import { allItems } from '@/core/http/resourceApi'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import type { User } from '@/modules/auth/types/auth'
import { usersApi } from '@/modules/users/api/usersApi'
import { warehousesApi } from '@/modules/warehouses/api/warehousesApi'
import type { Warehouse } from '@/modules/warehouses/types/warehouses'
import AppDataTable from '@/shared/components/AppDataTable.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useQuantity } from '@/shared/composables/useQuantity'
import { useServerTable } from '@/shared/composables/useServerTable'
import { useTableFilter } from '@/shared/composables/useTableFilter'
import { useToggleFilter } from '@/shared/composables/useToggleFilter'
import { stockApi } from '../api/stockApi'
import type { StockLevel } from '../types/stock'
import AvailableQuantity from './AvailableQuantity.vue'

/**
 * Elenco delle giacenze, in due modalità:
 *
 * - pagina "Giacenze" (nessuna proprietà): stato nell'URL, ricerca per articolo e filtro
 *   degli esauriti; l'admin filtra anche per ubicazione, hub e agent. L'operator vede
 *   solo il proprio hub (lo decide il back-end) con gli agent in colonna;
 * - scheda "Giacenze" di un articolo (`articleId`): solo le giacenze degli agent negli
 *   hub per quell'articolo, con lo stato in memoria (non tocca l'URL della pagina).
 *
 * Giacenza, impegnato e disponibile sono nell'unità dell'articolo; il disponibile a
 * zero è evidenziato come "Esaurito".
 */
const props = defineProps<{
  /** Articolo di cui mostrare le giacenze negli hub (scheda del dettaglio). */
  articleId?: number | null
}>()

const { t, d } = useI18n()
const auth = useAuthStore()
const { formatQuantity } = useQuantity()

const forArticle = props.articleId != null
const isAdmin = computed(() => auth.user?.role === 'admin')

const table = useServerTable<StockLevel>({
  fetch: (query) =>
    stockApi.levels({
      ...query,
      filters: forArticle
        ? { ...query.filters, article_id: String(props.articleId), location: 'hubs' }
        : query.filters,
    }),
  filterKeys: forArticle ? [] : ['search', 'location', 'warehouse_id', 'agent_id', 'out_of_stock'],
  syncUrl: !forArticle,
})

const search = useDebouncedFilter(table, 'search')
const locationFilter = useTableFilter(table, 'location')
const warehouseFilter = useTableFilter(table, 'warehouse_id', true)
const agentFilter = useTableFilter(table, 'agent_id', true)

/** "Solo esauriti": interruttore collegato al filtro out_of_stock dell'URL. */
const outOfStockOnly = useToggleFilter(table, 'out_of_stock')

const locationOptions = [
  { label: t('stock.location.headquarters'), value: 'headquarters' },
  { label: t('stock.location.hubs'), value: 'hubs' },
]

/** Hub e agent per i filtri dell'admin, caricati una volta. */
const warehouses = shallowRef<Warehouse[]>([])
const agents = shallowRef<User[]>([])
const warehouseOptions = computed(() =>
  warehouses.value.map((w) => ({ label: w.name, value: w.id })),
)
const agentOptions = computed(() =>
  agents.value.map((a) => ({
    label: a.warehouse?.name ? `${a.name} · ${a.warehouse.name}` : a.name,
    value: a.id,
  })),
)

onMounted(async () => {
  if (forArticle || !isAdmin.value) return
  const [warehouseList, agentList] = await Promise.all([
    warehousesApi.options(),
    usersApi.list(allItems('name', { role: 'agent' })),
  ])
  warehouses.value = warehouseList
  agents.value = agentList.data
})
</script>

<template>
  <AppDataTable :table="table" :skeleton-columns="forArticle ? 5 : 6">
    <template #toolbar>
      <p v-if="forArticle" class="app-muted intro">{{ t('stock.article.hubsIntro') }}</p>
      <div v-else class="app-filters">
        <IconField class="search">
          <InputIcon class="pi pi-search" />
          <InputText
            v-model="search"
            :placeholder="t('stock.levels.searchPlaceholder')"
            :aria-label="t('common.actions.search')"
            fluid
          />
        </IconField>
        <template v-if="isAdmin">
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
            v-model="warehouseFilter"
            :options="warehouseOptions"
            option-label="label"
            option-value="value"
            :placeholder="t('stock.levels.allWarehouses')"
            :aria-label="t('stock.levels.allWarehouses')"
            show-clear
            class="filter"
          />
          <Select
            v-model="agentFilter"
            :options="agentOptions"
            option-label="label"
            option-value="value"
            :placeholder="t('stock.levels.allAgents')"
            :aria-label="t('stock.levels.allAgents')"
            show-clear
            filter
            class="filter"
          />
        </template>
        <ToggleButton
          v-model="outOfStockOnly"
          :on-label="t('stock.levels.outOfStockOnly')"
          :off-label="t('stock.levels.outOfStockOnly')"
          on-icon="pi pi-exclamation-circle"
          off-icon="pi pi-filter"
          class="toggle"
        />
      </div>
    </template>

    <Column v-if="!forArticle" field="article" :header="t('stock.fields.article')" sortable>
      <template #body="{ data }">
        <div v-if="data.article" class="app-cell-with-icon">
          <span class="app-code">{{ data.article.sku }}</span>
          <div class="app-cell-stack">
            <RouterLink
              v-if="isAdmin"
              :to="{ name: 'article-detail', params: { id: data.article.id }, query: { tab: 'stock' } }"
              class="app-row-link"
            >
              {{ data.article.name }}
            </RouterLink>
            <strong v-else>{{ data.article.name }}</strong>
          </div>
        </div>
      </template>
    </Column>

    <Column :header="isAdmin && !forArticle ? t('stock.fields.location') : t('stock.fields.agent')">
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

    <Column field="on_hand" :header="t('stock.fields.onHand')" sortable>
      <template #body="{ data }">
        {{ data.article ? formatQuantity(data.on_hand, data.article.unit.decimals, data.article.unit.code) : '' }}
      </template>
    </Column>

    <Column field="reserved" :header="t('stock.fields.reserved')" sortable>
      <template #body="{ data }">
        <span class="app-muted">
          {{ data.article ? formatQuantity(data.reserved, data.article.unit.decimals) : '' }}
        </span>
      </template>
    </Column>

    <Column field="available" :header="t('stock.fields.available')" sortable>
      <template #body="{ data }">
        <AvailableQuantity
          v-if="data.article"
          :value="data.available"
          :decimals="data.article.unit.decimals"
          :unit-code="data.article.unit.code"
        />
      </template>
    </Column>

    <Column field="updated_at" :header="t('stock.fields.updatedAt')" sortable>
      <template #body="{ data }">
        <span v-if="data.updated_at" class="app-muted">{{ d(new Date(data.updated_at), 'short') }}</span>
      </template>
    </Column>
  </AppDataTable>
</template>

<style scoped lang="scss">
.toggle {
  height: 2.375rem;
}

.intro {
  margin: 0;
}
</style>
