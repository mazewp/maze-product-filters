import * as React from "react"
import { toast } from "sonner"
import { PaletteIcon } from "lucide-react"
import { Alert, AlertDescription, AlertTitle } from "@mazewordpress/ui/alert"
import { Button } from "@mazewordpress/ui/button"
import { Card, CardContent } from "@mazewordpress/ui/card"
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from "@mazewordpress/ui/empty"
import { Input } from "@mazewordpress/ui/input"
import { Label } from "@mazewordpress/ui/label"
import { NativeSelect, NativeSelectOption } from "@mazewordpress/ui/native-select"
import { PageHeader, PageHeaderActions, PageHeaderDescription, PageHeaderHeading, PageHeaderTitle } from "@mazewordpress/ui/page-header"
import { Skeleton } from "@mazewordpress/ui/skeleton"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@mazewordpress/ui/table"
import { Slot } from "../components/Slot"
import { api, ApiError, bootProps, TOASTER_ID, useApi } from "../lib/api"
import { __, sprintf } from "../lib/i18n"
import { go } from "../lib/routes"
import type { PathError, Source, SwatchItem } from "../lib/types"

const HEX = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i

function full(hex: string): string {
  if (!HEX.test(hex)) return "#000000"
  const h = hex.slice(1)
  return "#" + (h.length === 3 ? h.split("").map((c) => c + c).join("") : h).toLowerCase()
}

export function SwatchesPage({ attribute }: { attribute: string }) {
  const { data: sources } = useApi<{ items: Source[] }>("sources")
  const attributes = (sources?.items ?? []).filter((s) => s.type === "attribute")
  const current = attribute || attributes[0]?.source || ""
  const { data, error, loading, setData } = useApi<{ attribute: string; items: SwatchItem[] }>(current ? `swatches/${current}` : null)
  const [saving, setSaving] = React.useState(false)
  const [errors, setErrors] = React.useState<PathError[]>([])
  const [dirty, setDirty] = React.useState(false)

  const change = (index: number, next: Partial<SwatchItem>) => {
    if (!data) return
    setData({ ...data, items: data.items.map((item, n) => (n === index ? { ...item, ...next } : item)) })
    setDirty(true)
  }

  const save = async () => {
    if (!data) return
    setSaving(true)
    try {
      const saved = await api<{ attribute: string; items: SwatchItem[] }>(`swatches/${current}`, { method: "PUT", body: { items: data.items.map(({ id, color, color2, label }) => ({ id, color, color2, label })) } })
      setData(saved)
      setErrors([])
      setDirty(false)
      toast.success(__("Swatches saved", "maze-product-filters"), { toasterId: TOASTER_ID })
    } catch (e) {
      setErrors(e instanceof ApiError ? ((e.errors as { errors?: PathError[] }).errors ?? []) : [])
      toast.error(__("Not saved", "maze-product-filters"), { toasterId: TOASTER_ID, description: e instanceof ApiError ? e.message : String(e) })
    } finally {
      setSaving(false)
    }
  }

  const err = (n: number, key: string) => errors.find((e) => e.path === `items.${n}.${key}`)?.message

  return (
    <>
      <PageHeader>
        <PageHeaderHeading>
          <PageHeaderTitle>{__("Swatches", "maze-product-filters")}</PageHeaderTitle>
          <PageHeaderDescription>{__("Give attribute values a colour and a short label. Filters shown as colour swatches use them; the name always stays visible.", "maze-product-filters")}</PageHeaderDescription>
        </PageHeaderHeading>
        <PageHeaderActions>
          <Button type="button" disabled={!dirty || saving} onClick={() => void save()}>
            {saving ? __("Saving…", "maze-product-filters") : __("Save swatches", "maze-product-filters")}
          </Button>
        </PageHeaderActions>
      </PageHeader>
      {sources && attributes.length === 0 ? (
        <Card radius="md">
          <CardContent className="py-10">
            <Empty>
              <EmptyHeader>
                <EmptyMedia variant="icon">
                  <PaletteIcon />
                </EmptyMedia>
                <EmptyTitle>{__("No global attributes yet", "maze-product-filters")}</EmptyTitle>
                <EmptyDescription>
                  <a className="underline" href={bootProps().attributesUrl}>
                    {__("Create attributes such as Colour in WooCommerce", "maze-product-filters")}
                  </a>
                </EmptyDescription>
              </EmptyHeader>
            </Empty>
          </CardContent>
        </Card>
      ) : null}
      {attributes.length ? (
        <div className="flex max-w-sm flex-col gap-1.5">
          <Label htmlFor="mpf-attribute">{__("Attribute", "maze-product-filters")}</Label>
          <NativeSelect id="mpf-attribute" value={current} onChange={(event) => go({ page: "swatches", attribute: event.target.value }, true)}>
            {attributes.map((a) => (
              <NativeSelectOption key={a.source} value={a.source}>
                {a.label}
              </NativeSelectOption>
            ))}
          </NativeSelect>
        </div>
      ) : null}
      {error ? (
        <Alert variant="destructive">
          <AlertTitle>{__("Swatches could not load", "maze-product-filters")}</AlertTitle>
          <AlertDescription>{error.message}</AlertDescription>
        </Alert>
      ) : null}
      {loading && current && !data ? <Skeleton className="h-64 w-full rounded-xl" /> : null}
      {data && data.items.length === 0 ? <p className="text-sm text-muted-foreground">{__("This attribute has no values yet.", "maze-product-filters")}</p> : null}
      {data && data.items.length ? (
        <Card radius="md" className="overflow-hidden p-0">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{__("Value", "maze-product-filters")}</TableHead>
                <TableHead>{__("Colour", "maze-product-filters")}</TableHead>
                <TableHead className="hidden md:table-cell">{__("Second colour", "maze-product-filters")}</TableHead>
                <TableHead className="hidden md:table-cell">{__("Short label", "maze-product-filters")}</TableHead>
                <TableHead>{__("Sample", "maze-product-filters")}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {data.items.map((item, n) => (
                <TableRow key={item.id}>
                  <TableCell className="font-medium">{item.name}</TableCell>
                  <TableCell>
                    <div className="flex items-center gap-2">
                      <input type="color" className="size-8 cursor-pointer rounded border bg-transparent p-0.5" aria-label={sprintf(__("Pick a colour for %s", "maze-product-filters"), item.name)} value={full(item.color)} onChange={(event) => change(n, { color: event.target.value })} />
                      <Input className="w-28 font-mono text-xs" aria-label={sprintf(__("Colour code for %s", "maze-product-filters"), item.name)} aria-invalid={err(n, "color") ? true : undefined} placeholder="#cc0000" value={item.color} maxLength={7} onChange={(event) => change(n, { color: event.target.value.trim() })} />
                    </div>
                    {err(n, "color") ? <p className="text-xs text-destructive">{err(n, "color")}</p> : null}
                  </TableCell>
                  <TableCell className="hidden md:table-cell">
                    <Input className="w-28 font-mono text-xs" aria-label={sprintf(__("Second colour code for %s", "maze-product-filters"), item.name)} aria-invalid={err(n, "color2") ? true : undefined} placeholder={__("optional", "maze-product-filters")} value={item.color2} maxLength={7} onChange={(event) => change(n, { color2: event.target.value.trim() })} />
                  </TableCell>
                  <TableCell className="hidden md:table-cell">
                    <Input className="w-32" aria-label={sprintf(__("Short label for %s", "maze-product-filters"), item.name)} value={item.label} maxLength={20} onChange={(event) => change(n, { label: event.target.value })} />
                  </TableCell>
                  <TableCell>
                    <span className="inline-flex items-center gap-2 rounded-full border px-2 py-0.5 text-sm">
                      <span aria-hidden="true" className="inline-block size-5 rounded-full border" style={{ background: HEX.test(item.color) ? (HEX.test(item.color2) ? `linear-gradient(135deg, ${item.color} 50%, ${item.color2} 50%)` : item.color) : "transparent" }} />
                      {item.label || item.name}
                    </span>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </Card>
      ) : null}
      <Slot name="swatches" attribute={current} />
    </>
  )
}
