<script setup lang="ts">
import AboutBlock from '../../components/AboutBlock.vue'
import AboutDocs from '../../components/AboutDocs.vue'
import AboutHero from '../../components/AboutHero.vue'
import AboutTable from '../../components/AboutTable.vue'
import AboutTree from '../../components/AboutTree.vue'
import ArchitectureDiagram from '../../components/diagrams/ArchitectureDiagram.vue'
import DomainFlowDiagram from '../../components/diagrams/DomainFlowDiagram.vue'

/** Sezione "Panoramica": dominio, ruoli, architettura, repository, tecnologie, perimetro della demo. */
</script>

<template>
  <AboutHero section="overview" />
  <AboutBlock section="overview" block="purpose">
    <DomainFlowDiagram />
  </AboutBlock>
  <AboutBlock section="overview" block="roles">
    <AboutTable source="about.overview.roles" :columns="['role', 'scope', 'actions']" />
  </AboutBlock>
  <AboutBlock section="overview" block="architecture">
    <ArchitectureDiagram />
  </AboutBlock>
  <AboutBlock section="overview" block="repository">
    <AboutTree source="about.overview.repository" />
  </AboutBlock>
  <AboutBlock section="overview" block="stack">
    <AboutTable source="about.overview.stack" :columns="['area', 'tech', 'why']" />
  </AboutBlock>
  <AboutBlock section="overview" block="scope" />
  <AboutDocs section="overview" />
</template>
