<script setup lang="ts">
import { computed, ref, shallowRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputNumber from 'primevue/inputnumber'
import Message from 'primevue/message'
import Select from 'primevue/select'

import { errorMessage } from '@/core/http/errorMessage'
import { allItems } from '@/core/http/resourceApi'
import type { User } from '@/modules/auth/types/auth'
import { usersApi } from '@/modules/users/api/usersApi'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { articlesApi, assignmentsApi } from '../api/catalogApi'
import type { Article, Assignment } from '../types/catalog'

/**
 * Finestra per assegnare un articolo a un agent o per modificarne la giacenza massima.
 *
 * - Modifica (`assignment` valorizzato): solo il massimo.
 * - Creazione dal dettaglio di un articolo (`article`): si sceglie l'agent tra quelli attivi.
 * - Creazione dal dettaglio di un agent (`agentId`): si sceglie l'articolo tra quelli attivi.
 *
 * Il massimo accetta i decimali dell'unità di misura dell'articolo (0 per i pezzi,
 * fino a 3 per i chilogrammi). Il back-end rifiuta un articolo già assegnato all'agent.
 */
const props = defineProps<{
  /** Assegnazione da modificare; null in creazione. */
  assignment: Assignment | null
  /** Articolo fisso (scheda "Assegnazioni" dell'articolo). */
  article?: Article | null
  /** Agent fisso (scheda "Articoli assegnati" dell'agent). */
  agentId?: number | null
}>()

const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ saved: [assignment: Assignment] }>()

const { t, te, locale } = useI18n()
const { errors, clear, apply } = useFormErrors()

/** Agent e articolo scelti nella finestra (quando non sono fissati dalle props). */
const selectedAgentId = ref<number | null>(null)
const selectedArticleId = ref<number | null>(null)
const maxStock = ref<number | null>(null)
const saving = ref(false)
const error = ref<string | null>(null)

/** Opzioni caricate all'apertura, solo quelle che servono alla modalità. */
const agents = shallowRef<User[]>([])
const articles = shallowRef<Article[]>([])

const agentOptions = computed(() =>
  agents.value.map((a) => ({
    label: a.warehouse?.name ? `${a.name} · ${a.warehouse.name}` : a.name,
    value: a.id,
  })),
)
const articleOptions = computed(() =>
  articles.value.map((a) => ({ label: `${a.sku} · ${a.name}`, value: a.id })),
)

/** Unità di misura dell'articolo coinvolto: decide i decimali e la sigla del massimo. */
const unit = computed(() => {
  if (props.assignment) return props.assignment.article.unit
  if (props.article) return props.article.unit
  return articles.value.find((a) => a.id === selectedArticleId.value)?.unit ?? null
})

/** Carica le opzioni da scegliere: agent attivi o articoli attivi. */
async function loadOptions(): Promise<void> {
  if (props.assignment) return
  try {
    if (props.article) {
      agents.value = (await usersApi.list(allItems('name', { role: 'agent', is_active: '1' }))).data
    } else {
      articles.value = await articlesApi.activeOptions()
    }
  } catch (e) {
    error.value = errorMessage(e, t, te)
  }
}

// All'apertura il modulo riparte dai dati dell'assegnazione (o vuoto), senza errori precedenti.
watch(visible, (open) => {
  if (!open) return
  selectedAgentId.value = null
  selectedArticleId.value = null
  maxStock.value = props.assignment ? Number(props.assignment.max_stock) : null
  clear()
  error.value = null
  loadOptions()
})

async function submit(): Promise<void> {
  clear()
  if (maxStock.value === null) {
    errors.max_stock = t('common.form.required')
    return
  }
  saving.value = true
  error.value = null
  try {
    let saved: Assignment
    if (props.assignment) {
      saved = await assignmentsApi.update(props.assignment.id, maxStock.value)
    } else {
      saved = await assignmentsApi.create({
        article_id: props.article?.id ?? selectedArticleId.value ?? 0,
        agent_id: props.agentId ?? selectedAgentId.value ?? 0,
        max_stock: maxStock.value,
      })
    }
    emit('saved', saved)
    visible.value = false
  } catch (e) {
    if (!apply(e)) {
      error.value = errorMessage(e, t, te)
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Dialog
    v-model:visible="visible"
    modal
    :header="assignment ? t('catalog.assignments.editTitle') : t('catalog.assignments.createTitle')"
    :style="{ width: 'min(520px, 95vw)' }"
  >
    <form id="assignment-form" class="app-dialog-form" novalidate @submit.prevent="submit">
      <Message v-if="error" severity="error" role="alert">{{ error }}</Message>

      <p v-if="assignment" class="app-muted">
        {{
          t('catalog.assignments.editIntro', {
            article: `${assignment.article.sku} · ${assignment.article.name}`,
            agent: assignment.agent.name ?? '',
          })
        }}
      </p>

      <FormField
        v-if="!assignment && article"
        :label="t('catalog.fields.agent')"
        input-id="assignment-agent"
        :error="errors.agent_id"
        required
      >
        <Select
          v-model="selectedAgentId"
          input-id="assignment-agent"
          :options="agentOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('catalog.assignments.agentPlaceholder')"
          :invalid="!!errors.agent_id"
          filter
          fluid
        />
      </FormField>

      <FormField
        v-if="!assignment && !article"
        :label="t('catalog.fields.article')"
        input-id="assignment-article"
        :error="errors.article_id"
        required
      >
        <Select
          v-model="selectedArticleId"
          input-id="assignment-article"
          :options="articleOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('catalog.assignments.articlePlaceholder')"
          :invalid="!!errors.article_id"
          filter
          fluid
        />
      </FormField>

      <FormField
        :label="t('catalog.fields.maxStock')"
        input-id="assignment-max"
        :error="errors.max_stock"
        :hint="t('catalog.assignments.maxHint')"
        required
      >
        <InputNumber
          v-model="maxStock"
          input-id="assignment-max"
          :min="0"
          :min-fraction-digits="0"
          :max-fraction-digits="unit?.decimals ?? 0"
          :locale="locale"
          :suffix="unit ? ` ${unit.code}` : undefined"
          :invalid="!!errors.max_stock"
          fluid
        />
      </FormField>
    </form>
    <template #footer>
      <Button
        :label="t('common.actions.cancel')"
        severity="secondary"
        variant="outlined"
        @click="visible = false"
      />
      <Button
        type="submit"
        form="assignment-form"
        :label="t('common.actions.save')"
        icon="pi pi-check"
        :loading="saving"
      />
    </template>
  </Dialog>
</template>
