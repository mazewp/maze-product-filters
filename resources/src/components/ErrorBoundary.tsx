import * as React from "react"
import { toast } from "sonner"
import { Button } from "@mazewordpress/ui/button"
import { Card, CardContent } from "@mazewordpress/ui/card"
import { SYSTEM_TOASTER_ID } from "../lib/api"
import { __ } from "../lib/i18n"

/**
 * A rebuild replaces the hashed chunk files, so a tab opened before it cannot import the page it navigates
 * to (Chrome, Firefox and Safari each word the failure differently; Vite's preload helper adds its own).
 */
export function isChunkLoadError(error: unknown): boolean {
  const message = error instanceof Error ? error.message : ""
  return /dynamically imported module|importing a module script failed|unable to preload/i.test(message)
}

/** Offer the reload that picks the new build up; the same toast id keeps repeated failures to one notice. */
function staleChunkNotice() {
  toast.warning(__("A new version of the plugin is available", "maze-product-filters"), {
    id: "maze-product-filters:stale-chunk",
    toasterId: SYSTEM_TOASTER_ID,
    duration: Infinity,
    description: __("This page was updated while the window was open. Reload to get it.", "maze-product-filters"),
    action: { label: __("Reload", "maze-product-filters"), onClick: () => window.location.reload() },
  })
}

/** Keeps a crash from blanking wp-admin: a card with a way back, and reload advice when the build went stale. */
export class ErrorBoundary extends React.Component<{ children: React.ReactNode }, { error: Error | null }> {
  override state: { error: Error | null } = { error: null }

  static getDerivedStateFromError(error: Error) {
    return { error }
  }

  override componentDidCatch(error: Error) {
    if (isChunkLoadError(error)) staleChunkNotice()
  }

  override render() {
    const { error } = this.state
    if (error === null) return this.props.children
    const stale = isChunkLoadError(error)
    return (
      <Card radius="md" role="alert" className="mx-auto mt-6 max-w-md">
        <CardContent className="flex flex-col gap-3 p-4">
          <h2 className="text-base font-semibold">{stale ? __("the plugin was updated", "maze-product-filters") : __("Something went wrong", "maze-product-filters")}</h2>
          {stale ? (
            <p className="text-sm text-muted-foreground">{__("This page was updated while the window was open. Reload to get the new version.", "maze-product-filters")}</p>
          ) : (
            <p className="break-words text-sm text-muted-foreground">{error.message}</p>
          )}
          <div className="flex gap-2">
            {stale ? null : (
              <Button type="button" variant="outline" size="sm" onClick={() => this.setState({ error: null })}>
                {__("Try again", "maze-product-filters")}
              </Button>
            )}
            <Button type="button" size="sm" onClick={() => window.location.reload()}>
              {__("Reload", "maze-product-filters")}
            </Button>
          </div>
        </CardContent>
      </Card>
    )
  }
}
