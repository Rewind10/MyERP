<script setup lang="ts">
import type { DetailField } from '@/shared/types/detail'

/**
 * Elenco di campi "etichetta: valore" di una pagina di dettaglio, su due colonne
 * (una sola su schermi stretti): icona facoltativa in una piastrella grigia, etichetta
 * piccola e discreta, valore in evidenza.
 *
 * Il valore di un campo si può personalizzare con uno slot che ha il nome della
 * sua chiave (es. <template #role>…</template>); senza slot si mostra `value`,
 * o un trattino se è vuoto.
 */
defineProps<{
  fields: DetailField[]
}>()
</script>

<template>
  <dl class="detail-fields">
    <div v-for="field in fields" :key="field.key" class="field" :class="{ wide: field.wide }">
      <span
        v-if="field.icon"
        class="app-icon-badge app-icon-badge--sm app-tone-slate"
        aria-hidden="true"
      >
        <i :class="field.icon" />
      </span>
      <div class="text">
        <dt>{{ field.label }}</dt>
        <dd>
          <slot :name="field.key">
            <template
              v-if="field.value !== null && field.value !== undefined && field.value !== ''"
            >
              {{ field.value }}
            </template>
            <span v-else class="empty">—</span>
          </slot>
        </dd>
      </div>
    </div>
  </dl>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.detail-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.5rem 2rem;
  margin: 0;

  .field {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    min-width: 0;
  }

  .field.wide {
    grid-column: 1 / -1;
  }

  .text {
    min-width: 0;
  }

  dt {
    margin-bottom: 0.125rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--p-text-muted-color);
  }

  dd {
    margin: 0;
    font-size: 0.9375rem;
    font-weight: 600;
    color: var(--app-heading);
    overflow-wrap: anywhere;
  }

  .empty {
    font-weight: 400;
    color: var(--p-text-muted-color);
  }

  @include mobile {
    grid-template-columns: 1fr;
  }
}
</style>
