<script setup lang="ts">
import AboutBlock from '../../components/AboutBlock.vue'
import AboutDocs from '../../components/AboutDocs.vue'
import AboutHero from '../../components/AboutHero.vue'
import AboutSteps from '../../components/AboutSteps.vue'
import AboutTable from '../../components/AboutTable.vue'

/** Sezione "Qualità e rilascio": controlli, ambiente, documentazione, versioni, rilascio. */

/** Icone delle fasi del rilascio, nell'ordine dei testi. */
const releaseIcons = ['pi pi-verified', 'pi pi-cog', 'pi pi-tag', 'pi pi-server', 'pi pi-undo']
</script>

<template>
  <AboutHero section="quality" />
  <AboutBlock section="quality" block="checks">
    <AboutTable source="about.quality.checks" :columns="['part', 'tool', 'checks']" />
  </AboutBlock>
  <AboutBlock section="quality" block="environment">
    <AboutTable source="about.quality.environment" :columns="['service', 'role']" mono-first />
  </AboutBlock>
  <AboutBlock section="quality" block="documentation">
    <AboutTable source="about.quality.documentation" :columns="['number', 'topic']" mono-first />
  </AboutBlock>
  <AboutBlock section="quality" block="versions" />
  <AboutBlock section="quality" block="release">
    <AboutSteps source="about.quality.release.steps" :icons="releaseIcons" />
  </AboutBlock>
  <AboutDocs section="quality" />
</template>
