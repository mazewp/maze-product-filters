import * as React from "react"
import { toast } from "sonner"
import type { BootProps } from "./types"
import { __, sprintf } from "./i18n"

/** The toaster for notices that must survive a crash, rendered in main.tsx outside the app tree. */
export const SYSTEM_TOASTER_ID = "mazewp-mpf-system"
export const TOASTER_ID = "mazewp-mpf"

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly errors: Record<string, unknown> = {},
  ) {
    super(message)
  }
}

let boot: BootProps | null = null
let refreshing: Promise<boolean> | null = null

export function setBootProps(props: BootProps) {
  boot = props
}

export function bootProps(): BootProps {
  if (!boot) throw new Error("Boot props are missing")
  return boot
}

function refreshNonce(): Promise<boolean> {
  const current = boot
  if (!current) return Promise.resolve(false)
  refreshing ??= (async () => {
    try {
      const response = await fetch(`${current.adminUrl}admin-ajax.php?action=rest-nonce`, { credentials: "same-origin" })
      const nonce = (await response.text()).trim()
      if (!response.ok || nonce === "" || nonce === "0" || nonce === "-1") return false
      boot = { ...current, nonce }
      return true
    } catch {
      return false
    } finally {
      refreshing = null
    }
  })()
  return refreshing
}

function sessionExpired() {
  toast.warning(__("Your session has expired", "maze-product-filters"), {
    id: "mazewp-mpf:session-expired",
    toasterId: SYSTEM_TOASTER_ID,
    duration: Infinity,
    description: __("Reload the page and sign in again to keep working.", "maze-product-filters"),
    action: { label: __("Reload", "maze-product-filters"), onClick: () => window.location.reload() },
  })
}

type ApiInit = { method?: string; body?: unknown; raw?: Blob; query?: Record<string, string | number | undefined> }

function endpoint(restRoot: string, path: string): URL {
  const relativePath = path.replace(/^\//, "")
  const root = new URL(restRoot)
  const route = root.searchParams.get("rest_route")
  if (route === null) return new URL(relativePath, root)

  const relative = new URL(relativePath, new URL("/", root))
  for (const [key, value] of relative.searchParams) root.searchParams.set(key, value)
  root.searchParams.set("rest_route", route.replace(/\/$/, "") + relative.pathname)
  return root
}

async function request<T>(path: string, init: ApiInit, mayHeal: boolean): Promise<T> {
  const { restRoot, nonce } = bootProps()
  const url = endpoint(restRoot, path)
  url.searchParams.set("_locale", "user")
  for (const [key, value] of Object.entries(init.query ?? {})) {
    if (value !== undefined && value !== "") url.searchParams.set(key, String(value))
  }
  let response: Response
  try {
    response = await fetch(url, {
      method: init.method ?? "GET",
      credentials: "same-origin",
      cache: "no-store",
      headers: {
        "X-WP-Nonce": nonce,
        Accept: "application/json",
        ...(init.raw ? { "Content-Type": "application/octet-stream" } : init.body !== undefined ? { "Content-Type": "application/json" } : {}),
      },
      body: init.raw ?? (init.body !== undefined ? JSON.stringify(init.body) : undefined),
    })
  } catch {
    throw new ApiError(__("The site could not be reached. Check your connection and try again.", "maze-product-filters"), 0)
  }
  const json = await response.json().catch(() => null)
  if (!response.ok || json?.success === false) {
    if (mayHeal && response.status === 403 && json?.code === "rest_cookie_invalid_nonce") {
      if (await refreshNonce()) return request<T>(path, init, false)
      sessionExpired()
    } else if (mayHeal && response.status === 401) {
      sessionExpired()
    }
    const message = json?.message ?? sprintf(__("The request failed (%d).", "maze-product-filters"), response.status)
    throw new ApiError(message, response.status, json?.errors ?? json?.data?.errors ?? {})
  }
  return (json?.data ?? json) as T
}

export async function api<T>(path: string, init: ApiInit = {}): Promise<T> {
  return request<T>(path, init, true)
}

/** A link the browser can follow: the route checks the person and the object before sending anything. */
export function downloadUrl(path: string): string {
  const { restRoot, nonce } = bootProps()
  const url = endpoint(restRoot, path)
  url.searchParams.set("_wpnonce", nonce)
  return url.toString()
}

export function useApi<T>(path: string | null, query?: Record<string, string | number | undefined>) {
  const [data, setData] = React.useState<T | null>(null)
  const [error, setError] = React.useState<ApiError | null>(null)
  const [loading, setLoading] = React.useState(true)
  const [tick, setTick] = React.useState(0)
  const key = JSON.stringify(query ?? {})

  React.useEffect(() => {
    if (path === null) return
    let cancelled = false
    setLoading(true)
    api<T>(path, { query: JSON.parse(key) })
      .then((result) => {
        if (!cancelled) {
          setData(result)
          setError(null)
        }
      })
      .catch((e: unknown) => {
        if (!cancelled) setError(e instanceof ApiError ? e : new ApiError(String(e), 0))
      })
      .finally(() => {
        if (!cancelled) setLoading(false)
      })
    return () => {
      cancelled = true
    }
  }, [path, key, tick])

  const reload = React.useCallback(() => setTick((t) => t + 1), [])
  return { data, error, loading, reload, setData }
}
