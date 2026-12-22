<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Tag from 'primevue/tag'

import { useQuantity } from '@/shared/composables/useQuantity'

/**
 * Quantità disponibile nell'unità dell'articolo; a zero (o meno) diventa l'etichetta
 * rossa "Esaurito", così gli articoli da riordinare si riconoscono a colpo d'occhio.
 */
const props = defineProps<{
  /** Disponibile come restituito dalle API ("12.500"). */
  value: string
  /** Decimali ammessi dall'unità di misura. */
  decimals: number
  /** Sigla dell'unità di misura. */
  unitCode: string
}>()

const { t } = useI18n()
const { formatQuantity } = useQuantity()

const outOfStock = computed(() => Number(props.value) <= 0)
</script>

<template>
  <Tag
    v-if="outOfStock"
    :value="t('stock.levels.outOfStock')"
    severity="danger"
    icon="pi pi-exclamation-circle"
    rounded
  />
  <strong v-else>{{ formatQuantity(value, decimals, unitCode) }}</strong>
</template>
