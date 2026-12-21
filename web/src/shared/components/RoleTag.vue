<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Tag from 'primevue/tag'

import type { UserRole } from '@/modules/auth/types/auth'

/** Ruolo di un utente: etichetta con icona e colore propri di ogni ruolo. */
defineProps<{
  role: UserRole
}>()

const { t } = useI18n()

/** Aspetto di ogni ruolo (severity di PrimeVue e icona PrimeIcons). */
const appearance: Record<UserRole, { severity: string; icon: string }> = {
  su: { severity: 'contrast', icon: 'pi pi-shield' },
  admin: { severity: 'info', icon: 'pi pi-building-columns' },
  agent: { severity: 'success', icon: 'pi pi-briefcase' },
  operator: { severity: 'warn', icon: 'pi pi-box' },
}
</script>

<template>
  <Tag
    :value="t(`common.roles.${role}`)"
    :severity="appearance[role].severity"
    :icon="appearance[role].icon"
    rounded
  />
</template>
