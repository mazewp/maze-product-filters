/**
 * WordPress locales (`de_DE`, `de_DE_formal`, `bal`, `en_US`) are not BCP 47. The raw value stays with WordPress for
 * catalogs; this turns it into a tag `Intl` accepts. It never throws: an unusable locale gives `undefined`, which
 * `Intl` reads as the runtime default.
 */
export function intlLocale(wordpressLocale: string | null | undefined): string | undefined {
  if (!wordpressLocale) return undefined

  const parts = wordpressLocale.trim().replace(/_/g, "-").split("-").filter((part) => part.toLowerCase() !== "formal" && part.toLowerCase() !== "informal")
  for (let length = parts.length; length > 0; length--) {
    const candidate = parts.slice(0, length).join("-")
    try {
      return Intl.getCanonicalLocales(candidate)[0]
    } catch {
      // Drop the last subtag (a variant WordPress adds, such as `de_DE_formal` or `ca_valencia`) and retry.
    }
  }

  return undefined
}
