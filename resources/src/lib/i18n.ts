/*
 * the plugin's translation seam (decision 074). Components call these functions, never `window.wp.i18n`. In wp-admin
 * the functions delegate to WordPress's `wp.i18n` (the script depends on `wp-i18n`, and WordPress loads the
 * `maze-product-filters` translations for it). Without it, as in Vitest, they return the English source, so no test needs a
 * WordPress global. Call them with literal strings and the literal `maze-product-filters` domain: that is what
 * `wp i18n make-pot` reads.
 */
type WpI18n = {
  __: (text: string, domain: string) => string
  _x: (text: string, context: string, domain: string) => string
  _n: (single: string, plural: string, number: number, domain: string) => string
  sprintf: (format: string, ...args: unknown[]) => string
}

let override: Partial<WpI18n> | null = null

/** Replaces the WordPress runtime, for tests and the pseudo-locale. Pass `null` to restore it. */
export function setTranslator(translator: Partial<WpI18n> | null): void {
  override = translator
}

function runtime(): Partial<WpI18n> {
  if (override) return override
  return (typeof window !== "undefined" ? (window as unknown as { wp?: { i18n?: Partial<WpI18n> } }).wp?.i18n : undefined) ?? {}
}

export function __(text: string, domain: "maze-product-filters"): string {
  return runtime().__?.(text, domain) ?? text
}

export function _x(text: string, context: string, domain: "maze-product-filters"): string {
  return runtime()._x?.(text, context, domain) ?? text
}

export function _n(single: string, plural: string, number: number, domain: "maze-product-filters"): string {
  return runtime()._n?.(single, plural, number, domain) ?? (number === 1 ? single : plural)
}

/** Fills `%s`, `%d` and `%1$s` placeholders. Translate first, then interpolate; never the other way round. */
export function sprintf(format: string, ...args: unknown[]): string {
  const native = runtime().sprintf
  if (native) return native(format, ...args)

  let next = 0
  return format.replace(/%(?:(\d+)\$)?[sd]|%%/g, (token, position) => {
    if (token === "%%") return "%"
    return String(args[position ? Number(position) - 1 : next++] ?? "")
  })
}
