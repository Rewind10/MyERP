<script setup lang="ts">
import { useId } from 'vue'
import { useI18n } from 'vue-i18n'

import AboutDiagram from '../AboutDiagram.vue'

/** Panoramica: browser, server web, API e servizi di supporto. */
const { t } = useI18n()
const arrowId = useId()
const k = (key: string) => t(`about.overview.architecture.diagram.${key}`)
</script>

<template>
  <AboutDiagram :label="t('about.overview.architecture.title')">
    <svg viewBox="0 0 860 240" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <marker
          :id="arrowId"
          viewBox="0 0 10 10"
          refX="9"
          refY="5"
          markerWidth="7"
          markerHeight="7"
          orient="auto-start-reverse"
        >
          <path class="arrow-head" d="M0 0L10 5L0 10z" />
        </marker>
      </defs>

      <rect class="node-hi" x="20" y="60" width="170" height="74" rx="10" />
      <text class="title" x="105" y="92" text-anchor="middle">{{ k('browser') }}</text>
      <text class="sub" x="105" y="114" text-anchor="middle">{{ k('browserSub') }}</text>

      <rect class="node" x="300" y="60" width="170" height="74" rx="10" />
      <text class="title" x="385" y="92" text-anchor="middle">{{ k('web') }}</text>
      <text class="sub" x="385" y="114" text-anchor="middle">{{ k('webSub') }}</text>

      <rect class="node-hi" x="530" y="20" width="310" height="74" rx="10" />
      <text class="title" x="685" y="52" text-anchor="middle">{{ k('api') }}</text>
      <text class="sub" x="685" y="74" text-anchor="middle">{{ k('apiSub') }}</text>

      <rect class="node" x="530" y="146" width="150" height="74" rx="10" />
      <text class="title" x="605" y="178" text-anchor="middle">{{ k('db') }}</text>
      <text class="sub" x="605" y="200" text-anchor="middle">{{ k('dbSub') }}</text>

      <rect class="node-dashed" x="690" y="146" width="150" height="74" rx="10" />
      <text class="title" x="765" y="178" text-anchor="middle">{{ k('cache') }}</text>
      <text class="sub" x="765" y="200" text-anchor="middle">{{ k('cacheSub') }}</text>

      <path
        class="arrow"
        d="M194 97 L296 97"
        :marker-start="`url(#${arrowId})`"
        :marker-end="`url(#${arrowId})`"
      />
      <text class="sub" x="245" y="84" text-anchor="middle">{{ k('json') }}</text>
      <text class="sub" x="245" y="160" text-anchor="middle">{{ k('token') }}</text>
      <path class="arrow" d="M474 90 L526 64" :marker-end="`url(#${arrowId})`" />
      <path class="arrow-muted" d="M608 96 L605 144" />
      <path class="arrow-muted" d="M762 96 L765 144" />
    </svg>
  </AboutDiagram>
</template>
