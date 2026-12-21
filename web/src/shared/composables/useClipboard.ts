import { ref } from 'vue'

/**
 * Copia di un testo negli appunti con la Clipboard API.
 * `copied` resta vero per due secondi dopo una copia riuscita (per cambiare l'icona del pulsante).
 * La Clipboard API richiede HTTPS o localhost: altrove copy() restituisce false.
 */
export function useClipboard() {
  const copied = ref(false)
  let timer: ReturnType<typeof setTimeout> | null = null

  async function copy(text: string): Promise<boolean> {
    try {
      await navigator.clipboard.writeText(text)
    } catch {
      return false
    }
    copied.value = true
    if (timer) clearTimeout(timer)
    timer = setTimeout(() => (copied.value = false), 2000)
    return true
  }

  return { copied, copy }
}
