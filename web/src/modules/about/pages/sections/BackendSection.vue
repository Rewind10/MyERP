<script setup lang="ts">
import AboutBlock from '../../components/AboutBlock.vue'
import AboutCode from '../../components/AboutCode.vue'
import AboutDocs from '../../components/AboutDocs.vue'
import AboutHero from '../../components/AboutHero.vue'
import AboutSteps from '../../components/AboutSteps.vue'
import AboutTable from '../../components/AboutTable.vue'
import AboutTree from '../../components/AboutTree.vue'
import BackendModulesDiagram from '../../components/diagrams/BackendModulesDiagram.vue'
import {
  dependencyInjection,
  moduleLoading,
  requestFlow,
  sharedOrders,
  uniformErrors,
} from '../../content/backend'

/**
 * Sezione "Back-end": struttura, caricamento dei moduli, contratti, dependency injection,
 * percorso di una richiesta, errori, parti comuni degli ordini, traduzioni, qualità.
 */

/** Icone dei passaggi del percorso di una richiesta, nell'ordine dei testi. */
const requestIcons = [
  'pi pi-globe',
  'pi pi-lock',
  'pi pi-check-square',
  'pi pi-arrows-h',
  'pi pi-bolt',
  'pi pi-database',
  'pi pi-code',
]
</script>

<template>
  <AboutHero section="backend" />
  <AboutBlock section="backend" block="structure">
    <AboutTree source="about.backend.structure" />
  </AboutBlock>
  <AboutBlock section="backend" block="loading">
    <AboutCode :snippets="moduleLoading" />
  </AboutBlock>
  <AboutBlock section="backend" block="contracts">
    <BackendModulesDiagram />
    <AboutTable
      source="about.backend.contracts"
      :columns="['name', 'module', 'purpose']"
      mono-first
    />
  </AboutBlock>
  <AboutBlock section="backend" block="di">
    <AboutCode :snippets="dependencyInjection" />
  </AboutBlock>
  <AboutBlock section="backend" block="request">
    <AboutSteps source="about.backend.request.steps" :icons="requestIcons" />
    <AboutCode :snippets="requestFlow" />
  </AboutBlock>
  <AboutBlock section="backend" block="errors">
    <AboutCode :snippets="uniformErrors" />
  </AboutBlock>
  <AboutBlock section="backend" block="orders">
    <AboutCode :snippets="sharedOrders" />
  </AboutBlock>
  <AboutBlock section="backend" block="i18n" />
  <AboutBlock section="backend" block="quality" />
  <AboutDocs section="backend" />
</template>
