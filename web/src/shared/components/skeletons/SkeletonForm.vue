<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Skeleton from 'primevue/skeleton'

/**
 * Sagoma di caricamento di un modulo a sezioni (es. pagina Impostazioni):
 * per ogni sezione un titolo e una serie di righe "etichetta e descrizione + campo".
 *
 * Mostrata al posto del contenuto durante il primo caricamento della pagina.
 */
withDefaults(
  defineProps<{
    /** Numero di sezioni. */
    sections?: number
    /** Righe per sezione. */
    rows?: number
  }>(),
  { sections: 2, rows: 3 },
)

const { t } = useI18n()
</script>

<template>
  <div class="skeleton-form" role="status" :aria-label="t('common.loading')">
    <div v-for="section in sections" :key="section" class="app-card">
      <div class="title"><Skeleton width="10rem" height="1.1rem" /></div>
      <div class="app-divided">
        <div v-for="row in rows" :key="row" class="row">
          <Skeleton shape="square" size="40px" border-radius="10px" />
          <div class="info">
            <Skeleton width="45%" height="1rem" />
            <Skeleton width="70%" height="0.8rem" />
            <Skeleton width="30%" height="0.7rem" />
          </div>
          <Skeleton width="11rem" height="2.5rem" border-radius="8px" />
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped lang="scss">
.skeleton-form {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;

  .title {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--app-border);
  }

  .row {
    display: flex;
    align-items: center;
    gap: 1rem 2rem;
    padding: 1.25rem 1.5rem;
  }

  .info {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }
}
</style>
