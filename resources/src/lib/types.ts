export type FacetTypeInfo = { name: string; unique: boolean; source: boolean; controls: string[] }

export type BootProps = {
  restRoot: string
  nonce: string
  version: string
  apiVersion: number
  locale: string
  rtl: boolean
  siteName: string
  userName: string
  adminUrl: string
  timezone: string
  can: { manage: boolean }
  currency: { code: string; symbol: string; decimals: number; format: string }
  facetTypes: FacetTypeInfo[]
  controls: Record<string, { multiple: boolean }>
  placementRules: { name: string; terms: boolean }[]
  block: string
  shortcode: string
  shopUrl: string
  attributesUrl: string
  blockTheme: boolean
}

export type Facet = {
  id: string
  type: string
  source?: string
  label: string
  control: string
  order?: "term_order" | "name" | "count"
  show_more_after?: number
  empty?: "hide" | "disable" | "show"
  collapsed?: boolean
  logic?: "or" | "and"
  step?: number
  values?: string[]
  placeholder?: string
  [key: string]: unknown
}

export type Display = {
  layout: "vertical" | "horizontal"
  apply: "instant" | "button"
  mobile_apply: "instant" | "button"
  chips: boolean
  count: boolean
  drawer_breakpoint: number
}

export type Definition = { v: number; facets: Facet[]; display: Display; counts: "inherit" | "on" | "off" }

export type Rule = { on: string; terms: number[]; children: boolean }
export type Placement = { rules: Rule[]; auto: "none" | "above_products" }

export type PresetStatus = "draft" | "enabled" | "disabled"

export type Preset = {
  id: string
  slug: string
  name: string
  status: PresetStatus
  priority: number
  draft: Definition
  live: Definition | null
  placement: Placement
  digest: string
  unpublished: boolean
  facets: number
  updated_at: string
  updated_by: number
  conflicts?: { context: string; winner: string; others: string[] }[]
}

export type PresetList = { items: Preset[]; total: number; page: number; per_page: number; counts: Record<PresetStatus, number> }

export type Source = { type: string; source: string; label: string; terms: number; hierarchical: boolean }

export type Term = { id: number; name: string; slug: string; taxonomy: string; parent: number; count: number }

export type Settings = {
  counts_mode: "auto" | "on" | "off"
  counts_threshold: number
  route_product_search: boolean
  seo_noindex: boolean
  uninstall_remove_data: boolean
}

export type HealthCheck = { id: string; status: "ok" | "attention" | "info"; title: string; description: string; action?: { label: string; url: string } }

export type Health = {
  versions: { plugin: string; api_version: number; php: string; wordpress: string; woocommerce: string | null; theme: { name: string; kind: string }; products: number; lookup_table: boolean; hide_out_of_stock: boolean }
  checks: HealthCheck[]
}

export type PathError = { code: string; path: string; message: string; params: Record<string, unknown> }

export type SwatchItem = { id: number; name: string; slug: string; color: string; color2: string; label: string }
