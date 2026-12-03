import { ArrowRightIcon, CheckCircle2Icon, CircleIcon, Layers3Icon, SparklesIcon } from "lucide-react"
import { toast } from "sonner"
import { Alert, AlertDescription, AlertTitle } from "@mazewordpress/ui/alert"
import { Button } from "@mazewordpress/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@mazewordpress/ui/card"
import { PageHeader, PageHeaderActions, PageHeaderDescription, PageHeaderHeading, PageHeaderTitle } from "@mazewordpress/ui/page-header"
import { Skeleton } from "@mazewordpress/ui/skeleton"
import { Slot } from "../components/Slot"
import { StatusBadge } from "../components/StatusBadge"
import { api, ApiError, TOASTER_ID, useApi } from "../lib/api"
import { __, _n, sprintf } from "../lib/i18n"
import { go } from "../lib/routes"
import type { Definition, Placement, Preset, PresetStatus } from "../lib/types"

type Overview = {
  counts: Record<PresetStatus, number>
  presets: Preset[]
  products: number
  attention: number
  checklist: { has_preset: boolean; has_placed: boolean; has_swatches: boolean; health_ok: boolean }
}

/** Runs the setup assistant: a draft preset with suggested facets, opened in the editor (P7-12). */
export async function createSuggested() {
  try {
    const suggestion = await api<{ definition: Definition; placement: Placement }>("suggest")
    const preset = await api<Preset>("presets", { method: "POST", body: { name: __("Shop filters", "maze-product-filters"), definition: suggestion.definition, placement: suggestion.placement } })
    toast.success(__("Draft preset created", "maze-product-filters"), { toasterId: TOASTER_ID, description: __("Check the filters and where they show, then publish.", "maze-product-filters") })
    go({ page: "preset", id: preset.id, tab: "facets" })
  } catch (e) {
    toast.error(__("That did not work", "maze-product-filters"), { toasterId: TOASTER_ID, description: e instanceof ApiError ? e.message : String(e) })
  }
}

export function OverviewPage() {
  const { data, error } = useApi<Overview>("overview")

  const steps = data
    ? [
        { done: data.checklist.has_preset, title: __("Create a filter preset", "maze-product-filters"), detail: __("Choose the filters shoppers use: categories, attributes, price, stock, rating, sale and search.", "maze-product-filters"), action: () => void createSuggested(), label: __("Suggest a preset", "maze-product-filters") },
        { done: data.checklist.has_placed, title: __("Place and publish it", "maze-product-filters"), detail: __("Pick the pages it shows on, then publish. Add the block or shortcode where you want it, or let it show above the products.", "maze-product-filters"), action: () => go({ page: "presets" }), label: __("Open presets", "maze-product-filters") },
        { done: data.checklist.has_swatches, title: __("Set colour swatches (optional)", "maze-product-filters"), detail: __("Give colour attributes a real colour so shoppers can pick by sight.", "maze-product-filters"), action: () => go({ page: "swatches", attribute: "" }), label: __("Open swatches", "maze-product-filters") },
        { done: data.checklist.health_ok, title: __("Check Health", "maze-product-filters"), detail: __("Settings in WooCommerce and your theme that change how filters work.", "maze-product-filters"), action: () => go({ page: "health" }), label: __("Open Health", "maze-product-filters") },
      ]
    : []
  const done = steps.filter((s) => s.done).length

  return (
    <>
      <PageHeader>
        <PageHeaderHeading>
          <PageHeaderTitle>{__("Overview", "maze-product-filters")}</PageHeaderTitle>
          <PageHeaderDescription>{__("Filters and search for your shop and category pages, on WooCommerce’s own product query.", "maze-product-filters")}</PageHeaderDescription>
        </PageHeaderHeading>
        <PageHeaderActions>
          <Button type="button" onClick={() => go({ page: "presets" })}>
            <Layers3Icon />
            {__("Presets", "maze-product-filters")}
          </Button>
        </PageHeaderActions>
      </PageHeader>
      {error ? (
        <Alert variant="destructive">
          <AlertTitle>{__("The overview could not load", "maze-product-filters")}</AlertTitle>
          <AlertDescription>{error.message}</AlertDescription>
        </Alert>
      ) : null}
      {!data && !error ? <Skeleton className="h-80 w-full rounded-xl" /> : null}
      {data ? (
        <div className="grid gap-6 lg:grid-cols-3">
          <Card radius="md" className="lg:col-span-2">
            <CardHeader>
              <CardTitle>{__("Set up", "maze-product-filters")}</CardTitle>
              <CardDescription>{sprintf(__("%1$d of %2$d done", "maze-product-filters"), done, steps.length)}</CardDescription>
            </CardHeader>
            <CardContent>
              <ol className="flex flex-col divide-y">
                {steps.map((step) => (
                  <li key={step.title} className="flex items-start gap-3 py-3">
                    {step.done ? <CheckCircle2Icon className="mt-0.5 size-5 shrink-0 text-success" aria-hidden="true" /> : <CircleIcon className="mt-0.5 size-5 shrink-0 text-muted-foreground" aria-hidden="true" />}
                    <div className="min-w-0 flex-1">
                      <p className="font-medium">
                        {step.title}
                        <span className="sr-only">{step.done ? " " + __("(done)", "maze-product-filters") : " " + __("(to do)", "maze-product-filters")}</span>
                      </p>
                      <p className="text-sm text-muted-foreground">{step.detail}</p>
                    </div>
                    <Button type="button" size="sm" variant={step.done ? "ghost" : "outline"} onClick={step.action}>
                      {step.label}
                      <ArrowRightIcon />
                    </Button>
                  </li>
                ))}
              </ol>
            </CardContent>
          </Card>
          <div className="flex flex-col gap-6">
            <Card radius="md">
              <CardHeader>
                <CardTitle>{__("Your shop", "maze-product-filters")}</CardTitle>
              </CardHeader>
              <CardContent className="flex flex-col gap-2 text-sm">
                <p>{sprintf(_n("%s published product", "%s published products", data.products, "maze-product-filters"), data.products.toLocaleString())}</p>
                <p>{sprintf(_n("%d preset on", "%d presets on", data.counts.enabled, "maze-product-filters"), data.counts.enabled)}</p>
                {data.attention > 0 ? (
                  <Button type="button" variant="link" className="h-auto w-fit p-0" onClick={() => go({ page: "health" })}>
                    {sprintf(_n("%d Health check needs attention", "%d Health checks need attention", data.attention, "maze-product-filters"), data.attention)}
                  </Button>
                ) : (
                  <p className="text-muted-foreground">{__("Health: nothing needs attention.", "maze-product-filters")}</p>
                )}
              </CardContent>
            </Card>
            <Card radius="md">
              <CardHeader>
                <CardTitle>{__("Presets", "maze-product-filters")}</CardTitle>
              </CardHeader>
              <CardContent className="flex flex-col gap-2">
                {data.presets.length === 0 ? (
                  <Button type="button" variant="outline" onClick={() => void createSuggested()}>
                    <SparklesIcon />
                    {__("Suggest a preset", "maze-product-filters")}
                  </Button>
                ) : (
                  <ul className="flex flex-col gap-2">
                    {data.presets.map((preset) => (
                      <li key={preset.id} className="flex items-center gap-2">
                        <button type="button" className="min-w-0 flex-1 truncate text-start text-sm font-medium hover:underline" onClick={() => go({ page: "preset", id: preset.id, tab: "facets" })}>
                          {preset.name}
                        </button>
                        <StatusBadge status={preset.status} />
                      </li>
                    ))}
                  </ul>
                )}
              </CardContent>
            </Card>
          </div>
        </div>
      ) : null}
      <Slot name="overview" />
    </>
  )
}
