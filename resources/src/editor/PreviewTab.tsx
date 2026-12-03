import * as React from "react"
import { ExternalLinkIcon, EyeIcon } from "lucide-react"
import { Alert, AlertDescription, AlertTitle } from "@mazewordpress/ui/alert"
import { Button } from "@mazewordpress/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@mazewordpress/ui/card"
import { api, ApiError } from "../lib/api"
import { __ } from "../lib/i18n"
import type { Preset } from "../lib/types"

type Links = { token: string; expires_in: number; urls: { label: string; url: string }[] }

export function PreviewTab({ preset, dirty, onSave }: { preset: Preset; dirty: boolean; onSave: () => Promise<Preset | null> }) {
  const [links, setLinks] = React.useState<Links | null>(null)
  const [error, setError] = React.useState<string | null>(null)
  const [busy, setBusy] = React.useState(false)

  const make = async () => {
    setBusy(true)
    setError(null)
    try {
      if (dirty && !(await onSave())) return
      setLinks(await api<Links>(`presets/${preset.id}/preview-token`, { method: "POST" }))
    } catch (e) {
      setError(e instanceof ApiError ? e.message : String(e))
    } finally {
      setBusy(false)
    }
  }

  return (
    <Card radius="md">
      <CardHeader>
        <CardTitle>{__("Preview on your shop", "maze-product-filters")}</CardTitle>
        <CardDescription>{__("See the draft on real pages before publishing. Only you see it, for five minutes; shoppers keep seeing the published filters.", "maze-product-filters")}</CardDescription>
      </CardHeader>
      <CardContent className="flex flex-col gap-4">
        <Button type="button" className="w-fit" disabled={busy} onClick={() => void make()}>
          <EyeIcon />
          {dirty ? __("Save the draft and get preview links", "maze-product-filters") : __("Get preview links", "maze-product-filters")}
        </Button>
        {error ? (
          <Alert variant="destructive">
            <AlertTitle>{__("No preview", "maze-product-filters")}</AlertTitle>
            <AlertDescription>{error}</AlertDescription>
          </Alert>
        ) : null}
        {links ? (
          <ul className="flex flex-col gap-2">
            {links.urls.map((link) => (
              <li key={link.url}>
                <a className="inline-flex items-center gap-1.5 text-sm font-medium underline" href={link.url} target="_blank" rel="noopener noreferrer">
                  {link.label}
                  <ExternalLinkIcon className="size-3.5" aria-hidden="true" />
                  <span className="sr-only">{__("(opens in a new tab)", "maze-product-filters")}</span>
                </a>
              </li>
            ))}
          </ul>
        ) : null}
        <p className="text-xs text-muted-foreground">{__("Filters show only where the page lists products from WooCommerce: in a block theme, the Product Collection block must use the page’s own products.", "maze-product-filters")}</p>
      </CardContent>
    </Card>
  )
}
