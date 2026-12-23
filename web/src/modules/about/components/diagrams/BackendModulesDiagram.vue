<script setup lang="ts">
import { useId } from 'vue'
import { useI18n } from 'vue-i18n'

import AboutDiagram from '../AboutDiagram.vue'

/**
 * Back-end: moduli di dominio e contratti con cui si usano. I moduli degli ordini in alto,
 * i moduli di base al centro, il Core in basso; sulle frecce il nome del contratto.
 */
const { t } = useI18n()
const arrowId = useId()
const k = (key: string) => t(`about.backend.contracts.diagram.${key}`)

/** Moduli di base: posizione orizzontale e chiave dei testi. */
const baseModules = [
  { key: 'identity', x: 20 },
  { key: 'catalog', x: 230 },
  { key: 'inventory', x: 440 },
  { key: 'customers', x: 650 },
] as const

/** Dipendenze dei moduli degli ordini: percorso della freccia e posizione dell'etichetta. */
const links = [
  { d: 'M190 82 L120 148', label: 'UserDirectory', x: 122, y: 112 },
  { d: 'M250 82 L310 148', label: 'ArticleDirectory', x: 288, y: 112 },
  { d: 'M330 82 L505 148', label: 'StockLedger', x: 410, y: 104 },
  { d: 'M560 82 L545 148', label: 'StockLedger', x: 560, y: 125 },
  { d: 'M670 82 L735 148', label: 'CustomerDirectory', x: 712, y: 112 },
]
</script>

<template>
  <AboutDiagram :label="t('about.backend.contracts.title')">
    <svg viewBox="0 0 860 330" xmlns="http://www.w3.org/2000/svg">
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

      <rect class="node-hi" x="150" y="20" width="200" height="62" rx="10" />
      <text class="title" x="250" y="46" text-anchor="middle">{{ k('replenishment') }}</text>
      <text class="sub" x="250" y="66" text-anchor="middle">{{ k('replenishmentSub') }}</text>
      <rect class="node-hi" x="510" y="20" width="200" height="62" rx="10" />
      <text class="title" x="610" y="46" text-anchor="middle">{{ k('fulfillment') }}</text>
      <text class="sub" x="610" y="66" text-anchor="middle">{{ k('fulfillmentSub') }}</text>

      <g v-for="module in baseModules" :key="module.key">
        <rect class="node" :x="module.x" y="150" width="190" height="62" rx="10" />
        <text class="title" :x="module.x + 95" y="176" text-anchor="middle">
          {{ k(module.key) }}
        </text>
        <text class="sub" :x="module.x + 95" y="196" text-anchor="middle">
          {{ k(`${module.key}Sub`) }}
        </text>
      </g>

      <rect class="node-dashed" x="20" y="262" width="820" height="50" rx="10" />
      <text class="title" x="430" y="284" text-anchor="middle">{{ k('core') }}</text>
      <text class="sub" x="430" y="301" text-anchor="middle">{{ k('coreSub') }}</text>

      <g v-for="link in links" :key="link.d">
        <path class="arrow" :d="link.d" :marker-end="`url(#${arrowId})`" />
        <text class="sub" :x="link.x" :y="link.y">{{ link.label }}</text>
      </g>
      <path class="arrow-muted" d="M422 181 L438 181" />
      <text class="sub" x="430" y="232" text-anchor="middle">{{ k('between') }}</text>
    </svg>
  </AboutDiagram>
</template>
