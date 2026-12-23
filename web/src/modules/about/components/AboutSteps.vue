<script setup lang="ts">
import { computed } from 'vue'

import { useAboutContent } from '../composables/useAboutContent'
import AboutText from './AboutText.vue'

/**
 * Sequenza di passaggi numerati (percorso di una richiesta, sessione, rilascio…),
 * da <source> nelle traduzioni: un elenco di { title, text }.
 * Le icone sono indicate dal componente della sezione, nello stesso ordine.
 */
const props = defineProps<{
  source: string
  icons: string[]
}>()

const { records } = useAboutContent()
const steps = computed(() => records(props.source))
</script>

<template>
  <ol class="about-steps" :style="{ '--steps': steps.length }">
    <li v-for="(step, index) in steps" :key="index">
      <strong
        ><i :class="icons[index] ?? 'pi pi-circle'" aria-hidden="true" />{{ step.title }}</strong
      >
      <AboutText :text="step.text ?? ''" />
    </li>
  </ol>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.about-steps {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(var(--steps), minmax(0, 1fr));
  gap: 0.625rem;

  li {
    position: relative;
    padding: 0.75rem;
    border: 1px solid var(--app-border);
    border-radius: $radius-md;
    background: var(--p-content-hover-background);
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
    font-size: 0.78125rem;
    line-height: 1.45;
    color: var(--p-text-muted-color);

    &:not(:last-child)::after {
      content: '›';
      position: absolute;
      right: -0.5rem;
      top: 50%;
      transform: translateY(-50%);
      color: var(--p-text-muted-color);
      font-size: 1.125rem;
    }
  }

  strong {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    color: var(--app-heading);
    font-size: 0.8125rem;

    .pi {
      color: var(--p-primary-color);
    }
  }

  @media (max-width: 1100px) {
    grid-template-columns: repeat(2, minmax(0, 1fr));

    li::after {
      display: none;
    }
  }

  @include mobile {
    grid-template-columns: 1fr;
  }
}
</style>
