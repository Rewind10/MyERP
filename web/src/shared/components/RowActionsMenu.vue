<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type { MenuItem } from 'primevue/menuitem'
import Button from 'primevue/button'
import Menu from 'primevue/menu'

/**
 * Menu delle azioni di un elemento: pulsante con i tre pallini verticali che apre
 * un menu a comparsa. Usato in fondo alle righe delle tabelle e nell'intestazione
 * delle pagine di dettaglio.
 *
 * Le voci sono MenuItem di PrimeVue (label, icon, command, visible, separator…);
 * una voce con `danger: true` è mostrata in rosso (azioni come "Disattiva").
 * Il clic sul pulsante non si propaga: non apre il dettaglio della riga.
 */
defineProps<{
  /** Voci del menu (testi già tradotti). */
  items: MenuItem[]
  /** Testo accessibile del pulsante; predefinito "Altre azioni". */
  label?: string
}>()

const { t } = useI18n()
const menu = ref<InstanceType<typeof Menu> | null>(null)

function toggle(event: Event): void {
  event.stopPropagation()
  menu.value?.toggle(event)
}
</script>

<template>
  <Button
    icon="pi pi-ellipsis-v"
    :aria-label="label ?? t('common.actions.more')"
    aria-haspopup="true"
    severity="secondary"
    variant="outlined"
    size="small"
    class="row-actions-button"
    @click="toggle"
  />
  <Menu ref="menu" :model="items" popup>
    <template #item="{ item, props }">
      <a v-bind="props.action" class="row-actions-item" :class="{ danger: item.danger }">
        <i v-if="item.icon" :class="item.icon" aria-hidden="true" />
        <span>{{ item.label }}</span>
      </a>
    </template>
  </Menu>
</template>

<style scoped lang="scss">
// Pulsantino quadrato con bordo, come le azioni di riga della tabella.
.row-actions-button {
  width: 32px;
  height: 32px;
  padding: 0;
  border-color: var(--app-border);
  color: var(--p-text-muted-color);
}

.row-actions-item {
  display: flex;
  align-items: center;
  gap: 0.625rem;
  font-size: 0.875rem;

  .pi {
    width: 1rem;
    color: var(--p-text-muted-color);
  }

  &.danger,
  &.danger .pi {
    color: var(--p-red-500);
  }
}
</style>
