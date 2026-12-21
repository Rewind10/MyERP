<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputGroup from 'primevue/inputgroup'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'

import { useClipboard } from '@/shared/composables/useClipboard'

/**
 * Finestra con la password temporanea appena generata dal back-end.
 *
 * La password viene restituita una sola volta e non è più recuperabile: la finestra
 * lo ricorda e permette di copiarla. Alla chiusura il chiamante deve dimenticarla
 * (impostando `password` a null), così non resta in memoria più del necessario.
 */
defineProps<{
  /** Password temporanea; la finestra è aperta finché è valorizzata. */
  password: string | null
  /** Email dell'utente a cui appartiene. */
  email: string
}>()

const emit = defineEmits<{ close: [] }>()

const { t } = useI18n()
const toast = useToast()
const { copied, copy } = useClipboard()

/** Copia la password; se il browser non lo consente lo segnala. */
async function copyPassword(password: string): Promise<void> {
  if (!(await copy(password))) {
    toast.add({ severity: 'warn', summary: t('users.temporaryPassword.copyFailed'), life: 4000 })
  }
}
</script>

<template>
  <Dialog
    :visible="password !== null"
    modal
    :closable="false"
    :header="t('users.temporaryPassword.title')"
    :style="{ width: 'min(480px, 95vw)' }"
  >
    <div v-if="password" class="content">
      <p class="app-muted">{{ t('users.temporaryPassword.intro', { email }) }}</p>
      <InputGroup>
        <InputText
          :model-value="password"
          readonly
          class="password"
          :aria-label="t('users.temporaryPassword.title')"
        />
        <Button
          :icon="copied ? 'pi pi-check' : 'pi pi-copy'"
          :aria-label="t('users.temporaryPassword.copy')"
          v-tooltip.top="t('users.temporaryPassword.copy')"
          severity="secondary"
          @click="copyPassword(password)"
        />
      </InputGroup>
      <Message severity="warn" icon="pi pi-exclamation-triangle">
        {{ t('users.temporaryPassword.warning') }}
      </Message>
    </div>
    <template #footer>
      <Button
        :label="t('users.temporaryPassword.done')"
        icon="pi pi-check"
        @click="emit('close')"
      />
    </template>
  </Dialog>
</template>

<style scoped lang="scss">
.content {
  display: flex;
  flex-direction: column;
  gap: 1rem;

  .password {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    letter-spacing: 0.05em;
  }
}
</style>
