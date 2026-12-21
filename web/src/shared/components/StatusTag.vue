<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Tag from 'primevue/tag'

/** Stato attivo/disattivato di un elemento (utente, magazzino…). */
defineProps<{
  active: boolean
}>()

const { t } = useI18n()
</script>

<template>
  <Tag
    :value="active ? t('common.status.active') : t('common.status.inactive')"
    :severity="active ? 'success' : 'secondary'"
    :icon="active ? 'pi pi-check-circle' : 'pi pi-minus-circle'"
    rounded
  />
</template>
