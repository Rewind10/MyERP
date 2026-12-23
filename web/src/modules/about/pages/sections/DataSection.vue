<script setup lang="ts">
import AboutBlock from '../../components/AboutBlock.vue'
import AboutCode from '../../components/AboutCode.vue'
import AboutDocs from '../../components/AboutDocs.vue'
import AboutHero from '../../components/AboutHero.vue'
import AboutTable from '../../components/AboutTable.vue'
import StockLevelDiagram from '../../components/diagrams/StockLevelDiagram.vue'
import { exactQuantities, stockConcurrency, stockSchema } from '../../content/data'

/** Sezione "Dati e giacenze": modello, vincoli, movimenti, concorrenza, quantità esatte. */
</script>

<template>
  <AboutHero section="data" />
  <AboutBlock section="data" block="model">
    <StockLevelDiagram />
  </AboutBlock>
  <AboutBlock section="data" block="constraints">
    <AboutCode :snippets="stockSchema" />
  </AboutBlock>
  <AboutBlock section="data" block="movements">
    <AboutTable
      source="about.data.movements"
      :columns="['type', 'when', 'onHand', 'reserved']"
      mono-first
    />
  </AboutBlock>
  <AboutBlock section="data" block="concurrency">
    <AboutCode :snippets="stockConcurrency" />
  </AboutBlock>
  <AboutBlock section="data" block="quantities">
    <AboutCode :snippets="exactQuantities" />
  </AboutBlock>
  <AboutDocs section="data" />
</template>
