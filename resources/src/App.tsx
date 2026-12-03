import * as React from "react"
import { ActivityIcon, BookOpenIcon, ChevronDownIcon, CheckIcon, FilePlus2Icon, FilterIcon, LayoutDashboardIcon, Layers3Icon, MoonIcon, PaletteIcon, PuzzleIcon, SearchIcon, Settings2Icon, SunIcon, TextSearchIcon } from "lucide-react"
import { Breadcrumb, BreadcrumbItem, BreadcrumbList, BreadcrumbPage } from "@mazewordpress/ui/breadcrumb"
import { Button } from "@mazewordpress/ui/button"
import { ConfirmProvider } from "@mazewordpress/ui/confirm"
import { CommandDialog, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from "@mazewordpress/ui/command"
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from "@mazewordpress/ui/dropdown-menu"
import { SearchField } from "@mazewordpress/ui/search-field"
import { Switch } from "@mazewordpress/ui/switch"
import { Sidebar, SidebarContent, SidebarFooter, SidebarGroup, SidebarGroupContent, SidebarHeader, SidebarInset, SidebarMenu, SidebarMenuButton, SidebarMenuItem, SidebarProvider, SidebarRail, SidebarTrigger, useSidebar } from "@mazewordpress/ui/sidebar"
import { Skeleton } from "@mazewordpress/ui/skeleton"
import { Toaster } from "@mazewordpress/ui/sonner"
import { ErrorBoundary } from "./components/ErrorBoundary"
import { registry } from "./host/registry"
import { bootProps, TOASTER_ID, useApi } from "./lib/api"
import { __ } from "./lib/i18n"
import { go, useRoute, type Route } from "./lib/routes"
import type { Preset } from "./lib/types"
import { OverviewPage } from "./pages/Overview"

const PresetsPage = React.lazy(() => import("./pages/Presets").then((m) => ({ default: m.PresetsPage })))
const PresetEditorPage = React.lazy(() => import("./pages/PresetEditor").then((m) => ({ default: m.PresetEditorPage })))
const SwatchesPage = React.lazy(() => import("./pages/Swatches").then((m) => ({ default: m.SwatchesPage })))
const SearchPage = React.lazy(() => import("./pages/Search").then((m) => ({ default: m.SearchPage })))
const SettingsPage = React.lazy(() => import("./pages/Settings").then((m) => ({ default: m.SettingsPage })))
const HealthPage = React.lazy(() => import("./pages/Health").then((m) => ({ default: m.HealthPage })))
const HelpPage = React.lazy(() => import("./pages/Help").then((m) => ({ default: m.HelpPage })))

type NavDef = { id: string; title: string; icon: React.ComponentType<{ className?: string }>; route: Route }

const THEME_KEY = "mazewp-mpf:theme"

function useTheme(): [boolean, (dark: boolean) => void] {
  const [dark, setDark] = React.useState(() => {
    try {
      return window.localStorage.getItem(THEME_KEY) === "dark"
    } catch {
      return false
    }
  })
  React.useEffect(() => {
    document.documentElement.classList.toggle("dark", dark)
    try {
      window.localStorage.setItem(THEME_KEY, dark ? "dark" : "light")
    } catch {
      // Storage can be unavailable; the theme still applies for this visit.
    }
  }, [dark])
  React.useEffect(() => () => document.documentElement.classList.remove("dark"), [])
  return [dark, setDark]
}

function Frame() {
  const route = useRoute()
  const [dark, setDark] = useTheme()
  const [commandOpen, setCommandOpen] = React.useState(false)
  const canManage = bootProps().can.manage
  // Presets for the palette, fetched only while it is open.
  const palettePresets = useApi<{ items: Preset[] }>(commandOpen && canManage ? "presets" : null, { per_page: 100 })
  const { setOpen: setSidebarOpen, isMobile, setOpenMobile } = useSidebar()
  const extensions = React.useSyncExternalStore(registry.subscribe, registry.snapshot)

  React.useEffect(() => {
    const onKeyDown = (event: KeyboardEvent) => {
      if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === "k") {
        // WordPress has its own palette on this shortcut; on this screen, ours answers.
        event.preventDefault()
        event.stopImmediatePropagation()
        setCommandOpen(true)
      }
    }
    window.addEventListener("keydown", onKeyDown, true)
    return () => window.removeEventListener("keydown", onKeyDown, true)
  }, [])

  React.useEffect(() => {
    if (isMobile) setOpenMobile(false)
  }, [route, isMobile, setOpenMobile])

  const primary: NavDef[] = [
    { id: "overview", title: __("Overview", "maze-product-filters"), icon: LayoutDashboardIcon, route: { page: "overview" } },
    { id: "presets", title: __("Presets", "maze-product-filters"), icon: Layers3Icon, route: { page: "presets" } },
    { id: "swatches", title: __("Swatches", "maze-product-filters"), icon: PaletteIcon, route: { page: "swatches", attribute: "" } },
    { id: "search", title: __("Search", "maze-product-filters"), icon: TextSearchIcon, route: { page: "search" } },
  ]
  const added: NavDef[] = extensions.routes
    .filter((item) => item.nav !== false)
    .map((item) => ({ id: item.id, title: item.title, icon: item.icon ?? PuzzleIcon, route: { page: "extension", id: item.id, query: new URLSearchParams() } }))
  const footer: NavDef[] = [
    { id: "settings", title: __("Settings", "maze-product-filters"), icon: Settings2Icon, route: { page: "settings" } },
    { id: "health", title: __("Health", "maze-product-filters"), icon: ActivityIcon, route: { page: "health" } },
    { id: "help", title: __("Help", "maze-product-filters"), icon: BookOpenIcon, route: { page: "help" } },
  ]
  const all = [...primary, ...added, ...footer]
  const activeId = route.page === "preset" ? "presets" : route.page === "extension" ? route.id : route.page
  const active = all.find((item) => item.id === activeId) ?? primary[0]
  const extensionRoute = route.page === "extension" ? extensions.routes.find((item) => item.id === route.id) : undefined

  const brand = (
    <span className="flex size-7 shrink-0 items-center justify-center rounded-md bg-primary text-primary-foreground">
      <FilterIcon className="size-4" aria-hidden="true" />
    </span>
  )

  const navItem = (def: NavDef) => (
    <SidebarMenuItem key={def.id}>
      <SidebarMenuButton data-mpf-nav={def.id} className="group-data-[collapsible=icon]:mx-auto" isActive={def.id === activeId} tooltip={def.title} aria-current={def.id === activeId ? "page" : undefined} onClick={() => go(def.route)}>
        <def.icon />
        <span>{def.title}</span>
      </SidebarMenuButton>
    </SidebarMenuItem>
  )

  return (
    <>
      <Sidebar variant="inset" collapsible="icon" className="mazewp-mpf-sidebar [&_[data-slot=sidebar-inner]]:bg-transparent">
        <nav aria-label={__("Product Filters", "maze-product-filters")} className="flex min-h-0 flex-1 flex-col">
          <SidebarHeader className="flex-row items-center gap-2 p-1 group-data-[collapsible=icon]:p-0 group-data-[collapsible=icon]:pt-2">
            <div className="flex h-8 min-w-0 flex-1 items-center gap-2 px-1.5 group-data-[collapsible=icon]:hidden">
              {brand}
              <span className="truncate text-sm font-medium">{__("Product Filters", "maze-product-filters")}</span>
            </div>
            <SidebarTrigger className="ms-auto hidden shrink-0 md:inline-flex group-data-[collapsible=icon]:hidden" />
            <Button type="button" variant="ghost" size="sm" aria-label={__("Expand sidebar", "maze-product-filters")} className="mx-auto hidden size-8 shrink-0 items-center justify-center p-0 group-data-[collapsible=icon]:flex" onClick={() => setSidebarOpen(true)}>
              {brand}
            </Button>
          </SidebarHeader>
          <SidebarContent className="pt-3">
            <SidebarGroup className="pt-1 group-data-[collapsible=icon]:p-0">
              <SidebarGroupContent>
                <SidebarMenu>{[...primary, ...added].map(navItem)}</SidebarMenu>
              </SidebarGroupContent>
            </SidebarGroup>
          </SidebarContent>
          <SidebarFooter className="p-1 group-data-[collapsible=icon]:p-0">
            <SidebarMenu>{footer.map(navItem)}</SidebarMenu>
          </SidebarFooter>
          <SidebarRail />
        </nav>
      </Sidebar>

      <SidebarInset className="mazewp-mpf-inset min-w-0 overflow-hidden bg-transparent md:peer-data-[variant=inset]:rounded-xl md:peer-data-[variant=inset]:border md:peer-data-[variant=inset]:shadow-none">
        <header className="flex h-10 shrink-0 items-center gap-2 border-b bg-card px-3">
          <SidebarTrigger className="md:hidden" />
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button type="button" variant="ghost" size="sm" className="h-8 gap-1 px-2 focus-visible:outline-muted-foreground" aria-label={__("Go to page", "maze-product-filters")}>
                {__("Go to", "maze-product-filters")}
                <ChevronDownIcon />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="min-w-44">
              {all.map((item) => (
                <DropdownMenuItem key={item.id} onSelect={() => go(item.route)}>
                  <item.icon />
                  {item.title}
                  {item.id === activeId ? <CheckIcon className="ms-auto text-primary" aria-hidden="true" /> : null}
                </DropdownMenuItem>
              ))}
            </DropdownMenuContent>
          </DropdownMenu>
          <Breadcrumb className="flex h-full min-w-0 items-center">
            <BreadcrumbList className="h-full flex-nowrap items-center">
              <BreadcrumbItem className="mb-0 h-full min-w-0">
                <active.icon className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                <BreadcrumbPage className="truncate leading-none">{active.title}</BreadcrumbPage>
              </BreadcrumbItem>
            </BreadcrumbList>
          </Breadcrumb>
          <div className="ms-auto flex items-center gap-1">
            <div className="relative hidden w-44 sm:block">
              <SearchField
                size="sm"
                readOnly
                aria-label={__("Search pages", "maze-product-filters")}
                placeholder={__("Search…", "maze-product-filters")}
                onClick={() => setCommandOpen(true)}
                onSearch={() => setCommandOpen(true)}
                className="[&_[data-slot=input-group]]:h-7 [&_[data-slot=input-group]]:min-h-0 [&_[data-slot=input-group-control]]:h-full [&_[data-slot=input-group-control]]:min-h-0 [&_[data-slot=input-group-control]]:pe-10 [&_input]:cursor-pointer"
              />
              <kbd className="pointer-events-none absolute end-2 top-1/2 -translate-y-1/2 rounded border bg-muted px-1.5 py-0.5 font-sans text-[10px]/none text-muted-foreground">⌘K</kbd>
            </div>
            <Button type="button" variant="ghost" size="icon-sm" className="text-muted-foreground sm:hidden" onClick={() => setCommandOpen(true)} aria-label={__("Search pages", "maze-product-filters")}>
              <SearchIcon />
            </Button>
            <div className="flex items-center gap-1.5 px-1" role="group" aria-label={__("Theme", "maze-product-filters")}>
              <SunIcon className="size-3.5 text-muted-foreground" aria-hidden="true" />
              <Switch size="sm" aria-label={dark ? __("Switch to light theme", "maze-product-filters") : __("Switch to dark theme", "maze-product-filters")} checked={dark} onCheckedChange={setDark} />
              <MoonIcon className="size-3.5 text-muted-foreground" aria-hidden="true" />
            </div>
          </div>
        </header>

        <ErrorBoundary key={JSON.stringify(route.page === "preset" ? { page: "preset", id: route.id } : route.page === "extension" ? route.id : route.page)}>
          {/* The scrolling area takes focus so keyboard users can scroll pages that hold only text (WCAG 2.1.1). */}
          <div
            role="region"
            aria-label={__("Page content", "maze-product-filters")}
            tabIndex={0}
            className={route.page === "preset"
              ? "min-h-0 flex-1 overflow-hidden bg-muted text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset"
              : "min-h-0 flex-1 overscroll-contain overflow-auto bg-muted bg-shell-content-gradient p-4 text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset md:p-6"}
          >
            <div className={route.page === "preset" ? "flex h-full min-h-0 w-full flex-col" : "mx-auto flex w-full max-w-7xl flex-col gap-6"}>
              <React.Suspense fallback={<Skeleton className={route.page === "preset" ? "h-full min-h-96 w-full rounded-none" : "h-96 w-full rounded-xl"} />}>
                {route.page === "overview" ? <OverviewPage /> : null}
                {route.page === "presets" ? <PresetsPage /> : null}
                {route.page === "preset" ? <PresetEditorPage id={route.id} tab={route.tab} /> : null}
                {route.page === "swatches" ? <SwatchesPage attribute={route.attribute} /> : null}
                {route.page === "search" ? <SearchPage /> : null}
                {route.page === "settings" ? <SettingsPage /> : null}
                {route.page === "health" ? <HealthPage /> : null}
                {route.page === "help" ? <HelpPage /> : null}
                {route.page === "extension" && extensionRoute ? <extensionRoute.component query={route.query} /> : null}
                {route.page === "extension" && !extensionRoute ? <p className="text-sm text-muted-foreground">{__("This page is not available.", "maze-product-filters")}</p> : null}
              </React.Suspense>
            </div>
          </div>
        </ErrorBoundary>
      </SidebarInset>

      <CommandDialog open={commandOpen} onOpenChange={setCommandOpen} title={__("Navigate", "maze-product-filters")} description={__("Find a page or a preset, or start a new preset.", "maze-product-filters")} className="sm:max-w-xl">
        <CommandInput autoFocus placeholder={__("Search pages and presets…", "maze-product-filters")} />
        <CommandList>
          <CommandEmpty>{__("Nothing matches.", "maze-product-filters")}</CommandEmpty>
          <CommandGroup heading={__("Pages", "maze-product-filters")}>
            {all.map((def) => (
              <CommandItem
                key={def.id}
                value={def.title}
                onSelect={() => {
                  setCommandOpen(false)
                  go(def.route)
                }}
              >
                <def.icon />
                {def.title}
                {def.id === activeId ? <CheckIcon className="ms-auto text-primary" aria-hidden="true" /> : null}
              </CommandItem>
            ))}
          </CommandGroup>
          {canManage ? (
            <CommandGroup heading={__("Presets", "maze-product-filters")}>
              <CommandItem
                value={__("New preset", "maze-product-filters")}
                onSelect={() => {
                  setCommandOpen(false)
                  void import("./pages/Presets").then((m) => m.newPreset())
                }}
              >
                <FilePlus2Icon />
                {__("New preset", "maze-product-filters")}
              </CommandItem>
              {(palettePresets.data?.items ?? []).map((preset) => (
                <CommandItem
                  key={preset.id}
                  value={`${preset.name} ${preset.id}`}
                  onSelect={() => {
                    setCommandOpen(false)
                    go({ page: "preset", id: preset.id, tab: "facets" })
                  }}
                >
                  <Layers3Icon />
                  {preset.name}
                </CommandItem>
              ))}
            </CommandGroup>
          ) : null}
        </CommandList>
      </CommandDialog>
    </>
  )
}

export default function App() {
  React.useEffect(() => {
    const wpWrap = document.getElementById("wpwrap")
    const adminMenu = document.getElementById("adminmenuwrap")
    if (!wpWrap || !adminMenu) return

    const originalMinHeight = wpWrap.style.minHeight
    const syncWordPressMenuScrollSpace = () => {
      if (!window.matchMedia("(min-width: 783px)").matches) {
        if (wpWrap.style.minHeight !== originalMinHeight) {
          wpWrap.style.minHeight = originalMinHeight
          window.dispatchEvent(new Event("resize"))
        }
        return
      }

      const viewportHeight = document.documentElement.clientHeight
      const menuHeight = Math.max(adminMenu.scrollHeight, adminMenu.getBoundingClientRect().height)
      const adminBarHeight = document.getElementById("wpadminbar")?.getBoundingClientRect().height ?? 0
      const minHeight = `${Math.ceil(Math.max(viewportHeight, menuHeight + adminBarHeight + 24))}px`
      if (wpWrap.style.minHeight !== minHeight) {
        wpWrap.style.minHeight = minHeight
        window.dispatchEvent(new Event("resize"))
      }
    }

    const observer = typeof ResizeObserver === "undefined" ? null : new ResizeObserver(syncWordPressMenuScrollSpace)
    observer?.observe(adminMenu)
    window.addEventListener("resize", syncWordPressMenuScrollSpace)
    syncWordPressMenuScrollSpace()

    return () => {
      observer?.disconnect()
      window.removeEventListener("resize", syncWordPressMenuScrollSpace)
      wpWrap.style.minHeight = originalMinHeight
      window.dispatchEvent(new Event("resize"))
    }
  }, [])

  return (
    <SidebarProvider
      className="mazewp-mpf-shell has-data-[variant=inset]:bg-shell-canvas"
      style={{ "--sidebar-width": "12rem", "--sidebar-width-icon": "2rem", "--sidebar-accent": "var(--card)", "--control-hover": "var(--muted-foreground)" } as React.CSSProperties}
    >
      <ConfirmProvider>
        <Frame />
      </ConfirmProvider>
      <Toaster id={TOASTER_ID} position="top-right" offset={{ top: 44, right: 16 }} mobileOffset={{ top: 58, right: 12 }} />
    </SidebarProvider>
  )
}
