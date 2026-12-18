import { readonly, ref } from 'vue'
import { updatePrimaryPalette } from '@primeuix/themes'

/**
 * Tema dell'interfaccia: modalità chiara/scura e colore principale.
 *
 * - Modalità scura: classe "app-dark" sull'elemento <html>, riconosciuta dal tema
 *   Aura di PrimeVue (opzione darkModeSelector in src/app/primevue.ts).
 * - Colore principale: la palette "primary" di Aura viene sostituita al volo con
 *   updatePrimaryPalette, senza ricaricare la pagina.
 * - Le scelte sono salvate solo nel browser (localStorage) e valgono anche nella
 *   pagina di login. L'accesso a localStorage è protetto da try/catch perché in
 *   alcuni contesti (navigazione privata, iframe) può non essere disponibile.
 */

/** Colori principali disponibili. */
export type AccentColor = 'green' | 'blue' | 'indigo'

export const ACCENT_COLORS: readonly AccentColor[] = ['green', 'blue', 'indigo']

/** Palette di Aura corrispondente a ogni colore principale. */
const AURA_PALETTE: Record<AccentColor, string> = {
  green: 'emerald',
  blue: 'blue',
  indigo: 'indigo',
}

const DARK_CLASS = 'app-dark'
const STORAGE_KEY = 'myerp.theme'
const SHADES = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950] as const

interface StoredTheme {
  dark: boolean
  accent: AccentColor
}

// Stato condiviso da tutti i componenti che usano useTheme().
const dark = ref(false)
const accent = ref<AccentColor>('green')

/** Legge le preferenze salvate; in caso di errore restituisce i default. */
function load(): StoredTheme {
  try {
    const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}') as Partial<StoredTheme>
    return {
      dark: parsed.dark === true,
      accent: ACCENT_COLORS.includes(parsed.accent as AccentColor)
        ? (parsed.accent as AccentColor)
        : 'green',
    }
  } catch {
    return { dark: false, accent: 'green' }
  }
}

/** Salva le preferenze correnti; un errore di scrittura non blocca l'interfaccia. */
function save(): void {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ dark: dark.value, accent: accent.value }))
  } catch {
    // Preferenze non salvate: restano valide solo per la sessione corrente.
  }
}

/** Applica la modalità chiara/scura al documento. */
function applyDark(): void {
  document.documentElement.classList.toggle(DARK_CLASS, dark.value)
}

/**
 * Applica il colore principale: ogni tonalità della palette "primary"
 * punta alla tonalità corrispondente della palette di Aura scelta
 * (es. primary.500 → {blue.500}).
 */
function applyAccent(): void {
  const name = AURA_PALETTE[accent.value]
  const palette = Object.fromEntries(SHADES.map((shade) => [shade, `{${name}.${shade}}`]))
  updatePrimaryPalette(palette)
}

/**
 * Applica le preferenze salvate. Va chiamata all'avvio, dopo l'installazione
 * di PrimeVue e prima del mount, per evitare un cambio di colori visibile.
 */
export function initTheme(): void {
  const stored = load()
  dark.value = stored.dark
  accent.value = stored.accent
  applyDark()
  applyAccent()
}

/**
 * Composable per leggere e modificare il tema dai componenti.
 */
export function useTheme() {
  /** Alterna modalità chiara e scura. */
  function toggleDark(): void {
    dark.value = !dark.value
    applyDark()
    save()
  }

  /** Imposta il colore principale. */
  function setAccent(color: AccentColor): void {
    accent.value = color
    applyAccent()
    save()
  }

  return {
    dark: readonly(dark),
    accent: readonly(accent),
    toggleDark,
    setAccent,
  }
}
