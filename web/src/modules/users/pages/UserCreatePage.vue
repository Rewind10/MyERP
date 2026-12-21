<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'

import { useAuthStore } from '@/modules/auth/stores/authStore'
import PageHeader from '@/shared/components/PageHeader.vue'
import SectionCard from '@/shared/components/SectionCard.vue'
import TemporaryPasswordDialog from '../components/TemporaryPasswordDialog.vue'
import UserForm from '../components/UserForm.vue'
import { useAssignableWarehouses } from '../composables/useAssignableWarehouses'
import { manageableRoles } from '../permissions'
import type { User } from '../types/users'

/**
 * Pagina "Nuovo utente".
 *
 * Dopo il salvataggio compare la password temporanea generata dal back-end (una sola
 * volta); chiusa la finestra si passa al dettaglio del nuovo utente.
 */
const { t } = useI18n()
const router = useRouter()
const toast = useToast()
const auth = useAuthStore()

const roles = computed(() => (auth.user ? manageableRoles(auth.user.role) : []))
const { warehouses } = useAssignableWarehouses()

const created = ref<User | null>(null)
const temporaryPassword = ref<string | null>(null)

function onSaved(user: User, password: string | null): void {
  toast.add({ severity: 'success', summary: t('users.created'), life: 3000 })
  created.value = user
  if (password) {
    temporaryPassword.value = password
  } else {
    openDetail()
  }
}

/** Chiusa la finestra della password (che viene dimenticata), apre il dettaglio. */
function openDetail(): void {
  temporaryPassword.value = null
  if (created.value) {
    router.replace({ name: 'user-detail', params: { id: created.value.id } })
  }
}
</script>

<template>
  <div class="user-create-page">
    <PageHeader
      icon="pi pi-user-plus"
      tone="blue"
      :title="t('users.form.createTitle')"
      :subtitle="t('users.form.createSubtitle')"
    />

    <SectionCard tone="blue" :title="t('common.detail.general')" icon="pi pi-id-card">
      <UserForm
        :user="null"
        :roles="roles"
        :warehouses="warehouses"
        @saved="onSaved"
        @cancel="router.push({ name: 'users' })"
      />
    </SectionCard>

    <TemporaryPasswordDialog
      :password="temporaryPassword"
      :email="created?.email ?? ''"
      @close="openDetail"
    />
  </div>
</template>

<style scoped lang="scss">
.user-create-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  max-width: 820px;
}
</style>
