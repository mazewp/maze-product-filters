/**
 * The URL contract (RM 9.3), the same rules as app/Core/FilterState/UrlCodec.php. tests/Conformance/url/*.json holds
 * the cases both must pass: change both or neither.
 */

export type Kind = "terms" | "values" | "price" | "range" | "search" | "toggle"

export type Entry = {
  facet: string
  kind: Kind
  param: string
  taxonomy?: string
  values?: string[]
  logic?: "or" | "and"
  logic_param?: string
}

export type State = {
  values: Record<string, string[]>
  min_price: number | null
  max_price: number | null
  search: string
  sale: boolean
  orderby: string | null
  preset: string | null
  extra: Record<string, string>
  keep: Record<string, string>
}

export type Query = Record<string, string | undefined>

export const MAX_VALUES = 50
export const MAX_SEARCH_CHARS = 100
export const MAX_SEARCH_WORDS = 10
export const SEARCH_PARAM = "mpf_q"
export const SALE_PARAM = "mpf_sale"
export const PRESET_PARAM = "mpf_p"
export const KEEP = ["s", "post_type", "mpf_preview"]

const SLUG = /^[\p{L}\p{N}%_-]{1,200}$/u
const PRICE = /^\d{1,9}(\.\d{1,2})?$/
const RANGE = /^(\d{1,9}(?:\.\d{1,2})?)?-(\d{1,9}(?:\.\d{1,2})?)?$/
const SPACE = /[\t\n\v\f\r   -​　]+/g
// eslint-disable-next-line no-control-regex
const CONTROL = /[\u0000-\u001F\u007F]/g
const TAG = /<[^<>]*>/g
const ANGLE = /[<>]/g

const trimSpaces = (text: string) => text.replace(/^ +| +$/g, "")

export function normaliseSearch(raw: unknown): string {
  let text = normaliseText(raw)
  if (text === "") return ""
  text = text.split(" ").slice(0, MAX_SEARCH_WORDS).join(" ")
  return trimSpaces(Array.from(text).slice(0, MAX_SEARCH_CHARS).join(""))
}

/** The search text kept as `s`: the same rules as `UrlCodec::normaliseText` in PHP. An empty result is no value. */
export function normaliseText(raw: unknown): string {
  if (typeof raw !== "string") return ""
  return trimSpaces(raw.replace(TAG, " ").replace(ANGLE, " ").replace(CONTROL, " ").replace(SPACE, " "))
}

/** Percent-encodes all but unreserved characters, upper-case hex (RFC 3986), as PHP's rawurlencode does. */
export function encode(value: string): string {
  return encodeURIComponent(value).replace(/[!'()*]/g, (c) => "%" + c.charCodeAt(0).toString(16).toUpperCase())
}

export function formatPrice(value: number): string {
  return value.toFixed(2).replace(/\.?0+$/, "")
}

function slugs(raw: unknown): string[] {
  if (typeof raw !== "string" || raw === "") return []
  const out: string[] = []
  for (const part of raw.split(",")) {
    const slug = part.trim().toLowerCase()
    if (slug !== "" && SLUG.test(slug)) out.push(slug)
  }
  return out
}

function canonicalList(list: string[]): string[] {
  return [...new Set(list)].sort().slice(0, MAX_VALUES)
}

function price(raw: unknown): number | null {
  if (typeof raw !== "string" || !PRICE.test(raw.trim())) return null
  return Number(raw.trim())
}

function range(raw: unknown): string | null {
  if (typeof raw !== "string") return null
  const m = RANGE.exec(raw.trim())
  if (!m) return null
  let lo = m[1] === undefined || m[1] === "" ? null : Number(m[1])
  let hi = m[2] === undefined || m[2] === "" ? null : Number(m[2])
  if (lo === null && hi === null) return null
  if (lo !== null && hi !== null && lo > hi) [lo, hi] = [hi, lo]
  return (lo === null ? "" : formatPrice(lo)) + "-" + (hi === null ? "" : formatPrice(hi))
}

export function emptyState(): State {
  return { values: {}, min_price: null, max_price: null, search: "", sale: false, orderby: null, preset: null, extra: {}, keep: {} }
}

export class Codec {
  constructor(
    private readonly spec: Entry[],
    private readonly orderbys: string[] = [],
    private readonly bounds: [number, number] | null = null,
    /** Taxonomy → slugs that exist. The panel's own form only holds real values, so the storefront passes none. */
    private readonly known: Record<string, string[]> | null = null,
  ) {}

  parse(query: Query): State {
    const state = emptyState()
    let min: number | null = null
    let max: number | null = null
    for (const entry of this.spec) {
      const param = entry.param
      switch (entry.kind) {
        case "terms":
        case "values": {
          let list = slugs(query[param])
          if (entry.kind === "values" && entry.values) {
            const allowed = entry.values.map(String)
            list = list.filter((v) => allowed.includes(v))
          }
          if (entry.kind === "terms" && list.length && this.known) {
            const known = this.known[entry.taxonomy ?? ""] ?? []
            list = list.filter((v) => known.includes(v))
          }
          list = canonicalList(list)
          if (list.length) state.values[param] = list
          break
        }
        case "price":
          min = price(query.min_price)
          max = price(query.max_price)
          break
        case "range": {
          const value = range(query[param])
          if (value !== null) state.extra[param] = value
          break
        }
        case "search":
          state.search = normaliseSearch(query[param])
          break
        case "toggle":
          if (query[param] === "1") {
            if (param === SALE_PARAM) state.sale = true
            else state.extra[param] = "1"
          }
          break
      }
    }
    if (min !== null && max !== null && min > max) [min, max] = [max, min]
    if (this.bounds) {
      if (min !== null && min <= this.bounds[0]) min = null
      if (max !== null && max >= this.bounds[1]) max = null
    }
    state.min_price = min
    state.max_price = max
    const orderby = query.orderby
    state.orderby = typeof orderby === "string" && this.orderbys.includes(orderby) ? orderby : null
    const preset = query[PRESET_PARAM]
    state.preset = typeof preset === "string" && /^[a-z0-9-]{1,100}$/.test(preset) ? preset : null
    const text = normaliseText(query.s)
    if (text !== "") state.keep.s = text
    if (query.post_type === "product") state.keep.post_type = "product"
    const preview = query.mpf_preview
    if (typeof preview === "string" && /^[0-9a-f.-]{1,120}$/.test(preview)) state.keep.mpf_preview = preview
    return state
  }

  serialize(state: State): string {
    const pairs: string[] = []
    for (const entry of this.spec) {
      const param = entry.param
      switch (entry.kind) {
        case "terms":
        case "values": {
          const list = state.values[param] ?? []
          if (!list.length) break
          pairs.push(param + "=" + canonicalList(list).map(encode).join(","))
          if (entry.logic_param) pairs.push(entry.logic_param + "=" + (entry.logic === "and" ? "and" : "or"))
          break
        }
        case "price":
          if (state.min_price !== null) pairs.push("min_price=" + formatPrice(state.min_price))
          if (state.max_price !== null) pairs.push("max_price=" + formatPrice(state.max_price))
          break
        case "range":
          if (state.extra[param] !== undefined) pairs.push(param + "=" + encode(state.extra[param]))
          break
        case "search":
          if (state.search !== "") pairs.push(param + "=" + encode(state.search))
          break
        case "toggle":
          if (param === SALE_PARAM ? state.sale : state.extra[param] !== undefined) pairs.push(param + "=1")
          break
      }
    }
    for (const key of KEEP) {
      if (state.keep[key] !== undefined) pairs.push(key + "=" + encode(state.keep[key]))
    }
    if (state.orderby !== null) pairs.push("orderby=" + encode(state.orderby))
    if (state.preset !== null) pairs.push(PRESET_PARAM + "=" + encode(state.preset))
    return pairs.join("&")
  }
}

/** A form's fields as a query: repeated names and `name[]` lists become WooCommerce's comma lists. */
export function formQuery(form: HTMLFormElement): Query {
  const lists: Record<string, string[]> = {}
  for (const [rawKey, value] of new FormData(form)) {
    if (typeof value !== "string") continue
    const key = rawKey.replace(/\[\]$/, "")
    ;(lists[key] ??= []).push(value)
  }
  const query: Query = {}
  for (const [key, values] of Object.entries(lists)) {
    const filled = values.filter((v) => v.trim() !== "")
    query[key] = filled.join(",")
  }
  // A range submitted as two boxes (`<param>__min`, `<param>__max`) becomes one `min-max` value, as on the server.
  for (const key of Object.keys(query)) {
    const m = /^(.*)__(min|max)$/.exec(key)
    if (!m) continue
    const param = m[1]
    if (query[param] === undefined) {
      const lo = query[param + "__min"] ?? ""
      const hi = query[param + "__max"] ?? ""
      if (lo !== "" || hi !== "") query[param] = lo + "-" + hi
    }
  }
  return query
}
