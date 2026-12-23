<script setup lang="ts">
import LayoutFooter from '@/shared/components/LayoutFooter.vue'
import ThemeControls from '@/shared/components/ThemeControls.vue'

/** Layout delle pagine di accesso (login, cambio password): contenuto centrato, controlli del tema in alto. */
</script>

<template>
  <div class="auth-layout">
    <header class="top">
      <ThemeControls />
    </header>
    <main class="content">
      <slot />
    </main>
    <LayoutFooter />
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
}
</style>
