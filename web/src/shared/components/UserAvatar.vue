<script setup lang="ts">
import { computed } from 'vue'
import Avatar from 'primevue/avatar'

import { initials } from '@/shared/utils'

/**
 * Avatar circolare con le iniziali dell'utente, nel colore principale del tema.
 */
const props = withDefaults(
  defineProps<{
    /** Nome da cui ricavare le iniziali. */
    name: string
    /** Dimensione dell'avatar di PrimeVue. */
    size?: 'normal' | 'large' | 'xlarge'
  }>(),
  { size: 'normal' },
)

const label = computed(() => initials(props.name))
</script>

<template>
  <Avatar :label="label" :size="size" shape="circle" class="user-avatar" />
</template>

<style scoped lang="scss">
.user-avatar {
  background: var(--p-primary-color);
  color: var(--p-primary-contrast-color);
  font-weight: 600;
}
</style>
