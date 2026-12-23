<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

import type { CodeSnippet } from '../content/types'
import { highlight } from '../utils/highlight'

/**
 * Esempi di codice in un unico riquadro scuro: per ogni file il percorso, una breve
 * descrizione e il codice colorato.
 *
 * Il riquadro occupa tutta la larghezza e le righe lunghe vanno a capo: chi legge non
 * deve mai scorrere in orizzontale. Il riquadro resta scuro anche con il tema chiaro.
 */
const props = defineProps<{ snippets: CodeSnippet[] }>()

const { t } = useI18n()

const files = computed(() =>
  props.snippets.map((snippet) => ({ ...snippet, tokens: highlight(snippet.code) })),
)
</script>

<template>
  <div class="about-code" role="group" :aria-label="t('about.codeLabel')">
    <div v-for="file in files" :key="file.file + (file.note ?? '')" class="file">
      <div class="caption">
        <i class="pi pi-file" aria-hidden="true" />
        <span class="path">{{ file.file }}</span>
        <span v-if="file.note" class="note">{{ t(file.note) }}</span>
      </div>
      <pre><code><span
        v-for="(token, index) in file.tokens"
        :key="index"
        :class="token.type === 'plain' ? undefined : `tk-${token.type}`"
      >{{ token.text }}</span></code></pre>
    </div>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;

.about-code {
  background: #0f172a;
  color: #e2e8f0;
  border-radius: $radius-md;
  padding: 1rem 1.125rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;

  .caption {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    padding-bottom: 0.375rem;
    margin-bottom: 0.5rem;
    border-bottom: 1px solid #1e293b;
    font-size: 0.75rem;
    color: #94a3b8;

    .path {
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      color: #cbd5e1;
    }

    .note::before {
      content: '— ';
    }
  }

  pre {
    margin: 0;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.78125rem;
    line-height: 1.7;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
  }

  .tk-keyword {
    color: #c084fc;
  }

  .tk-type {
    color: #7dd3fc;
  }

  .tk-function {
    color: #fde68a;
  }

  .tk-comment {
    color: #64748b;
    font-style: italic;
  }

  .tk-string {
    color: #86efac;
  }

  .tk-variable,
  .tk-number {
    color: #fda4af;
  }

  .tk-tag {
    color: #f9a8d4;
  }
}

:global(.app-dark) .about-code {
  background: #020617;
  border: 1px solid var(--app-border);
}
</style>
