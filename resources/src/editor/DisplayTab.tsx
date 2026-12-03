import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@mazewordpress/ui/card"
import { Input } from "@mazewordpress/ui/input"
import { Label } from "@mazewordpress/ui/label"
import { NativeSelect, NativeSelectOption } from "@mazewordpress/ui/native-select"
import { Switch } from "@mazewordpress/ui/switch"
import { __ } from "../lib/i18n"
import type { Definition, Display } from "../lib/types"

export function DisplayTab({ definition, onChange }: { definition: Definition; onChange: (definition: Definition) => void }) {
  const display = definition.display
  const set = (next: Partial<Display>) => onChange({ ...definition, display: { ...display, ...next } })

  return (
    <div className="grid gap-4 lg:grid-cols-2">
      <Card radius="md">
        <CardHeader>
          <CardTitle>{__("Layout", "maze-product-filters")}</CardTitle>
          <CardDescription>{__("How the panel sits on the page and when results update.", "maze-product-filters")}</CardDescription>
        </CardHeader>
        <CardContent className="grid gap-4">
          <div className="flex flex-col gap-1.5">
            <Label htmlFor="mpf-layout">{__("Layout", "maze-product-filters")}</Label>
            <NativeSelect id="mpf-layout" value={display.layout} onChange={(event) => set({ layout: event.target.value as Display["layout"] })}>
              <NativeSelectOption value="vertical">{__("Vertical, for a sidebar", "maze-product-filters")}</NativeSelectOption>
              <NativeSelectOption value="horizontal">{__("Horizontal, above the products", "maze-product-filters")}</NativeSelectOption>
            </NativeSelect>
          </div>
          <div className="flex flex-col gap-1.5">
            <Label htmlFor="mpf-apply">{__("On larger screens", "maze-product-filters")}</Label>
            <NativeSelect id="mpf-apply" value={display.apply} onChange={(event) => set({ apply: event.target.value as Display["apply"] })}>
              <NativeSelectOption value="instant">{__("Update results at each change", "maze-product-filters")}</NativeSelectOption>
              <NativeSelectOption value="button">{__("Update with an Apply button", "maze-product-filters")}</NativeSelectOption>
            </NativeSelect>
          </div>
          <div className="flex flex-col gap-1.5">
            <Label htmlFor="mpf-mobile">{__("On phones", "maze-product-filters")}</Label>
            <NativeSelect id="mpf-mobile" value={display.mobile_apply} onChange={(event) => set({ mobile_apply: event.target.value as Display["mobile_apply"] })}>
              <NativeSelectOption value="button">{__("Filters open in a drawer with an Apply button", "maze-product-filters")}</NativeSelectOption>
              <NativeSelectOption value="instant">{__("Update results at each change", "maze-product-filters")}</NativeSelectOption>
            </NativeSelect>
          </div>
          <div className="flex flex-col gap-1.5">
            <Label htmlFor="mpf-breakpoint">{__("Phone layout below (pixels)", "maze-product-filters")}</Label>
            <Input id="mpf-breakpoint" type="number" min={0} max={2000} value={display.drawer_breakpoint} onChange={(event) => set({ drawer_breakpoint: Math.max(0, Math.min(2000, Number(event.target.value) || 0)) })} />
            <p className="text-xs text-muted-foreground">{__("Below this width, a “Filters” button opens the panel in a drawer. 0 turns the drawer off.", "maze-product-filters")}</p>
          </div>
        </CardContent>
      </Card>
      <Card radius="md">
        <CardHeader>
          <CardTitle>{__("Details", "maze-product-filters")}</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-4">
          <div className="flex items-center gap-2">
            <Switch id="mpf-chips" checked={display.chips} onCheckedChange={(on: boolean) => set({ chips: on })} />
            <Label htmlFor="mpf-chips" className="font-normal">
              {__("Show active filters as removable chips", "maze-product-filters")}
            </Label>
          </div>
          <div className="flex items-center gap-2">
            <Switch id="mpf-count" checked={display.count} onCheckedChange={(on: boolean) => set({ count: on })} />
            <Label htmlFor="mpf-count" className="font-normal">
              {__("Show how many products match", "maze-product-filters")}
            </Label>
          </div>
          <div className="flex flex-col gap-1.5">
            <Label htmlFor="mpf-counts">{__("Counts beside values", "maze-product-filters")}</Label>
            <NativeSelect id="mpf-counts" value={definition.counts} onChange={(event) => onChange({ ...definition, counts: event.target.value as Definition["counts"] })}>
              <NativeSelectOption value="inherit">{__("As in Settings", "maze-product-filters")}</NativeSelectOption>
              <NativeSelectOption value="on">{__("Always", "maze-product-filters")}</NativeSelectOption>
              <NativeSelectOption value="off">{__("Never", "maze-product-filters")}</NativeSelectOption>
            </NativeSelect>
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
