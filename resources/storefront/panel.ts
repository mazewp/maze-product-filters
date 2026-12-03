/**
 * The storefront panel (RM 10.2): reads the form, writes the canonical URL (url.ts, the same rules as PHP) and swaps
 * the page's marked regions without a reload. Without this script the form submits normally and everything works.
 * No framework; nothing here is trusted by the server.
 */
import { initDrawer, type Drawer } from "./drawer"
import { initSlider } from "./slider"
import { captureFocus, navigate } from "./swap"
import { Codec, formQuery, type Entry } from "./url"

type Config = {
  spec: Entry[]
  bounds: [number, number] | null
  orderbys: string[]
  apply: "instant" | "button"
  mobileApply: "instant" | "button"
  breakpoint: number
}

type Control = { mount: (el: HTMLElement) => void; unmount?: (el: HTMLElement) => void }

const controls = new Map<string, Control>()
const drawers = new Map<HTMLElement, Drawer>()

function mountControls(scope: ParentNode) {
  scope.querySelectorAll<HTMLElement>("[data-mpf-control]").forEach((el) => {
    const control = controls.get(el.dataset.mpfControl ?? "")
    if (control && !el.dataset.mpfMounted) {
      el.dataset.mpfMounted = "1"
      try {
        control.mount(el)
      } catch {
        // An extension's control must not break the panel.
      }
    }
  })
}

function labels(root: HTMLElement) {
  const open = root.querySelector(".mpf-open span")?.textContent?.trim() || "Filters"
  return { title: open, close: root.dataset.mpfClose || "Close" }
}

function init(root: HTMLElement) {
  if (root.dataset.mpfReady) return
  const form = root.querySelector<HTMLFormElement>("form.mpf-form")
  if (!form) return
  let config: Config
  try {
    config = JSON.parse(root.dataset.mpfConfig ?? "{}") as Config
  } catch {
    return
  }
  root.dataset.mpfReady = "1"
  const codec = new Codec(config.spec ?? [], config.orderbys ?? [], config.bounds ?? null)
  const mobile = window.matchMedia(`(max-width: ${Math.max(0, (config.breakpoint || 0) - 1)}px)`)
  const drawer = initDrawer(root, config.breakpoint || 0, labels(root))
  drawers.set(root, drawer)
  const instant = () => !drawer.isOpen() && (mobile.matches && config.breakpoint > 0 ? config.mobileApply : config.apply) === "instant"
  const paint = () => root.classList.toggle("mpf-instant", instant())
  root.classList.add("mpf-js")
  paint()
  mobile.addEventListener("change", paint)

  const url = () => {
    const action = new URL(form.action)
    const fields = formQuery(form)
    for (const key of action.searchParams.keys()) delete fields[key]
    const query = codec.serialize(codec.parse(fields))
    if (query) action.search += (action.search ? "&" : "?") + query
    return action.href
  }
  const go = () => {
    const focus = captureFocus()
    drawer.close()
    void navigate(url(), true, focus, { after: refresh })
  }

  form.addEventListener("submit", (event) => {
    event.preventDefault()
    go()
  })
  form.addEventListener("change", (event) => {
    const target = event.target as HTMLElement
    if (target.matches(".mpf-search, .mpf-price__range")) return
    if (instant()) go()
  })
  const search = form.querySelector<HTMLInputElement>(".mpf-search")
  let timer = 0
  search?.addEventListener("input", () => {
    window.clearTimeout(timer)
    const words = search.value.trim()
    if (!instant() || (words.length > 0 && words.length < 2)) return
    timer = window.setTimeout(go, 400)
  })
  search?.addEventListener("keydown", (event) => {
    if (event.key === "Enter") {
      event.preventDefault()
      window.clearTimeout(timer)
      go()
    }
  })
  root.querySelectorAll<HTMLElement>("[data-mpf-slider]").forEach((box) =>
    initSlider(box, () => {
      if (instant()) go()
    }),
  )
  mountControls(root)
}

function refresh() {
  for (const [root, drawer] of drawers) {
    if (!document.contains(root)) {
      drawer.destroy()
      drawers.delete(root)
    }
  }
  document.querySelectorAll<HTMLElement>("[data-mpf-config]").forEach(init)
}

function onLink(event: MouseEvent) {
  const link = (event.target as HTMLElement).closest<HTMLAnchorElement>(".mpf-chips a, a.mpf-clear, .mpf-recovery a")
  if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
  event.preventDefault()
  void navigate(link.href, true, null, { after: refresh })
}

function boot() {
  try {
    refresh()
    document.addEventListener("click", onLink)
    window.addEventListener("popstate", () => {
      void navigate(window.location.href, false, null, { after: refresh })
    })
  } catch {
    // Any failure leaves the plain form, which submits normally (P5-17).
  }
}

const api = {
  version: 1,
  /** Registers a custom control: `mount(el)` runs for each `[data-mpf-control="<type>"]`, also after each update. */
  registerControl(type: string, control: Control) {
    controls.set(type, control)
    mountControls(document)
  },
}
;(window as unknown as { mazewpMpf: typeof api }).mazewpMpf = api

if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot)
else boot()
