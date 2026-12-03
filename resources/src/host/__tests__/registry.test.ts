import { describe, expect, it, vi } from "vitest"
import { registry } from "../registry"

const Nothing = () => null

describe("extension registry (API v1)", () => {
  it("notifies listeners and gives a new snapshot on each change", () => {
    const listener = vi.fn()
    const off = registry.subscribe(listener)
    const before = registry.snapshot()
    registry.registerRoutes([{ id: "x-route", title: "X", component: Nothing }])
    expect(listener).toHaveBeenCalledTimes(1)
    expect(registry.snapshot()).not.toBe(before)
    expect(registry.snapshot().routes.map((r) => r.id)).toContain("x-route")
    off()
    registry.registerRoutes([{ id: "y-route", title: "Y", component: Nothing }])
    expect(listener).toHaveBeenCalledTimes(1)
  })

  it("keeps slot items and settings panels in order", () => {
    registry.registerSlots("editor.after", [{ id: "late", order: 90, component: Nothing }, { id: "early", order: 10, component: Nothing }])
    registry.registerSlots("editor.after", [{ id: "middle", component: Nothing }])
    expect(registry.snapshot().slots["editor.after"].map((s) => s.id)).toEqual(["early", "middle", "late"])
    registry.registerSettingsPanels([{ id: "b", title: "B", order: 60, component: Nothing }, { id: "a", title: "A", order: 20, component: Nothing }])
    expect(registry.snapshot().settingsPanels.map((p) => p.id)).toEqual(["a", "b"])
  })

  it("replaces a facet editor or control registered again under the same name", () => {
    const create = () => ({ type: "meta_select", label: "Old", control: "checkbox" })
    registry.registerFacetEditors([{ type: "meta_select", label: "Old", create }])
    registry.registerFacetEditors([{ type: "meta_select", label: "New", create }])
    expect(registry.snapshot().facetEditors.filter((e) => e.type === "meta_select").map((e) => e.label)).toEqual(["New"])
    registry.registerControlEditors([{ control: "image_swatch", label: "One" }, { control: "image_swatch", label: "Two" }])
    registry.registerControlEditors([{ control: "image_swatch", label: "Three" }])
    expect(registry.snapshot().controlEditors.filter((c) => c.control === "image_swatch").map((c) => c.label)).toEqual(["Three"])
  })
})
