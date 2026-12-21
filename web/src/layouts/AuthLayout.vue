<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import ThemeControls from '@/shared/components/ThemeControls.vue'
import { APP_VERSION } from '@/app/version'

/** Layout delle pagine pubbliche (login): contenuto centrato, controlli del tema in alto. */
const { t } = useI18n()
</script>

<template>
  <div class="auth-layout">
    <header class="top">
      <ThemeControls />
    </header>
    <main class="content">
      <slot />
    </main>
    <footer class="footer">
      {{ t('common.footer') }} · {{ t('common.version', { version: APP_VERSION }) }}
    </footer>
  </div>
</template>

<style scoped lang="scss">
.auth-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;

  .top {
    display: flex;
    justify-content: flex-end;
    padding: 1.5rem 2rem;
  }

  .content {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
  }

  .footer {
    padding: 1.5rem;
    text-align: center;
    font-size: 0.8125rem;
    color: var(--p-text-muted-color);
  }
}
</style>
