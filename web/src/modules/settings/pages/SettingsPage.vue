<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Divider from 'primevue/divider'
import InputNumber from 'primevue/inputnumber'
import Message from 'primevue/message'
import Tag from 'primevue/tag'

import { ApiError } from '@/core/http/apiError'
import { errorMessage } from '@/core/http/errorMessage'
import SkeletonForm from '@/shared/components/skeletons/SkeletonForm.vue'
import { settingsApi } from '../api/settingsApi'
import type { Setting } from '../types/settings'

/**
 * Pagina "Impostazioni" (solo ruolo su).
 *
 * - Le impostazioni sono raggruppate per prefisso della chiave (auth, replenishment…).
 * - I valori modificati restano in bozza finché non si preme "Salva modifiche",
 *   che invia solo quelli cambiati; gli errori di validazione compaiono sul campo.
 * - "Ripristina predefinito" elimina la personalizzazione di una singola impostazione.
 *
 * Nomi, descrizioni e unità sono in locales/it/settings.json; nelle chiavi di
 * traduzione il punto della chiave diventa "_" (vue-i18n usa il punto per annidare).
 */
const { t, te, d } = useI18n()
const toast = useToast()

const items = ref<Setting[]>([])
/** Valori in modifica, per chiave. */
const drafts = reactive<Record<string, number | null>>({})
/** Errori di validazione, per chiave. */
const errors = reactive<Record<string, string>>({})
const loading = ref(true)
const loadError = ref<string | null>(null)
const saving = ref(false)
const resetting = ref<string | null>(null)

/** Icona di ogni gruppo di impostazioni. */
const groupIcons: Record<string, string> = {
  auth: 'pi pi-lock',
  replenishment: 'pi pi-truck',
}

/** Icona di ogni impostazione. */
const itemIcons: Record<string, string> = {
  'auth.access_token_ttl_minutes': 'pi pi-clock',
  'auth.refresh_token_ttl_hours': 'pi pi-history',
  'auth.max_login_attempts': 'pi pi-shield',
  'auth.login_lockout_minutes': 'pi pi-ban',
  'replenishment.unreceived_alert_days': 'pi pi-calendar',
}

/** Chiave di traduzione di un'impostazione. */
function i18nId(key: string): string {
  return key.replaceAll('.', '_')
}

/** Impostazioni raggruppate, nell'ordine in cui arrivano dal back-end. */
const groups = computed(() => {
  const map = new Map<string, Setting[]>()
  for (const item of items.value) {
    map.set(item.group, [...(map.get(item.group) ?? []), item])
  }
  return [...map.entries()].map(([group, settings]) => ({ group, settings }))
})

/** Impostazioni con un valore in bozza diverso da quello salvato. */
const dirtyKeys = computed(() =>
  items.value.filter((item) => drafts[item.key] !== item.value).map((item) => item.key),
)

/** Aggiorna un'impostazione nell'elenco e allinea la sua bozza. */
function applySetting(updated: Setting): void {
  items.value = items.value.map((item) => (item.key === updated.key ? updated : item))
  drafts[updated.key] = Number(updated.value)
  delete errors[updated.key]
}

/** Carica le impostazioni dal back-end; nel frattempo la pagina mostra la sagoma del modulo. */
async function load(): Promise<void> {
  loading.value = true
  loadError.value = null
  try {
    items.value = await settingsApi.list()
    items.value.forEach((item) => (drafts[item.key] = Number(item.value)))
  } catch (e) {
    loadError.value = errorMessage(e, t, te)
  } finally {
    loading.value = false
  }
}

/**
 * Salva le impostazioni modificate, una richiesta per impostazione.
 * Un errore su una non blocca le altre: le riuscite vengono applicate,
 * quelle rifiutate mostrano il messaggio sul proprio campo.
 */
async function save(): Promise<void> {
  saving.value = true
  let saved = 0

  for (const key of dirtyKeys.value) {
    try {
      applySetting(await settingsApi.update(key, drafts[key] ?? 0))
      saved++
    } catch (e) {
      const fieldErrors =
        e instanceof ApiError ? (e.details.value as string[] | undefined) : undefined
      errors[key] = fieldErrors?.[0] ?? errorMessage(e, t, te)
    }
  }

  saving.value = false
  if (saved > 0) {
    toast.add({ severity: 'success', summary: t('settings.saved'), life: 3000 })
  }
}

/** Riporta le bozze ai valori salvati. */
function discard(): void {
  items.value.forEach((item) => (drafts[item.key] = Number(item.value)))
  Object.keys(errors).forEach((key) => delete errors[key])
}

/** Ripristina il valore predefinito di un'impostazione. */
async function reset(key: string): Promise<void> {
  resetting.value = key
  try {
    applySetting(await settingsApi.reset(key))
    toast.add({ severity: 'success', summary: t('settings.resetDone'), life: 3000 })
  } catch (e) {
    errors[key] = errorMessage(e, t, te)
  } finally {
    resetting.value = null
  }
}

onMounted(load)
</script>

<template>
  <div class="settings">
    <div class="header">
      <div>
        <h1>{{ t('settings.title') }}</h1>
        <p class="muted">{{ t('settings.subtitle') }}</p>
      </div>
      <div class="actions">
        <Button
          :label="t('settings.discard')"
          severity="secondary"
          variant="outlined"
          :disabled="!dirtyKeys.length || saving"
          @click="discard"
        />
        <Button
          :label="t('settings.save')"
          icon="pi pi-check"
          :loading="saving"
          :disabled="!dirtyKeys.length"
          @click="save"
        />
      </div>
    </div>

    <Message v-if="loadError" severity="error">{{ t('settings.loadError') }} {{ loadError }}</Message>

    <SkeletonForm v-if="loading" :sections="2" :rows="3" />

    <section v-for="{ group, settings } in groups" :key="group" class="group">
      <h2>
        <i :class="groupIcons[group] ?? 'pi pi-sliders-h'" aria-hidden="true" />
        {{ t(`settings.groups.${group}`) }}
      </h2>

      <div v-for="item in settings" :key="item.key" class="row">
        <span class="item-icon" aria-hidden="true">
          <i :class="itemIcons[item.key] ?? 'pi pi-sliders-h'" />
        </span>
        <div class="info">
          <label :for="item.key" class="label">
            {{ t(`settings.items.${i18nId(item.key)}.label`) }}
            <Tag v-if="item.customized" :value="t('settings.customized')" severity="info" />
          </label>
          <p class="muted">{{ t(`settings.items.${i18nId(item.key)}.description`) }}</p>
          <Divider class="divider" />
          <p class="hint">
            {{ t('settings.default', { value: item.default }) }}
            <template v-if="item.updated_by && item.updated_at">
              · {{ t('settings.lastChange', { name: item.updated_by.name, date: d(new Date(item.updated_at), 'long') }) }}
            </template>
          </p>
        </div>

        <div class="control">
          <InputNumber
            v-model="drafts[item.key]"
            :input-id="item.key"
            :min="item.min ?? undefined"
            :max="item.max ?? undefined"
            :suffix="` ${t(`settings.units.${i18nId(item.key)}`)}`"
            :use-grouping="false"
            :invalid="!!errors[item.key]"
            show-buttons
          />
          <small v-if="errors[item.key]" class="error" role="alert">{{ errors[item.key] }}</small>
          <Button
            :label="t('settings.reset')"
            icon="pi pi-undo"
            severity="secondary"
            variant="text"
            size="small"
            :disabled="!item.customized"
            :loading="resetting === item.key"
            @click="reset(item.key)"
          />
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.settings {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  max-width: 960px;
}

.header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
}

h1 {
  margin: 0 0 0.25rem;
  font-size: 1.625rem;
}

.actions {
  display: flex;
  gap: 0.5rem;
}

.muted {
  margin: 0;
  font-size: 0.875rem;
  color: var(--p-text-muted-color);
}

.group {
  background: var(--app-surface);
  border: 1px solid var(--app-border);
  border-radius: 12px;
  overflow: hidden;
}

.group h2 {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin: 0;
  padding: 1rem 1.5rem;
  font-size: 1rem;
  border-bottom: 1px solid var(--app-border);
}

.group h2 .pi {
  color: var(--p-primary-color);
}

.item-icon {
  width: 40px;
  height: 40px;
  flex-shrink: 0;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--p-highlight-background);
  color: var(--p-highlight-color);
}

.divider {
  margin: 0.5rem 0 0.25rem;
}

.row {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 1rem 2rem;
  padding: 1.25rem 1.5rem;
}

.row + .row {
  border-top: 1px solid var(--app-border);
}

.info {
  flex: 1 1 320px;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 600;
}

.hint {
  margin: 0;
  font-size: 0.8125rem;
  color: var(--p-text-muted-color);
}

.control {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.25rem;
}

.error {
  color: var(--p-red-500);
}
</style>
