<script setup lang="ts">
import { computed } from 'vue'

/**
 * Testo con una formattazione minima, scritta nelle traduzioni:
 * **grassetto** e `codice` (nomi di file, classi, parametri).
 *
 * Il testo viene diviso in parti e disegnato con normali elementi Vue, senza v-html:
 * nessun HTML viene interpretato, anche se presente nel testo.
 */
const props = withDefaults(
  defineProps<{
    text: string
    /** Elemento che contiene il testo (p per i paragrafi, span altrimenti). */
    tag?: string
  }>(),
  { tag: 'span' },
)

interface Part {
  kind: 'text' | 'strong' | 'code'
  value: string
}

const parts = computed<Part[]>(() =>
  props.text
    .split(/(\*\*[^*]+\*\*|`[^`]+`)/)
    .filter((part) => part !== '')
    .map((part) => {
      if (part.startsWith('**') && part.endsWith('**')) {
        return { kind: 'strong', value: part.slice(2, -2) }
      }
      if (part.startsWith('`') && part.endsWith('`')) {
        return { kind: 'code', value: part.slice(1, -1) }
      }
      return { kind: 'text', value: part }
    }),
)
</script>

<template>
  <component :is="tag">
    <template v-for="(part, index) in parts" :key="index">
      <strong v-if="part.kind === 'strong'">{{ part.value }}</strong>
      <code v-else-if="part.kind === 'code'" class="app-code about-inline-code">{{
        part.value
      }}</code>
      <template v-else>{{ part.value }}</template>
    </template>
  </component>
</template>

<style scoped lang="scss">
.about-inline-code {
  white-space: normal;
  overflow-wrap: anywhere;
  color: var(--app-heading);
}

strong {
  color: var(--app-heading);
}
</style>
