<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import { DOCS_URL } from '../config'
import type { AboutSectionKey } from '../sections'

/** Rimando alla documentazione tecnica su GitHub, in fondo a ogni sezione. */
defineProps<{ section: AboutSectionKey }>()

const { t } = useI18n()
</script>

<template>
  <aside class="about-docs">
    <span><i class="pi pi-book" aria-hidden="true" /> {{ t(`about.${section}.docs`) }}</span>
    <a :href="DOCS_URL" target="_blank" rel="noopener noreferrer">
      {{ t('about.docsLink') }} <i class="pi pi-external-link" aria-hidden="true" />
    </a>
  </aside>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.about-docs {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 1.25rem;
  border: 1px dashed var(--app-border);
  border-radius: $radius-xl;
  font-size: 0.8125rem;
  color: var(--p-text-muted-color);

  a {
    white-space: nowrap;
    font-weight: 600;
    color: var(--p-primary-color);
    text-decoration: none;

    &:hover {
      text-decoration: underline;
    }

    @include focus-ring;
  }

  @include mobile {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
