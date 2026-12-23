import { createI18n } from 'vue-i18n'

import common from '@/locales/it/common.json'
import about from '@/locales/it/about.json'
import auth from '@/locales/it/auth.json'
import catalog from '@/locales/it/catalog.json'
import customers from '@/locales/it/customers.json'
import errors from '@/locales/it/errors.json'
import notifications from '@/locales/it/notifications.json'
import orders from '@/locales/it/orders.json'
import picking from '@/locales/it/picking.json'
import replenishment from '@/locales/it/replenishment.json'
import settings from '@/locales/it/settings.json'
import stock from '@/locales/it/stock.json'
import users from '@/locales/it/users.json'
import warehouses from '@/locales/it/warehouses.json'

/**
 * Traduzioni dell'interfaccia (ADR 0009).
 *
 * Nessun testo è scritto nei template: tutto passa da queste chiavi.
 * I file sono divisi per modulo (common, auth, errors…) e uniti qui sotto
 * il loro nome: la chiave "auth.login.submit" sta in locales/it/auth.json.
 * Per ora l'unica lingua è l'italiano; aggiungerne una significa aggiungere
 * una cartella in locales/ e registrarla in "messages".
 *
 * datetimeFormats definisce i formati delle date usati con d(data, 'long'|'short'|'dateLong').
 */
export const i18n = createI18n({
  legacy: false,
  locale: 'it',
  fallbackLocale: 'it',
  messages: {
    it: {
      common,
      about,
      auth,
      catalog,
      customers,
      errors,
      notifications,
      orders,
      picking,
      replenishment,
      settings,
      stock,
      users,
      warehouses,
    },
  },
  datetimeFormats: {
    it: {
      long: { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' },
      short: { day: '2-digit', month: '2-digit', year: 'numeric' },
      dateLong: { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' },
    },
  },
})
