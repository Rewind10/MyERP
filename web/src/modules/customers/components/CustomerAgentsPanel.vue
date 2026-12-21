<script setup lang="ts">
import { computed, ref, shallowRef } from 'vue'
import { useI18n } from 'vue-i18n'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import Message from 'primevue/message'
import Select from 'primevue/select'

import { errorMessage } from '@/core/http/errorMessage'
import { allItems } from '@/core/http/resourceApi'
import type { User } from '@/modules/auth/types/auth'
import { usersApi } from '@/modules/users/api/usersApi'
import SectionCard from '@/shared/components/SectionCard.vue'
import StatusTag from '@/shared/components/StatusTag.vue'
import UserAvatar from '@/shared/components/UserAvatar.vue'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { customersApi } from '../api/customersApi'
import type { Customer, CustomerAgent } from '../types/customers'

/**
 * Agent associati a un customer (solo admin), con il loro magazzino.
 *
 * - "Associa un agent" apre una finestra con gli agent attivi non ancora associati.
 * - Ogni agent si può rimuovere, con conferma; il customer può restare senza agent,
 *   e in quel caso un messaggio invita a riassegnarlo.
 * Gli agent di un customer sono pochi: l'elenco arriva già con il dettaglio, senza paginazione.
 * Emette "updated" con il customer aggiornato dopo ogni modifica.
 */
const props = defineProps<{
  customer: Customer
}>()

const emit = defineEmits<{ updated: [customer: Customer] }>()

const { t, te } = useI18n()
const toast = useToast()
const confirm = useConfirm()
const { errors, clear, apply } = useFormErrors()

const agents = computed<CustomerAgent[]>(() => props.customer.agents ?? [])

const dialogVisible = ref(false)
const selectedAgentId = ref<number | null>(null)
const saving = ref(false)
const dialogError = ref<string | null>(null)
const available = shallowRef<User[]>([])

/** Agent attivi non ancora associati, con il loro magazzino. */
const agentOptions = computed(() => {
  const associated = new Set(agents.value.map((a) => a.id))
  return available.value
    .filter((a) => !associated.has(a.id))
    .map((a) => ({
      label: a.warehouse?.name ? `${a.name} · ${a.warehouse.name}` : a.name,
      value: a.id,
    }))
})

/** Apre la finestra e carica gli agent attivi. */
async function openDialog(): Promise<void> {
  selectedAgentId.value = null
  dialogError.value = null
  clear()
  dialogVisible.value = true
  try {
    available.value = (
      await usersApi.list(allItems('name', { role: 'agent', is_active: '1' }))
    ).data
  } catch (e) {
    dialogError.value = errorMessage(e, t, te)
  }
}

async function attach(): Promise<void> {
  clear()
  if (selectedAgentId.value === null) {
    errors.agent_id = t('common.form.required')
    return
  }
  saving.value = true
  try {
    emit('updated', await customersApi.attachAgent(props.customer.id, selectedAgentId.value))
    toast.add({ severity: 'success', summary: t('customers.agents.attached'), life: 3000 })
    dialogVisible.value = false
  } catch (e) {
    if (!apply(e)) {
      dialogError.value = errorMessage(e, t, te)
    }
  } finally {
    saving.value = false
  }
}

/** Rimuove un agent dopo conferma, poi ricarica il customer. */
function detach(agent: CustomerAgent): void {
  confirm.require({
    header: t('customers.agents.confirmDetach.title'),
    message: t('customers.agents.confirmDetach.message', {
      agent: agent.name,
      customer: props.customer.business_name,
    }),
    icon: 'pi pi-exclamation-triangle',
    acceptProps: { label: t('customers.agents.detach'), severity: 'danger' },
    rejectProps: { label: t('common.actions.cancel'), severity: 'secondary', variant: 'outlined' },
    accept: async () => {
      try {
        await customersApi.detachAgent(props.customer.id, agent.id)
        emit('updated', await customersApi.get(props.customer.id))
        toast.add({ severity: 'success', summary: t('customers.agents.detached'), life: 3000 })
      } catch (e) {
        toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
      }
    },
  })
}
</script>

<template>
  <SectionCard tone="green" :title="t('customers.agents.title')" icon="pi pi-users" flush>
    <div class="toolbar">
      <p class="app-muted">{{ t('customers.agents.intro') }}</p>
      <Button :label="t('customers.agents.attach')" icon="pi pi-plus" @click="openDialog" />
    </div>

    <Message
      v-if="agents.length === 0"
      severity="warn"
      icon="pi pi-exclamation-circle"
      class="empty"
    >
      {{ t('customers.agents.none') }}
    </Message>

    <ul v-else class="app-divided agents">
      <li v-for="agent in agents" :key="agent.id" class="agent">
        <UserAvatar :name="agent.name" />
        <div class="app-cell-stack info">
          <RouterLink :to="{ name: 'user-detail', params: { id: agent.id } }" class="app-row-link">
            {{ agent.name }}
          </RouterLink>
          <span v-if="agent.warehouse" class="app-muted">
            <i class="pi pi-building" aria-hidden="true" /> {{ agent.warehouse.name }}
          </span>
        </div>
        <StatusTag :active="agent.is_active" />
        <Button
          v-tooltip.top="t('customers.agents.detach')"
          icon="pi pi-times"
          :aria-label="t('customers.agents.detach')"
          severity="danger"
          variant="text"
          rounded
          @click="detach(agent)"
        />
      </li>
    </ul>
  </SectionCard>

  <Dialog
    v-model:visible="dialogVisible"
    modal
    :header="t('customers.agents.attachTitle')"
    :style="{ width: 'min(480px, 95vw)' }"
  >
    <form id="customer-agent-form" class="app-dialog-form" novalidate @submit.prevent="attach">
      <Message v-if="dialogError" severity="error" role="alert">{{ dialogError }}</Message>
      <FormField
        :label="t('customers.fields.agent')"
        input-id="customer-agent"
        :error="errors.agent_id"
        required
      >
        <Select
          v-model="selectedAgentId"
          input-id="customer-agent"
          :options="agentOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('customers.agents.agentPlaceholder')"
          :invalid="!!errors.agent_id"
          filter
          fluid
        />
      </FormField>
    </form>
    <template #footer>
      <Button
        :label="t('common.actions.cancel')"
        severity="secondary"
        variant="outlined"
        @click="dialogVisible = false"
      />
      <Button
        type="submit"
        form="customer-agent-form"
        :label="t('customers.agents.attach')"
        icon="pi pi-check"
        :loading="saving"
      />
    </template>
  </Dialog>
</template>

<style scoped lang="scss">
.toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 1rem 1.5rem;
  border-bottom: 1px solid var(--app-border);
}

.empty {
  margin: 1rem 1.5rem;
}

.agents {
  margin: 0;
  padding: 0;
  list-style: none;
}

.agent {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.875rem 1.5rem;

  .info {
    flex: 1;
  }
}
</style>
