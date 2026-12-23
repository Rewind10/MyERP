<script setup lang="ts">
import { computed } from 'vue'
import Tag from 'primevue/tag'

import { useAboutContent } from '../../composables/useAboutContent'
import AboutText from '../AboutText.vue'

/**
 * Front-end: riproduzione statica di un elenco con i filtri nell'indirizzo,
 * per mostrare a colpo d'occhio il legame tra URL, filtri e righe.
 * L'indirizzo (con i filtri in grassetto) usa i parametri reali dell'elenco delle giacenze.
 */
const { t, records } = useAboutContent()
const k = (key: string) => t(`about.frontend.lists.mock.${key}`)
const rows = computed(() => records('about.frontend.lists.mock.rows'))
</script>

<template>
  <div class="list-mock" aria-hidden="true">
    <AboutText class="url" tag="div" :text="k('url')" />
    <div class="filters">
      <span class="search"><i class="pi pi-search" /> {{ k('search') }}</span>
      <span class="filter">{{ k('location') }}</span>
      <span class="filter"><i class="pi pi-exclamation-circle" /> {{ k('outOfStock') }}</span>
    </div>
    <div class="row head">
      <span>{{ k('article') }}</span>
      <span>{{ k('position') }}</span>
      <span>{{ k('available') }}</span>
      <span>{{ k('status') }}</span>
    </div>
    <div v-for="row in rows" :key="row.code" class="row">
      <span
        ><b>{{ row.code }}</b> {{ row.name }}</span
      >
      <span>{{ k('location') }}</span>
      <span>{{ row.quantity }}</span>
      <span><Tag :value="k('empty')" severity="warn" rounded /></span>
    </div>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.list-mock {
  border: 1px solid var(--app-border);
  border-radius: $radius-md;
  overflow: hidden;
  font-size: 0.8125rem;
  background: var(--app-surface);

  .url {
    padding: 0.5rem 0.875rem;
    background: var(--p-content-hover-background);
    border-bottom: 1px solid var(--app-border);
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.75rem;
    color: var(--p-text-muted-color);
    overflow-wrap: anywhere;

    :deep(strong) {
      font-weight: 500;
      color: var(--p-primary-color);
    }
  }

  .filters {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    padding: 0.625rem 0.875rem;
    border-bottom: 1px solid var(--app-border);

    .search {
      flex: 1;
      min-width: 12rem;
      padding: 0.375rem 0.625rem;
      border: 1px solid var(--app-border);
      border-radius: $radius-sm;
      color: var(--p-text-muted-color);
    }

    .filter {
      padding: 0.375rem 0.625rem;
      border: 1px solid var(--p-primary-color);
      border-radius: $radius-sm;
      color: var(--p-primary-color);
      font-weight: 600;
    }
  }

  .row {
    display: grid;
    grid-template-columns: 2fr 1.2fr 1fr 0.8fr;
    gap: 0.5rem;
    align-items: center;
    padding: 0.5rem 0.875rem;
    border-bottom: 1px solid var(--app-border);

    &:last-child {
      border-bottom: 0;
    }

    &.head {
      color: var(--p-text-muted-color);
      font-size: 0.75rem;
      font-weight: 600;
    }
  }

  @include mobile {
    .row {
      grid-template-columns: 1fr 1fr;
    }
  }
}
</style>
