<script setup lang="ts">
import AboutBlock from '../../components/AboutBlock.vue'
import AboutCode from '../../components/AboutCode.vue'
import AboutDocs from '../../components/AboutDocs.vue'
import AboutHero from '../../components/AboutHero.vue'
import AboutSteps from '../../components/AboutSteps.vue'
import AboutTable from '../../components/AboutTable.vue'
import { gates, tokenRotation } from '../../content/security'

/** Sezione "Sicurezza": sessione, rotazione dei token, accesso, permessi, protezione dei dati. */

/** Icone delle fasi della sessione, nell'ordine dei testi. */
const sessionIcons = [
  'pi pi-sign-in',
  'pi pi-send',
  'pi pi-refresh',
  'pi pi-replay',
  'pi pi-sign-out',
]
</script>

<template>
  <AboutHero section="security" />
  <AboutBlock section="security" block="session">
    <AboutSteps source="about.security.session.steps" :icons="sessionIcons" />
  </AboutBlock>
  <AboutBlock section="security" block="rotation">
    <AboutCode :snippets="tokenRotation" />
  </AboutBlock>
  <AboutBlock section="security" block="login" />
  <AboutBlock section="security" block="authorization">
    <AboutTable
      source="about.security.authorization"
      :columns="['permission', 'roles', 'meaning']"
      mono-first
    />
    <AboutCode :snippets="gates" />
  </AboutBlock>
  <AboutBlock section="security" block="protection" />
  <AboutDocs section="security" />
</template>
