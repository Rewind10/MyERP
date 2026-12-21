<script setup lang="ts">
/**
 * Campo di un modulo: etichetta, controllo (slot) ed errore di validazione o suggerimento.
 *
 * L'etichetta è collegata al controllo con `inputId`; l'errore è annunciato ai lettori
 * di schermo (role="alert"). Il controllo va marcato come non valido dal chiamante
 * (es. :invalid="!!errors.email"), perché il componente non conosce il controllo.
 */
defineProps<{
  /** Etichetta del campo (testo già tradotto). */
  label: string
  /** id del controllo a cui si riferisce l'etichetta. */
  inputId: string
  /** Messaggio di errore; se presente sostituisce il suggerimento. */
  error?: string
  /** Suggerimento sotto il campo (testo già tradotto). */
  hint?: string
  /** Mostra l'asterisco dei campi obbligatori. */
  required?: boolean
}>()
</script>

<template>
  <div class="form-field">
    <label :for="inputId" class="label">
      {{ label }}<span v-if="required" class="required" aria-hidden="true">*</span>
    </label>
    <slot />
    <small v-if="error" class="error" role="alert">{{ error }}</small>
    <small v-else-if="hint" class="app-muted hint">{{ hint }}</small>
  </div>
</template>

<style scoped lang="scss">
.form-field {
  display: flex;
  flex-direction: column;
  gap: 0.375rem;

  .label {
    font-size: 0.875rem;
    font-weight: 500;
  }

  .required {
    margin-left: 0.125rem;
    color: var(--p-red-500);
  }

  .error {
    color: var(--p-red-500);
  }

  .hint {
    font-size: 0.8125rem;
  }
}
</style>
