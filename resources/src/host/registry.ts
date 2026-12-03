import type * as React from "react"
import type { Facet } from "../lib/types"

/**
 * The extension surface of the admin app (RM 14.2). Anything loaded after this bundle may add to these lists; the
 * app reads them with useSyncExternalStore, so late registration simply re-renders. New array references on every
 * change.
 */
export type ExtensionRoute = {
  id: string
  title: string
  icon?: React.ComponentType<{ className?: string }>
  component: React.ComponentType<{ query: URLSearchParams }>
  nav?: boolean
}
export type SettingsPanel = { id: string; title: string; order?: number; component: React.ComponentType }
export type SlotItem = { id: string; order?: number; component: React.ComponentType<Record<string, unknown>> }

/** A facet type the editor can add. The server must know the type too (`mazewp_mpf_register_facet_types`). */
export type FacetEditor = {
  type: string
  label: string
  description?: string
  /** A new facet of this type (without id). */
  create: () => Omit<Facet, "id">
  /** Extra settings under the common ones. */
  settings?: React.ComponentType<{ facet: Facet; onChange: (facet: Facet) => void }>
}

/** A control the editor offers by name. The server must allow it for the facet type. */
export type ControlEditor = { control: string; label: string }

type Store = {
  routes: ExtensionRoute[]
  settingsPanels: SettingsPanel[]
  slots: Record<string, SlotItem[]>
  facetEditors: FacetEditor[]
  controlEditors: ControlEditor[]
}

let store: Store = { routes: [], settingsPanels: [], slots: {}, facetEditors: [], controlEditors: [] }
const listeners = new Set<() => void>()
const emit = () => listeners.forEach((listener) => listener())

const byOrder = <T extends { order?: number }>(list: T[]) => [...list].sort((a, b) => (a.order ?? 50) - (b.order ?? 50))

export const registry = {
  subscribe(listener: () => void) {
    listeners.add(listener)
    return () => {
      listeners.delete(listener)
    }
  },
  snapshot: () => store,
  registerRoutes(routes: ExtensionRoute[]) {
    store = { ...store, routes: [...store.routes, ...routes] }
    emit()
  },
  registerSettingsPanels(panels: SettingsPanel[]) {
    store = { ...store, settingsPanels: byOrder([...store.settingsPanels, ...panels]) }
    emit()
  },
  registerSlots(name: string, items: SlotItem[]) {
    store = { ...store, slots: { ...store.slots, [name]: byOrder([...(store.slots[name] ?? []), ...items]) } }
    emit()
  },
  registerFacetEditors(editors: FacetEditor[]) {
    const names = new Set(editors.map((e) => e.type))
    store = { ...store, facetEditors: [...store.facetEditors.filter((e) => !names.has(e.type)), ...editors] }
    emit()
  },
  registerControlEditors(editors: ControlEditor[]) {
    const names = new Set(editors.map((e) => e.control))
    store = { ...store, controlEditors: [...store.controlEditors.filter((e) => !names.has(e.control)), ...editors] }
    emit()
  },
}
