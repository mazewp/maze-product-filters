import { PlusIcon, Trash2Icon } from "lucide-react"
import { Alert, AlertDescription, AlertTitle } from "@mazewordpress/ui/alert"
import { Button } from "@mazewordpress/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@mazewordpress/ui/card"
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from "@mazewordpress/ui/dropdown-menu"
import { Input } from "@mazewordpress/ui/input"
import { Label } from "@mazewordpress/ui/label"
import { NativeSelect, NativeSelectOption } from "@mazewordpress/ui/native-select"
import { Switch } from "@mazewordpress/ui/switch"
import { TermPicker } from "../components/TermPicker"
import { bootProps } from "../lib/api"
import { __, sprintf } from "../lib/i18n"
import type { Placement, Preset, Rule } from "../lib/types"
import type { Draft } from "../pages/PresetEditor"

const TAXONOMY: Record<string, string> = { category: "product_cat", tag: "product_tag", brand: "product_brand" }

export function ruleLabel(on: string): string {
  const words: Record<string, string> = {
    shop: __("Shop page", "maze-product-filters"),
    category: __("Product categories", "maze-product-filters"),
    tag: __("Product tags", "maze-product-filters"),
    brand: __("Brands", "maze-product-filters"),
    attribute: __("Attribute archives", "maze-product-filters"),
    search: __("Product search results", "maze-product-filters"),
  }
  return words[on] ?? on
}

function Copyable({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex flex-col gap-1.5">
      <Label>{label}</Label>
      <div className="flex gap-2">
        <Input readOnly value={value} aria-label={label} onFocus={(event) => event.target.select()} className="font-mono text-xs" />
        <Button type="button" variant="outline" size="sm" onClick={() => void navigator.clipboard?.writeText(value)}>
          {__("Copy", "maze-product-filters")}
        </Button>
      </div>
    </div>
  )
}

export function PlacementTab({ preset, draft, onChange }: { preset: Preset; draft: Draft; onChange: (next: Partial<Draft>) => void }) {
  const placement = draft.placement
  const rules = bootProps().placementRules
  const set = (next: Partial<Placement>) => onChange({ placement: { ...placement, ...next } })
  const setRule = (index: number, rule: Rule) => set({ rules: placement.rules.map((r, n) => (n === index ? rule : r)) })
  const used = new Set(placement.rules.map((r) => r.on))

  return (
    <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)]">
      <div className="flex flex-col gap-4">
        <Card radius="md">
          <CardHeader className="flex-row items-start justify-between gap-2">
            <div>
              <CardTitle>{__("Where it shows", "maze-product-filters")}</CardTitle>
              <CardDescription>{__("The preset shows on any page that matches one of these. Leave the terms empty to match all of them.", "maze-product-filters")}</CardDescription>
            </div>
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button type="button" size="sm" variant="outline">
                  <PlusIcon />
                  {__("Add a place", "maze-product-filters")}
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                {rules.map((rule) => (
                  <DropdownMenuItem key={rule.name} disabled={!rule.terms && used.has(rule.name)} onSelect={() => set({ rules: [...placement.rules, { on: rule.name, terms: [], children: rule.name === "category" }] })}>
                    {ruleLabel(rule.name)}
                  </DropdownMenuItem>
                ))}
              </DropdownMenuContent>
            </DropdownMenu>
          </CardHeader>
          <CardContent className="flex flex-col gap-3">
            {placement.rules.length === 0 ? <p className="text-sm text-muted-foreground">{__("Not placed yet: shoppers do not see this preset. Add the shop, categories or search results.", "maze-product-filters")}</p> : null}
            {placement.rules.map((rule, n) => (
              <div key={n} className="flex flex-col gap-3 rounded-md border p-3">
                <div className="flex items-center justify-between gap-2">
                  <p className="font-medium">{ruleLabel(rule.on)}</p>
                  <Button type="button" variant="ghost" size="icon-sm" aria-label={sprintf(__("Remove %s", "maze-product-filters"), ruleLabel(rule.on))} onClick={() => set({ rules: placement.rules.filter((_, i) => i !== n) })}>
                    <Trash2Icon />
                  </Button>
                </div>
                {TAXONOMY[rule.on] ? (
                  <TermPicker taxonomy={TAXONOMY[rule.on]} value={rule.terms} onChange={(terms) => setRule(n, { ...rule, terms })} addLabel={__("Choose terms", "maze-product-filters")} emptyLabel={__("All of them", "maze-product-filters")} />
                ) : null}
                {rule.on === "category" ? (
                  <div className="flex items-center gap-2">
                    <Switch id={`mpf-children-${n}`} checked={rule.children} onCheckedChange={(on: boolean) => setRule(n, { ...rule, children: on })} />
                    <Label htmlFor={`mpf-children-${n}`} className="font-normal">
                      {__("Also inside these categories", "maze-product-filters")}
                    </Label>
                  </div>
                ) : null}
              </div>
            ))}
          </CardContent>
        </Card>
        {preset.conflicts && preset.conflicts.length ? (
          <Alert variant="info">
            <AlertTitle>{__("Other presets match some of the same pages", "maze-product-filters")}</AlertTitle>
            <AlertDescription>
              <ul className="list-disc ps-5">
                {preset.conflicts.map((c, n) => (
                  <li key={n}>{sprintf(__("%1$s: %2$s shows (lowest priority number wins).", "maze-product-filters"), ruleLabel(c.context), c.winner)}</li>
                ))}
              </ul>
            </AlertDescription>
          </Alert>
        ) : null}
      </div>
      <div className="flex flex-col gap-4">
        <Card radius="md">
          <CardHeader>
            <CardTitle>{__("Order and position", "maze-product-filters")}</CardTitle>
          </CardHeader>
          <CardContent className="flex flex-col gap-4">
            <div className="flex flex-col gap-1.5">
              <Label htmlFor="mpf-priority">{__("Priority", "maze-product-filters")}</Label>
              <Input id="mpf-priority" type="number" min={-1000} max={1000} value={draft.priority} onChange={(event) => onChange({ priority: Number(event.target.value) || 0 })} />
              <p className="text-xs text-muted-foreground">{__("When several presets match a page, the lowest number wins.", "maze-product-filters")}</p>
            </div>
            <div className="flex flex-col gap-1.5">
              <Label htmlFor="mpf-auto">{__("Show automatically", "maze-product-filters")}</Label>
              <NativeSelect id="mpf-auto" value={placement.auto} onChange={(event) => set({ auto: event.target.value as Placement["auto"] })}>
                <NativeSelectOption value="none">{__("No: I place the block or shortcode", "maze-product-filters")}</NativeSelectOption>
                <NativeSelectOption value="above_products">{__("Yes, above the products", "maze-product-filters")}</NativeSelectOption>
              </NativeSelect>
            </div>
          </CardContent>
        </Card>
        <Card radius="md">
          <CardHeader>
            <CardTitle>{__("Add it to your theme", "maze-product-filters")}</CardTitle>
            <CardDescription>
              {bootProps().blockTheme
                ? __("In the Site Editor, open the Product Catalog template and add the “Product Filters (Maze)” block beside the products.", "maze-product-filters")
                : __("Add the “Product Filters (Maze)” block to the shop sidebar in Appearance › Widgets, or paste the shortcode.", "maze-product-filters")}
            </CardDescription>
          </CardHeader>
          <CardContent className="flex flex-col gap-3">
            <Copyable label={__("Shortcode for the page’s preset", "maze-product-filters")} value={`[${bootProps().shortcode}]`} />
            <Copyable label={__("Shortcode for this preset only", "maze-product-filters")} value={`[${bootProps().shortcode} preset="${preset.slug}"]`} />
          </CardContent>
        </Card>
      </div>
    </div>
  )
}
