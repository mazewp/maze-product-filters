import * as React from "react"
import { PlusIcon, XIcon } from "lucide-react"
import { Badge } from "@mazewordpress/ui/badge"
import { Button } from "@mazewordpress/ui/button"
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from "@mazewordpress/ui/command"
import { Popover, PopoverContent, PopoverTrigger } from "@mazewordpress/ui/popover"
import { api } from "../lib/api"
import { __, sprintf } from "../lib/i18n"
import type { Term } from "../lib/types"

/** Searches a product taxonomy on the server and keeps a list of picked term IDs, with their names. */
export function TermPicker({ taxonomy, value, onChange, addLabel, emptyLabel }: { taxonomy: string; value: number[]; onChange: (ids: number[]) => void; addLabel: string; emptyLabel: string }) {
  const [open, setOpen] = React.useState(false)
  const [search, setSearch] = React.useState("")
  const [hits, setHits] = React.useState<Term[]>([])
  const [names, setNames] = React.useState<Record<number, string>>({})
  const [loading, setLoading] = React.useState(false)
  const key = value.join(",")

  React.useEffect(() => {
    if (!key) return
    let cancelled = false
    api<{ items: Term[] }>("terms/search", { query: { taxonomy, search: "", include: key } })
      .then((result) => {
        if (!cancelled) setNames((prev) => ({ ...prev, ...Object.fromEntries(result.items.map((t) => [t.id, t.name])) }))
      })
      .catch(() => undefined)
    return () => {
      cancelled = true
    }
    // Only the first load needs names; later picks bring their own.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [taxonomy])

  React.useEffect(() => {
    if (!open) return
    let cancelled = false
    setLoading(true)
    const timer = window.setTimeout(() => {
      api<{ items: Term[] }>("terms/search", { query: { taxonomy, search } })
        .then((result) => {
          if (!cancelled) setHits(result.items)
        })
        .catch(() => {
          if (!cancelled) setHits([])
        })
        .finally(() => {
          if (!cancelled) setLoading(false)
        })
    }, 200)
    return () => {
      cancelled = true
      window.clearTimeout(timer)
    }
  }, [open, search, taxonomy])

  const chosen = new Set(value)

  return (
    <div className="flex flex-col gap-2">
      {value.length ? (
        <ul className="flex flex-wrap gap-1.5" aria-label={addLabel}>
          {value.map((id) => (
            <li key={id}>
              <Badge variant="outline" className="h-7 gap-1 pe-1 font-medium">
                <span className="max-w-60 truncate">{names[id] ?? sprintf(__("Missing term #%d", "maze-product-filters"), id)}</span>
                <Button type="button" variant="ghost" size="icon-xs" className="size-5" aria-label={sprintf(__("Remove %s", "maze-product-filters"), names[id] ?? String(id))} onClick={() => onChange(value.filter((v) => v !== id))}>
                  <XIcon />
                </Button>
              </Badge>
            </li>
          ))}
        </ul>
      ) : (
        <p className="text-sm text-muted-foreground">{emptyLabel}</p>
      )}
      <Popover open={open} onOpenChange={setOpen}>
        <PopoverTrigger asChild>
          <Button type="button" variant="outline" size="sm" className="w-fit">
            <PlusIcon />
            {addLabel}
          </Button>
        </PopoverTrigger>
        <PopoverContent align="start" className="w-80 p-0">
          <Command shouldFilter={false}>
            <CommandInput autoFocus value={search} onValueChange={setSearch} placeholder={__("Search…", "maze-product-filters")} />
            <CommandList>
              <CommandEmpty>{loading ? __("Searching…", "maze-product-filters") : __("Nothing found.", "maze-product-filters")}</CommandEmpty>
              <CommandGroup>
                {hits.map((hit) => (
                  <CommandItem
                    key={hit.id}
                    value={String(hit.id)}
                    disabled={chosen.has(hit.id)}
                    onSelect={() => {
                      if (chosen.has(hit.id)) return
                      setNames((prev) => ({ ...prev, [hit.id]: hit.name }))
                      onChange([...value, hit.id])
                    }}
                  >
                    <span className="truncate">{hit.name}</span>
                    <span className="ms-auto text-xs text-muted-foreground">{chosen.has(hit.id) ? __("Added", "maze-product-filters") : hit.count}</span>
                  </CommandItem>
                ))}
              </CommandGroup>
            </CommandList>
          </Command>
        </PopoverContent>
      </Popover>
    </div>
  )
}
