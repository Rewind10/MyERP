<script setup lang="ts">
import { computed } from 'vue'

import { useAboutContent } from '../composables/useAboutContent'
import { aboutSection, type AboutSectionKey } from '../sections'
import AboutText from './AboutText.vue'

/**
 * Intestazione di una sezione: icona, titolo, paragrafi introduttivi e tecnologie
 * coinvolte (about.<sezione>.intro e about.<sezione>.chips).
 */
const props = defineProps<{ section: AboutSectionKey }>()

const { t, list } = useAboutContent()
const config = computed(() => aboutSection(props.section))
const paragraphs = computed(() => list(`about.${props.section}.intro`))
const chips = computed(() => list(`about.${props.section}.chips`))
</script>

<template>
  <header class="app-card about-hero">
    <span
      class="app-icon-badge app-icon-badge--lg"
      :class="`app-tone-${config.tone}`"
      aria-hidden="true"
    >
      <i :class="config.icon" />
    </span>
    <div class="body">
      <h1>{{ t(`about.sections.${section}`) }}</h1>
      <AboutText v-for="(paragraph, index) in paragraphs" :key="index" tag="p" :text="paragraph" />
      <ul v-if="chips.length" class="chips">
        <li v-for="chip in chips" :key="chip">{{ chip }}</li>
      </ul>
    </div>
  </header>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.about-hero {
  padding: 1.75rem;
  display: flex;
  gap: 1.25rem;
  align-items: flex-start;

  h1 {
    margin: 0 0 0.75rem;
    font-size: 1.5rem;
    color: var(--app-heading);
  }

  p {
    margin: 0 0 0.75rem;
    line-height: 1.7;
  }

  .chips {
    list-style: none;
    margin: 1rem 0 0;
    padding: 0;
    display: flex;
    flex-wrap: wrap;
    gap: 0.375rem;

    li {
      padding: 0.1875rem 0.75rem;
      border-radius: 999px;
      background: var(--p-content-hover-background);
      color: var(--app-heading);
      font-size: 0.75rem;
      font-weight: 600;
    }
  }

  @include mobile {
    flex-direction: column;
    padding: 1.25rem;
  }
}
</style>
