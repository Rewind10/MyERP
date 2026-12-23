<script setup lang="ts">
import { computed } from 'vue'

import { useAboutContent } from '../composables/useAboutContent'
import { aboutSection, type AboutSectionKey } from '../sections'
import AboutText from './AboutText.vue'

/**
 * Blocco di una sezione, con la stessa struttura per tutti:
 * - intestazione: icona ed etichetta breve (la stessa dell'indice) con il titolo sulla
 *   stessa riga, poi i paragrafi a tutta larghezza;
 * - contenuto specifico nello slot (codice, schema, tabella…), a tutta larghezza;
 * - punti chiave su due colonne, se presenti (about.<sezione>.<blocco>.points).
 *
 * L'id del blocco è l'ancora usata dall'indice del menu laterale.
 */
const props = defineProps<{
  section: AboutSectionKey
  block: string
}>()

const { t, list } = useAboutContent()

const config = computed(() => aboutSection(props.section))
const icon = computed(
  () => config.value.blocks.find((block) => block.id === props.block)?.icon ?? config.value.icon,
)
const base = computed(() => `about.${props.section}.${props.block}`)
const paragraphs = computed(() => list(`${base.value}.text`))
const points = computed(() => list(`${base.value}.points`))
</script>

<template>
  <section
    :id="block"
    class="app-card about-block"
    tabindex="-1"
    :aria-labelledby="`${block}-title`"
  >
    <header class="head">
      <div class="title-row">
        <span class="app-icon-badge" :class="`app-tone-${config.tone}`" aria-hidden="true">
          <i :class="icon" />
        </span>
        <div>
          <span class="eyebrow">{{ t(`${base}.nav`) }}</span>
          <h2 :id="`${block}-title`">{{ t(`${base}.title`) }}</h2>
        </div>
      </div>
      <AboutText v-for="(paragraph, index) in paragraphs" :key="index" tag="p" :text="paragraph" />
    </header>

    <slot />

    <ul v-if="points.length" class="points">
      <li v-for="(point, index) in points" :key="index">
        <i class="pi pi-check" aria-hidden="true" />
        <AboutText :text="point" />
      </li>
    </ul>
  </section>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.about-block {
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  scroll-margin-top: 1rem;
  overflow: visible;

  // Intestazione: icona e titolo sulla stessa riga, ben visibili; i paragrafi sotto,
  // allineati al bordo del riquadro come il resto del contenuto.
  .head {
    display: flex;
    flex-direction: column;
    gap: 0.625rem;
  }

  .title-row {
    display: flex;
    align-items: center;
    gap: 0.875rem;
    padding-bottom: 0.875rem;
    margin-bottom: 0.25rem;
    border-bottom: 1px solid var(--app-border);
  }

  .eyebrow {
    display: block;
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--p-primary-color);
  }

  h2 {
    margin: 0.125rem 0 0;
    font-size: 1.375rem;
    line-height: 1.3;
    color: var(--app-heading);
  }

  p {
    margin: 0;
    line-height: 1.7;
  }

  .points {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.875rem 1.75rem;

    li {
      display: flex;
      gap: 0.625rem;
      line-height: 1.6;
      font-size: 0.875rem;
    }

    .pi {
      margin-top: 0.3125rem;
      color: var(--p-primary-color);
      font-size: 0.75rem;
    }
  }

  @include mobile {
    padding: 1.125rem;

    .points {
      grid-template-columns: 1fr;
    }
  }
}
</style>
