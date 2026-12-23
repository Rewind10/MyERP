<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

/**
 * Pannello di presentazione del progetto accanto al modulo di login: titolo, breve
 * descrizione, punti di forza, tecnologie principali e collegamento alla pagina pubblica
 * "Tecnologie e architettura" (/about). Testi in auth.project.* (locales/it/auth.json).
 */
const { t, tm, rt } = useI18n()

/** Icone dei punti di forza, nell'ordine dei testi. */
const featureIcons = ['pi pi-sitemap', 'pi pi-database', 'pi pi-shield']

/** Punti di forza: titolo e descrizione. */
const features = computed(() => {
  const list: unknown = tm('auth.project.features')
  return Array.isArray(list)
    ? list.map((item: Record<string, unknown>) => ({
        title: rt(item.title as string),
        text: rt(item.text as string),
      }))
    : []
})

/** Tecnologie principali. */
const technologies = computed(() => {
  const list: unknown = tm('auth.project.technologies')
  return Array.isArray(list) ? list.map((item) => rt(item as string)) : []
})
</script>

<template>
  <aside class="project-panel" aria-labelledby="project-panel-title">
    <div>
      <span class="eyebrow">{{ t('auth.project.eyebrow') }}</span>
      <h2 id="project-panel-title">{{ t('auth.project.title') }}</h2>
    </div>
    <p>{{ t('auth.project.description') }}</p>

    <ul class="features">
      <li v-for="(feature, index) in features" :key="feature.title">
        <i :class="featureIcons[index] ?? 'pi pi-check'" aria-hidden="true" />
        <div>
          <strong>{{ feature.title }}</strong>
          <span>{{ feature.text }}</span>
        </div>
      </li>
    </ul>

    <ul class="chips">
      <li v-for="technology in technologies" :key="technology">{{ technology }}</li>
    </ul>

    <RouterLink to="/about" class="cta">
      {{ t('auth.project.cta') }}
      <i class="pi pi-arrow-right" aria-hidden="true" />
    </RouterLink>
  </aside>
</template>

<style scoped lang="scss">
@use '@/assets/styles/variables' as *;
@use '@/assets/styles/mixins' as *;

.project-panel {
  position: relative;
  overflow: hidden;
  padding: 2.25rem;
  border-radius: $radius-xl;
  border: 1px solid color-mix(in srgb, var(--p-primary-color) 25%, transparent);
  background: linear-gradient(
    150deg,
    color-mix(in srgb, var(--p-primary-color) 22%, var(--app-surface)) 0%,
    color-mix(in srgb, var(--p-indigo-500) 16%, var(--app-surface)) 100%
  );
  box-shadow: var(--app-shadow);
  display: flex;
  flex-direction: column;
  gap: 1.125rem;
  color: var(--app-heading);

  // Cerchio decorativo in basso a destra.
  &::after {
    content: '';
    position: absolute;
    right: -60px;
    bottom: -60px;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    background: color-mix(in srgb, var(--app-surface) 30%, transparent);
    pointer-events: none;
  }

  > * {
    position: relative;
    z-index: 1;
  }

  .eyebrow {
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--p-primary-color);
  }

  h2 {
    margin: 0.25rem 0 0;
    font-size: 1.375rem;
    line-height: 1.25;
  }

  p {
    margin: 0;
    font-size: 0.875rem;
    line-height: 1.6;
    color: var(--p-text-color);
  }

  ul {
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .features {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;

    li {
      display: flex;
      gap: 0.75rem;
      align-items: flex-start;
      font-size: 0.84375rem;
      line-height: 1.45;
    }

    .pi {
      width: 32px;
      height: 32px;
      flex-shrink: 0;
      border-radius: $radius-md;
      display: grid;
      place-items: center;
      background: color-mix(in srgb, var(--app-surface) 80%, transparent);
      color: var(--p-primary-color);
    }

    strong {
      display: block;
    }

    span {
      font-size: 0.78125rem;
      color: var(--p-text-muted-color);
    }
  }

  .chips {
    display: flex;
    flex-wrap: wrap;
    gap: 0.375rem;

    li {
      padding: 0.1875rem 0.625rem;
      border-radius: 999px;
      background: color-mix(in srgb, var(--app-surface) 80%, transparent);
      font-size: 0.71875rem;
      font-weight: 600;
    }
  }

  .cta {
    margin-top: auto;
    align-self: flex-start;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.625rem 1rem;
    border-radius: $radius-md;
    background: var(--app-surface);
    box-shadow: var(--app-shadow);
    color: var(--p-primary-color);
    font-size: 0.875rem;
    font-weight: 600;
    text-decoration: none;
    transition: transform 0.2s ease;

    .pi {
      transition: transform 0.2s ease;
    }

    &:hover {
      transform: translateY(-1px);

      .pi {
        transform: translateX(3px);
      }
    }

    @include focus-ring;

    @include reduced-motion {
      transition: none;

      &:hover,
      &:hover .pi {
        transform: none;
      }
    }
  }

  @include mobile {
    padding: 1.5rem;
  }
}
</style>
