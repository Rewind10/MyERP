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
    <div v-for="section in sections" :key="section" class="section">
      <div class="title"><Skeleton width="10rem" height="1.1rem" /></div>
      <div v-for="row in rows" :key="row" class="row">
        <div class="info">
          <Skeleton width="45%" height="1rem" />
          <Skeleton width="70%" height="0.8rem" />
          <Skeleton width="30%" height="0.7rem" />
        </div>
        <Skeleton width="11rem" height="2.5rem" border-radius="8px" />
      </div>
    </div>
  </div>
</template>

<style scoped>
.skeleton-form {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.section {
  background: var(--app-surface);
  border: 1px solid var(--app-border);
  border-radius: 12px;
  overflow: hidden;
}

.title {
  padding: 1rem 1.5rem;
  border-bottom: 1px solid var(--app-border);
}

.row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 2rem;
  padding: 1.25rem 1.5rem;
}

.row + .row {
  border-top: 1px solid var(--app-border);
}

.info {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
</style>
