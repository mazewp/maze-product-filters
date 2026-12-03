import * as React from "react"
import { CheckCircle2Icon, CircleAlertIcon, CopyIcon, InfoIcon, PlayIcon } from "lucide-react"
import { Alert, AlertDescription, AlertTitle } from "@mazewordpress/ui/alert"
import { Badge } from "@mazewordpress/ui/badge"
import { Button } from "@mazewordpress/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@mazewordpress/ui/card"
import { PageHeader, PageHeaderActions, PageHeaderDescription, PageHeaderHeading, PageHeaderTitle } from "@mazewordpress/ui/page-header"
import { Skeleton } from "@mazewordpress/ui/skeleton"
import { api, ApiError, useApi } from "../lib/api"
import { __ } from "../lib/i18n"
import type { Health, HealthCheck } from "../lib/types"

type Placement = { url: string; ok: boolean; results: boolean; panel: boolean; status: number }

function statusText(status: HealthCheck["status"]) {
  return status === "ok" ? __("OK", "maze-product-filters") : status === "attention" ? __("Attention", "maze-product-filters") : __("Info", "maze-product-filters")
}

export function HealthPage() {
  const { data, error, reload } = useApi<Health>("health")
  const [test, setTest] = React.useState<Placement | null>(null)
  const [testing, setTesting] = React.useState(false)
  const [testError, setTestError] = React.useState<string | null>(null)

  const run = async () => {
    setTesting(true)
    setTestError(null)
    try {
      setTest(await api<Placement>("health/placement", { method: "POST" }))
    } catch (e) {
      setTestError(e instanceof ApiError ? e.message : String(e))
    } finally {
      setTesting(false)
    }
  }

  return (
    <>
      <PageHeader>
        <PageHeaderHeading>
          <PageHeaderTitle>{__("Health", "maze-product-filters")}</PageHeaderTitle>
          <PageHeaderDescription>{__("Settings in WooCommerce and your theme that change how filters work, and what to do about them.", "maze-product-filters")}</PageHeaderDescription>
        </PageHeaderHeading>
        <PageHeaderActions>
          <Button type="button" variant="outline" onClick={reload}>
            {__("Check again", "maze-product-filters")}
          </Button>
        </PageHeaderActions>
      </PageHeader>
      {error ? (
        <Alert variant="destructive">
          <AlertTitle>{__("Health could not load", "maze-product-filters")}</AlertTitle>
          <AlertDescription>{error.message}</AlertDescription>
        </Alert>
      ) : null}
      {!data && !error ? <Skeleton className="h-80 w-full rounded-xl" /> : null}
      {data ? (
        <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)]">
          <Card radius="md">
            <CardContent className="p-0">
              <ul className="divide-y">
                {data.checks.map((check) => (
                  <li key={check.id} className="flex items-start gap-3 p-4">
                    {check.status === "ok" ? <CheckCircle2Icon className="mt-0.5 size-5 shrink-0 text-success" aria-hidden="true" /> : check.status === "attention" ? <CircleAlertIcon className="mt-0.5 size-5 shrink-0 text-warning" aria-hidden="true" /> : <InfoIcon className="mt-0.5 size-5 shrink-0 text-info" aria-hidden="true" />}
                    <div className="min-w-0 flex-1">
                      <div className="flex flex-wrap items-center gap-2">
                        <p className="font-medium">{check.title}</p>
                        <Badge variant={check.status === "ok" ? "success" : check.status === "attention" ? "warning" : "info"}>{statusText(check.status)}</Badge>
                      </div>
                      <p className="text-sm text-muted-foreground">{check.description}</p>
                      {check.action ? (
                        <a className="mt-1 inline-block text-sm font-medium underline" href={check.action.url}>
                          {check.action.label}
                        </a>
                      ) : null}
                    </div>
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
          <div className="flex flex-col gap-4">
            <Card radius="md">
              <CardHeader>
                <CardTitle>{__("Placement test", "maze-product-filters")}</CardTitle>
                <CardDescription>{__("Opens your shop page as a visitor and checks that the results and a filter panel are found.", "maze-product-filters")}</CardDescription>
              </CardHeader>
              <CardContent className="flex flex-col gap-3">
                <Button type="button" variant="outline" className="w-fit" disabled={testing} onClick={() => void run()}>
                  <PlayIcon />
                  {testing ? __("Testing…", "maze-product-filters") : __("Run the test", "maze-product-filters")}
                </Button>
                {testError ? <p className="text-sm text-destructive">{testError}</p> : null}
                {test ? (
                  <div className="text-sm" role="status">
                    <p className="font-medium">{test.ok ? __("Filters show and results can update in place.", "maze-product-filters") : __("Something is missing.", "maze-product-filters")}</p>
                    <ul className="mt-1 list-disc ps-5 text-muted-foreground">
                      <li>{test.results ? __("Product results found", "maze-product-filters") : __("Product results not found: the page may not use WooCommerce’s product list, or the Product Collection does not use the page’s products.", "maze-product-filters")}</li>
                      <li>{test.panel ? __("Filter panel found", "maze-product-filters") : __("No filter panel: place a preset on the shop, then add the block, shortcode or automatic placement.", "maze-product-filters")}</li>
                      {test.status !== 200 ? <li>{__("The page did not load for a visitor.", "maze-product-filters")}</li> : null}
                    </ul>
                  </div>
                ) : null}
              </CardContent>
            </Card>
            <Card radius="md">
              <CardHeader className="flex-row items-center justify-between gap-2">
                <CardTitle>{__("Versions", "maze-product-filters")}</CardTitle>
                <Button type="button" variant="ghost" size="icon-sm" aria-label={__("Copy versions", "maze-product-filters")} onClick={() => void navigator.clipboard?.writeText(JSON.stringify(data.versions, null, 2))}>
                  <CopyIcon />
                </Button>
              </CardHeader>
              <CardContent>
                <dl className="grid grid-cols-2 gap-x-3 gap-y-1 text-sm">
                  <dt className="text-muted-foreground">{__("Plugin", "maze-product-filters")}</dt>
                  <dd>{data.versions.plugin}</dd>
                  <dt className="text-muted-foreground">WooCommerce</dt>
                  <dd>{data.versions.woocommerce ?? "—"}</dd>
                  <dt className="text-muted-foreground">WordPress</dt>
                  <dd>{data.versions.wordpress}</dd>
                  <dt className="text-muted-foreground">PHP</dt>
                  <dd>{data.versions.php}</dd>
                  <dt className="text-muted-foreground">{__("Theme", "maze-product-filters")}</dt>
                  <dd className="truncate">{data.versions.theme.name}</dd>
                  <dt className="text-muted-foreground">{__("Products", "maze-product-filters")}</dt>
                  <dd>{data.versions.products.toLocaleString()}</dd>
                </dl>
              </CardContent>
            </Card>
          </div>
        </div>
      ) : null}
    </>
  )
}
