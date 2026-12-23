<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Textarea from 'primevue/textarea'

import { errorMessage } from '@/core/http/errorMessage'
import SectionCard from '@/shared/components/SectionCard.vue'

/**
 * Note di un ordine (di ogni tipo): modificabili nella bozza (`editable`), con il salvataggio
 * eseguito da `save`; altrimenti in sola lettura.
 */
const props = defineProps<{
  notes: string | null
  editable: boolean
  tone: string
  save: (notes: string | null) => Promise<unknown>
}>()

const { t, te } = useI18n()
const toast = useToast()

const text = ref('')
const saving = ref(false)
watch(
  () => props.notes,
  (value) => (text.value = value ?? ''),
  { immediate: true },
)
const changed = computed(() => (props.notes ?? '') !== text.value.trim())

async function submit(): Promise<void> {
  saving.value = true
  try {
    await props.save(text.value.trim() || null)
    toast.add({ severity: 'success', summary: t('orders.notes.saved'), life: 3000 })
  } catch (e) {
    toast.add({ severity: 'error', summary: errorMessage(e, t, te), life: 6000 })
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <SectionCard :tone="tone" icon="pi pi-comment" :title="t('orders.notes.title')">
    <div v-if="editable" class="notes">
      <Textarea
        v-model="text"
        :aria-label="t('orders.notes.title')"
        :placeholder="t('orders.notes.placeholder')"
        maxlength="1000"
        rows="3"
        auto-resize
        fluid
      />
      <Button
        :label="t('common.actions.save')"
        icon="pi pi-check"
        severity="secondary"
        :disabled="!changed"
        :loading="saving"
        @click="submit"
      />
    </div>
    <p v-else-if="notes" class="notes-text">{{ notes }}</p>
    <p v-else class="app-muted">{{ t('orders.notes.empty') }}</p>
  </SectionCard>
</template>

<style scoped lang="scss">
.notes {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.75rem;
}

.notes-text {
  margin: 0;
  white-space: pre-line;
}
</style>
