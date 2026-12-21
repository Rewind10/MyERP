<script setup lang="ts">
import type { DetailField } from '@/shared/types/detail'

/**
 * Elenco di campi "etichetta: valore" di una pagina di dettaglio, su due colonne
 * (una sola su schermi stretti).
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
      <dt>{{ field.label }}</dt>
      <dd>
        <slot :name="field.key">
          <template v-if="field.value !== null && field.value !== undefined && field.value !== ''">
            {{ field.value }}
          </template>
          <span v-else class="empty">—</span>
        </slot>
      </dd>
    </div>
  </dl>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.detail-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.25rem 2rem;
  margin: 0;

  .field.wide {
    grid-column: 1 / -1;
  }

  dt {
    margin-bottom: 0.25rem;
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--p-text-muted-color);
  }

  dd {
    margin: 0;
    overflow-wrap: anywhere;
  }

  .empty {
    color: var(--p-text-muted-color);
  }

  @include mobile {
    grid-template-columns: 1fr;
  }
}
</style>
