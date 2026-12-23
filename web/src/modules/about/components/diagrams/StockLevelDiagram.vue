<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import AboutDiagram from '../AboutDiagram.vue'

/**
 * Dati e giacenze: le tre quantità di una riga di giacenza (giacenza, impegnato,
 * disponibile) e le due posizioni possibili (sede centrale, hub con agent).
 */
const { t } = useI18n()
const k = (key: string) => t(`about.data.model.diagram.${key}`)
</script>

<template>
  <AboutDiagram :label="t('about.data.model.title')">
    <div class="stock-diagram">
      <div class="bar">
        <div class="part reserved">
          <strong>{{ k('reserved') }}</strong>
          <span>{{ k('reservedSub') }}</span>
        </div>
        <div class="part available">
          <strong>{{ k('available') }}</strong>
          <span>{{ k('availableSub') }}</span>
        </div>
      </div>
      <div class="total">
        <strong>{{ k('onHand') }}</strong>
        <span>{{ k('onHandSub') }}</span>
      </div>
      <div class="locations">
        <div class="location">
          <i class="pi pi-building" aria-hidden="true" />
          <div>
            <strong>{{ k('headquarters') }}</strong>
            <span>{{ k('headquartersSub') }}</span>
          </div>
        </div>
        <div class="location">
          <i class="pi pi-warehouse" aria-hidden="true" />
          <div>
            <strong>{{ k('hub') }}</strong>
            <span>{{ k('hubSub') }}</span>
          </div>
        </div>
      </div>
    </div>
  </AboutDiagram>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.stock-diagram {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  font-size: 0.8125rem;

  strong {
    display: block;
    color: var(--app-heading);
  }

  span {
    color: var(--p-text-muted-color);
    font-size: 0.75rem;
  }
}

.bar {
  display: flex;
  border-radius: $radius-md;
  overflow: hidden;
  border: 1px solid var(--app-border);

  .part {
    padding: 0.875rem 1rem;
  }

  .reserved {
    flex: 3;
    background: color-mix(in srgb, var(--p-orange-500) 16%, var(--app-surface));
    border-right: 2px solid var(--p-orange-500);
  }

  .available {
    flex: 5;
    background: color-mix(in srgb, var(--p-green-500) 14%, var(--app-surface));
  }
}

.total {
  text-align: center;
  padding-top: 0.5rem;
  border-top: 2px solid var(--p-primary-color);
  position: relative;
}

.locations {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem;
  margin-top: 0.25rem;

  .location {
    display: flex;
    gap: 0.75rem;
    align-items: center;
    padding: 0.75rem 1rem;
    border: 1px solid var(--app-border);
    border-radius: $radius-md;
    background: var(--app-surface);

    .pi {
      color: var(--p-primary-color);
      font-size: 1.125rem;
    }
  }

  @include mobile {
    grid-template-columns: 1fr;
  }
}
</style>
