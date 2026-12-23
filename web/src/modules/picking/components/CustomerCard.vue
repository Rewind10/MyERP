<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'

import { errorMessage } from '@/core/http/errorMessage'
import SectionCard from '@/shared/components/SectionCard.vue'
import { pickingApi } from '../api/pickingApi'
import type { PickingOrder } from '../types/picking'
import CustomerSelect from './CustomerSelect.vue'

/**
 * Cliente di destinazione del prelievo, con l'indirizzo di spedizione copiato nell'ordine.
 * Nella bozza (`editable`) il cliente si può cambiare: l'ordine aggiornato è emesso con
 * "updated". Dopo l'invio l'indirizzo resta quello copiato al momento dell'invio.
 */
const props = defineProps<{
  order: PickingOrder
  editable: boolean
}>()

const emit = defineEmits<{ updated: [order: PickingOrder] }>()

const { t, te } = useI18n()
const toast = useToast()

const customerId = ref<number | null>(props.order.customer.id)
const saving = ref(false)
watch(
  () => props.order.customer.id,
  (id) => (customerId.value = id),
)

async function save(): Promise<void> {
  if (customerId.value === null) return
  saving.value = true
  try {
    emit('updated', await pickingApi.update(props.order.id, { customer_id: customerId.value, notes: props.order.notes }))
    toast.add({ severity: 'success', summary: t('picking.customer.saved'), life: 3000 })
  } catch (e) {
    toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <SectionCard tone="teal" icon="pi pi-briefcase" :title="t('picking.fields.customer')">
    <div class="customer">
      <div class="app-cell-stack">
        <strong>{{ order.customer.business_name }}</strong>
        <span class="app-muted">{{ order.customer.address }}</span>
        <span class="app-muted">
          {{ order.customer.postal_code }} {{ order.customer.city }} ({{ order.customer.province }})
        </span>
      </div>
      <div v-if="editable" class="change">
        <CustomerSelect v-model="customerId" input-id="picking-customer" />
        <Button
          :label="t('picking.customer.change')"
          icon="pi pi-check"
          severity="secondary"
          :disabled="customerId === order.customer.id"
          :loading="saving"
          @click="save"
        />
      </div>
    </div>
  </SectionCard>
</template>

<style scoped lang="scss">
.customer {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
}

.change {
  display: flex;
  gap: 0.5rem;
  flex: 1 1 280px;
  max-width: 420px;
}
</style>
