<script setup lang="ts">
import { useI18n } from 'vue-i18n'

/**
 * Logo dell'applicazione: riquadro con l'iniziale nel colore principale e, opzionalmente, il nome.
 */
withDefaults(
  defineProps<{
    /** Dimensione: sm (barra superiore) o md (pagina di login). */
    size?: 'sm' | 'md'
    /** Mostra il nome accanto al riquadro. */
    showName?: boolean
  }>(),
  { size: 'sm', showName: true },
)

const { t } = useI18n()
</script>

<template>
  <span class="app-logo" :class="`app-logo--${size}`">
    <span class="mark" aria-hidden="true">M</span>
    <span v-if="showName" class="name">{{ t('common.appName') }}</span>
  </span>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;

.app-logo {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;

  .mark {
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    background: var(--p-primary-color);
    color: var(--p-primary-contrast-color);
  }

  .name {
    font-weight: 700;
  }

  &--sm {
    .mark {
      width: 32px;
      height: 32px;
      border-radius: $radius-sm;
    }

    .name {
      font-size: 1.125rem;
    }
  }

  &--md {
    .mark {
      width: 40px;
      height: 40px;
      border-radius: $radius-md;
      font-size: 1.125rem;
    }

    .name {
      font-size: 1.25rem;
    }
  }
}
</style>
