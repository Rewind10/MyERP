<script setup lang="ts">
import { useId } from 'vue'
import { useI18n } from 'vue-i18n'

import AboutDiagram from '../AboutDiagram.vue'

/** Front-end: livelli dell'applicazione, dalle pagine al client HTTP. */
const { t } = useI18n()
const arrowId = useId()
const k = (key: string) => t(`about.frontend.http.diagram.${key}`)

/** Frecce verticali tra i livelli. */
const arrows = ['M220 62 L220 78', 'M640 62 L640 78', 'M220 136 L220 152', 'M640 136 L640 152']
</script>

<template>
  <AboutDiagram :label="t('about.frontend.http.title')">
    <svg viewBox="0 0 860 250" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <marker
          :id="arrowId"
          viewBox="0 0 10 10"
          refX="9"
          refY="5"
          markerWidth="7"
          markerHeight="7"
          orient="auto"
        >
          <path class="arrow-head" d="M0 0L10 5L0 10z" />
        </marker>
      </defs>

      <rect class="node-hi" x="20" y="18" width="820" height="44" rx="10" />
      <text class="title" x="40" y="45">{{ k('pages') }}</text>
      <text class="sub" x="220" y="45">{{ k('pagesSub') }}</text>

      <rect class="node" x="20" y="80" width="400" height="56" rx="10" />
      <text class="title" x="40" y="104">{{ k('components') }}</text>
      <text class="sub" x="40" y="123">{{ k('componentsSub') }}</text>
      <rect class="node" x="440" y="80" width="400" height="56" rx="10" />
      <text class="title" x="460" y="104">{{ k('composables') }}</text>
      <text class="sub" x="460" y="123">{{ k('composablesSub') }}</text>

      <rect class="node" x="20" y="154" width="400" height="38" rx="10" />
      <text class="title" x="40" y="178">{{ k('api') }}</text>
      <text class="sub" x="170" y="178">{{ k('apiSub') }}</text>
      <rect class="node" x="440" y="154" width="400" height="38" rx="10" />
      <text class="title" x="460" y="178">{{ k('stores') }}</text>
      <text class="sub" x="570" y="178">{{ k('storesSub') }}</text>

      <rect class="node-dashed" x="20" y="206" width="820" height="34" rx="10" />
      <text class="title" x="40" y="228">{{ k('client') }}</text>
      <text class="sub" x="150" y="228">{{ k('clientSub') }}</text>

      <path v-for="d in arrows" :key="d" class="arrow" :d="d" :marker-end="`url(#${arrowId})`" />
    </svg>
  </AboutDiagram>
</template>
