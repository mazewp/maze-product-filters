import * as React from "react"
import { toast } from "sonner"
import { Alert, AlertDescription, AlertTitle } from "@mazewordpress/ui/alert"
import { Button } from "@mazewordpress/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@mazewordpress/ui/card"
import { Input } from "@mazewordpress/ui/input"
import { Label } from "@mazewordpress/ui/label"
import { PageHeader, PageHeaderActions, PageHeaderDescription, PageHeaderHeading, PageHeaderTitle } from "@mazewordpress/ui/page-header"
import { SegmentedControl, SegmentedControlItem } from "@mazewordpress/ui/segmented-control"
import { Skeleton } from "@mazewordpress/ui/skeleton"
import { Switch } from "@mazewordpress/ui/switch"
import { ErrorBoundary } from "../components/ErrorBoundary"
import { api, ApiError, TOASTER_ID, useApi } from "../lib/api"
import { useRegistry } from "../lib/facets"
import { __ } from "../lib/i18n"
import type { Settings } from "../lib/types"

export function SettingsPage() {
  const { data, error, setData } = useApi<Settings>("settings")
  const [saved, setSaved] = React.useState<Settings | null>(null)
  const [saving, setSaving] = React.useState(false)
  const { settingsPanels } = useRegistry()

  React.useEffect(() => {
    if (data && saved === null) setSaved(data)
  }, [data, saved])

  const dirty = data !== null && saved !== null && JSON.stringify(data) !== JSON.stringify(saved)

  const save = async () => {
    if (!data) return
    setSaving(true)
    try {
      const next = await api<Settings>("settings", { method: "PATCH", body: data })
      setData(next)
      setSaved(next)
      toast.success(__("Settings saved", "maze-product-filters"), { toasterId: TOASTER_ID })
    } catch (e) {
      toast.error(__("Not saved", "maze-product-filters"), { toasterId: TOASTER_ID, description: e instanceof ApiError ? e.message : String(e) })
    } finally {
      setSaving(false)
    }
  }

  return (
    <>
      <PageHeader>
        <PageHeaderHeading>
          <PageHeaderTitle>{__("Settings", "maze-product-filters")}</PageHeaderTitle>
          <PageHeaderDescription>{__("Counts, search engines, and what happens when the plugin is deleted.", "maze-product-filters")}</PageHeaderDescription>
        </PageHeaderHeading>
        <PageHeaderActions>
          <Button type="button" disabled={!dirty || saving} onClick={() => void save()}>
            {saving ? __("Saving…", "maze-product-filters") : __("Save settings", "maze-product-filters")}
          </Button>
        </PageHeaderActions>
      </PageHeader>
      {error ? (
        <Alert variant="destructive">
          <AlertTitle>{__("Settings could not load", "maze-product-filters")}</AlertTitle>
          <AlertDescription>{error.message}</AlertDescription>
        </Alert>
      ) : null}
      {!data && !error ? <Skeleton className="h-64 w-full rounded-xl" /> : null}
      {data ? (
        <div className="grid gap-4 lg:grid-cols-2">
          <Card radius="md">
            <CardHeader>
              <CardTitle>{__("Counts", "maze-product-filters")}</CardTitle>
              <CardDescription>{__("The number beside each value, such as “Red (12)”. Counts are always exact; on very large shops they can slow pages, so Automatic turns them off above a size.", "maze-product-filters")}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
              <SegmentedControl value={data.counts_mode} onValueChange={(value: string) => setData({ ...data, counts_mode: value as Settings["counts_mode"] })} aria-label={__("Counts", "maze-product-filters")}>
                <SegmentedControlItem value="auto">{__("Automatic", "maze-product-filters")}</SegmentedControlItem>
                <SegmentedControlItem value="on">{__("Always", "maze-product-filters")}</SegmentedControlItem>
                <SegmentedControlItem value="off">{__("Never", "maze-product-filters")}</SegmentedControlItem>
              </SegmentedControl>
              {data.counts_mode === "auto" ? (
                <div className="flex max-w-xs flex-col gap-1.5">
                  <Label htmlFor="mpf-threshold">{__("Turn counts off above (products)", "maze-product-filters")}</Label>
                  <Input id="mpf-threshold" type="number" min={0} max={1000000} value={data.counts_threshold} onChange={(event) => setData({ ...data, counts_threshold: Math.max(0, Number(event.target.value) || 0) })} />
                </div>
              ) : null}
            </CardContent>
          </Card>
          <Card radius="md">
            <CardHeader>
              <CardTitle>{__("Search engines and data", "maze-product-filters")}</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
              <div className="flex items-start gap-3">
                <Switch id="mpf-noindex" checked={data.seo_noindex} onCheckedChange={(on: boolean) => setData({ ...data, seo_noindex: on })} />
                <div>
                  <Label htmlFor="mpf-noindex">{__("Keep filtered pages out of search engines", "maze-product-filters")}</Label>
                  <p className="text-sm text-muted-foreground">{__("Filtered pages ask search engines not to index them and point to the unfiltered page, so thousands of combinations do not compete with your real pages. Recommended.", "maze-product-filters")}</p>
                </div>
              </div>
              <div className="flex items-start gap-3">
                <Switch id="mpf-uninstall" checked={data.uninstall_remove_data} onCheckedChange={(on: boolean) => setData({ ...data, uninstall_remove_data: on })} />
                <div>
                  <Label htmlFor="mpf-uninstall">{__("Remove all data when the plugin is deleted", "maze-product-filters")}</Label>
                  <p className="text-sm text-muted-foreground">{__("Removes presets, settings and swatches. Products and WooCommerce settings are never touched.", "maze-product-filters")}</p>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>
      ) : null}
      {settingsPanels.map((panel) => (
        <ErrorBoundary key={panel.id}>
          <Card radius="md">
            <CardHeader>
              <CardTitle>{panel.title}</CardTitle>
            </CardHeader>
            <CardContent>
              <panel.component />
            </CardContent>
          </Card>
        </ErrorBoundary>
      ))}
    </>
  )
}
