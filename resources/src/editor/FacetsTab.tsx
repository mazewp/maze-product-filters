import * as React from "react"
import { ArrowDownIcon, ArrowUpIcon, CircleAlertIcon, PlusIcon, Trash2Icon } from "lucide-react"
import { Badge } from "@mazewordpress/ui/badge"
import { Button } from "@mazewordpress/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@mazewordpress/ui/card"
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from "@mazewordpress/ui/dropdown-menu"
import { Empty, EmptyDescription, EmptyHeader, EmptyTitle } from "@mazewordpress/ui/empty"
import { Input } from "@mazewordpress/ui/input"
import { Label } from "@mazewordpress/ui/label"
import { NativeSelect, NativeSelectOption } from "@mazewordpress/ui/native-select"
import { Switch } from "@mazewordpress/ui/switch"
import { ErrorBoundary } from "../components/ErrorBoundary"
import { bootProps, useApi } from "../lib/api"
import { controlLabel, controlsFor, isUnique, newFacet, typeLabel, useRegistry } from "../lib/facets"
import { __, sprintf } from "../lib/i18n"
import type { Definition, Facet, PathError, Source } from "../lib/types"

const BUILT_IN = ["price", "stock", "rating", "sale", "search"]

export function errorsFor(errors: PathError[], index: number): PathError[] {
  return errors.filter((error) => error.path === `facets.${index}` || error.path.startsWith(`facets.${index}.`))
}

export function FacetsTab({ definition, errors, onChange }: { definition: Definition; errors: PathError[]; onChange: (definition: Definition) => void }) {
  const facets = definition.facets
  const { data: sources } = useApi<{ items: Source[] }>("sources")
  const { facetEditors } = useRegistry()
  const [selected, setSelected] = React.useState<string | null>(facets[0]?.id ?? null)
  const current = facets.find((f) => f.id === selected) ?? null
  const index = current ? facets.indexOf(current) : -1
  const listRef = React.useRef<HTMLOListElement>(null)
  const [announcement, setAnnouncement] = React.useState("")

  React.useEffect(() => {
    if (selected === null && facets.length) setSelected(facets[0].id)
  }, [facets, selected])

  const set = (next: Facet[]) => onChange({ ...definition, facets: next })
  const taken = facets.map((f) => f.id)
  const usedSources = new Set(facets.map((f) => f.source).filter(Boolean))
  const usedTypes = new Set(facets.map((f) => f.type))

  const add = (type: string, source?: Source) => {
    const facet = newFacet(type, taken, source)
    set([...facets, facet])
    setSelected(facet.id)
  }

  const move = (from: number, to: number) => {
    if (to < 0 || to >= facets.length) return
    const next = [...facets]
    const [item] = next.splice(from, 1)
    next.splice(to, 0, item)
    set(next)
    setAnnouncement(sprintf(__("%1$s moved to position %2$d of %3$d", "maze-product-filters"), item.label, to + 1, next.length))
    window.requestAnimationFrame(() => listRef.current?.querySelector<HTMLElement>(`[data-facet="${item.id}"] button[data-move="${to > from ? "down" : "up"}"]`)?.focus())
  }

  const remove = (facet: Facet) => {
    const at = facets.indexOf(facet)
    const next = facets.filter((f) => f.id !== facet.id)
    set(next)
    setSelected(next[Math.max(0, at - 1)]?.id ?? null)
  }

  const update = (facet: Facet) => set(facets.map((f) => (f.id === facet.id ? facet : f)))

  const taxonomies = (sources?.items ?? []).filter((s) => s.type === "taxonomy")
  const attributes = (sources?.items ?? []).filter((s) => s.type === "attribute")
  const extra = facetEditors.filter((e) => !BUILT_IN.includes(e.type) && e.type !== "taxonomy" && e.type !== "attribute")

  return (
    <div className="grid gap-4 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">
      <Card radius="md">
        <CardHeader className="flex-row items-center justify-between gap-2">
          <CardTitle>{__("Filters", "maze-product-filters")}</CardTitle>
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button type="button" size="sm" variant="outline">
                <PlusIcon />
                {__("Add filter", "maze-product-filters")}
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="max-h-96 min-w-60 overflow-auto">
              {taxonomies.length ? <DropdownMenuLabel>{__("Taxonomies", "maze-product-filters")}</DropdownMenuLabel> : null}
              {taxonomies.map((source) => (
                <DropdownMenuItem key={source.source} disabled={usedSources.has(source.source)} onSelect={() => add("taxonomy", source)}>
                  {source.label}
                  <span className="ms-auto text-xs text-muted-foreground">{source.terms}</span>
                </DropdownMenuItem>
              ))}
              <DropdownMenuSeparator />
              <DropdownMenuLabel>{__("Attributes", "maze-product-filters")}</DropdownMenuLabel>
              {attributes.length === 0 ? <DropdownMenuItem disabled>{__("No global attributes yet", "maze-product-filters")}</DropdownMenuItem> : null}
              {attributes.map((source) => (
                <DropdownMenuItem key={source.source} disabled={usedSources.has(source.source)} onSelect={() => add("attribute", source)}>
                  {source.label}
                  <span className="ms-auto text-xs text-muted-foreground">{source.terms}</span>
                </DropdownMenuItem>
              ))}
              <DropdownMenuSeparator />
              <DropdownMenuLabel>{__("More", "maze-product-filters")}</DropdownMenuLabel>
              {[...BUILT_IN, ...extra.map((e) => e.type)].map((type) => (
                <DropdownMenuItem key={type} disabled={isUnique(type) && usedTypes.has(type)} onSelect={() => add(type)}>
                  {typeLabel(type)}
                </DropdownMenuItem>
              ))}
            </DropdownMenuContent>
          </DropdownMenu>
        </CardHeader>
        <CardContent>
          {facets.length === 0 ? (
            <Empty>
              <EmptyHeader>
                <EmptyTitle>{__("No filters yet", "maze-product-filters")}</EmptyTitle>
                <EmptyDescription>{__("Add categories, attributes, price, availability, rating, sale or search.", "maze-product-filters")}</EmptyDescription>
              </EmptyHeader>
            </Empty>
          ) : (
            <ol ref={listRef} className="flex flex-col gap-1" aria-label={__("Filters in panel order", "maze-product-filters")}>
              {facets.map((facet, n) => {
                const problems = errorsFor(errors, n)
                return (
                  <li key={facet.id} data-facet={facet.id} className={`flex items-center gap-1 rounded-md border px-2 py-1.5 ${facet.id === selected ? "border-primary bg-muted" : "border-transparent"}`}>
                    <button type="button" className="min-w-0 flex-1 text-start" aria-current={facet.id === selected ? "true" : undefined} onClick={() => setSelected(facet.id)}>
                      <span className="block truncate text-sm font-medium">{facet.label || __("(no label)", "maze-product-filters")}</span>
                      <span className="block truncate text-xs text-muted-foreground">
                        {typeLabel(facet.type)} · {controlLabel(facet.control)}
                      </span>
                    </button>
                    {problems.length ? (
                      <Badge variant="destructive" className="gap-1">
                        <CircleAlertIcon className="size-3" aria-hidden="true" />
                        <span className="sr-only">{__("Has problems", "maze-product-filters")}</span>
                        {problems.length}
                      </Badge>
                    ) : null}
                    <Button type="button" data-move="up" variant="ghost" size="icon-xs" disabled={n === 0} aria-label={sprintf(__("Move %s up", "maze-product-filters"), facet.label)} onClick={() => move(n, n - 1)}>
                      <ArrowUpIcon />
                    </Button>
                    <Button type="button" data-move="down" variant="ghost" size="icon-xs" disabled={n === facets.length - 1} aria-label={sprintf(__("Move %s down", "maze-product-filters"), facet.label)} onClick={() => move(n, n + 1)}>
                      <ArrowDownIcon />
                    </Button>
                  </li>
                )
              })}
            </ol>
          )}
          <p className="sr-only" aria-live="polite">
            {announcement}
          </p>
        </CardContent>
      </Card>
      {current ? (
        <ErrorBoundary key={current.id}>
          <FacetSettings facet={current} errors={errorsFor(errors, index)} source={(sources?.items ?? []).find((s) => s.source === current.source)} onChange={update} onRemove={() => remove(current)} />
        </ErrorBoundary>
      ) : (
        <Card radius="md">
          <CardContent className="py-10 text-center text-sm text-muted-foreground">{__("Add a filter, then choose it to change its settings.", "maze-product-filters")}</CardContent>
        </Card>
      )}
    </div>
  )
}

function Field({ id, label, help, error, children }: { id: string; label: string; help?: string; error?: string; children: React.ReactNode }) {
  return (
    <div className="flex flex-col gap-1.5">
      <Label htmlFor={id}>{label}</Label>
      {children}
      {help ? <p className="text-xs text-muted-foreground">{help}</p> : null}
      {error ? (
        <p className="text-xs text-destructive" role="alert">
          {error}
        </p>
      ) : null}
    </div>
  )
}

function FacetSettings({ facet, errors, source, onChange, onRemove }: { facet: Facet; errors: PathError[]; source?: Source; onChange: (facet: Facet) => void; onRemove: () => void }) {
  const controls = controlsFor(facet.type)
  const { facetEditors } = useRegistry()
  const editor = facetEditors.find((e) => e.type === facet.type)
  const err = (key: string) => errors.find((e) => e.path.endsWith("." + key))?.message
  const valued = ["taxonomy", "attribute", "stock", "rating"].includes(facet.type)
  const id = (key: string) => `mpf-${facet.id}-${key}`

  return (
    <Card radius="md">
      <CardHeader className="flex-row items-center justify-between gap-2">
        <div className="min-w-0">
          <CardTitle className="truncate">{facet.label || typeLabel(facet.type)}</CardTitle>
          <p className="text-sm text-muted-foreground">
            {typeLabel(facet.type)}
            {source ? ` · ${source.source} · ${sprintf(__("%d values", "maze-product-filters"), source.terms)}` : ""}
          </p>
        </div>
        <Button type="button" variant="ghost" size="sm" onClick={onRemove}>
          <Trash2Icon />
          {__("Remove", "maze-product-filters")}
        </Button>
      </CardHeader>
      <CardContent className="grid gap-4 sm:grid-cols-2">
        {source && source.terms === 0 ? (
          <p className="text-sm text-warning-strong sm:col-span-2">
            {__("This has no values yet, so it will not show. ", "maze-product-filters")}
            <a className="underline" href={bootProps().attributesUrl}>
              {__("Add terms in WooCommerce", "maze-product-filters")}
            </a>
          </p>
        ) : null}
        <Field id={id("label")} label={__("Label shoppers see", "maze-product-filters")} error={err("label")}>
          <Input id={id("label")} value={facet.label} maxLength={100} onChange={(event) => onChange({ ...facet, label: event.target.value })} />
        </Field>
        <Field id={id("control")} label={__("Shown as", "maze-product-filters")} error={err("control")}>
          <NativeSelect id={id("control")} value={facet.control} onChange={(event) => onChange({ ...facet, control: event.target.value })}>
            {controls.map((control) => (
              <NativeSelectOption key={control} value={control}>
                {controlLabel(control)}
              </NativeSelectOption>
            ))}
          </NativeSelect>
        </Field>
        {facet.type === "attribute" ? (
          <Field id={id("logic")} label={__("When shoppers pick several", "maze-product-filters")} help={__("“Any” shows products with at least one of the picks; “All” only those with every pick.", "maze-product-filters")}>
            <NativeSelect id={id("logic")} value={facet.logic ?? "or"} onChange={(event) => onChange({ ...facet, logic: event.target.value as "or" | "and" })}>
              <NativeSelectOption value="or">{__("Any of them", "maze-product-filters")}</NativeSelectOption>
              <NativeSelectOption value="and">{__("All of them", "maze-product-filters")}</NativeSelectOption>
            </NativeSelect>
          </Field>
        ) : null}
        {facet.type === "taxonomy" || facet.type === "attribute" ? (
          <Field id={id("order")} label={__("Order of values", "maze-product-filters")}>
            <NativeSelect id={id("order")} value={facet.order ?? "term_order"} onChange={(event) => onChange({ ...facet, order: event.target.value as Facet["order"] })}>
              <NativeSelectOption value="term_order">{__("As sorted in WooCommerce", "maze-product-filters")}</NativeSelectOption>
              <NativeSelectOption value="name">{__("By name", "maze-product-filters")}</NativeSelectOption>
              <NativeSelectOption value="count">{__("Most products first", "maze-product-filters")}</NativeSelectOption>
            </NativeSelect>
          </Field>
        ) : null}
        {valued || facet.type === "sale" ? (
          <Field id={id("empty")} label={__("Values with no products", "maze-product-filters")}>
            <NativeSelect id={id("empty")} value={facet.empty ?? "hide"} onChange={(event) => onChange({ ...facet, empty: event.target.value as Facet["empty"] })}>
              <NativeSelectOption value="hide">{__("Hide them", "maze-product-filters")}</NativeSelectOption>
              <NativeSelectOption value="disable">{__("Show them greyed out", "maze-product-filters")}</NativeSelectOption>
              <NativeSelectOption value="show">{__("Show them", "maze-product-filters")}</NativeSelectOption>
            </NativeSelect>
          </Field>
        ) : null}
        {facet.type === "taxonomy" || facet.type === "attribute" ? (
          <Field id={id("more")} label={__("“Show more” after", "maze-product-filters")} help={__("0 shows every value.", "maze-product-filters")}>
            <Input id={id("more")} type="number" min={0} max={200} value={facet.show_more_after ?? 10} onChange={(event) => onChange({ ...facet, show_more_after: Math.max(0, Math.min(200, Number(event.target.value) || 0)) })} />
          </Field>
        ) : null}
        {facet.type === "price" ? (
          <Field id={id("step")} label={__("Slider step", "maze-product-filters")}>
            <Input id={id("step")} type="number" min={0.01} step={0.01} value={facet.step ?? 1} onChange={(event) => onChange({ ...facet, step: Number(event.target.value) || 1 })} />
          </Field>
        ) : null}
        {facet.type === "stock" ? (
          <fieldset className="flex flex-col gap-2 sm:col-span-2">
            <legend className="text-sm font-medium">{__("Choices", "maze-product-filters")}</legend>
            {(
              [
                ["instock", __("In stock", "maze-product-filters")],
                ["onbackorder", __("On backorder", "maze-product-filters")],
                ["outofstock", __("Out of stock (only when the shop shows them)", "maze-product-filters")],
              ] as const
            ).map(([value, label]) => (
              <div key={value} className="flex items-center gap-2">
                <Switch
                  id={id("v-" + value)}
                  checked={(facet.values ?? []).includes(value)}
                  onCheckedChange={(on: boolean) => onChange({ ...facet, values: on ? [...(facet.values ?? []), value] : (facet.values ?? []).filter((v) => v !== value) })}
                />
                <Label htmlFor={id("v-" + value)} className="font-normal">
                  {label}
                </Label>
              </div>
            ))}
          </fieldset>
        ) : null}
        {facet.type === "search" ? (
          <Field id={id("placeholder")} label={__("Placeholder", "maze-product-filters")}>
            <Input id={id("placeholder")} value={facet.placeholder ?? ""} maxLength={100} onChange={(event) => onChange({ ...facet, placeholder: event.target.value })} />
          </Field>
        ) : null}
        {facet.type !== "search" && facet.type !== "sale" ? (
          <div className="flex items-center gap-2 sm:col-span-2">
            <Switch id={id("collapsed")} checked={facet.collapsed ?? false} onCheckedChange={(on: boolean) => onChange({ ...facet, collapsed: on })} />
            <Label htmlFor={id("collapsed")} className="font-normal">
              {__("Start closed (shoppers open it)", "maze-product-filters")}
            </Label>
          </div>
        ) : null}
        {editor?.settings ? (
          <div className="sm:col-span-2">
            <editor.settings facet={facet} onChange={onChange} />
          </div>
        ) : null}
      </CardContent>
    </Card>
  )
}
