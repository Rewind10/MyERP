<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Tag from 'primevue/tag'

import { errorMessage } from '@/core/http/errorMessage'
import StockGauge from '@/modules/stock/components/StockGauge.vue'
import AppDataTable from '@/shared/components/AppDataTable.vue'
import RowActionsMenu from '@/shared/components/RowActionsMenu.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useServerTable } from '@/shared/composables/useServerTable'
import { assignmentsApi } from '../api/catalogApi'
import type { Article, Assignment } from '../types/catalog'
import AssignmentDialog from './AssignmentDialog.vue'

/**
 * Elenco delle assegnazioni di un articolo o di un agent, con le azioni per gestirle.
 * È lo stesso componente nelle due schede, cambia solo il punto di vista:
 *
 * - dettaglio articolo (`article`): una riga per agent, con il suo magazzino;
 * - dettaglio agent (`agentId`): una riga per articolo, con ricerca per codice e nome.
 *
 * Ogni riga mostra la giacenza dell'agent rispetto alla giacenza massima, nell'unità
 * dell'articolo e con una barra di riempimento; il menu a tre pallini
 * permette di modificarla o di rimuovere l'assegnazione (con conferma). L'elenco ha il
 * proprio stato in memoria: non tocca l'URL della pagina che lo contiene.
 * Emette "changed" dopo ogni modifica, per aggiornare i conteggi della pagina.
 */
const props = defineProps<{
  /** Articolo di cui mostrare gli agent assegnati. */
  article?: Article | null
  /** Agent di cui mostrare gli articoli assegnati. */
  agentId?: number | null
}>()

const emit = defineEmits<{ changed: [] }>()

const { t, te } = useI18n()
const toast = useToast()
const confirm = useConfirm()

/** Vista per agent: si cerca tra gli articoli. */
const byAgent = !props.article

const table = useServerTable<Assignment>({
  fetch: (query) =>
    assignmentsApi.list({
      ...query,
      filters: {
        ...query.filters,
        ...(props.article ? { article_id: String(props.article.id) } : {}),
        ...(props.agentId ? { agent_id: String(props.agentId) } : {}),
      },
    }),
  filterKeys: ['search'],
  syncUrl: false,
})

const search = useDebouncedFilter(table, 'search')

const dialogVisible = ref(false)
const editing = ref<Assignment | null>(null)

function openDialog(assignment: Assignment | null): void {
  editing.value = assignment
  dialogVisible.value = true
}

/** Dopo il salvataggio: una nuova assegnazione ricarica l'elenco, una modifica aggiorna la riga. */
function onSaved(assignment: Assignment): void {
  if (editing.value) {
    table.replaceRow((row) => row.id === assignment.id, assignment)
  } else {
    table.reload()
  }
  toast.add({
    severity: 'success',
    summary: editing.value ? t('catalog.assignments.updated') : t('catalog.assignments.created'),
    life: 3000,
  })
  emit('changed')
}

/** Rimuove un'assegnazione dopo conferma. */
function remove(assignment: Assignment): void {
  confirm.require({
    header: t('catalog.assignments.confirmRemove.title'),
    message: t('catalog.assignments.confirmRemove.message', {
      article: assignment.article.name,
      agent: assignment.agent.name ?? '',
    }),
    icon: 'pi pi-exclamation-triangle',
    acceptProps: { label: t('catalog.assignments.remove'), severity: 'danger' },
    rejectProps: { label: t('common.actions.cancel'), severity: 'secondary', variant: 'outlined' },
    accept: async () => {
      try {
        await assignmentsApi.remove(assignment.id)
        table.reload()
        toast.add({ severity: 'success', summary: t('catalog.assignments.removed'), life: 3000 })
        emit('changed')
      } catch (e) {
        toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
      }
    },
  })
}

function rowMenu(assignment: Assignment): MenuItem[] {
  return [
    {
      label: t('catalog.assignments.editMax'),
      icon: 'pi pi-pencil',
      command: () => openDialog(assignment),
    },
    { separator: true },
    {
      label: t('catalog.assignments.remove'),
      icon: 'pi pi-trash',
      danger: true,
      command: () => remove(assignment),
    },
  ]
}
</script>

<template>
  <div class="assignments-panel">
    <AppDataTable :table="table" :skeleton-columns="4">
      <template #toolbar>
        <div class="toolbar app-filters">
          <IconField v-if="byAgent" class="search">
            <InputIcon class="pi pi-search" />
            <InputText
              v-model="search"
              :placeholder="t('catalog.assignments.searchPlaceholder')"
              :aria-label="t('common.actions.search')"
              fluid
            />
          </IconField>
          <p v-else class="app-muted">{{ t('catalog.assignments.articleIntro') }}</p>
          <Button
            :label="
              byAgent
                ? t('catalog.assignments.assignArticle')
                : t('catalog.assignments.assignAgent')
            "
            icon="pi pi-plus"
            :disabled="article ? !article.is_active : false"
            @click="openDialog(null)"
          />
        </div>
      </template>

      <Column v-if="byAgent" field="article" :header="t('catalog.fields.article')" sortable>
        <template #body="{ data }">
          <div class="article">
            <span class="app-code">{{ data.article.sku }}</span>
            <div class="app-cell-stack">
              <RouterLink
                :to="{ name: 'article-detail', params: { id: data.article.id } }"
                class="app-row-link"
              >
                {{ data.article.name }}
              </RouterLink>
              <span class="app-muted">{{ data.article.category }}</span>
            </div>
            <Tag
              v-if="!data.article.is_active"
              :value="t('common.status.inactive')"
              severity="secondary"
              rounded
            />
          </div>
        </template>
      </Column>

      <Column v-else :header="t('catalog.fields.agent')">
        <template #body="{ data }">
          <div class="app-cell-stack">
            <RouterLink
              :to="{ name: 'user-detail', params: { id: data.agent.id } }"
              class="app-row-link"
            >
              {{ data.agent.name }}
            </RouterLink>
            <span v-if="data.agent.warehouse" class="app-muted">
              <i class="pi pi-building" aria-hidden="true" /> {{ data.agent.warehouse.name }}
            </span>
          </div>
        </template>
      </Column>

      <Column field="max_stock" :header="t('stock.fields.onHandOfMax')" sortable>
        <template #body="{ data }">
          <StockGauge
            :on-hand="data.stock.on_hand"
            :max="data.max_stock"
            :decimals="data.article.unit.decimals"
            :unit-code="data.article.unit.code"
          />
        </template>
      </Column>

      <Column field="updated_at" :header="t('catalog.fields.updatedAt')" sortable>
        <template #body="{ data }">
          <span v-if="data.updated_at" class="app-muted">
            {{ $d(new Date(data.updated_at), 'short') }}
          </span>
        </template>
      </Column>

      <Column class="app-actions-column">
        <template #body="{ data }">
          <RowActionsMenu :items="rowMenu(data)" />
        </template>
      </Column>
    </AppDataTable>

    <AssignmentDialog
      v-model:visible="dialogVisible"
      :assignment="editing"
      :article="article"
      :agent-id="agentId"
      @saved="onSaved"
    />
  </div>
</template>

<style scoped lang="scss">
.assignments-panel {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;

  .search {
    flex: 1 1 280px;
    max-width: 420px;
  }
}

.article {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
</style>
