import * as React from "react"
import { toast } from "sonner"
import { CopyIcon, Layers3Icon, MoreHorizontalIcon, PencilIcon, PlusIcon, PowerIcon, SparklesIcon, Trash2Icon } from "lucide-react"
import { Alert, AlertDescription, AlertTitle } from "@mazewordpress/ui/alert"
import { Button } from "@mazewordpress/ui/button"
import { Card, CardContent } from "@mazewordpress/ui/card"
import { useConfirm } from "@mazewordpress/ui/confirm"
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from "@mazewordpress/ui/dropdown-menu"
import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from "@mazewordpress/ui/empty"
import { PageHeader, PageHeaderActions, PageHeaderDescription, PageHeaderHeading, PageHeaderTitle } from "@mazewordpress/ui/page-header"
import { SearchField } from "@mazewordpress/ui/search-field"
import { SegmentedControl, SegmentedControlItem } from "@mazewordpress/ui/segmented-control"
import { Skeleton } from "@mazewordpress/ui/skeleton"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@mazewordpress/ui/table"
import { StatusBadge } from "../components/StatusBadge"
import { api, ApiError, TOASTER_ID, useApi } from "../lib/api"
import { relativeTime } from "../lib/facets"
import { __, _n, sprintf } from "../lib/i18n"
import { go } from "../lib/routes"
import type { Placement, Preset, PresetList, PresetStatus } from "../lib/types"
import { createSuggested } from "./Overview"

type Filter = "" | PresetStatus

export function placementSummary(placement: Placement): string {
  if (!placement.rules.length) return __("Not placed", "maze-product-filters")
  const words: Record<string, string> = {
    shop: __("Shop", "maze-product-filters"),
    category: __("Categories", "maze-product-filters"),
    tag: __("Tags", "maze-product-filters"),
    brand: __("Brands", "maze-product-filters"),
    attribute: __("Attribute pages", "maze-product-filters"),
    search: __("Search results", "maze-product-filters"),
  }
  return placement.rules.map((rule) => (words[rule.on] ?? rule.on) + (rule.terms.length ? ` (${rule.terms.length})` : "")).join(", ")
}

export async function newPreset() {
  try {
    const preset = await api<Preset>("presets", { method: "POST", body: { name: __("New preset", "maze-product-filters") } })
    go({ page: "preset", id: preset.id, tab: "facets" })
  } catch (e) {
    toast.error(__("That did not work", "maze-product-filters"), { toasterId: TOASTER_ID, description: e instanceof ApiError ? e.message : String(e) })
  }
}

export function PresetsPage() {
  const [filter, setFilter] = React.useState<Filter>("")
  const [search, setSearch] = React.useState("")
  const [query, setQuery] = React.useState("")
  const { data, error, loading, reload } = useApi<PresetList>("presets", { status: filter, search: query, per_page: 100 })
  const confirm = useConfirm()

  React.useEffect(() => {
    const timer = window.setTimeout(() => setQuery(search.trim()), 250)
    return () => window.clearTimeout(timer)
  }, [search])

  const act = async (label: string, run: () => Promise<unknown>) => {
    try {
      await run()
      toast.success(label, { toasterId: TOASTER_ID })
      reload()
    } catch (e) {
      toast.error(__("That did not work", "maze-product-filters"), { toasterId: TOASTER_ID, description: e instanceof ApiError ? e.message : String(e) })
    }
  }

  const counts = data?.counts
  const total = counts ? counts.draft + counts.enabled + counts.disabled : 0

  return (
    <>
      <PageHeader>
        <PageHeaderHeading>
          <PageHeaderTitle>{__("Presets", "maze-product-filters")}</PageHeaderTitle>
          <PageHeaderDescription>{__("A preset is a set of filters and the pages it shows on. When several presets match a page, the lowest priority number wins.", "maze-product-filters")}</PageHeaderDescription>
        </PageHeaderHeading>
        <PageHeaderActions>
          <Button type="button" variant="outline" onClick={() => void createSuggested()}>
            <SparklesIcon />
            {__("Suggest a preset", "maze-product-filters")}
          </Button>
          <Button type="button" onClick={() => void newPreset()}>
            <PlusIcon />
            {__("New preset", "maze-product-filters")}
          </Button>
        </PageHeaderActions>
      </PageHeader>

      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <SegmentedControl value={filter || "all"} onValueChange={(value: string) => setFilter((value === "all" ? "" : value) as Filter)} aria-label={__("Filter by status", "maze-product-filters")}>
          <SegmentedControlItem value="all">{sprintf(__("All (%d)", "maze-product-filters"), total)}</SegmentedControlItem>
          <SegmentedControlItem value="enabled">{sprintf(__("On (%d)", "maze-product-filters"), counts?.enabled ?? 0)}</SegmentedControlItem>
          <SegmentedControlItem value="draft">{sprintf(__("Drafts (%d)", "maze-product-filters"), counts?.draft ?? 0)}</SegmentedControlItem>
          <SegmentedControlItem value="disabled">{sprintf(__("Off (%d)", "maze-product-filters"), counts?.disabled ?? 0)}</SegmentedControlItem>
        </SegmentedControl>
        <div className="w-full sm:w-64">
          <SearchField size="sm" value={search} onChange={(event: React.ChangeEvent<HTMLInputElement>) => setSearch(event.target.value)} onSearch={(value: string) => setSearch(value)} placeholder={__("Search presets…", "maze-product-filters")} aria-label={__("Search presets", "maze-product-filters")} />
        </div>
      </div>

      {error ? (
        <Alert variant="destructive">
          <AlertTitle>{__("Presets could not load", "maze-product-filters")}</AlertTitle>
          <AlertDescription>{error.message}</AlertDescription>
        </Alert>
      ) : null}
      {loading && !data ? <Skeleton className="h-72 w-full rounded-xl" /> : null}

      {data && data.items.length === 0 ? (
        <Card radius="md">
          <CardContent className="py-10">
            <Empty>
              <EmptyHeader>
                <EmptyMedia variant="icon">
                  <Layers3Icon />
                </EmptyMedia>
                <EmptyTitle>{query || filter ? __("No presets match", "maze-product-filters") : __("No presets yet", "maze-product-filters")}</EmptyTitle>
                <EmptyDescription>{query || filter ? __("Try another search or status.", "maze-product-filters") : __("Create your first filter preset. The assistant suggests filters from your categories and attributes.", "maze-product-filters")}</EmptyDescription>
              </EmptyHeader>
              {!query && !filter ? (
                <EmptyContent>
                  <Button type="button" onClick={() => void createSuggested()}>
                    <SparklesIcon />
                    {__("Create your first filter preset", "maze-product-filters")}
                  </Button>
                </EmptyContent>
              ) : null}
            </Empty>
          </CardContent>
        </Card>
      ) : null}

      {data && data.items.length > 0 ? (
        <Card radius="md" className="overflow-hidden p-0">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{__("Name", "maze-product-filters")}</TableHead>
                <TableHead>{__("Status", "maze-product-filters")}</TableHead>
                <TableHead className="hidden md:table-cell">{__("Shows on", "maze-product-filters")}</TableHead>
                <TableHead className="hidden md:table-cell">{__("Filters", "maze-product-filters")}</TableHead>
                <TableHead className="hidden lg:table-cell">{__("Priority", "maze-product-filters")}</TableHead>
                <TableHead className="hidden lg:table-cell">{__("Last edited", "maze-product-filters")}</TableHead>
                <TableHead className="w-12">
                  <span className="sr-only">{__("Actions", "maze-product-filters")}</span>
                </TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {data.items.map((preset) => (
                <TableRow key={preset.id}>
                  <TableCell className="max-w-72">
                    <button type="button" className="block max-w-full truncate text-start font-medium hover:underline" onClick={() => go({ page: "preset", id: preset.id, tab: "facets" })}>
                      {preset.name}
                    </button>
                    {preset.status === "enabled" && preset.unpublished ? <span className="text-xs text-muted-foreground">{__("Unpublished changes", "maze-product-filters")}</span> : null}
                  </TableCell>
                  <TableCell>
                    <StatusBadge status={preset.status} />
                  </TableCell>
                  <TableCell className="hidden text-muted-foreground md:table-cell">{placementSummary(preset.placement)}</TableCell>
                  <TableCell className="hidden tabular-nums md:table-cell">{sprintf(_n("%d filter", "%d filters", preset.facets, "maze-product-filters"), preset.facets)}</TableCell>
                  <TableCell className="hidden tabular-nums lg:table-cell">{preset.priority}</TableCell>
                  <TableCell className="hidden text-muted-foreground lg:table-cell">{relativeTime(preset.updated_at)}</TableCell>
                  <TableCell>
                    <DropdownMenu>
                      <DropdownMenuTrigger asChild>
                        <Button type="button" variant="ghost" size="icon-sm" aria-label={sprintf(__("Actions for %s", "maze-product-filters"), preset.name)}>
                          <MoreHorizontalIcon />
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent align="end">
                        <DropdownMenuItem onSelect={() => go({ page: "preset", id: preset.id, tab: "facets" })}>
                          <PencilIcon />
                          {__("Edit", "maze-product-filters")}
                        </DropdownMenuItem>
                        <DropdownMenuItem onSelect={() => void act(__("Preset copied", "maze-product-filters"), () => api(`presets/${preset.id}/duplicate`, { method: "POST" }))}>
                          <CopyIcon />
                          {__("Duplicate", "maze-product-filters")}
                        </DropdownMenuItem>
                        {preset.status === "enabled" ? (
                          <DropdownMenuItem onSelect={() => void act(__("Preset turned off", "maze-product-filters"), () => api(`presets/${preset.id}/disable`, { method: "POST" }))}>
                            <PowerIcon />
                            {__("Turn off", "maze-product-filters")}
                          </DropdownMenuItem>
                        ) : (
                          <DropdownMenuItem onSelect={() => void act(__("Preset turned on", "maze-product-filters"), () => api(`presets/${preset.id}/enable`, { method: "POST" }))}>
                            <PowerIcon />
                            {preset.live ? __("Turn on", "maze-product-filters") : __("Publish and turn on", "maze-product-filters")}
                          </DropdownMenuItem>
                        )}
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                          variant="destructive"
                          disabled={preset.status === "enabled"}
                          onSelect={async () => {
                            if (await confirm({ title: sprintf(__("Delete “%s”?", "maze-product-filters"), preset.name), description: __("The preset and its settings are removed. Shop pages that used it show no filters until another preset matches.", "maze-product-filters"), confirmLabel: __("Delete", "maze-product-filters"), tone: "destructive" })) {
                              void act(__("Preset deleted", "maze-product-filters"), () => api(`presets/${preset.id}`, { method: "DELETE" }))
                            }
                          }}
                        >
                          <Trash2Icon />
                          {preset.status === "enabled" ? __("Delete (turn it off first)", "maze-product-filters") : __("Delete", "maze-product-filters")}
                        </DropdownMenuItem>
                      </DropdownMenuContent>
                    </DropdownMenu>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </Card>
      ) : null}
    </>
  )
}
