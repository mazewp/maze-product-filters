import "vite/modulepreload-polyfill"
import * as React from "react"
import * as ReactDOM from "react-dom"
import * as ReactDOMClient from "react-dom/client"
import * as jsxRuntime from "react/jsx-runtime"
import { Toaster as SonnerToaster, toast } from "sonner"
import { AlertDialog, Checkbox as RadixCheckbox, Collapsible, Dialog, DropdownMenu, Label as RadixLabel, Popover, Progress, RadioGroup, ScrollArea, Select, Separator, Slot, Switch as RadixSwitch, Tabs, Toggle, ToggleGroup, Tooltip } from "radix-ui"
import * as MazeUiProvider from "@mazewordpress/ui/provider"
import { Toaster } from "@mazewordpress/ui/sonner"
import { Alert, AlertDescription, AlertTitle } from "@mazewordpress/ui/alert"
import { Badge } from "@mazewordpress/ui/badge"
import { Button } from "@mazewordpress/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@mazewordpress/ui/card"
import { Checkbox } from "@mazewordpress/ui/checkbox"
import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from "@mazewordpress/ui/empty"
import { Input } from "@mazewordpress/ui/input"
import { Label } from "@mazewordpress/ui/label"
import { NativeSelect, NativeSelectOption } from "@mazewordpress/ui/native-select"
import { PageHeader, PageHeaderActions, PageHeaderDescription, PageHeaderHeading, PageHeaderTitle } from "@mazewordpress/ui/page-header"
import { Skeleton } from "@mazewordpress/ui/skeleton"
import { Switch } from "@mazewordpress/ui/switch"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@mazewordpress/ui/table"
import { Textarea } from "@mazewordpress/ui/textarea"
import App from "./App"
import { ErrorBoundary } from "./components/ErrorBoundary"
import { registry } from "./host/registry"
import { api, bootProps, setBootProps, SYSTEM_TOASTER_ID } from "./lib/api"
import { intlLocale } from "./lib/locale"
import { mazeUiStrings } from "./lib/ui-strings.generated"
import type { BootProps } from "./lib/types"
import "./app.css"

const container = document.getElementById("mazewp-mpf-app")

if (container) {
  const props = JSON.parse(container.dataset.props ?? "{}") as BootProps
  setBootProps(props)

  // Published before the first render, so a script loaded after this one registers before the app paints.
  const app = {
    apiVersion: props.apiVersion,
    runtime: {
      React,
      ReactDOM,
      ReactDOMClient,
      jsxRuntime,
      MazeUiProvider,
      Sonner: { Toaster: SonnerToaster, toast },
      Radix: { AlertDialog, Checkbox: RadixCheckbox, Collapsible, Dialog, DropdownMenu, Label: RadixLabel, Popover, Progress, RadioGroup, ScrollArea, Select, Separator, Slot, Switch: RadixSwitch, Tabs, Toggle, ToggleGroup, Tooltip },
    },
    /** MazeUI components the app already ships, so an extension's screens match it without a second copy. */
    ui: { Alert, AlertDescription, AlertTitle, Badge, Button, Card, CardContent, CardDescription, CardHeader, CardTitle, Checkbox, Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle, Input, Label, NativeSelect, NativeSelectOption, PageHeader, PageHeaderActions, PageHeaderDescription, PageHeaderHeading, PageHeaderTitle, Skeleton, Switch, Table, TableBody, TableCell, TableHead, TableHeader, TableRow, Textarea },
    api,
    bootProps,
    ...registry,
  }
  ;(window as unknown as { MazewpMpfApp: unknown }).MazewpMpfApp = app
  // Scripts that ran before this module (classic scripts print first) wait for this event.
  window.dispatchEvent(new CustomEvent("mazewp-mpf:ready", { detail: app }))

  ReactDOMClient.createRoot(container).render(
    <React.StrictMode>
      <MazeUiProvider.MazeUIProvider
        dir={props.rtl ? "rtl" : "ltr"}
        locale={intlLocale(props.locale)}
        strings={mazeUiStrings()}
        timeZone={props.timezone && !/^[+-]/.test(props.timezone) ? props.timezone : undefined}
        sidebarStorageKey="mazewp-mpf:sidebar"
      >
        <ErrorBoundary>
          <App />
        </ErrorBoundary>
        <Toaster id={SYSTEM_TOASTER_ID} position="top-right" offset={{ top: 44, right: 16 }} mobileOffset={{ top: 58, right: 12 }} />
      </MazeUiProvider.MazeUIProvider>
    </React.StrictMode>,
  )
}
