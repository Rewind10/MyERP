<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'
import Badge from 'primevue/badge'
import Button from 'primevue/button'
import Message from 'primevue/message'
import Tab from 'primevue/tab'
import TabList from 'primevue/tablist'
import TabPanel from 'primevue/tabpanel'
import TabPanels from 'primevue/tabpanels'
import Tabs from 'primevue/tabs'
import Tag from 'primevue/tag'

import StockMovementsTable from '@/modules/stock/components/StockMovementsTable.vue'
import RowActionsMenu from '@/shared/components/RowActionsMenu.vue'
import SectionCard from '@/shared/components/SectionCard.vue'
import StatusTag from '@/shared/components/StatusTag.vue'
import DetailFields from '@/shared/components/detail/DetailFields.vue'
import DetailHeader from '@/shared/components/detail/DetailHeader.vue'
import SkeletonForm from '@/shared/components/skeletons/SkeletonForm.vue'
import { useDetailPage } from '@/shared/composables/useDetailPage'
import type { DetailField } from '@/shared/types/detail'
import { articlesApi } from '../api/catalogApi'
import ArticleForm from '../components/ArticleForm.vue'
import ArticleStockPanel from '../components/ArticleStockPanel.vue'
import AssignmentsPanel from '../components/AssignmentsPanel.vue'
import { useArticleActions } from '../composables/useArticleActions'
import { useCatalogOptions } from '../composables/useCatalogOptions'
import type { Article } from '../types/catalog'

/**
 * Pagina di dettaglio di un articolo (solo admin).
 *
 * - Intestazione: codice, nome, categoria, unità e stato; "Modifica" e menu a tre pallini.
 * - Scheda "Dati generali", modificabile nella pagina stessa (?edit=1).
 * - Scheda "Assegnazioni" (?tab=assignments): agent a cui l'articolo è assegnato, con il
 *   loro magazzino e la giacenza massima; da qui si aggiungono, modificano e rimuovono.
 * - Scheda "Giacenze" (?tab=stock): giacenza della sede con la rettifica inventariale e
 *   giacenze degli agent negli hub.
 * - Scheda "Movimenti" (?tab=movements): storico dei movimenti dell'articolo.
 */
const { t, d } = useI18n()
const toast = useToast()
const { categories, units } = useCatalogOptions()

const {
  item: article,
  loading,
  loadError,
  notFound,
  editing,
  tab,
  apply,
  setEditing,
  setTab,
} = useDetailPage<Article>({ fetch: articlesApi.get, title: (a) => a.name })

const actions = useArticleActions(apply)

function onSaved(updated: Article): void {
  apply(updated)
  setEditing(false)
  toast.add({ severity: 'success', summary: t('catalog.articles.updated'), life: 3000 })
}

/**
 * Dopo una modifica alle assegnazioni o una rettifica ricarica l'articolo, per il
 * conteggio degli agent e la giacenza della sede.
 */
async function refresh(): Promise<void> {
  if (article.value) {
    apply(await articlesApi.get(article.value.id))
  }
}

const menu = computed(() =>
  article.value
    ? actions.menuItems(article.value, {
        edit: () => setEditing(true),
        assignments: () => setTab('assignments'),
      })
    : [],
)

const fields = computed<DetailField[]>(() => {
  const a = article.value
  if (!a) return []
  return [
    { key: 'sku', icon: 'pi pi-hashtag', label: t('catalog.fields.sku') },
    { key: 'name', icon: 'pi pi-box', label: t('catalog.fields.name'), value: a.name },
    {
      key: 'category',
      icon: 'pi pi-tags',
      label: t('catalog.fields.category'),
      value: a.category.name,
    },
    {
      key: 'unit',
      icon: 'pi pi-calculator',
      label: t('catalog.fields.unit'),
      value: `${a.unit.code} · ${a.unit.name}`,
    },
    { key: 'barcode', icon: 'pi pi-barcode', label: t('catalog.fields.barcode'), value: a.barcode },
    { key: 'status', icon: 'pi pi-check-circle', label: t('catalog.fields.status') },
    {
      key: 'description',
      icon: 'pi pi-align-left',
      label: t('catalog.fields.description'),
      value: a.description,
      wide: true,
    },
    {
      key: 'created_at',
      icon: 'pi pi-calendar',
      label: t('catalog.fields.createdAt'),
      value: a.created_at ? d(new Date(a.created_at), 'long') : null,
    },
  ]
})
</script>

<template>
  <div class="app-page detail-page">
    <SkeletonForm v-if="loading && !article" :sections="2" :rows="3" />

    <Message v-else-if="notFound" severity="warn" icon="pi pi-search">
      {{ t('catalog.articles.notFound') }}
      <RouterLink :to="{ name: 'articles' }">{{ t('catalog.articles.backToList') }}</RouterLink>
    </Message>

    <Message v-else-if="loadError" severity="error" role="alert">
      {{ t('catalog.articles.loadError') }} {{ loadError }}
    </Message>

    <template v-else-if="article">
      <DetailHeader :title="article.name" :subtitle="article.category.name">
        <template #media>
          <span class="app-icon-badge app-icon-badge--lg app-tone-purple" aria-hidden="true">
            <i class="pi pi-box" />
          </span>
        </template>
        <template #meta>
          <span class="app-code">{{ article.sku }}</span>
          <Tag :value="article.unit.code" severity="secondary" />
          <StatusTag :active="article.is_active" />
        </template>
        <template #actions>
          <Button
            v-if="!editing"
            :label="t('common.actions.edit')"
            icon="pi pi-pencil"
            severity="secondary"
            variant="outlined"
            @click="setEditing(true)"
          />
          <RowActionsMenu :items="menu" />
        </template>
      </DetailHeader>

      <Tabs :value="tab" class="app-detail-tabs" lazy @update:value="setTab">
        <TabList>
          <Tab value="general">
            <i class="pi pi-id-card" aria-hidden="true" />
            {{ t('common.detail.general') }}
          </Tab>
          <Tab value="assignments">
            <i class="pi pi-users" aria-hidden="true" />
            {{ t('catalog.assignments.tab') }}
            <Badge :value="article.assignments_count ?? 0" severity="secondary" />
          </Tab>
          <Tab value="stock">
            <i class="pi pi-warehouse" aria-hidden="true" />
            {{ t('stock.article.tab') }}
          </Tab>
          <Tab value="movements">
            <i class="pi pi-history" aria-hidden="true" />
            {{ t('stock.article.movementsTab') }}
          </Tab>
        </TabList>
        <TabPanels>
          <TabPanel value="general">
            <SectionCard
              tone="purple"
              :title="editing ? t('catalog.articles.editTitle') : t('common.detail.general')"
              :icon="editing ? 'pi pi-pencil' : 'pi pi-id-card'"
            >
              <ArticleForm
                v-if="editing"
                :article="article"
                :categories="categories"
                :units="units"
                @saved="onSaved"
                @cancel="setEditing(false)"
              />
              <DetailFields v-else :fields="fields">
                <template #sku>
                  <span class="app-code">{{ article.sku }}</span>
                </template>
                <template #barcode>
                  <span v-if="article.barcode" class="barcode">{{ article.barcode }}</span>
                  <span v-else class="app-muted">—</span>
                </template>
                <template #status>
                  <StatusTag :active="article.is_active" />
                </template>
              </DetailFields>
            </SectionCard>
          </TabPanel>
          <TabPanel value="assignments">
            <Message
              v-if="!article.is_active"
              severity="warn"
              icon="pi pi-info-circle"
              class="notice"
            >
              {{ t('catalog.articles.inactiveNotice') }}
            </Message>
            <AssignmentsPanel :article="article" @changed="refresh" />
          </TabPanel>
          <TabPanel value="stock">
            <ArticleStockPanel :article="article" @changed="refresh" />
          </TabPanel>
          <TabPanel value="movements">
            <StockMovementsTable :article-id="article.id" />
          </TabPanel>
        </TabPanels>
      </Tabs>
    </template>
  </div>
</template>

<style scoped lang="scss">
.detail-page {
  max-width: 1100px;
}

.barcode {
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  letter-spacing: 0.08em;
}

.notice {
  margin-bottom: 1rem;
}
</style>
