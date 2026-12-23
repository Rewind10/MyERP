<script setup lang="ts">
/**
 * Riquadro che contiene uno schema SVG e ne definisce l'aspetto comune: riquadri dei
 * moduli, riquadro evidenziato, riquadro tratteggiato, testi secondari e frecce.
 * Le classi sono usate dagli schemi in components/diagrams.
 */
defineProps<{
  /** Descrizione dello schema per i lettori di schermo. */
  label: string
}>()
</script>

<template>
  <figure class="about-diagram" role="img" :aria-label="label">
    <slot />
  </figure>
</template>

<style lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.about-diagram {
  margin: 0;
  padding: 1rem;
  background: var(--p-content-hover-background);
  border: 1px solid var(--app-border);
  border-radius: $radius-md;
  overflow-x: auto;

  svg {
    display: block;
    width: 100%;
    height: auto;

    // Sul telefono lo schema mantiene una larghezza leggibile e si scorre in orizzontale.
    @include mobile {
      min-width: 600px;
    }
  }

  text {
    font-family: inherit;
    fill: var(--app-heading);
  }

  .title {
    font-size: 14px;
    font-weight: 700;
  }

  .sub {
    font-size: 11px;
    fill: var(--p-text-muted-color);
  }

  .node {
    fill: var(--app-surface);
    stroke: var(--app-border);
    stroke-width: 1.2;
  }

  .node-hi {
    fill: color-mix(in srgb, var(--p-primary-color) 10%, var(--app-surface));
    stroke: var(--p-primary-color);
    stroke-width: 1.4;
  }

  .node-dashed {
    fill: var(--app-surface);
    stroke: var(--p-text-muted-color);
    stroke-dasharray: 4 3;
  }

  .arrow {
    fill: none;
    stroke: var(--p-primary-color);
    stroke-width: 1.6;
  }

  .arrow-muted {
    fill: none;
    stroke: var(--p-text-muted-color);
    stroke-width: 1.4;
  }

  .arrow-head {
    fill: var(--p-primary-color);
  }
}
</style>
