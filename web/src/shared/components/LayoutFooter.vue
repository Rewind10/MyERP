<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import { APP_VERSION } from '@/app/version'

/** Piè di pagina dei layout pubblici (accesso, tecnologie): nome della demo e versione. */
const { t } = useI18n()
</script>

<template>
  <footer class="layout-footer">
    {{ t('common.footer') }} · {{ t('common.version', { version: APP_VERSION }) }}
  </footer>
</template>

<style scoped lang="scss">
.layout-footer {
  padding: 1.5rem;
  text-align: center;
  font-size: 0.8125rem;
  color: var(--p-text-muted-color);
}
</style>
