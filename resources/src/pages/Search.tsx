import * as React from "react"
import { toast } from "sonner"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@mazewordpress/ui/card"
import { Label } from "@mazewordpress/ui/label"
import { PageHeader, PageHeaderDescription, PageHeaderHeading, PageHeaderTitle } from "@mazewordpress/ui/page-header"
import { Skeleton } from "@mazewordpress/ui/skeleton"
import { Switch } from "@mazewordpress/ui/switch"
import { api, ApiError, TOASTER_ID, useApi } from "../lib/api"
import { __ } from "../lib/i18n"
import type { Settings } from "../lib/types"

export function SearchPage() {
  const { data, setData } = useApi<Settings>("settings")
  const [saving, setSaving] = React.useState(false)

  const route = async (on: boolean) => {
    if (!data) return
    setSaving(true)
    try {
      setData(await api<Settings>("settings", { method: "PATCH", body: { route_product_search: on } }))
      toast.success(on ? __("The shop’s product search now finds SKUs too", "maze-product-filters") : __("The shop’s product search is back to WordPress’s own", "maze-product-filters"), { toasterId: TOASTER_ID })
    } catch (e) {
      toast.error(__("Not saved", "maze-product-filters"), { toasterId: TOASTER_ID, description: e instanceof ApiError ? e.message : String(e) })
    } finally {
      setSaving(false)
    }
  }

  const fields = [__("Product name", "maze-product-filters"), __("Short description", "maze-product-filters"), __("Description", "maze-product-filters"), __("SKU, including each variation’s SKU", "maze-product-filters"), __("GTIN, UPC, EAN or ISBN", "maze-product-filters")]

  return (
    <>
      <PageHeader>
        <PageHeaderHeading>
          <PageHeaderTitle>{__("Search", "maze-product-filters")}</PageHeaderTitle>
          <PageHeaderDescription>{__("The search box in a preset uses WooCommerce’s product search, which also matches SKUs and barcodes.", "maze-product-filters")}</PageHeaderDescription>
        </PageHeaderHeading>
      </PageHeader>
      <div className="grid gap-4 lg:grid-cols-2">
        <Card radius="md">
          <CardHeader>
            <CardTitle>{__("What it searches", "maze-product-filters")}</CardTitle>
          </CardHeader>
          <CardContent>
            <ul className="list-disc ps-5 text-sm">
              {fields.map((f) => (
                <li key={f}>{f}</li>
              ))}
            </ul>
            <p className="mt-3 text-sm text-muted-foreground">{__("A variation’s SKU finds its product. Hidden products and products hidden from search are never shown. Up to 100 characters and 10 words.", "maze-product-filters")}</p>
            <p className="mt-2 text-sm text-muted-foreground">{__("When more than 1,000 products match, the first 1,000 in the shop’s order are used and shoppers are asked to add a word or a filter.", "maze-product-filters")}</p>
          </CardContent>
        </Card>
        <Card radius="md">
          <CardHeader>
            <CardTitle>{__("Your theme’s product search", "maze-product-filters")}</CardTitle>
            <CardDescription>{__("Make the search box in your header find SKUs and barcodes too, with the same results as the panel.", "maze-product-filters")}</CardDescription>
          </CardHeader>
          <CardContent>
            {!data ? (
              <Skeleton className="h-8 w-48" />
            ) : (
              <div className="flex items-center gap-2">
                <Switch id="mpf-route" checked={data.route_product_search} disabled={saving} onCheckedChange={(on: boolean) => void route(on)} />
                <Label htmlFor="mpf-route" className="font-normal">
                  {__("Use for product search", "maze-product-filters")}
                </Label>
              </div>
            )}
            <p className="mt-3 text-sm text-muted-foreground">{__("Applies to searches for products (the shop search form). Other site searches are not changed.", "maze-product-filters")}</p>
          </CardContent>
        </Card>
      </div>
    </>
  )
}
