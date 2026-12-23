<script setup lang="ts">
import { computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'

import { REPOSITORY_URL } from '../config'
import { ABOUT_SECTIONS, aboutRouteName } from '../sections'

/**
 * Pagina pubblica "Tecnologie e architettura": menu delle sezioni a sinistra e
 * sezione corrente a destra (rotta figlia).
 *
 * Sotto la sezione aperta il menu mostra l'indice dei suoi blocchi: un clic porta al
 * blocco nella pagina. Cambiando sezione la pagina torna in cima.
 */
const { t } = useI18n()
const route = useRoute()

const current = computed(() =>
  ABOUT_SECTIONS.find((section) => aboutRouteName(section.key) === route.name),
)

watch(
  () => route.name,
  () => window.scrollTo({ top: 0 }),
)

/** Porta al blocco indicato e lo rende il punto di partenza per la tastiera. */
function goToBlock(id: string): void {
  const element = document.getElementById(id)
  if (!element) return
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  element.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' })
  element.focus({ preventScroll: true })
}
</script>

<template>
  <div class="about-page">
    <nav class="app-card about-nav" :aria-label="t('about.navLabel')">
      <template v-for="section in ABOUT_SECTIONS" :key="section.key">
        <RouterLink
          :to="{ name: aboutRouteName(section.key) }"
          class="nav-item"
          active-class="active"
        >
          <i :class="section.icon" aria-hidden="true" />
          <span>{{ t(`about.sections.${section.key}`) }}</span>
        </RouterLink>
        <ul v-if="current?.key === section.key" class="toc">
          <li v-for="block in section.blocks" :key="block.id">
            <a :href="`#${block.id}`" @click.prevent="goToBlock(block.id)">
              {{ t(`about.${section.key}.${block.id}.nav`) }}
            </a>
          </li>
        </ul>
      </template>
      <a :href="REPOSITORY_URL" class="nav-item github" target="_blank" rel="noopener noreferrer">
        <i class="pi pi-github" aria-hidden="true" />
        <span>{{ t('about.github') }}</span>
        <i class="pi pi-external-link external" aria-hidden="true" />
      </a>
    </nav>

    <div class="about-content">
      <RouterView />
    </div>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.about-page {
  display: grid;
  grid-template-columns: 240px minmax(0, 1fr);
  gap: 1.5rem;
  width: 100%;
  max-width: 1280px;
  margin: 0 auto;
  align-items: start;
}

.about-nav {
  position: sticky;
  top: 1rem;
  padding: 0.625rem;
  display: flex;
  flex-direction: column;
  gap: 0.125rem;
  overflow: visible;

  .nav-item {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    min-height: 40px;
    padding: 0 0.75rem;
    border-radius: $radius-md;
    color: var(--p-text-color);
    font-weight: 500;
    font-size: 0.875rem;
    text-decoration: none;

    .pi {
      color: var(--p-text-muted-color);
    }

    &:hover {
      background: var(--p-content-hover-background);
      color: var(--app-heading);
    }

    &.active {
      font-weight: 600;
      background: var(--p-highlight-background);
      color: var(--p-highlight-color);

      .pi {
        color: inherit;
      }
    }

    @include focus-ring(-2px);
  }

  .toc {
    list-style: none;
    margin: 0.125rem 0 0.375rem 1.875rem;
    padding: 0 0 0 0.625rem;
    border-left: 1px solid var(--app-border);

    a {
      display: block;
      padding: 0.25rem 0.5rem;
      border-radius: $radius-sm;
      font-size: 0.8125rem;
      color: var(--p-text-muted-color);
      text-decoration: none;

      &:hover {
        color: var(--app-heading);
        background: var(--p-content-hover-background);
      }

      @include focus-ring(-2px);
    }
  }

  .github {
    margin-top: 0.375rem;
    border-top: 1px solid var(--app-border);
    border-radius: 0 0 $radius-md $radius-md;
    color: var(--p-text-muted-color);

    .external {
      margin-left: auto;
      font-size: 0.75rem;
    }
  }
}

.about-content {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;

  // I blocchi ricevono il focus da tastiera dall'indice: nessun contorno sul riquadro.
  :deep(.about-block:focus) {
    outline: none;
  }
}

@include mobile {
  .about-page {
    grid-template-columns: 1fr;
  }

  .about-nav {
    position: static;

    .toc {
      display: none;
    }
  }
}
</style>
