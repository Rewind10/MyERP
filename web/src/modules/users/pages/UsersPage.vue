<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Tag from 'primevue/tag'

import { useAuthStore } from '@/modules/auth/stores/authStore'
import AppDataTable from '@/shared/components/AppDataTable.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import RoleTag from '@/shared/components/RoleTag.vue'
import RowActionsMenu from '@/shared/components/RowActionsMenu.vue'
import StatusTag from '@/shared/components/StatusTag.vue'
import UserAvatar from '@/shared/components/UserAvatar.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useServerTable } from '@/shared/composables/useServerTable'
import { usersApi } from '../api/usersApi'
import TemporaryPasswordDialog from '../components/TemporaryPasswordDialog.vue'
import { useAssignableWarehouses } from '../composables/useAssignableWarehouses'
import { useUserActions } from '../composables/useUserActions'
import { manageableRoles } from '../permissions'
import type { User } from '../types/users'

/**
 * Pagina "Utenti" (su e admin).
 *
 * Il back-end restituisce solo gli utenti dei ruoli che chi agisce può gestire
 * (su → admin; admin → agent e operator). La pagina offre ricerca (nome, cognome,
 * email), filtri per ruolo, stato e magazzino e ordinamenti. Il clic su una riga apre
 * il dettaglio; il menu a tre pallini offre dettaglio, modifica, nuova password
 * temporanea e attivazione/disattivazione. La creazione avviene in una pagina dedicata.
 */
const { t, d } = useI18n()
const router = useRouter()
const auth = useAuthStore()

const roles = computed(() => (auth.user ? manageableRoles(auth.user.role) : []))
/** Colonna e filtro del magazzino: solo per chi gestisce agent e operator (admin). */
const { enabled: showWarehouse, warehouses } = useAssignableWarehouses()

const table = useServerTable<User>({
  fetch: usersApi.list,
  filterKeys: ['search', 'role', 'is_active', 'warehouse_id'],
})

const actions = useUserActions((user) => table.replaceRow((row) => row.id === user.id, user))

const search = useDebouncedFilter(table, 'search')

/** Filtri a scelta, sincronizzati con l'URL. */
const roleFilter = ref<string | null>(table.query.filters.role ?? null)
const statusFilter = ref<string | null>(table.query.filters.is_active ?? null)
const warehouseFilter = ref<number | null>(
  table.query.filters.warehouse_id ? Number(table.query.filters.warehouse_id) : null,
)
watch(roleFilter, (value) => table.setFilter('role', value))
watch(statusFilter, (value) => table.setFilter('is_active', value))
watch(warehouseFilter, (value) => table.setFilter('warehouse_id', value))

const roleOptions = computed(() =>
  roles.value.map((role) => ({ label: t(`common.roles.${role}`), value: role })),
)
const statusOptions = [
  { label: t('common.status.active'), value: '1' },
  { label: t('common.status.inactive'), value: '0' },
]
const warehouseOptions = computed(() =>
  warehouses.value.map((w) => ({ label: w.name, value: w.id })),
)

/** Pagina di dettaglio di un utente; con edit si apre in modalità modifica. */
function detailRoute(user: User, edit = false) {
  return { name: 'user-detail', params: { id: user.id }, query: edit ? { edit: '1' } : {} }
}

/** Voci del menu a tre pallini di una riga. */
function rowMenu(user: User) {
  return actions.menuItems(user, {
    open: () => router.push(detailRoute(user)),
    edit: () => router.push(detailRoute(user, true)),
  })
}
</script>

<template>
  <div class="users-page">
    <PageHeader :title="t('users.title')" :subtitle="t('users.subtitle')">
      <template #actions>
        <Button
          :label="t('users.new')"
          icon="pi pi-user-plus"
          @click="router.push({ name: 'user-create' })"
        />
      </template>
    </PageHeader>

    <div class="filters">
      <IconField class="search">
        <InputIcon class="pi pi-search" />
        <InputText
          v-model="search"
          :placeholder="t('users.searchPlaceholder')"
          :aria-label="t('common.actions.search')"
          fluid
        />
      </IconField>
      <Select
        v-if="roleOptions.length > 1"
        v-model="roleFilter"
        :options="roleOptions"
        option-label="label"
        option-value="value"
        :placeholder="t('users.allRoles')"
        :aria-label="t('users.allRoles')"
        show-clear
        class="filter"
      />
      <Select
        v-if="showWarehouse"
        v-model="warehouseFilter"
        :options="warehouseOptions"
        option-label="label"
        option-value="value"
        :placeholder="t('users.allWarehouses')"
        :aria-label="t('users.allWarehouses')"
        show-clear
        filter
        class="filter"
      />
      <Select
        v-model="statusFilter"
        :options="statusOptions"
        option-label="label"
        option-value="value"
        :placeholder="t('common.status.all')"
        :aria-label="t('common.status.all')"
        show-clear
        class="filter"
      />
    </div>

    <AppDataTable
      :table="table"
      :skeleton-columns="showWarehouse ? 6 : 5"
      :row-to="(user: User) => detailRoute(user)"
    >
      <Column field="name" :header="t('users.fields.name')" sortable>
        <template #body="{ data }">
          <div class="person">
            <UserAvatar :name="data.name" />
            <div class="person-text">
              <RouterLink :to="detailRoute(data)" class="person-name">{{ data.name }}</RouterLink>
              <span class="app-muted">{{ data.email }}</span>
            </div>
            <Tag
              v-if="data.must_change_password"
              v-tooltip.top="t('users.temporaryPasswordTag')"
              icon="pi pi-key"
              severity="warn"
              rounded
              :aria-label="t('users.temporaryPasswordTag')"
              class="person-flag"
            />
          </div>
        </template>
      </Column>
      <Column :header="t('users.fields.role')">
        <template #body="{ data }">
          <RoleTag :role="data.role" />
        </template>
      </Column>
      <Column v-if="showWarehouse" :header="t('users.fields.warehouse')">
        <template #body="{ data }">
          <span v-if="data.warehouse" class="warehouse">
            <i class="pi pi-building" aria-hidden="true" />
            {{ data.warehouse.name }}
          </span>
          <span v-else class="app-muted">—</span>
        </template>
      </Column>
      <Column :header="t('users.fields.status')">
        <template #body="{ data }">
          <StatusTag :active="data.is_active" />
        </template>
      </Column>
      <Column field="created_at" :header="t('users.fields.createdAt')" sortable>
        <template #body="{ data }">
          <span v-if="data.created_at" class="app-muted">
            {{ d(new Date(data.created_at), 'short') }}
          </span>
        </template>
      </Column>
      <Column class="actions-column">
        <template #body="{ data }">
          <RowActionsMenu :items="rowMenu(data)" />
        </template>
      </Column>
    </AppDataTable>

    <TemporaryPasswordDialog
      :password="actions.temporaryPassword.value"
      :email="actions.passwordOwner.value"
      @close="actions.closePassword"
    />
  </div>
</template>

<style scoped lang="scss">
.users-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;

  .search {
    flex: 1 1 280px;
    max-width: 420px;
  }

  .filter {
    min-width: 200px;
  }
}

.person {
  display: flex;
  align-items: center;
  gap: 0.75rem;

  &-text {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
    min-width: 0;
  }

  &-name {
    font-weight: 600;
    color: var(--p-text-color);
    text-decoration: none;

    &:hover {
      color: var(--p-primary-color);
      text-decoration: underline;
    }
  }
}

.warehouse {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;

  .pi {
    color: var(--p-text-muted-color);
  }
}

:deep(.actions-column) {
  width: 1%;
  text-align: right;
}
</style>
