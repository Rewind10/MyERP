<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useToast } from 'primevue/usetoast'

import PageHeader from '@/shared/components/PageHeader.vue'
import SectionCard from '@/shared/components/SectionCard.vue'
import ArticleForm from '../components/ArticleForm.vue'
import { useCatalogOptions } from '../composables/useCatalogOptions'
import type { Article } from '../types/catalog'

/**
 * Pagina "Nuovo articolo": dopo il salvataggio apre il dettaglio del nuovo articolo
 * sulla scheda delle assegnazioni, il passo successivo più probabile.
 */
const { t } = useI18n()
const router = useRouter()
const toast = useToast()
const { categories, units } = useCatalogOptions()

function onSaved(article: Article): void {
  toast.add({ severity: 'success', summary: t('catalog.articles.created'), life: 3000 })
  router.replace({
    name: 'article-detail',
    params: { id: article.id },
    query: { tab: 'assignments' },
  })
}
</script>

<template>
  <div class="app-page create-page">
    <PageHeader
      icon="pi pi-box"
      tone="purple"
      :title="t('catalog.articles.createTitle')"
      :subtitle="t('catalog.articles.createSubtitle')"
    />
    <SectionCard tone="purple" :title="t('common.detail.general')" icon="pi pi-box">
      <ArticleForm
        :article="null"
        :categories="categories"
        :units="units"
        @saved="onSaved"
        @cancel="router.push({ name: 'articles' })"
      />
    </SectionCard>
  </div>
</template>

<style scoped lang="scss">
.create-page {
  max-width: 820px;
}
</style>
