<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'

/**
 * Descrizione del flusso delle notifiche previsto in produzione (ADR 0008, 0013), che nella
 * demo non è attivo: eventi di dominio dopo il commit, ascoltatori in coda idempotenti,
 * notifiche in-app ed email; cron con scheduler, worker della coda e job giornaliero delle
 * spedizioni non ricevute. Due schemi a passi e una breve spiegazione, testi nelle traduzioni.
 */
const visible = defineModel<boolean>('visible', { required: true })

const { t } = useI18n()

/** Passi dei due flussi, con l'icona di ciascuno (testi in notifications.flow.<flusso>.<passo>). */
const FLOWS = [
  {
    key: 'events',
    steps: [
      { key: 'transition', icon: 'pi pi-sync' },
      { key: 'event', icon: 'pi pi-bolt' },
      { key: 'listener', icon: 'pi pi-inbox' },
      { key: 'channels', icon: 'pi pi-bell' },
    ],
  },
  {
    key: 'schedule',
    steps: [
      { key: 'cron', icon: 'pi pi-clock' },
      { key: 'scheduler', icon: 'pi pi-calendar' },
      { key: 'worker', icon: 'pi pi-cog' },
      { key: 'alert', icon: 'pi pi-exclamation-triangle' },
    ],
  },
] as const
</script>

<template>
  <Dialog
    v-model:visible="visible"
    modal
    :header="t('notifications.flow.title')"
    :style="{ width: 'min(760px, 95vw)' }"
  >
    <div class="flow">
      <p class="app-muted intro">{{ t('notifications.flow.intro') }}</p>

      <section v-for="flow in FLOWS" :key="flow.key" class="block">
        <h3>{{ t(`notifications.flow.${flow.key}.title`) }}</h3>
        <ol class="steps">
          <li v-for="step in flow.steps" :key="step.key" class="step">
            <span class="app-icon-badge app-icon-badge--sm app-tone-blue" aria-hidden="true">
              <i :class="step.icon" />
            </span>
            <strong>{{ t(`notifications.flow.${flow.key}.${step.key}.title`) }}</strong>
            <span class="app-muted">{{ t(`notifications.flow.${flow.key}.${step.key}.text`) }}</span>
          </li>
        </ol>
      </section>

      <p class="app-muted footnote">{{ t('notifications.flow.footnote') }}</p>
    </div>
    <template #footer>
      <Button :label="t('notifications.flow.close')" severity="secondary" @click="visible = false" />
    </template>
  </Dialog>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.flow {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.intro,
.footnote {
  margin: 0;
  font-size: 0.875rem;
}

.block h3 {
  margin: 0 0 0.75rem;
  font-size: 0.9375rem;
}

.steps {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1.5rem;

  @include mobile {
    grid-template-columns: 1fr;
  }
}

.step {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 0.375rem;
  padding: 0.75rem;
  border: 1px solid var(--app-border);
  border-radius: 10px;
  font-size: 0.8125rem;

  // Freccia verso il passo successivo.
  &:not(:last-child)::after {
    content: '→';
    position: absolute;
    top: 50%;
    right: -1.15rem;
    transform: translateY(-50%);
    color: var(--p-text-muted-color);
    font-size: 1rem;

    @include mobile {
      content: '↓';
      top: auto;
      right: 50%;
      bottom: -1.35rem;
      transform: translateX(50%);
    }
  }
}
</style>
