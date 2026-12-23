<script setup lang="ts">
import { pickingConfig } from '@/modules/picking/config'
import OrderStatusTag from '@/shared/components/orders/OrderStatusTag.vue'
import AboutBlock from '../../components/AboutBlock.vue'
import AboutCode from '../../components/AboutCode.vue'
import AboutDocs from '../../components/AboutDocs.vue'
import AboutHero from '../../components/AboutHero.vue'
import AboutTree from '../../components/AboutTree.vue'
import FrontendLayersDiagram from '../../components/diagrams/FrontendLayersDiagram.vue'
import ListMock from '../../components/diagrams/ListMock.vue'
import {
  httpClient,
  moduleRoutes,
  resourceApi,
  serverLists,
  sharedOrderComponents,
  translations,
} from '../../content/frontend'

/**
 * Sezione "Front-end": struttura, moduli e rotte, traduzioni, client HTTP, chiamate,
 * elenchi, ordini condivisi, stato e tema, qualità.
 * Gli stati dei prelievi sono disegnati con il componente reale e la configurazione del modulo.
 */
const pickingStatuses = Object.keys(pickingConfig.statusStyles)
</script>

<template>
  <AboutHero section="frontend" />
  <AboutBlock section="frontend" block="structure">
    <AboutTree source="about.frontend.structure" />
  </AboutBlock>
  <AboutBlock section="frontend" block="modules">
    <AboutCode :snippets="moduleRoutes" />
  </AboutBlock>
  <AboutBlock section="frontend" block="i18n">
    <AboutCode :snippets="translations" />
  </AboutBlock>
  <AboutBlock section="frontend" block="http">
    <FrontendLayersDiagram />
    <AboutCode :snippets="httpClient" />
  </AboutBlock>
  <AboutBlock section="frontend" block="api">
    <AboutCode :snippets="resourceApi" />
  </AboutBlock>
  <AboutBlock section="frontend" block="lists">
    <ListMock />
    <AboutCode :snippets="serverLists" />
  </AboutBlock>
  <AboutBlock section="frontend" block="orders">
    <div class="status-tags">
      <OrderStatusTag
        v-for="status in pickingStatuses"
        :key="status"
        :config="pickingConfig"
        :status="status"
      />
    </div>
    <AboutCode :snippets="sharedOrderComponents" />
  </AboutBlock>
  <AboutBlock section="frontend" block="state" />
  <AboutBlock section="frontend" block="quality" />
  <AboutDocs section="frontend" />
</template>

<style scoped lang="scss">
.status-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
</style>
