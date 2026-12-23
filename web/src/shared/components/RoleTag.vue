<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Tag from 'primevue/tag'

import type { UserRole } from '@/modules/auth/types/auth'
import { ROLE_APPEARANCE } from '@/shared/roleAppearance'

/** Ruolo di un utente: etichetta con icona e colore propri di ogni ruolo (ROLE_APPEARANCE). */
defineProps<{
  role: UserRole
}>()

const { t } = useI18n()
</script>

<template>
  <Tag
    :value="t(`common.roles.${role}`)"
    :severity="ROLE_APPEARANCE[role].severity"
    :icon="ROLE_APPEARANCE[role].icon"
    rounded
  />
</template>
