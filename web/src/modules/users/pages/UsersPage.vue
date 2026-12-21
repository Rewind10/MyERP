<script setup lang="ts">
import { computed, onMounted, ref, shallowRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Column from 'primevue/column'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Tag from 'primevue/tag'

import { errorMessage } from '@/core/http/errorMessage'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import { warehousesApi } from '@/modules/warehouses/api/warehousesApi'
import type { Warehouse } from '@/modules/warehouses/types/warehouses'
import AppDataTable from '@/shared/components/AppDataTable.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import StatusTag from '@/shared/components/StatusTag.vue'
import UserAvatar from '@/shared/components/UserAvatar.vue'
import { useDebouncedFilter } from '@/shared/composables/useDebouncedFilter'
import { useServerTable } from '@/shared/composables/useServerTable'
import { usersApi } from '../api/usersApi'
import TemporaryPasswordDialog from '../components/TemporaryPasswordDialog.vue'
import UserFormDialog from '../components/UserFormDialog.vue'
import { manageableRoles } from '../permissions'
import type { User } from '../types/users'

/**
 * Pagina "Utenti" (su e admin).
 *
 * Il back-end restituisce solo gli utenti dei ruoli che chi agisce può gestire
 * (su → admin; admin → agent e operator). La pagina offre:
 * - ricerca (nome, cognome, email), filtri per ruolo, stato e magazzino, ordinamenti;
 * - creazione e modifica in una finestra; dopo la creazione o una nuova password
 *   la password temporanea compare una sola volta, con il pulsante per copiarla;
 * - attivazione e disattivazione (con conferma: chiude anche le sessioni dell'utente).
 *
 * Gli utenti non si eliminano. I magazzini (filtro e modulo) servono solo all'admin.
 */
const { t, te, d } = useI18n()
const toast = useToast()
const confirm = useConfirm()
const auth = useAuthStore()

const roles = computed(() => (auth.user ? manageableRoles(auth.user.role) : []))
/** Colonna e filtro del magazzino: solo per chi gestisce agent e operator. */
const showWarehouse = computed(() => auth.user?.role === 'admin')

const table = useServerTable<User>({
  fetch: usersApi.list,
  filterKeys: ['search', 'role', 'is_active', 'warehouse_id'],
})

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

const warehouses = shallowRef<Warehouse[]>([])
const warehouseOptions = computed(() =>
  warehouses.value.map((w) => ({ label: w.name, value: w.id })),
)

/** Carica i magazzini per filtro e modulo (solo admin); un errore non blocca la pagina. */
onMounted(async () => {
  if (!showWarehouse.value) return
  try {
    warehouses.value = await warehousesApi.options()
  } catch (e) {
    toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
  }
})

const dialogVisible = ref(false)
const editing = ref<User | null>(null)
const busyId = ref<number | null>(null)

/** Password temporanea da mostrare (una sola volta) e utente a cui appartiene. */
const temporaryPassword = ref<string | null>(null)
const passwordOwner = ref('')

function openCreate(): void {
  editing.value = null
  dialogVisible.value = true
}

function openEdit(user: User): void {
  editing.value = user
  dialogVisible.value = true
}

/** Mostra la password temporanea appena generata. */
function showPassword(user: User, password: string): void {
  passwordOwner.value = user.email
  temporaryPassword.value = password
}

/** Chiusura della finestra della password: la password viene dimenticata. */
function closePassword(): void {
  temporaryPassword.value = null
}

/** Dopo il salvataggio: un nuovo utente ricarica l'elenco, una modifica aggiorna la riga. */
function onSaved(user: User, password: string | null): void {
  if (editing.value) {
    table.replaceRow((row) => row.id === user.id, user)
    toast.add({ severity: 'success', summary: t('users.updated'), life: 3000 })
  } else {
    table.reload()
    toast.add({ severity: 'success', summary: t('users.created'), life: 3000 })
  }
  if (password) {
    showPassword(user, password)
  }
}

/** Esegue un'azione su un utente, aggiorna la riga e segnala l'esito. */
async function runAction(
  user: User,
  action: () => Promise<User>,
  success: string,
): Promise<User | null> {
  busyId.value = user.id
  try {
    const updated = await action()
    table.replaceRow((row) => row.id === updated.id, updated)
    toast.add({ severity: 'success', summary: success, life: 3000 })
    return updated
  } catch (e) {
    toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
    return null
  } finally {
    busyId.value = null
  }
}

/** Attiva o disattiva un utente; la disattivazione chiede conferma. */
function toggleActive(user: User): void {
  if (!user.is_active) {
    runAction(user, () => usersApi.activate(user.id), t('users.activated'))
    return
  }
  confirm.require({
    header: t('users.confirmDeactivate.title'),
    message: t('users.confirmDeactivate.message', { name: user.name }),
    icon: 'pi pi-exclamation-triangle',
    acceptProps: { label: t('common.actions.deactivate'), severity: 'danger' },
    rejectProps: { label: t('common.actions.cancel'), severity: 'secondary', variant: 'outlined' },
    accept: () => runAction(user, () => usersApi.deactivate(user.id), t('users.deactivated')),
  })
}

/** Genera una nuova password temporanea, dopo conferma, e la mostra. */
function resetPassword(user: User): void {
  confirm.require({
    header: t('users.confirmReset.title'),
    message: t('users.confirmReset.message', { name: user.name }),
    icon: 'pi pi-key',
    acceptProps: { label: t('users.resetPassword') },
    rejectProps: { label: t('common.actions.cancel'), severity: 'secondary', variant: 'outlined' },
    accept: async () => {
      let password: string | null = null
      const updated = await runAction(
        user,
        async () => {
          const result = await usersApi.resetPassword(user.id)
          password = result.temporaryPassword
          return result.user
        },
        t('users.passwordReset'),
      )
      if (updated && password) {
        showPassword(updated, password)
      }
    },
  })
}
</script>

<template>
  <div class="users-page">
    <PageHeader :title="t('users.title')" :subtitle="t('users.subtitle')">
      <template #actions>
        <Button :label="t('users.new')" icon="pi pi-user-plus" @click="openCreate" />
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

    <AppDataTable :table="table" :skeleton-columns="showWarehouse ? 6 : 5">
      <Column field="name" :header="t('users.fields.name')" sortable>
        <template #body="{ data }">
          <div class="person">
            <UserAvatar :name="data.name" />
            <div class="person-text">
              <span class="person-name">{{ data.name }}</span>
              <Tag
                v-if="data.must_change_password"
                :value="t('users.temporaryPasswordTag')"
                severity="warn"
                icon="pi pi-key"
                class="person-tag"
              />
            </div>
          </div>
        </template>
      </Column>
      <Column field="email" :header="t('users.fields.email')" sortable />
      <Column :header="t('users.fields.role')">
        <template #body="{ data }">
          <Tag :value="t(`common.roles.${data.role}`)" severity="info" rounded />
        </template>
      </Column>
      <Column v-if="showWarehouse" :header="t('users.fields.warehouse')">
        <template #body="{ data }">
          <span v-if="data.warehouse">{{ data.warehouse.name }}</span>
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
          <span v-if="data.created_at">{{ d(new Date(data.created_at), 'short') }}</span>
        </template>
      </Column>
      <Column :header="t('common.table.actions')" class="actions-column">
        <template #body="{ data }">
          <div class="row-actions">
            <Button
              v-tooltip.top="t('common.actions.edit')"
              icon="pi pi-pencil"
              :aria-label="t('common.actions.edit')"
              severity="secondary"
              variant="text"
              rounded
              @click="openEdit(data)"
            />
            <Button
              v-tooltip.top="t('users.resetPassword')"
              icon="pi pi-key"
              :aria-label="t('users.resetPassword')"
              severity="secondary"
              variant="text"
              rounded
              :disabled="!data.is_active"
              @click="resetPassword(data)"
            />
            <Button
              v-tooltip.top="
                data.is_active ? t('common.actions.deactivate') : t('common.actions.activate')
              "
              :icon="data.is_active ? 'pi pi-ban' : 'pi pi-replay'"
              :aria-label="
                data.is_active ? t('common.actions.deactivate') : t('common.actions.activate')
              "
              :severity="data.is_active ? 'danger' : 'success'"
              variant="text"
              rounded
              :loading="busyId === data.id"
              @click="toggleActive(data)"
            />
          </div>
        </template>
      </Column>
    </AppDataTable>

    <UserFormDialog
      v-model:visible="dialogVisible"
      :user="editing"
      :roles="roles"
      :warehouses="warehouses"
      @saved="onSaved"
    />
    <TemporaryPasswordDialog
      :password="temporaryPassword"
      :email="passwordOwner"
      @close="closePassword"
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
    align-items: flex-start;
    gap: 0.25rem;
  }

  &-name {
    font-weight: 600;
  }
}

.row-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.25rem;
}

:deep(.actions-column) {
  width: 1%;
  white-space: nowrap;
  text-align: right;
}
</style>
