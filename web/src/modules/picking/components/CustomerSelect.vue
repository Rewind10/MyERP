<script setup lang="ts">
import { computed, onMounted, shallowRef } from 'vue'
import { useI18n } from 'vue-i18n'
import Select from 'primevue/select'

import { allItems } from '@/core/http/resourceApi'
import { customersApi } from '@/modules/customers/api/customersApi'
import type { Customer } from '@/modules/customers/types/customers'

/**
 * Scelta del cliente di destinazione di un prelievo, tra i clienti attivi dell'agent
 * (il back-end restituisce all'agent solo i propri). Ogni opzione mostra la ragione
 * sociale e la città.
 */
defineProps<{
  inputId: string
  invalid?: boolean
}>()

const model = defineModel<number | null>({ required: true })

const { t } = useI18n()
const customers = shallowRef<Customer[]>([])

const options = computed(() =>
  customers.value.map((c) => ({ label: `${c.business_name} · ${c.city}`, value: c.id })),
)

onMounted(async () => {
  customers.value = (await customersApi.list(allItems('business_name', { is_active: '1' }))).data
})
</script>

<template>
  <Select
    v-model="model"
    :input-id="inputId"
    :options="options"
    option-label="label"
    option-value="value"
    :placeholder="t('picking.customer.placeholder')"
    :empty-message="t('picking.customer.none')"
    :invalid="invalid"
    filter
    fluid
  />
</template>
