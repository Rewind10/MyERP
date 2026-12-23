<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import OverlayBadge from 'primevue/overlaybadge'
import Popover from 'primevue/popover'

import { useAuthStore } from '@/modules/auth/stores/authStore'
import { useNotificationsStore, type DemoNotification } from '../stores/notificationsStore'
import ProductionFlowDialog from './ProductionFlowDialog.vue'

/**
 * Campanella delle notifiche nella barra in alto: numero delle non lette e pannello con le
 * ultime notifiche (dimostrative, ricavate dagli ordini: notificationsStore). Il clic su
 * una notifica la segna come letta e apre l'ordine.
 *
 * In cima al pannello un riquadro spiega che le notifiche sono dimostrative e apre la
 * descrizione del flusso previsto in produzione. Il conteggio si aggiorna ogni minuto.
 */
const { t, d } = useI18n()
const router = useRouter()
const auth = useAuthStore()
const notifications = useNotificationsStore()

/** Intervallo di aggiornamento (millisecondi). */
const REFRESH_INTERVAL = 60_000

const panel = ref<InstanceType<typeof Popover> | null>(null)
const flowDialog = ref(false)
let timer: ReturnType<typeof setInterval> | undefined

function refresh(): void {
  if (auth.user) notifications.refresh(auth.user)
}

onMounted(() => {
  refresh()
  timer = setInterval(refresh, REFRESH_INTERVAL)
})

onBeforeUnmount(() => clearInterval(timer))

function toggle(event: Event): void {
  panel.value?.toggle(event)
}

async function open(item: DemoNotification): Promise<void> {
  notifications.markRead([item.key])
  panel.value?.hide()
  await router.push(item.to)
}

function showFlow(): void {
  panel.value?.hide()
  flowDialog.value = true
}
</script>

<template>
  <OverlayBadge
    v-if="notifications.unreadCount > 0"
    :value="notifications.unreadCount > 9 ? '9+' : notifications.unreadCount"
    severity="danger"
    size="small"
  >
    <button
      v-tooltip.bottom="t('notifications.title')"
      type="button"
      class="app-icon-button"
      :aria-label="t('notifications.unreadLabel', { count: notifications.unreadCount })"
      aria-haspopup="true"
      @click="toggle"
    >
      <i class="pi pi-bell" aria-hidden="true" />
    </button>
  </OverlayBadge>
  <button
    v-else
    v-tooltip.bottom="t('notifications.title')"
    type="button"
    class="app-icon-button"
    :aria-label="t('notifications.title')"
    aria-haspopup="true"
    @click="toggle"
  >
    <i class="pi pi-bell" aria-hidden="true" />
  </button>

  <Popover ref="panel" class="notifications-panel">
    <div class="panel">
      <header class="head">
        <strong>{{ t('notifications.title') }}</strong>
        <button
          v-if="notifications.unreadCount > 0"
          type="button"
          class="link"
          @click="notifications.markRead()"
        >
          {{ t('notifications.markAllRead') }}
        </button>
      </header>

      <div class="demo">
        <i class="pi pi-info-circle" aria-hidden="true" />
        <div>
          <span>{{ t('notifications.demo.notice') }}</span>
          <button type="button" class="link" @click="showFlow">{{ t('notifications.demo.link') }}</button>
        </div>
      </div>

      <ul v-if="notifications.items.length" class="list">
        <li v-for="item in notifications.items" :key="item.key">
          <button type="button" class="item" :class="{ unread: !notifications.isRead(item) }" @click="open(item)">
            <span
              class="app-icon-badge app-icon-badge--sm"
              :class="item.type === 'replenishment' ? 'app-tone-orange' : 'app-tone-teal'"
              aria-hidden="true"
            >
              <i :class="item.type === 'replenishment' ? 'pi pi-truck' : 'pi pi-send'" />
            </span>
            <span class="text">
              <span class="message">{{ t(item.message, item.params) }}</span>
              <span v-if="item.date" class="app-muted date">{{ d(new Date(item.date), 'long') }}</span>
            </span>
            <span v-if="!notifications.isRead(item)" class="dot" :aria-label="t('notifications.unread')" />
          </button>
        </li>
      </ul>
      <p v-else class="app-muted empty">{{ t('notifications.empty') }}</p>
    </div>
  </Popover>

  <ProductionFlowDialog v-model:visible="flowDialog" />
</template>

<style scoped lang="scss">
.panel {
  width: min(380px, 85vw);
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.head {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.link {
  padding: 0;
  border: 0;
  background: none;
  color: var(--p-primary-color);
  font: inherit;
  font-size: 0.8125rem;
  font-weight: 600;
  cursor: pointer;

  &:hover {
    text-decoration: underline;
  }
}

.demo {
  display: flex;
  gap: 0.625rem;
  padding: 0.625rem 0.75rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--p-primary-color) 10%, transparent);
  font-size: 0.8125rem;

  .pi {
    margin-top: 0.125rem;
    color: var(--p-primary-color);
  }

  .link {
    display: block;
    margin-top: 0.25rem;
  }
}

.list {
  list-style: none;
  margin: 0;
  padding: 0;
  max-height: 360px;
  overflow-y: auto;
}

.item {
  width: 100%;
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 0.625rem 0.5rem;
  border: 0;
  border-radius: 8px;
  background: none;
  color: inherit;
  font: inherit;
  text-align: left;
  cursor: pointer;

  &:hover {
    background: color-mix(in srgb, var(--p-text-muted-color) 8%, transparent);
  }

  &.unread .message {
    font-weight: 600;
  }
}

.text {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 0.125rem;
}

.message {
  font-size: 0.875rem;
}

.date {
  font-size: 0.75rem;
}

.dot {
  flex-shrink: 0;
  width: 8px;
  height: 8px;
  margin-top: 0.4rem;
  border-radius: 50%;
  background: var(--p-primary-color);
}

.empty {
  margin: 0;
  font-size: 0.875rem;
}
</style>
