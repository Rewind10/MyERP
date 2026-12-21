<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Message from 'primevue/message'
import Tab from 'primevue/tab'
import TabList from 'primevue/tablist'
import TabPanel from 'primevue/tabpanel'
import TabPanels from 'primevue/tabpanels'
import Tabs from 'primevue/tabs'

import { useAuthStore } from '@/modules/auth/stores/authStore'
import RoleTag from '@/shared/components/RoleTag.vue'
import RowActionsMenu from '@/shared/components/RowActionsMenu.vue'
import SectionCard from '@/shared/components/SectionCard.vue'
import StatusTag from '@/shared/components/StatusTag.vue'
import UserAvatar from '@/shared/components/UserAvatar.vue'
import DetailFields from '@/shared/components/detail/DetailFields.vue'
import DetailHeader from '@/shared/components/detail/DetailHeader.vue'
import SkeletonForm from '@/shared/components/skeletons/SkeletonForm.vue'
import { useDetailPage } from '@/shared/composables/useDetailPage'
import AssignmentsPanel from '@/modules/catalog/components/AssignmentsPanel.vue'
import type { DetailField } from '@/shared/types/detail'
import { usersApi } from '../api/usersApi'
import TemporaryPasswordDialog from '../components/TemporaryPasswordDialog.vue'
import UserForm from '../components/UserForm.vue'
import { useAssignableWarehouses } from '../composables/useAssignableWarehouses'
import { useUserActions } from '../composables/useUserActions'
import { manageableRoles } from '../permissions'
import type { User } from '../types/users'

/**
 * Pagina di dettaglio di un utente.
 *
 * - Intestazione: avatar, nome, email, ruolo e stato; azioni "Modifica" e menu a tre
 *   pallini (nuova password temporanea, attivazione/disattivazione).
 * - Schede: "Dati generali" e, per gli agent, "Articoli assegnati" (?tab=assignments)
 *   con la giacenza massima di ogni articolo; altre schede arriveranno con i moduli successivi.
 * - Modifica nella pagina stessa: con ?edit=1 i dati generali diventano un modulo
 *   (l'URL permette di aprire la modifica direttamente dal menu dell'elenco).
 * - Il nome dell'utente compare come ultimo elemento del percorso (Utenti › Nome).
 */
const { t, d } = useI18n()
const toast = useToast()
const auth = useAuthStore()

const roles = computed(() => (auth.user ? manageableRoles(auth.user.role) : []))
const { warehouses } = useAssignableWarehouses()

const {
  item: user,
  loading,
  loadError,
  notFound,
  editing,
  tab,
  apply,
  setEditing,
  setTab,
} = useDetailPage<User>({ fetch: usersApi.get, title: (u) => u.name })

const actions = useUserActions(apply)

/** Scheda "Articoli assegnati": per gli agent, visibile all'admin che gestisce il catalogo. */
const showAssignments = computed(() => user.value?.role === 'agent' && auth.user?.role === 'admin')

function onSaved(updated: User): void {
  apply(updated)
  setEditing(false)
  toast.add({ severity: 'success', summary: t('users.updated'), life: 3000 })
}

/** Voci del menu a tre pallini dell'intestazione (senza "Apri dettaglio"). */
const menu = computed(() =>
  user.value ? actions.menuItems(user.value, { edit: () => setEditing(true) }) : [],
)

/** Campi della scheda "Dati generali". */
const fields = computed<DetailField[]>(() => {
  const u = user.value
  if (!u) return []
  return [
    {
      key: 'first_name',
      icon: 'pi pi-user',
      label: t('users.fields.firstName'),
      value: u.first_name,
    },
    { key: 'last_name', icon: 'pi pi-user', label: t('users.fields.lastName'), value: u.last_name },
    { key: 'email', icon: 'pi pi-envelope', label: t('users.fields.email'), value: u.email },
    { key: 'role', icon: 'pi pi-id-card', label: t('users.fields.role') },
    {
      key: 'warehouse',
      icon: 'pi pi-building',
      label: t('users.fields.warehouse'),
      value: u.warehouse?.name,
    },
    { key: 'status', icon: 'pi pi-check-circle', label: t('users.fields.status') },
    {
      key: 'password',
      icon: 'pi pi-key',
      label: t('users.fields.password'),
      value: u.must_change_password
        ? t('users.detail.passwordTemporary')
        : t('users.detail.passwordSet'),
    },
    {
      key: 'created_at',
      icon: 'pi pi-calendar',
      label: t('users.fields.createdAt'),
      value: u.created_at ? d(new Date(u.created_at), 'long') : null,
    },
  ]
})
</script>

<template>
  <div class="user-detail-page">
    <SkeletonForm v-if="loading && !user" :sections="2" :rows="3" />

    <Message v-else-if="notFound" severity="warn" icon="pi pi-search">
      {{ t('users.detail.notFound') }}
      <RouterLink :to="{ name: 'users' }">{{ t('users.detail.backToList') }}</RouterLink>
    </Message>

    <Message v-else-if="loadError" severity="error" role="alert">
      {{ t('users.detail.loadError') }} {{ loadError }}
    </Message>

    <template v-else-if="user">
      <DetailHeader :title="user.name" :subtitle="user.email">
        <template #media>
          <UserAvatar :name="user.name" size="xlarge" />
        </template>
        <template #meta>
          <RoleTag :role="user.role" />
          <StatusTag :active="user.is_active" />
          <span v-if="user.warehouse" class="meta-item">
            <i class="pi pi-building" aria-hidden="true" />
            {{ user.warehouse.name }}
          </span>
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
          <Tab v-if="showAssignments" value="assignments">
            <i class="pi pi-box" aria-hidden="true" />
            {{ t('users.detail.assignedArticles') }}
          </Tab>
        </TabList>
        <TabPanels>
          <TabPanel value="general">
            <SectionCard
              tone="blue"
              :title="editing ? t('users.form.editTitle') : t('common.detail.general')"
              :icon="editing ? 'pi pi-pencil' : 'pi pi-id-card'"
            >
              <UserForm
                v-if="editing"
                :user="user"
                :roles="roles"
                :warehouses="warehouses"
                @saved="onSaved"
                @cancel="setEditing(false)"
              />
              <DetailFields v-else :fields="fields">
                <template #role>
                  <RoleTag :role="user.role" />
                </template>
                <template #status>
                  <StatusTag :active="user.is_active" />
                </template>
              </DetailFields>
            </SectionCard>
          </TabPanel>
          <TabPanel v-if="showAssignments" value="assignments">
            <AssignmentsPanel :agent-id="user.id" />
          </TabPanel>
        </TabPanels>
      </Tabs>
    </template>

    <TemporaryPasswordDialog
      :password="actions.temporaryPassword.value"
      :email="actions.passwordOwner.value"
      @close="actions.closePassword"
    />
  </div>
</template>

<style scoped lang="scss">
.user-detail-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  max-width: 1100px;
}

.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.875rem;
  color: var(--p-text-muted-color);
}
</style>
