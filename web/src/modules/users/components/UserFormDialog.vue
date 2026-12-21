<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'
import Select from 'primevue/select'

import { errorMessage } from '@/core/http/errorMessage'
import type { UserRole } from '@/modules/auth/types/auth'
import type { Warehouse } from '@/modules/warehouses/types/warehouses'
import FormField from '@/shared/components/forms/FormField.vue'
import { useFormErrors } from '@/shared/composables/useFormErrors'
import { usersApi } from '../api/usersApi'
import { WAREHOUSE_ROLES } from '../permissions'
import type { User, UserPayload } from '../types/users'

/**
 * Finestra di creazione e modifica di un utente.
 *
 * - Ruolo: solo tra quelli che chi agisce può gestire; se è uno solo è già scelto.
 * - Magazzino: compare solo per agent e operator (obbligatorio per loro); si sceglie
 *   tra i magazzini attivi, più quello attuale dell'utente se nel frattempo è stato disattivato.
 * - In creazione il back-end genera una password temporanea, restituita una sola volta:
 *   viene passata al chiamante con l'evento "saved" perché la mostri.
 */
const props = defineProps<{
  /** Utente da modificare; null per crearne uno nuovo. */
  user: User | null
  /** Ruoli assegnabili. */
  roles: UserRole[]
  /** Magazzini (anche disattivati): la lista di scelta mostra solo quelli attivi. */
  warehouses: Warehouse[]
}>()

const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ saved: [user: User, temporaryPassword: string | null] }>()

const { t, te } = useI18n()
const { errors, clear, apply } = useFormErrors()

/** Modulo: il ruolo è null finché non viene scelto. */
interface UserForm extends Omit<UserPayload, 'role'> {
  role: UserRole | null
}

function emptyForm(): UserForm {
  return {
    first_name: '',
    last_name: '',
    email: '',
    role: props.roles.length === 1 ? (props.roles[0] ?? null) : null,
    warehouse_id: null,
  }
}

const form = reactive<UserForm>(emptyForm())
const saving = ref(false)
const error = ref<string | null>(null)

const roleOptions = computed(() =>
  props.roles.map((role) => ({ label: t(`common.roles.${role}`), value: role })),
)

const needsWarehouse = computed(() => form.role !== null && WAREHOUSE_ROLES.includes(form.role))

const warehouseOptions = computed(() =>
  props.warehouses
    .filter((w) => w.is_active || w.id === props.user?.warehouse?.id)
    .map((w) => ({ label: `${w.name} (${w.code})`, value: w.id })),
)

// All'apertura il modulo riparte dai dati dell'utente (o vuoto), senza errori precedenti.
watch(visible, (open) => {
  if (!open) return
  const u = props.user
  Object.assign(
    form,
    u
      ? {
          first_name: u.first_name ?? '',
          last_name: u.last_name ?? '',
          email: u.email,
          role: u.role,
          warehouse_id: u.warehouse?.id ?? null,
        }
      : emptyForm(),
  )
  clear()
  error.value = null
})

async function submit(): Promise<void> {
  if (form.role === null) {
    clear()
    errors.role = t('common.form.required')
    return
  }

  const payload: UserPayload = {
    ...form,
    role: form.role,
    // Per i ruoli senza magazzino il back-end vieta il campo: si invia null.
    warehouse_id: needsWarehouse.value ? form.warehouse_id : null,
  }

  saving.value = true
  error.value = null
  try {
    if (props.user) {
      emit('saved', await usersApi.update(props.user.id, payload), null)
    } else {
      const created = await usersApi.create(payload)
      emit('saved', created.user, created.temporaryPassword)
    }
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
    :header="user ? t('users.form.editTitle') : t('users.form.createTitle')"
    :style="{ width: 'min(560px, 95vw)' }"
  >
    <form id="user-form" class="form" novalidate @submit.prevent="submit">
      <Message v-if="error" severity="error" role="alert" class="full">{{ error }}</Message>
      <Message v-if="!user" severity="info" icon="pi pi-info-circle" class="full">
        {{ t('users.form.passwordInfo') }}
      </Message>

      <FormField
        :label="t('users.fields.firstName')"
        input-id="user-first-name"
        :error="errors.first_name"
        required
      >
        <InputText
          id="user-first-name"
          v-model="form.first_name"
          :invalid="!!errors.first_name"
          maxlength="80"
          fluid
        />
      </FormField>

      <FormField
        :label="t('users.fields.lastName')"
        input-id="user-last-name"
        :error="errors.last_name"
        required
      >
        <InputText
          id="user-last-name"
          v-model="form.last_name"
          :invalid="!!errors.last_name"
          maxlength="80"
          fluid
        />
      </FormField>

      <FormField
        :label="t('users.fields.email')"
        input-id="user-email"
        :error="errors.email"
        required
        class="full"
      >
        <InputText
          id="user-email"
          v-model="form.email"
          type="email"
          autocomplete="off"
          :invalid="!!errors.email"
          maxlength="255"
          fluid
        />
      </FormField>

      <FormField :label="t('users.fields.role')" input-id="user-role" :error="errors.role" required>
        <Select
          v-model="form.role"
          input-id="user-role"
          :options="roleOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('users.form.rolePlaceholder')"
          :disabled="roles.length === 1"
          :invalid="!!errors.role"
          fluid
        />
      </FormField>

      <FormField
        v-if="needsWarehouse"
        :label="t('users.fields.warehouse')"
        input-id="user-warehouse"
        :error="errors.warehouse_id"
        required
      >
        <Select
          v-model="form.warehouse_id"
          input-id="user-warehouse"
          :options="warehouseOptions"
          option-label="label"
          option-value="value"
          :placeholder="t('users.form.warehousePlaceholder')"
          :invalid="!!errors.warehouse_id"
          filter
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
        form="user-form"
        :label="t('common.actions.save')"
        icon="pi pi-check"
        :loading="saving"
      />
    </template>
  </Dialog>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

.form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem 1.25rem;

  .full {
    grid-column: 1 / -1;
  }

  @include mobile {
    grid-template-columns: 1fr;
  }
}
</style>
