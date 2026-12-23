/**
 * Evidenziazione della sintassi per gli esempi di codice della pagina "Tecnologie e
 * architettura" (PHP, TypeScript, template Vue, JSON).
 *
 * Non serve un analizzatore completo: gli esempi sono brevi e scritti da noi, quindi basta
 * riconoscere commenti, stringhe, variabili PHP, tag, numeri e parole. Per le parole:
 * - parola chiave del linguaggio → "keyword";
 * - seguita da "(" → "function";
 * - con l'iniziale maiuscola (classi, interfacce, enum) → "type".
 * Evita di aggiungere una libreria di evidenziazione per poche righe di esempio.
 */

export type TokenType =
  'plain' | 'comment' | 'string' | 'keyword' | 'type' | 'function' | 'variable' | 'number' | 'tag'

export interface Token {
  type: TokenType
  text: string
}

/** Parole chiave di PHP e TypeScript (gli esempi usano solo questi due linguaggi). */
const KEYWORDS = new Set([
  'abstract',
  'array',
  'as',
  'async',
  'await',
  'bool',
  'class',
  'const',
  'default',
  'else',
  'export',
  'extends',
  'false',
  'final',
  'fn',
  'from',
  'function',
  'if',
  'implements',
  'import',
  'instanceof',
  'int',
  'interface',
  'let',
  'match',
  'new',
  'null',
  'parent',
  'private',
  'protected',
  'public',
  'readonly',
  'return',
  'self',
  'static',
  'string',
  'throw',
  'true',
  'type',
  'use',
  'void',
  'enum',
  'case',
  'foreach',
  'typeof',
])

/**
 * Un'unica espressione con un gruppo per tipo di elemento. L'ordine conta: commenti e
 * stringhe vanno riconosciuti prima di tutto il resto, perché possono contenere parole,
 * numeri e apostrofi. I tag dei template iniziano a inizio riga o dopo uno spazio, così
 * i generici di TypeScript (Promise<T>) e le frecce (->, =>) non sono scambiati per tag.
 */
const PATTERN = new RegExp(
  [
    String.raw`(?<comment>\/\/[^\n]*|\/\*[\s\S]*?\*\/)`,
    String.raw`(?<string>'(?:\\.|[^'\\\n])*'|"(?:\\.|[^"\\\n])*"|` +
      '`' +
      String.raw`(?:\\.|[^\\` +
      '`' +
      String.raw`])*` +
      '`)',
    String.raw`(?<variable>\$[A-Za-z_]\w*)`,
    String.raw`(?<tag>(?<=^|[\s>}])<\/?[A-Za-z][\w.-]*>?|(?<=[\s"'])\/?>)`,
    String.raw`(?<number>\b\d+(?:\.\d+)?\b)`,
    String.raw`(?<word>[A-Za-z_]\w*)`,
  ].join('|'),
  'gm',
)

/** Tipo di una parola, in base al contesto. */
function wordType(word: string, next: string | undefined): TokenType {
  if (KEYWORDS.has(word)) return 'keyword'
  if (next === '(') return 'function'
  if (/^[A-Z]/.test(word)) return 'type'
  return 'plain'
}

/**
 * Divide il codice in elementi da colorare. Il testo tra un elemento e l'altro
 * (spazi, punteggiatura) resta "plain"; gli elementi "plain" consecutivi sono uniti.
 */
export function highlight(code: string): Token[] {
  const tokens: Token[] = []
  const push = (type: TokenType, text: string) => {
    const last = tokens[tokens.length - 1]
    if (type === 'plain' && last?.type === 'plain') {
      last.text += text
    } else if (text !== '') {
      tokens.push({ type, text })
    }
  }

  let position = 0
  for (const match of code.matchAll(PATTERN)) {
    const index = match.index ?? 0
    push('plain', code.slice(position, index))

    const groups = match.groups ?? {}
    const text = match[0]
    if (groups.word !== undefined) {
      push(wordType(text, code[index + text.length]), text)
    } else {
      const type = (['comment', 'string', 'variable', 'tag', 'number'] as const).find(
        (name) => groups[name] !== undefined,
      )
      push(type ?? 'plain', text)
    }
    position = index + text.length
  }
  push('plain', code.slice(position))

  return tokens
}
