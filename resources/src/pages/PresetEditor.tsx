import * as React from "react"
import { toast } from "sonner"
import { ArrowLeftIcon, CopyIcon, MoreHorizontalIcon, PencilIcon, Trash2Icon, Undo2Icon } from "lucide-react"
import { Alert, AlertDescription, AlertTitle } from "@mazewordpress/ui/alert"
import { Button } from "@mazewordpress/ui/button"
import { useConfirm } from "@mazewordpress/ui/confirm"
import { Dialog, DialogBody, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@mazewordpress/ui/dialog"
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from "@mazewordpress/ui/dropdown-menu"
import { Input } from "@mazewordpress/ui/input"
import { Label } from "@mazewordpress/ui/label"
import { Skeleton } from "@mazewordpress/ui/skeleton"
import { Switch } from "@mazewordpress/ui/switch"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@mazewordpress/ui/tabs"
import { Slot } from "../components/Slot"
import { DisplayTab } from "../editor/DisplayTab"
import { FacetsTab } from "../editor/FacetsTab"
import { PlacementTab } from "../editor/PlacementTab"
import { PreviewTab } from "../editor/PreviewTab"
import { api, ApiError, TOASTER_ID } from "../lib/api"
import { relativeTime } from "../lib/facets"
import { __, sprintf } from "../lib/i18n"
import { go } from "../lib/routes"
import type { Definition, PathError, Placement, Preset } from "../lib/types"

export type Draft = { name: string; priority: number; definition: Definition; placement: Placement }

function draftOf(preset: Preset): Draft {
  return { name: preset.name, priority: preset.priority, definition: preset.draft, placement: preset.placement }
}

const same = (a: Draft, b: Draft) => JSON.stringify(a) === JSON.stringify(b)

export function PresetEditorPage({ id, tab }: { id: string; tab: string }) {
  const [preset, setPreset] = React.useState<Preset | null>(null)
  const [draft, setDraft] = React.useState<Draft | null>(null)
  const [loadError, setLoadError] = React.useState<string | null>(null)
  const [errors, setErrors] = React.useState<PathError[]>([])
  const [stale, setStale] = React.useState(false)
  const [busy, setBusy] = React.useState<"" | "save" | "publish">("")
  const [statusBusy, setStatusBusy] = React.useState(false)
  const [nameOpen, setNameOpen] = React.useState(false)
  const [nameValue, setNameValue] = React.useState("")
  const [nameBusy, setNameBusy] = React.useState(false)
  const confirm = useConfirm()

  const load = React.useCallback(async () => {
    try {
      const fresh = await api<Preset>(`presets/${id}`)
      setPreset(fresh)
      setDraft(draftOf(fresh))
      setErrors([])
      setStale(false)
      setLoadError(null)
    } catch (e) {
      setLoadError(e instanceof ApiError ? e.message : String(e))
    }
  }, [id])

  React.useEffect(() => {
    void load()
  }, [load])

  const dirty = preset !== null && draft !== null && !same(draftOf(preset), draft)

  React.useEffect(() => {
    if (!dirty) return
    const onLeave = (event: BeforeUnloadEvent) => event.preventDefault()
    window.addEventListener("beforeunload", onLeave)
    return () => window.removeEventListener("beforeunload", onLeave)
  }, [dirty])

  const fail = (title: string, e: unknown) => {
    if (e instanceof ApiError && e.status === 409 && (e.errors as { code?: string }).code !== "delete_enabled") setStale(true)
    setErrors(e instanceof ApiError ? ((e.errors as { errors?: PathError[] }).errors ?? []) : [])
    toast.error(title, { toasterId: TOASTER_ID, description: e instanceof ApiError ? e.message : String(e) })
  }

  const save = async (quiet = false): Promise<Preset | null> => {
    if (!preset || !draft) return null
    setBusy("save")
    try {
      const saved = await api<Preset>(`presets/${preset.id}`, { method: "PATCH", body: { ...draft, digest: preset.digest } })
      setPreset(saved)
      setDraft(draftOf(saved))
      setErrors([])
      if (!quiet) toast.success(__("Draft saved", "maze-product-filters"), { toasterId: TOASTER_ID, description: saved.status === "enabled" ? __("Shoppers still see the published filters until you publish. Placement changes apply now.", "maze-product-filters") : undefined })
      return saved
    } catch (e) {
      fail(__("Not saved", "maze-product-filters"), e)
      return null
    } finally {
      setBusy("")
    }
  }

  const publish = async () => {
    if (!preset) return
    const current = dirty ? await save(true) : preset
    if (!current) return
    setBusy("publish")
    try {
      const published = await api<Preset>(`presets/${current.id}/publish`, { method: "POST", body: { digest: current.digest } })
      setPreset(published)
      setDraft(draftOf(published))
      setErrors([])
      toast.success(__("Published", "maze-product-filters"), { toasterId: TOASTER_ID, description: published.placement.rules.length ? __("Shoppers see these filters now on the pages it is placed on.", "maze-product-filters") : __("Choose where it shows in Placement so shoppers see it.", "maze-product-filters") })
    } catch (e) {
      fail(__("Not published", "maze-product-filters"), e)
    } finally {
      setBusy("")
    }
  }

  const openName = () => {
    if (!preset) return
    setNameValue(preset.name)
    setErrors((current) => current.filter((error) => error.path !== "name"))
    setNameOpen(true)
  }

  const saveName = async () => {
    if (!preset || nameBusy) return
    setNameBusy(true)
    try {
      const saved = await api<Preset>(`presets/${preset.id}`, { method: "PATCH", body: { name: nameValue, digest: preset.digest } })
      setPreset(saved)
      setDraft((current) => (current ? { ...current, name: saved.name } : current))
      setErrors((current) => current.filter((error) => error.path !== "name"))
      setStale(false)
      setNameOpen(false)
      toast.success(__("Preset name saved", "maze-product-filters"), { toasterId: TOASTER_ID })
    } catch (e) {
      if (e instanceof ApiError && e.status === 409 && (e.errors as { code?: string }).code !== "delete_enabled") setStale(true)
      const list = e instanceof ApiError ? ((e.errors as { errors?: PathError[] }).errors ?? []) : []
      setErrors(list)
      toast.error(__("Not saved", "maze-product-filters"), { toasterId: TOASTER_ID, description: e instanceof ApiError ? e.message : String(e) })
    } finally {
      setNameBusy(false)
    }
  }

  const toggle = async (on: boolean) => {
    if (!preset || busy !== "" || statusBusy) return
    if (on && (dirty || preset.unpublished || !preset.live)) {
      await publish()
      return
    }
    setStatusBusy(true)
    try {
      const next = await api<Preset>(`presets/${preset.id}/${on ? "enable" : "disable"}`, { method: "POST" })
      setPreset(next)
      if (!dirty) setDraft(draftOf(next))
    } catch (e) {
      fail(__("That did not work", "maze-product-filters"), e)
    } finally {
      setStatusBusy(false)
    }
  }

  if (loadError) {
    return (
      <Alert variant="destructive">
        <AlertTitle>{__("This preset could not load", "maze-product-filters")}</AlertTitle>
        <AlertDescription className="flex flex-wrap items-center gap-2">
          {loadError}
          <Button type="button" size="sm" variant="outline" onClick={() => go({ page: "presets" })}>
            {__("Back to presets", "maze-product-filters")}
          </Button>
        </AlertDescription>
      </Alert>
    )
  }
  if (!preset || !draft) return <Skeleton className="h-full min-h-96 w-full rounded-none" />

  const canPublish = dirty || preset.unpublished || preset.status !== "enabled"
  const showPublishAction = preset.status !== "enabled" || dirty || preset.unpublished
  const publishLabel = !preset.live
    ? __("Publish", "maze-product-filters")
    : preset.status === "enabled"
      ? __("Publish changes", "maze-product-filters")
      : __("Publish and turn on", "maze-product-filters")
  const nameError = errors.find((error) => error.path === "name")
  const statusLabel = dirty
    ? __("Unsaved changes", "maze-product-filters")
    : !preset.live
      ? __("Not published yet", "maze-product-filters")
      : preset.unpublished
        ? __("Live · the draft differs", "maze-product-filters")
        : preset.status === "enabled"
          ? sprintf(__("Live · saved %s", "maze-product-filters"), relativeTime(preset.updated_at))
          : __("Turned off", "maze-product-filters")

  return (
    <div className="flex h-full min-h-0 flex-col overflow-hidden">
      <div className="flex min-h-10 min-w-0 shrink-0 flex-wrap items-center gap-2 border-b bg-card px-2 sm:h-10 sm:flex-nowrap sm:px-3">
        <div className="flex min-w-0 flex-1 basis-0 items-center gap-1.5">
          <Button
            type="button"
            variant="ghost"
            size="icon-sm"
            aria-label={__("Back to presets", "maze-product-filters")}
            onClick={async () => {
              if (!dirty || (await confirm({ title: __("Leave without saving?", "maze-product-filters"), description: __("Your changes to this preset will be lost.", "maze-product-filters"), confirmLabel: __("Leave", "maze-product-filters"), tone: "destructive" }))) go({ page: "presets" })
            }}
          >
            <ArrowLeftIcon />
          </Button>
          <Button
            type="button"
            variant="ghost"
            className="group h-8 min-w-0 max-w-xl justify-start gap-2 px-2 text-sm font-semibold hover:bg-transparent"
            aria-label={__("Edit preset name", "maze-product-filters")}
            onClick={openName}
          >
            <span className="truncate">{preset.name}</span>
            <PencilIcon aria-hidden="true" className="size-3.5 shrink-0 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100" />
          </Button>
        </div>
        <div className="flex min-w-0 flex-1 shrink-0 flex-nowrap items-center justify-end gap-1 sm:flex-none sm:gap-2">
          <span className={`max-w-56 truncate text-xs text-muted-foreground ${busy === "" ? "hidden lg:block" : "block"}`} aria-live="polite" title={statusLabel}>
            {busy === "save" ? __("Saving…", "maze-product-filters") : busy === "publish" ? __("Publishing…", "maze-product-filters") : statusLabel}
          </span>
          <Button type="button" raised size="sm" aria-label={__("Save", "maze-product-filters")} disabled={!dirty || busy !== "" || statusBusy} onClick={() => void save()}>
            {__("Save", "maze-product-filters")}
          </Button>
          <div className="flex shrink-0 items-center gap-1 text-xs">
            <span className={`rounded px-1 py-1 ${preset.status === "enabled" ? "text-muted-foreground" : "font-semibold text-foreground"}`}>
              {__("Draft", "maze-product-filters")}
            </span>
            <Switch
              size="sm"
              checked={preset.status === "enabled"}
              aria-label={preset.status === "enabled" ? __("Turn off", "maze-product-filters") : preset.live && (dirty || preset.unpublished) ? __("Publish and turn on", "maze-product-filters") : preset.live ? __("Turn on", "maze-product-filters") : __("Publish", "maze-product-filters")}
              disabled={busy !== "" || statusBusy}
              onCheckedChange={(checked) => void toggle(checked)}
            />
            {showPublishAction ? (
              <button
                type="button"
                aria-label={publishLabel}
                disabled={!canPublish || busy !== "" || statusBusy}
                className={`rounded px-1 py-1 transition-colors hover:text-foreground disabled:pointer-events-none disabled:opacity-50 ${preset.status === "enabled" ? "font-semibold text-foreground" : "text-muted-foreground"}`}
                onClick={() => void publish()}
              >
                {publishLabel}
              </button>
            ) : null}
          </div>
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button type="button" variant="ghost" size="icon" aria-label={__("More actions", "maze-product-filters")}>
                <MoreHorizontalIcon />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
              {preset.live && preset.unpublished ? (
                <DropdownMenuItem
                  onSelect={async () => {
                    if (!preset.live) return
                    if (await confirm({ title: __("Discard the draft?", "maze-product-filters"), description: __("The filters go back to the published version. Placement is kept.", "maze-product-filters"), confirmLabel: __("Discard", "maze-product-filters"), tone: "destructive" })) {
                      setDraft({ ...draft, definition: preset.live })
                    }
                  }}
                >
                  <Undo2Icon />
                  {__("Discard draft", "maze-product-filters")}
                </DropdownMenuItem>
              ) : null}
              <DropdownMenuItem
                onSelect={async () => {
                  const copy = await api<Preset>(`presets/${preset.id}/duplicate`, { method: "POST" })
                  go({ page: "preset", id: copy.id, tab: "facets" })
                }}
              >
                <CopyIcon />
                {__("Duplicate", "maze-product-filters")}
              </DropdownMenuItem>
              <DropdownMenuSeparator />
              <DropdownMenuItem
                variant="destructive"
                disabled={preset.status === "enabled"}
                onSelect={async () => {
                  if (await confirm({ title: sprintf(__("Delete “%s”?", "maze-product-filters"), preset.name), description: __("The preset and its settings are removed.", "maze-product-filters"), confirmLabel: __("Delete", "maze-product-filters"), tone: "destructive" })) {
                    try {
                      await api(`presets/${preset.id}`, { method: "DELETE" })
                      go({ page: "presets" })
                    } catch (e) {
                      fail(__("Not deleted", "maze-product-filters"), e)
                    }
                  }
                }}
              >
                <Trash2Icon />
                {preset.status === "enabled" ? __("Delete (turn it off first)", "maze-product-filters") : __("Delete", "maze-product-filters")}
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      </div>

      <Tabs value={tab} onValueChange={(next: string) => go({ page: "preset", id: preset.id, tab: next })} className="flex min-h-0 flex-1 flex-col">
        <TabsList variant="line" scrollable aria-label={__("Preset editor steps", "maze-product-filters")} className="shrink-0 border-b bg-card px-2 md:px-4">
          <TabsTrigger value="facets" className="gap-2">
            <span aria-hidden="true" className="inline-flex size-5 items-center justify-center rounded-full border text-[11px]">1</span>
            {sprintf(__("Filters (%d)", "maze-product-filters"), draft.definition.facets.length)}
          </TabsTrigger>
          <TabsTrigger value="display" className="gap-2">
            <span aria-hidden="true" className="inline-flex size-5 items-center justify-center rounded-full border text-[11px]">2</span>
            {__("Display", "maze-product-filters")}
          </TabsTrigger>
          <TabsTrigger value="placement" className="gap-2">
            <span aria-hidden="true" className="inline-flex size-5 items-center justify-center rounded-full border text-[11px]">3</span>
            {__("Placement", "maze-product-filters")}
          </TabsTrigger>
          <TabsTrigger value="preview" className="gap-2">
            <span aria-hidden="true" className="inline-flex size-5 items-center justify-center rounded-full border text-[11px]">4</span>
            {__("Preview", "maze-product-filters")}
          </TabsTrigger>
        </TabsList>
        <div className="flex shrink-0 flex-col gap-2 px-4 pt-3 empty:hidden md:px-6">
          {stale ? (
            <Alert variant="warning">
              <AlertTitle>{__("Someone else saved this preset", "maze-product-filters")}</AlertTitle>
              <AlertDescription className="flex flex-wrap items-center gap-2">
                {__("Reload to see their changes. Your unsaved changes will be lost.", "maze-product-filters")}
                <Button type="button" size="sm" variant="outline" onClick={() => void load()}>
                  {__("Reload", "maze-product-filters")}
                </Button>
              </AlertDescription>
            </Alert>
          ) : null}
          {errors.length ? (
            <Alert variant="destructive">
              <AlertTitle>{__("Some settings need attention", "maze-product-filters")}</AlertTitle>
              <AlertDescription>
                <ul className="list-disc ps-5">
                  {errors.slice(0, 8).map((error, n) => (
                    <li key={n}>{error.message}</li>
                  ))}
                </ul>
              </AlertDescription>
            </Alert>
          ) : null}
        </div>
        <TabsContent value="facets" className="min-h-0 flex-1 overflow-y-auto bg-muted p-4 md:p-6">
          <div className="mx-auto w-full max-w-7xl">
            <FacetsTab definition={draft.definition} errors={errors} onChange={(definition) => setDraft({ ...draft, definition })} />
          </div>
        </TabsContent>
        <TabsContent value="display" className="min-h-0 flex-1 overflow-y-auto bg-muted p-4 md:p-6">
          <div className="mx-auto w-full max-w-7xl">
            <DisplayTab definition={draft.definition} onChange={(definition) => setDraft({ ...draft, definition })} />
          </div>
        </TabsContent>
        <TabsContent value="placement" className="min-h-0 flex-1 overflow-y-auto bg-muted p-4 md:p-6">
          <div className="mx-auto w-full max-w-7xl">
            <PlacementTab preset={preset} draft={draft} onChange={(next) => setDraft({ ...draft, ...next })} />
          </div>
        </TabsContent>
        <TabsContent value="preview" className="min-h-0 flex-1 overflow-y-auto bg-muted p-4 md:p-6">
          <div className="mx-auto w-full max-w-7xl">
            <PreviewTab preset={preset} dirty={dirty} onSave={() => save(true)} />
          </div>
        </TabsContent>
        <Slot name="preset-editor" preset={preset} draft={draft} />
      </Tabs>
      <Dialog open={nameOpen} onOpenChange={setNameOpen}>
        <DialogContent size="md" className="sm:max-w-xl">
          <DialogHeader>
            <DialogTitle>{__("Preset name", "maze-product-filters")}</DialogTitle>
            <DialogDescription>{__("Choose a name for this preset.", "maze-product-filters")}</DialogDescription>
          </DialogHeader>
          <DialogBody className="flex flex-col gap-4">
            <div className="flex flex-col gap-1.5">
              <Label htmlFor="mpf-preset-name">{__("Name", "maze-product-filters")}</Label>
              <Input
                id="mpf-preset-name"
                aria-invalid={nameError ? true : undefined}
                value={nameValue}
                maxLength={191}
                autoFocus
                onChange={(event) => {
                  setNameValue(event.target.value)
                  setErrors((current) => current.filter((error) => error.path !== "name"))
                }}
                onKeyDown={(event) => {
                  if (event.key === "Enter") {
                    event.preventDefault()
                    void saveName()
                  }
                }}
              />
              {nameError ? <p className="text-xs text-destructive" role="alert">{nameError.message}</p> : null}
            </div>
          </DialogBody>
          <DialogFooter>
            <Button type="button" variant="outline" disabled={nameBusy} onClick={() => setNameOpen(false)}>{__("Cancel", "maze-product-filters")}</Button>
            <Button type="button" disabled={nameBusy || nameValue.trim() === ""} onClick={() => void saveName()}>{nameBusy ? __("Saving…", "maze-product-filters") : __("Save", "maze-product-filters")}</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  )
}
