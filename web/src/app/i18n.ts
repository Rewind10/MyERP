import { createI18n } from 'vue-i18n'

import common from '@/locales/it/common.json'
import auth from '@/locales/it/auth.json'
import errors from '@/locales/it/errors.json'
import settings from '@/locales/it/settings.json'

/**
 * Traduzioni dell'interfaccia (ADR 0009).
 *
 * Nessun testo è scritto nei template: tutto passa da queste chiavi.
 * I file sono divisi per modulo (common, auth, errors…) e uniti qui sotto
 * il loro nome: la chiave "auth.login.submit" sta in locales/it/auth.json.
 * Per ora l'unica lingua è l'italiano; aggiungerne una significa aggiungere
 * una cartella in locales/ e registrarla in "messages".
 *
 * datetimeFormats definisce i formati delle date usati con d(data, 'long').
 */
export const i18n = createI18n({
  legacy: false,
  locale: 'it',
  fallbackLocale: 'it',
  messages: {
    it: { common, auth, errors, settings },
  },
  datetimeFormats: {
    it: {
      long: { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' },
      dateLong: { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' },
    },
  },
})
