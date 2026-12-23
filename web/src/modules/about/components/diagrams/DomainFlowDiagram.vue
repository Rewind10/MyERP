<script setup lang="ts">
import { useId } from 'vue'
import { useI18n } from 'vue-i18n'

import AboutDiagram from '../AboutDiagram.vue'

/** Panoramica: il percorso della merce dalla sede all'hub fino al cliente, con i ruoli. */
const { t } = useI18n()
const arrowId = useId()
const k = (key: string) => t(`about.overview.purpose.diagram.${key}`)
</script>

<template>
  <AboutDiagram :label="t('about.overview.purpose.title')">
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

      <rect class="node-hi" x="20" y="50" width="230" height="74" rx="10" />
      <text class="title" x="135" y="82" text-anchor="middle">{{ k('headquarters') }}</text>
      <text class="sub" x="135" y="104" text-anchor="middle">{{ k('headquartersSub') }}</text>

      <rect class="node-hi" x="315" y="50" width="230" height="74" rx="10" />
      <text class="title" x="430" y="82" text-anchor="middle">{{ k('hub') }}</text>
      <text class="sub" x="430" y="104" text-anchor="middle">{{ k('hubSub') }}</text>

      <rect class="node" x="610" y="50" width="230" height="74" rx="10" />
      <text class="title" x="725" y="82" text-anchor="middle">{{ k('customer') }}</text>
      <text class="sub" x="725" y="104" text-anchor="middle">{{ k('customerSub') }}</text>

      <path class="arrow" d="M252 87 L312 87" :marker-end="`url(#${arrowId})`" />
      <text class="sub" x="282" y="36" text-anchor="middle">{{ k('replenishment') }}</text>
      <path class="arrow" d="M547 87 L607 87" :marker-end="`url(#${arrowId})`" />
      <text class="sub" x="577" y="36" text-anchor="middle">{{ k('picking') }}</text>

      <text class="sub" x="135" y="150" text-anchor="middle">{{ k('adminRole') }}</text>
      <text class="sub" x="430" y="150" text-anchor="middle">{{ k('operatorRole') }}</text>

      <rect class="node-dashed" x="20" y="180" width="820" height="44" rx="10" />
      <text class="title" x="430" y="207" text-anchor="middle">{{ k('agentRole') }}</text>
    </svg>
  </AboutDiagram>
</template>
