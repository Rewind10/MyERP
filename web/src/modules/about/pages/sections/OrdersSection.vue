<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import { pickingConfig } from '@/modules/picking/config'
import { replenishmentConfig } from '@/modules/replenishment/config'
import AboutBlock from '../../components/AboutBlock.vue'
import AboutCode from '../../components/AboutCode.vue'
import AboutDocs from '../../components/AboutDocs.vue'
import AboutHero from '../../components/AboutHero.vue'
import AboutSteps from '../../components/AboutSteps.vue'
import AboutTable from '../../components/AboutTable.vue'
import StateFlow from '../../components/diagrams/StateFlow.vue'
import { domainEvents, orderStates, stockEffects } from '../../content/orders'

/**
 * Sezione "Ordini": ciclo di vita (con le etichette reali degli stati), effetti sulle
 * giacenze, regole, eventi e notifiche.
 */
const { t } = useI18n()

/** Sequenze degli stati: per ogni stato il ruolo che vi porta l'ordine. */
const replenishmentSteps = [
  { status: 'draft' },
  { status: 'submitted', actor: 'agent' },
  { status: 'accepted', actor: 'admin' },
  { status: 'shipped', actor: 'admin' },
  { status: 'received', actor: 'operator' },
]
const pickingSteps = [
  { status: 'draft' },
  { status: 'submitted', actor: 'agent' },
  { status: 'in_preparation', actor: 'operator' },
  { status: 'prepared', actor: 'operator' },
  { status: 'shipped', actor: 'operator' },
]

/** Icone dei passaggi del flusso di produzione degli eventi, nell'ordine dei testi. */
const eventIcons = [
  'pi pi-bolt',
  'pi pi-megaphone',
  'pi pi-sitemap',
  'pi pi-list',
  'pi pi-envelope',
  'pi pi-clock',
]
</script>

<template>
  <AboutHero section="orders" />
  <AboutBlock section="orders" block="lifecycle">
    <div class="flows">
      <StateFlow
        :title="t('about.orders.lifecycle.replenishment')"
        :config="replenishmentConfig"
        :steps="replenishmentSteps"
        :branch="{ from: 'submitted', status: 'rejected', actor: 'admin' }"
      />
      <StateFlow
        :title="t('about.orders.lifecycle.picking')"
        :config="pickingConfig"
        :steps="pickingSteps"
        :branch="{ from: 'submitted', status: 'rejected', actor: 'operator' }"
      />
    </div>
    <AboutCode :snippets="orderStates" />
  </AboutBlock>
  <AboutBlock section="orders" block="stock">
    <AboutTable source="about.orders.stock" :columns="['transition', 'effect']" />
    <AboutCode :snippets="stockEffects" />
  </AboutBlock>
  <AboutBlock section="orders" block="rules" />
  <AboutBlock section="orders" block="events">
    <AboutSteps source="about.orders.events.steps" :icons="eventIcons" />
    <AboutCode :snippets="domainEvents" />
  </AboutBlock>
  <AboutDocs section="orders" />
</template>

<style scoped lang="scss">
.flows {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}
</style>
