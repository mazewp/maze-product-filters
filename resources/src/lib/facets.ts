import * as React from "react"
import { registry } from "../host/registry"
import { bootProps } from "./api"
import { __ } from "./i18n"
import type { Definition, Facet, PresetStatus, Source } from "./types"

export function controlLabel(control: string): string {
  const own: Record<string, string> = {
    checkbox: __("Checkboxes", "maze-product-filters"),
    checkbox_tree: __("Checkboxes, nested", "maze-product-filters"),
    radio: __("Radio buttons (one choice)", "maze-product-filters"),
    dropdown: __("Dropdown (one choice)", "maze-product-filters"),
    label: __("Buttons", "maze-product-filters"),
    swatch: __("Colour swatches", "maze-product-filters"),
    slider: __("Slider with two boxes", "maze-product-filters"),
    stars: __("Stars", "maze-product-filters"),
    toggle: __("Switch", "maze-product-filters"),
    search: __("Search box", "maze-product-filters"),
  }
  return own[control] ?? registry.snapshot().controlEditors.find((c) => c.control === control)?.label ?? control
}

export function typeLabel(type: string): string {
  const own: Record<string, string> = {
    taxonomy: __("Taxonomy", "maze-product-filters"),
    attribute: __("Attribute", "maze-product-filters"),
    price: __("Price", "maze-product-filters"),
    stock: __("Availability", "maze-product-filters"),
    rating: __("Rating", "maze-product-filters"),
    sale: __("On sale", "maze-product-filters"),
    search: __("Search", "maze-product-filters"),
  }
  return own[type] ?? registry.snapshot().facetEditors.find((e) => e.type === type)?.label ?? type
}

export function statusLabel(status: PresetStatus): string {
  return status === "enabled" ? __("On", "maze-product-filters") : status === "disabled" ? __("Off", "maze-product-filters") : __("Draft", "maze-product-filters")
}

export function statusVariant(status: PresetStatus): "success" | "secondary" | "outline" {
  return status === "enabled" ? "success" : status === "disabled" ? "outline" : "secondary"
}

export function controlsFor(type: string): string[] {
  return bootProps().facetTypes.find((t) => t.name === type)?.controls ?? []
}

export function isUnique(type: string): boolean {
  return bootProps().facetTypes.find((t) => t.name === type)?.unique ?? false
}

export function newId(taken: string[]): string {
  let id = ""
  do {
    id = "f_" + Math.random().toString(16).slice(2, 8)
  } while (taken.includes(id))
  return id
}

/** A new facet from a source (taxonomy or attribute) or a built-in type. */
export function newFacet(type: string, taken: string[], source?: Source): Facet {
  const id = newId(taken)
  const controls = controlsFor(type)
  const base: Facet = { id, type, label: source?.label ?? typeLabel(type), control: controls[0] ?? "checkbox", order: "term_order", show_more_after: 10, empty: "hide", collapsed: false }
  if (source) {
    base.source = source.source
    if (type === "taxonomy" && source.hierarchical && controls.includes("checkbox_tree")) base.control = "checkbox_tree"
    if (type === "attribute") {
      base.logic = "or"
      if (/colou?r/i.test(source.source + " " + source.label) && controls.includes("swatch")) base.control = "swatch"
    }
  }
  if (type === "price") base.step = 1
  if (type === "stock") base.values = ["instock", "onbackorder"]
  if (type === "search") base.placeholder = __("Name or SKU", "maze-product-filters")
  const editor = registry.snapshot().facetEditors.find((e) => e.type === type)
  return editor ? { ...base, ...editor.create(), id } : base
}

export function blankDefinition(): Definition {
  return { v: 1, facets: [], display: { layout: "vertical", apply: "instant", mobile_apply: "button", chips: true, count: true, drawer_breakpoint: 768 }, counts: "inherit" }
}

export function relativeTime(utc: string | null): string {
  if (!utc) return ""
  const date = new Date(utc.replace(" ", "T") + (utc.endsWith("Z") ? "" : "Z"))
  if (Number.isNaN(date.getTime())) return utc
  return date.toLocaleString(undefined, { dateStyle: "medium", timeStyle: "short" })
}

export function useRegistry() {
  return React.useSyncExternalStore(registry.subscribe, registry.snapshot)
}
