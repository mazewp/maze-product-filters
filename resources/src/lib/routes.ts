import * as React from "react"

/** The place in the app, kept in the hash so reloads and the back button keep it. */
export type Route =
  | { page: "overview" }
  | { page: "presets" }
  | { page: "preset"; id: string; tab: string }
  | { page: "swatches"; attribute: string }
  | { page: "search" }
  | { page: "settings" }
  | { page: "health" }
  | { page: "help" }
  | { page: "extension"; id: string; query: URLSearchParams }

export const PRESET_TABS = ["facets", "display", "placement", "preview"] as const

export function parse(hash: string): Route {
  const [path, query = ""] = hash.replace(/^#\/?/, "").split("?")
  const [first, second, third] = path.split("/")
  const params = new URLSearchParams(query)
  switch (first) {
    case "":
    case "overview":
      return { page: "overview" }
    case "presets":
      if (second && /^[0-9a-f-]{36}$/.test(second)) return { page: "preset", id: second, tab: (PRESET_TABS as readonly string[]).includes(third ?? "") ? (third as string) : "facets" }
      return { page: "presets" }
    case "swatches":
      return { page: "swatches", attribute: (params.get("attribute") ?? "").replace(/[^a-z0-9_-]/g, "") }
    case "search":
    case "settings":
    case "health":
    case "help":
      return { page: first }
    default:
      return { page: "extension", id: first, query: params }
  }
}

export function href(route: Route): string {
  switch (route.page) {
    case "overview":
      return "#/"
    case "preset":
      return `#/presets/${route.id}${route.tab && route.tab !== "facets" ? `/${route.tab}` : ""}`
    case "swatches":
      return route.attribute ? `#/swatches?attribute=${encodeURIComponent(route.attribute)}` : "#/swatches"
    case "extension":
      return `#/${route.id}`
    default:
      return `#/${route.page}`
  }
}

export function go(route: Route, replace = false) {
  if (replace) {
    window.history.replaceState(null, "", href(route))
    window.dispatchEvent(new HashChangeEvent("hashchange"))
  } else window.location.hash = href(route)
}

export function useRoute(): Route {
  const [route, setRoute] = React.useState(() => parse(window.location.hash))
  React.useEffect(() => {
    const onHash = () => setRoute(parse(window.location.hash))
    window.addEventListener("hashchange", onHash)
    return () => window.removeEventListener("hashchange", onHash)
  }, [])
  return route
}
