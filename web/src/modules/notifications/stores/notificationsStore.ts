import { computed, ref, shallowRef } from 'vue'
import { defineStore } from 'pinia'
import type { RouteLocationRaw } from 'vue-router'

import type { UserRole } from '@/modules/auth/types/auth'
import { pickingApi } from '@/modules/picking/api/pickingApi'
import type { PickingOrder } from '@/modules/picking/types/picking'
import { replenishmentApi } from '@/modules/replenishment/api/replenishmentApi'
import type { ReplenishmentOrder } from '@/modules/replenishment/types/replenishment'

/** Notifica mostrata nella campanella. */
export interface DemoNotification {
  /** Chiave stabile: tipo di ordine, ordine e stato ("replenishment:12:shipped"). */
  key: string
  type: 'replenishment' | 'picking'
  /** Chiave di traduzione del testo e suoi parametri. */
  message: string
  params: Record<string, string>
  /** Data dell'ultima modifica dell'ordine (ISO 8601). */
  date: string
  to: RouteLocationRaw
}

/** Ordini recenti considerati per tipo. */
const RECENT_ORDERS = 15

/** Notifiche lette conservate al massimo nel browser. */
const MAX_READ_KEYS = 300

/**
 * Stati che generano una notifica per ruolo e tipo di ordine: gli stessi destinatari
 * previsti per le notifiche reali (docs/analisi/requisiti-funzionali.md).
 */
const RELEVANT: Record<UserRole, { replenishment: string[]; picking: string[] }> = {
  admin: { replenishment: ['submitted', 'received'], picking: [] },
  agent: {
    replenishment: ['accepted', 'rejected', 'shipped', 'received'],
    picking: ['in_preparation', 'prepared', 'shipped', 'rejected'],
  },
  operator: { replenishment: ['shipped'], picking: ['submitted'] },
  su: { replenishment: [], picking: [] },
}

/** Chiave del browser con le notifiche lette dall'utente. */
function storageKey(userId: number): string {
  return `myerp.notifications.read.${userId}`
}

/** Notifiche lette, dal browser (vuoto se non disponibile). */
function loadRead(userId: number): string[] {
  try {
    const value: unknown = JSON.parse(localStorage.getItem(storageKey(userId)) ?? '[]')
    return Array.isArray(value) ? value.filter((key): key is string => typeof key === 'string') : []
  } catch {
    return []
  }
}

/**
 * Notifiche dimostrative della campanella.
 *
 * Nella demo le notifiche non sono generate dal back-end: si ricavano dagli ordini reali
 * visibili all'utente (stato attuale e data dell'ultima modifica), con gli stessi
 * destinatari previsti per le notifiche vere. Restano quindi coerenti con i dati e con le
 * azioni fatte nella demo. Lo stato "letta" resta nel browser (localStorage).
 *
 * In produzione le notifiche nascerebbero dagli eventi di dominio, con ascoltatori in coda
 * ed email (ADR 0008, 0013): lo descrive la finestra "Come funzionerebbe in produzione".
 */
export const useNotificationsStore = defineStore('notifications', () => {
  const items = shallowRef<DemoNotification[]>([])
  const readKeys = ref<string[]>([])
  const loading = ref(false)
  let userId = 0

  const unreadCount = computed(() => items.value.filter((item) => !readKeys.value.includes(item.key)).length)

  /** Indica se la notifica è già stata letta. */
  function isRead(item: DemoNotification): boolean {
    return readKeys.value.includes(item.key)
  }

  /** Ricarica le notifiche dell'utente dagli ordini recenti. */
  async function refresh(user: { id: number; role: UserRole }): Promise<void> {
    if (userId !== user.id) {
      userId = user.id
      readKeys.value = loadRead(user.id)
    }
    const relevant = RELEVANT[user.role]
    if (relevant.replenishment.length === 0 && relevant.picking.length === 0) {
      items.value = []
      return
    }

    loading.value = true
    try {
      const query = { page: 1, perPage: RECENT_ORDERS, sort: '-updated_at', filters: {} }
      const [replenishments, pickings] = await Promise.all([
        relevant.replenishment.length > 0
          ? replenishmentApi.list({ ...query, filters: { status: relevant.replenishment.join(',') } })
          : null,
        relevant.picking.length > 0
          ? pickingApi.list({ ...query, filters: { status: relevant.picking.join(',') } })
          : null,
      ])
      items.value = [
        ...(replenishments?.data ?? []).map(fromReplenishment),
        ...(pickings?.data ?? []).map(fromPicking),
      ].sort((a, b) => b.date.localeCompare(a.date))
    } catch {
      // Le notifiche sono un complemento: un errore non deve disturbare la pagina.
    } finally {
      loading.value = false
    }
  }

  /** Segna come lette le notifiche indicate (tutte se non indicate). */
  function markRead(keys: string[] = items.value.map((item) => item.key)): void {
    readKeys.value = [...new Set([...keys, ...readKeys.value])].slice(0, MAX_READ_KEYS)
    try {
      localStorage.setItem(storageKey(userId), JSON.stringify(readKeys.value))
    } catch {
      // Browser senza localStorage: lo stato resta per la sessione.
    }
  }

  return { items, loading, unreadCount, isRead, refresh, markRead }
})

/** Notifica di un ordine di rifornimento. */
function fromReplenishment(order: ReplenishmentOrder): DemoNotification {
  return {
    key: `replenishment:${order.id}:${order.status}`,
    type: 'replenishment',
    message: `notifications.messages.replenishment.${order.status}`,
    params: {
      number: order.number ?? '',
      agent: order.agent.name ?? '',
      warehouse: order.warehouse.name ?? '',
    },
    date: order.updated_at ?? '',
    to: { name: 'replenishment-order-detail', params: { id: order.id } },
  }
}

/** Notifica di un ordine di prelievo. */
function fromPicking(order: PickingOrder): DemoNotification {
  return {
    key: `picking:${order.id}:${order.status}`,
    type: 'picking',
    message: `notifications.messages.picking.${order.status}`,
    params: {
      number: order.number ?? '',
      agent: order.agent.name ?? '',
      customer: order.customer.business_name,
    },
    date: order.updated_at ?? '',
    to: { name: 'picking-order-detail', params: { id: order.id } },
  }
}
