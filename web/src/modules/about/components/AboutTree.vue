<script setup lang="ts">
import { computed } from 'vue'

import { useAboutContent } from '../composables/useAboutContent'
import AboutText from './AboutText.vue'

/**
 * Struttura di cartelle e file con la descrizione di ciascuno, su due colonne.
 *
 * Le righe arrivano dalle traduzioni (<source>.rows): { group } apre un gruppo,
 * { path, text } è una voce. Ogni coppia di spazi iniziali nel percorso è un livello
 * di rientro; un percorso che termina con "/" è una cartella.
 */
const props = defineProps<{ source: string }>()

const { records } = useAboutContent()

interface TreeRow {
  group?: string
  path: string
  text: string
  level: number
  folder: boolean
}

const rows = computed<TreeRow[]>(() =>
  records(`${props.source}.rows`).map((row) => {
    const raw = row.path ?? ''
    const path = raw.trimStart()
    return {
      group: row.group,
      path,
      text: row.text ?? '',
      level: (raw.length - path.length) / 2,
      folder: path.endsWith('/'),
    }
  }),
)
</script>

<template>
  <div class="about-tree">
    <template v-for="(row, index) in rows" :key="index">
      <div v-if="row.group" class="group">{{ row.group }}</div>
      <template v-else>
        <div class="path" :style="{ paddingLeft: `${0.875 + row.level * 1.25}rem` }">
          <i :class="row.folder ? 'pi pi-folder' : 'pi pi-file'" aria-hidden="true" />
          <span>{{ row.path }}</span>
        </div>
        <AboutText class="text" tag="div" :text="row.text" />
      </template>
    </template>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.about-tree {
  display: grid;
  grid-template-columns: minmax(16rem, max-content) minmax(0, 1fr);
  border: 1px solid var(--app-border);
  border-radius: $radius-md;
  overflow: hidden;
  font-size: 0.8125rem;

  > * {
    padding: 0.5rem 0.875rem;
    border-bottom: 1px solid var(--app-border);
  }

  > :nth-last-child(-n + 2) {
    border-bottom: 0;
  }

  .group {
    grid-column: 1 / -1;
    background: color-mix(in srgb, var(--p-primary-color) 8%, var(--app-surface));
    color: var(--p-primary-color);
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
  }

  .path {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    background: var(--p-content-hover-background);
    color: var(--app-heading);
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.78125rem;

    .pi-folder {
      color: var(--p-yellow-500);
    }

    .pi-file {
      color: var(--p-text-muted-color);
    }
  }

  .text {
    line-height: 1.5;
  }

  @include mobile {
    grid-template-columns: 1fr;

    .path {
      border-bottom: 0;
    }
  }
}
</style>
