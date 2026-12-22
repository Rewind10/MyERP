<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'

import { APP_VERSION } from '@/app/version'
import type { SplashReason } from '@/core/splash/splashStore'

/**
 * Schermata di avvio a tutto schermo, mostrata da App.vue durante il ripristino della
 * sessione (solo se nel browser risulta un accesso precedente), il login e il logout.
 * Il motivo (proprietà `reason`) sceglie il testo per i lettori di schermo e le fasi
 * mostrate a rotazione.
 *
 * Composizione:
 * - sfondo con aloni sfumati nelle tonalità del colore principale, una griglia leggera
 *   e qualche scintilla che sale;
 * - un pannello traslucido con la rete di distribuzione: la sede al centro (marchio a
 *   quattro tessere con anello tratteggiato e alone), tre hub alla stessa distanza e due
 *   clienti per hub. I colli partono dalla sede verso gli hub, che si illuminano all'arrivo,
 *   e da ogni hub verso i suoi clienti, dove compare una spunta di consegna;
 * - il nome, le cui lettere entrano in sequenza e poi sono attraversate da un'onda,
 *   il sottotitolo, una barra indeterminata e le fasi di avvio che scorrono;
 * - la versione in basso.
 *
 * La geometria della rete non è scritta a mano: posizioni dei nodi, percorsi e ritardi
 * dei colli si calcolano da NETWORK e TIMING, così basta cambiare un valore (distanze,
 * angoli, tempi) per ridisegnarla. Il tema chiaro/scuro e il colore principale seguono
 * le variabili del tema (classe .app-dark e --p-primary-*).
 * Con "riduci movimento" attivo nel sistema la composizione resta ferma, senza colli.
 */
const props = defineProps<{
  /** Motivo della schermata: ripristino della sessione, login o logout. */
  reason: SplashReason
}>()

const { t } = useI18n()

/** Parametri geometrici della rete (in px, nel sistema di coordinate del disegno). */
const NETWORK = {
  /** Dimensioni dell'area di disegno. */
  width: 520,
  height: 440,
  /** Posizione della sede. */
  center: { x: 260, y: 180 },
  /** Distanza sede → hub, uguale per tutti gli hub. */
  hubDistance: 125,
  /** Angoli degli hub in gradi (0 = destra, 90 = basso): a 120° l'uno dall'altro. */
  hubAngles: [-150, -30, 90],
  /** Distanza hub → cliente, uguale per tutti i clienti. */
  clientDistance: 80,
  /** Apertura dei due rami di ogni hub rispetto alla direzione sede → hub, in gradi. */
  clientSpread: 30,
  /** Margini che le linee lasciano attorno a sede (oltre il marchio), hub e clienti. */
  clearance: { hq: 50, hub: 26, client: 18 },
} as const

/** Tempi delle animazioni (in secondi). */
const TIMING = {
  /** Durata di un ciclo completo dei colli (deve coincidere con $cycle nello stile). */
  cycle: 3.6,
  /** Ritardo tra la partenza dei colli verso un hub e il successivo. */
  hubStagger: 0.35,
  /** Ritardo tra l'arrivo all'hub e la partenza verso i clienti. */
  clientDelay: 1.35,
  /** Ritardo tra i due rami di uno stesso hub. */
  clientStagger: 0.2,
} as const

/**
 * Fasi mostrate a rotazione per ogni motivo (chiavi in common.splash.steps.<motivo>)
 * e intervallo tra una fase e la successiva, in millisecondi. Login e logout durano
 * poco (almeno SPLASH_MIN_DURATION_MS), quindi le loro fasi si alternano più in fretta.
 */
const STEPS: Record<SplashReason, { keys: readonly string[]; interval: number }> = {
  restore: { keys: ['connecting', 'session', 'profile', 'workspace'], interval: 1800 },
  login: { keys: ['credentials', 'profile', 'workspace'], interval: 600 },
  logout: { keys: ['closing', 'exiting'], interval: 700 },
}

/** Scintille dello sfondo: posizione in %, ritardo e durata in secondi. */
const SPARKS = [
  { x: 12, y: 70, delay: 0, duration: 7 },
  { x: 22, y: 25, delay: 1.5, duration: 9 },
  { x: 35, y: 85, delay: 3, duration: 8 },
  { x: 68, y: 15, delay: 0.8, duration: 10 },
  { x: 80, y: 60, delay: 2.2, duration: 7.5 },
  { x: 90, y: 30, delay: 4, duration: 9 },
  { x: 55, y: 90, delay: 5, duration: 8.5 },
  { x: 8, y: 40, delay: 6, duration: 10 },
] as const

interface Point {
  x: number
  y: number
}

/** Tratto percorso dai colli, con il ritardo di partenza. */
interface Route {
  path: string
  delay: number
}

/** Nodo della rete con la posizione dell'etichetta. */
interface NetworkNode extends Point {
  /** Hub: etichetta a destra o a sinistra. Cliente: sopra o sotto. */
  label: 'right' | 'left' | 'above' | 'below'
  /** Ritardo dell'animazione del nodo (illuminazione dell'hub, spunta del cliente). */
  delay: number
}

/** Punto a distanza `distance` da `origin` nella direzione `angle` (gradi). */
function pointAt(origin: Point, angle: number, distance: number): Point {
  const radians = (angle * Math.PI) / 180
  return { x: origin.x + distance * Math.cos(radians), y: origin.y + distance * Math.sin(radians) }
}

/**
 * Percorso rettilineo da `from` a `to`, accorciato ai due capi dei margini indicati,
 * così che la linea parta e arrivi fuori dai nodi.
 */
function segment(from: Point, to: Point, startClearance: number, endClearance: number): string {
  const length = Math.hypot(to.x - from.x, to.y - from.y)
  const ux = (to.x - from.x) / length
  const uy = (to.y - from.y) / length
  const sx = from.x + ux * startClearance
  const sy = from.y + uy * startClearance
  const ex = to.x - ux * endClearance
  const ey = to.y - uy * endClearance
  return `M${sx.toFixed(1)} ${sy.toFixed(1)} L${ex.toFixed(1)} ${ey.toFixed(1)}`
}

/** Hub, clienti e percorsi calcolati dai parametri di NETWORK e TIMING. */
const network = computed(() => {
  const hubs: NetworkNode[] = []
  const clients: NetworkNode[] = []
  const routes: Route[] = []
  const { center, clearance } = NETWORK

  NETWORK.hubAngles.forEach((angle, hubIndex) => {
    const hub = pointAt(center, angle, NETWORK.hubDistance)
    const hubDelay = hubIndex * TIMING.hubStagger
    // Etichetta a destra, tranne per gli hub sul lato destro della sede.
    hubs.push({ ...hub, label: hub.x > center.x + 1 ? 'left' : 'right', delay: hubDelay })
    routes.push({ path: segment(center, hub, clearance.hq, clearance.hub), delay: hubDelay })

    ;[-NETWORK.clientSpread, NETWORK.clientSpread].forEach((spread, branch) => {
      const client = pointAt(hub, angle + spread, NETWORK.clientDistance)
      const clientDelay = hubDelay + TIMING.clientDelay + branch * TIMING.clientStagger
      // Etichetta sopra per i clienti nettamente più in alto del loro hub, altrimenti sotto:
      // sempre dalla parte opposta alla linea che arriva dall'hub.
      const label = client.y < hub.y - NETWORK.clientDistance / 2 ? 'above' : 'below'
      clients.push({ ...client, label, delay: clientDelay })
      routes.push({ path: segment(hub, client, clearance.hub, clearance.client), delay: clientDelay })
    })
  })

  return { hubs, clients, routes }
})

/** Lettere del nome, animate una per una. */
const nameLetters = computed(() => Array.from(t('common.appName')))

/** Fase di avvio corrente, cambiata a intervalli regolari. */
// Login e logout non ricominciano dalla prima fase: si fermano sull'ultima.
const stepIndex = ref(0)
const steps = computed(() => STEPS[props.reason])
const currentStep = computed(
  () => t(`common.splash.steps.${props.reason}.${steps.value.keys[stepIndex.value]}`),
)
let stepTimer: ReturnType<typeof setInterval> | undefined

onMounted(() => {
  stepTimer = setInterval(() => {
    const last = steps.value.keys.length - 1
    if (props.reason === 'restore') {
      stepIndex.value = stepIndex.value === last ? 0 : stepIndex.value + 1
    } else if (stepIndex.value < last) {
      stepIndex.value++
    }
  }, steps.value.interval)
})

onBeforeUnmount(() => clearInterval(stepTimer))

/** Posizione di un nodo in percentuale dell'area di disegno. */
function nodeStyle(node: Point, delay = 0): Record<string, string> {
  return {
    left: `${(node.x / NETWORK.width) * 100}%`,
    top: `${(node.y / NETWORK.height) * 100}%`,
    animationDelay: `${delay}s`,
  }
}
</script>

<template>
  <div class="splash" role="status" :aria-label="t(`common.splash.status.${reason}`)">
    <span class="blob blob--one" aria-hidden="true" />
    <span class="blob blob--two" aria-hidden="true" />
    <span class="blob blob--three" aria-hidden="true" />
    <span class="grid" aria-hidden="true" />
    <span
      v-for="(spark, index) in SPARKS"
      :key="index"
      class="spark"
      aria-hidden="true"
      :style="{
        left: `${spark.x}%`,
        top: `${spark.y}%`,
        animationDelay: `${spark.delay}s`,
        animationDuration: `${spark.duration}s`,
      }"
    />

    <div class="glass">
      <div
        class="chain"
        aria-hidden="true"
        :style="{ width: `${NETWORK.width}px`, height: `${NETWORK.height}px` }"
      >
        <svg :viewBox="`0 0 ${NETWORK.width} ${NETWORK.height}`">
          <path v-for="(route, index) in network.routes" :key="index" class="route" :d="route.path" />
        </svg>

        <span
          v-for="(route, index) in network.routes"
          :key="`package-${index}`"
          class="package"
          :style="{ offsetPath: `path('${route.path}')`, animationDelay: `${route.delay}s` }"
        />

        <div class="node hq" :style="nodeStyle(NETWORK.center)">
          <span class="orbit" />
          <span class="core-glow" />
          <span class="tiles"><span /><span /><span /><span /></span>
          <span class="label label--below">{{ t('common.splash.headquarters') }}</span>
        </div>

        <div
          v-for="(hub, index) in network.hubs"
          :key="`hub-${index}`"
          class="node hub"
          :style="nodeStyle(hub, hub.delay)"
        >
          <i class="pi pi-building" />
          <span class="label" :class="`label--${hub.label}`">{{ t('common.splash.hub') }}</span>
        </div>

        <div
          v-for="(client, index) in network.clients"
          :key="`client-${index}`"
          class="node client"
          :style="nodeStyle(client)"
        >
          <i class="pi pi-user" />
          <span class="done" :style="{ animationDelay: `${client.delay}s` }">
            <i class="pi pi-check" />
          </span>
          <span class="label" :class="`label--${client.label}`">{{ t('common.splash.customer') }}</span>
        </div>
      </div>

      <div class="name">
        <span v-for="(letter, index) in nameLetters" :key="index" :style="{ '--i': index }">
          {{ letter }}
        </span>
      </div>
      <span class="tagline">{{ t('common.splash.tagline') }}</span>
      <span class="progress" aria-hidden="true" />
      <span class="step">
        <Transition name="step" mode="out-in">
          <span :key="stepIndex">{{ currentStep }}</span>
        </Transition>
      </span>
    </div>

    <span class="version">{{ t('common.version', { version: APP_VERSION }) }}</span>
  </div>
</template>

<style scoped lang="scss">
@use '@/assets/styles/mixins' as *;

// Durata di un ciclo dei colli: deve coincidere con TIMING.cycle.
$cycle: 3.6s;

.splash {
  // Tema chiaro (predefinito).
  --splash-bg: radial-gradient(
    120% 120% at 0% 0%,
    color-mix(in srgb, var(--p-primary-color) 14%, #fff) 0%,
    var(--app-background) 55%,
    #eef1f5 100%
  );
  --splash-blob-opacity: 0.35;
  --splash-grid-color: var(--app-heading);
  --splash-grid-opacity: 0.07;
  --splash-glass-bg: rgb(255 255 255 / 0.62);
  --splash-glass-border: rgb(255 255 255 / 0.9);
  --splash-glass-shadow: 0 30px 70px rgb(16 24 40 / 0.14);
  --splash-text: var(--app-heading);
  --splash-text-soft: var(--p-text-muted-color);
  --splash-route: color-mix(in srgb, var(--p-primary-color) 35%, transparent);
  --splash-node-bg: #fff;
  --splash-node-border: color-mix(in srgb, var(--p-primary-color) 18%, #e8e9ec);
  --splash-track: color-mix(in srgb, var(--p-primary-color) 15%, transparent);
  --splash-glow: color-mix(in srgb, var(--p-primary-color) 45%, transparent);
  --splash-package: #f59e0b;
  --splash-delivered: #22c55e;

  position: fixed;
  inset: 0;
  // Sopra il layout, la barra in alto e gli overlay di PrimeVue.
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  background: var(--splash-bg);
  color: var(--splash-text);
  user-select: none;
}

// Tema scuro.
:global(.app-dark) .splash {
  --splash-bg: radial-gradient(
    120% 120% at 0% 0%,
    color-mix(in srgb, var(--p-primary-color) 40%, #0b1220) 0%,
    #0b1220 55%,
    #050913 100%
  );
  --splash-blob-opacity: 0.55;
  --splash-grid-color: #fff;
  --splash-grid-opacity: 0.12;
  --splash-glass-bg: rgb(255 255 255 / 0.07);
  --splash-glass-border: rgb(255 255 255 / 0.14);
  --splash-glass-shadow: 0 30px 80px rgb(0 0 0 / 0.35);
  --splash-text: #fff;
  --splash-text-soft: rgb(255 255 255 / 0.65);
  --splash-route: color-mix(in srgb, var(--p-primary-300) 45%, transparent);
  --splash-node-bg: rgb(255 255 255 / 0.1);
  --splash-node-border: rgb(255 255 255 / 0.2);
  --splash-track: rgb(255 255 255 / 0.12);
}

// ---- Sfondo -------------------------------------------------------------------

.blob {
  position: absolute;
  aspect-ratio: 1;
  border-radius: 50%;
  filter: blur(70px);
  opacity: var(--splash-blob-opacity);
  animation: drift 10s ease-in-out infinite alternate;

  &--one {
    top: -18%;
    left: -10%;
    width: 46%;
    background: var(--p-primary-color);
  }

  &--two {
    right: -8%;
    bottom: -20%;
    width: 40%;
    background: var(--p-primary-700);
    animation-delay: -4s;
  }

  &--three {
    bottom: 10%;
    left: 18%;
    width: 26%;
    background: var(--p-primary-300);
    opacity: calc(var(--splash-blob-opacity) * 0.6);
    animation-delay: -7s;
  }
}

.grid {
  position: absolute;
  inset: 0;
  opacity: var(--splash-grid-opacity);
  background-image:
    linear-gradient(var(--splash-grid-color) 1px, transparent 1px),
    linear-gradient(90deg, var(--splash-grid-color) 1px, transparent 1px);
  background-size: 48px 48px;
  mask: radial-gradient(60% 60% at 50% 50%, #000 0%, transparent 100%);
}

.spark {
  position: absolute;
  width: 4px;
  height: 4px;
  border-radius: 50%;
  background: var(--p-primary-color);
  box-shadow: 0 0 8px var(--p-primary-color);
  opacity: 0;
  animation: rise linear infinite;
}

// ---- Pannello traslucido ------------------------------------------------------

.glass {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.875rem;
  padding: 1.75rem 2.5rem 1.625rem;
  border-radius: 24px;
  background: var(--splash-glass-bg);
  border: 1px solid var(--splash-glass-border);
  backdrop-filter: blur(18px);
  box-shadow: var(--splash-glass-shadow);

  // Su schermi bassi o stretti il pannello si riduce in proporzione.
  @media (max-height: 820px) {
    zoom: 0.85;
  }

  @media (max-height: 680px) {
    zoom: 0.7;
  }

  @include mobile {
    zoom: 0.62;
  }
}

// ---- Rete di distribuzione ----------------------------------------------------

.chain {
  position: relative;
  margin-bottom: 0.625rem;

  svg {
    position: absolute;
    inset: 0;
    overflow: visible;
  }
}

.route {
  fill: none;
  stroke: var(--splash-route);
  stroke-width: 2;
  stroke-dasharray: 5 6;
  animation: dash 1.2s linear infinite;
}

.package {
  position: absolute;
  top: 0;
  left: 0;
  width: 10px;
  height: 10px;
  border-radius: 3px;
  background: var(--splash-package);
  box-shadow: 0 2px 8px color-mix(in srgb, var(--splash-package) 55%, transparent);
  opacity: 0;
  animation: travel $cycle ease-in-out infinite;

  // Scia dietro il collo, nella direzione di marcia.
  &::after {
    content: '';
    position: absolute;
    top: 50%;
    right: 100%;
    width: 18px;
    height: 3px;
    border-radius: 999px;
    transform: translateY(-50%);
    background: linear-gradient(90deg, transparent, color-mix(in srgb, var(--splash-package) 70%, transparent));
  }
}

.node {
  position: absolute;
  display: flex;
  align-items: center;
  justify-content: center;
  transform: translate(-50%, -50%);
}

.label {
  position: absolute;
  font-size: 0.6875rem;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  white-space: nowrap;
  color: var(--splash-text-soft);

  &--below,
  &--above {
    left: 50%;
    transform: translateX(-50%);
  }

  &--below {
    top: calc(100% + 6px);
  }

  &--above {
    bottom: calc(100% + 6px);
  }

  &--right,
  &--left {
    top: 50%;
    transform: translateY(-50%);
  }

  &--right {
    left: calc(100% + 8px);
  }

  &--left {
    right: calc(100% + 8px);
  }
}

// Sede: marchio a quattro tessere, anello tratteggiato che ruota e alone che "respira".
.hq {
  z-index: 1;
  width: 64px;
  height: 64px;
}

.tiles {
  display: grid;
  grid-template-columns: repeat(2, 26px);
  gap: 5px;

  span {
    width: 26px;
    height: 26px;
    border-radius: 7px;
    background: linear-gradient(135deg, var(--p-primary-300), var(--p-primary-color));
    animation: assemble 2.4s ease-in-out infinite;

    &:nth-child(2) {
      --x: 5px;
      --y: -5px;
      background: linear-gradient(135deg, var(--p-primary-200), var(--p-primary-700));
      animation-delay: 0.15s;
    }

    &:nth-child(3) {
      --x: -5px;
      --y: 5px;
      background: linear-gradient(135deg, var(--p-primary-100), var(--p-primary-400));
      animation-delay: 0.3s;
    }

    &:nth-child(4) {
      --x: 5px;
      --y: 5px;
      animation-delay: 0.45s;
    }
  }
}

.orbit {
  position: absolute;
  inset: -14px;
  border-radius: 50%;
  border: 1.5px dashed var(--splash-route);
  animation: spin 14s linear infinite;
}

.core-glow {
  position: absolute;
  inset: -4px;
  z-index: -1;
  border-radius: 22px;
  background: radial-gradient(circle, var(--splash-glow), transparent 70%);
  filter: blur(12px);
  animation: breathe 2.4s ease-in-out infinite;
}

// Hub: si illumina quando arriva il collo.
.hub {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  background: var(--splash-node-bg);
  border: 1px solid var(--splash-node-border);
  color: var(--p-primary-color);
  font-size: 1.125rem;
  box-shadow: 0 6px 16px color-mix(in srgb, var(--p-primary-color) 18%, transparent);
  animation: arrive $cycle ease-out infinite;
}

// Cliente: spunta verde alla consegna.
.client {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: var(--splash-node-bg);
  border: 1px solid var(--splash-node-border);
  color: var(--splash-text-soft);
  font-size: 0.8125rem;
}

.done {
  position: absolute;
  right: -5px;
  bottom: -5px;
  width: 14px;
  height: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: var(--splash-delivered);
  color: #fff;
  font-size: 0.4375rem;
  box-shadow: 0 2px 6px color-mix(in srgb, var(--splash-delivered) 50%, transparent);
  transform: scale(0);
  animation: delivered $cycle ease-out infinite;
}

// ---- Testi --------------------------------------------------------------------

// Nome: le lettere entrano in sequenza (da sfocate a nitide), poi un'onda le attraversa.
.name {
  display: flex;
  font-size: 2.375rem;
  font-weight: 800;
  letter-spacing: -0.03em;
  line-height: 1;
  text-shadow:
    0 1px 0 rgb(255 255 255 / 0.4),
    0 8px 24px color-mix(in srgb, var(--p-primary-color) 25%, transparent);

  span {
    display: inline-block;
    opacity: 0;
    filter: blur(6px);
    transform: translateY(14px);
    animation:
      letter 0.7s cubic-bezier(0.2, 0.8, 0.2, 1) forwards,
      wave 4s ease-in-out infinite;
    animation-delay:
      calc(var(--i) * 70ms + 200ms),
      calc(var(--i) * 90ms + 1.6s);
  }
}

:global(.app-dark) .splash .name {
  text-shadow: 0 8px 28px color-mix(in srgb, var(--p-primary-color) 55%, transparent);
}

.tagline {
  font-size: 0.75rem;
  font-weight: 600;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--splash-text-soft);
  opacity: 0;
  animation: fade-up 0.6s ease-out 0.75s forwards;
}

// Barra indeterminata con un riflesso che scorre.
.progress {
  position: relative;
  width: 220px;
  height: 4px;
  margin-top: 0.25rem;
  overflow: hidden;
  border-radius: 999px;
  background: var(--splash-track);

  &::after {
    content: '';
    position: absolute;
    inset: 0;
    width: 45%;
    border-radius: 999px;
    background: linear-gradient(
      90deg,
      transparent,
      var(--p-primary-300),
      var(--p-primary-color),
      var(--p-primary-300),
      transparent
    );
    animation: slide 1.4s ease-in-out infinite;
  }
}

// Fasi di avvio: ogni testo scorre verso l'alto e lascia il posto al successivo.
.step {
  height: 1.125rem;
  overflow: hidden;
  font-size: 0.8125rem;
  color: var(--splash-text-soft);

  span {
    display: inline-block;
  }
}

.step-enter-active {
  transition:
    opacity 0.25s ease-out,
    transform 0.25s ease-out;
}

.step-leave-active {
  transition:
    opacity 0.2s ease-in,
    transform 0.2s ease-in;
}

.step-enter-from {
  opacity: 0;
  transform: translateY(12px);
}

.step-leave-to {
  opacity: 0;
  transform: translateY(-12px);
}

.version {
  position: absolute;
  bottom: 1.125rem;
  font-size: 0.75rem;
  color: var(--splash-text-soft);
  opacity: 0.8;
}

// ---- Animazioni ---------------------------------------------------------------

@keyframes drift {
  to {
    transform: translate(40px, 30px) scale(1.12);
  }
}

@keyframes rise {
  0% {
    opacity: 0;
    transform: translateY(0);
  }

  20% {
    opacity: 0.6;
  }

  100% {
    opacity: 0;
    transform: translateY(-90px);
  }
}

@keyframes dash {
  to {
    stroke-dashoffset: -22;
  }
}

@keyframes travel {
  0% {
    offset-distance: 0%;
    opacity: 0;
  }

  6% {
    opacity: 1;
  }

  34% {
    offset-distance: 100%;
    opacity: 1;
  }

  40%,
  100% {
    offset-distance: 100%;
    opacity: 0;
  }
}

@keyframes assemble {
  0%,
  50%,
  100% {
    transform: translate(0, 0) rotate(0);
  }

  25% {
    transform: translate(var(--x, -5px), var(--y, -5px)) rotate(-8deg);
  }
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes breathe {
  0%,
  100% {
    opacity: 0.6;
    transform: scale(1);
  }

  50% {
    opacity: 1;
    transform: scale(1.12);
  }
}

@keyframes arrive {
  0%,
  30%,
  60%,
  100% {
    background: var(--splash-node-bg);
    color: var(--p-primary-color);
    box-shadow: 0 6px 16px color-mix(in srgb, var(--p-primary-color) 18%, transparent);
  }

  36% {
    background: var(--p-primary-color);
    color: var(--p-primary-contrast-color);
    box-shadow:
      0 0 0 8px color-mix(in srgb, var(--p-primary-color) 18%, transparent),
      0 6px 22px color-mix(in srgb, var(--p-primary-color) 45%, transparent);
  }
}

@keyframes delivered {
  0%,
  32%,
  80%,
  100% {
    transform: scale(0);
  }

  38% {
    transform: scale(1.25);
  }

  44%,
  70% {
    transform: scale(1);
  }
}

@keyframes letter {
  to {
    opacity: 1;
    filter: none;
    transform: none;
  }
}

@keyframes wave {
  0%,
  14%,
  100% {
    transform: translateY(0);
    color: inherit;
  }

  6% {
    transform: translateY(-5px);
    color: var(--p-primary-color);
  }
}

@keyframes fade-up {
  from {
    opacity: 0;
    transform: translateY(6px);
  }

  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes slide {
  from {
    transform: translateX(-110%);
  }

  to {
    transform: translateX(240%);
  }
}

// ---- Riduci movimento: composizione ferma, senza colli né scintille -------------

@include reduced-motion {
  .splash *,
  .splash *::after {
    animation: none !important;
    transition: none !important;
  }

  .package,
  .spark {
    display: none;
  }

  .done {
    transform: none;
  }

  .name span,
  .tagline {
    opacity: 1;
    filter: none;
    transform: none;
  }

  .progress::after {
    left: 30%;
  }
}
</style>
