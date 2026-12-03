/**
 * Fetch-and-swap (RD-5): request the same URL a full page load would, parse it, and replace each marked region
 * (`data-mpf-region`). If a region is missing on either side, or anything fails, fall back to normal navigation, so
 * results are always the server's own.
 */

export type Focus = { region: string; name: string; value: string; id: string } | null

let controller: AbortController | null = null

function regions(root: ParentNode): Map<string, Element> {
  const map = new Map<string, Element>()
  root.querySelectorAll("[data-mpf-region]").forEach((el) => {
    const name = el.getAttribute("data-mpf-region") ?? ""
    if (!map.has(name)) map.set(name, el)
  })
  return map
}

/** Remembers the focused control by panel, field name and value, so it can be found again after a swap. */
export function captureFocus(): Focus {
  const el = document.activeElement as HTMLInputElement | null
  const region = el?.closest("[data-mpf-region]")?.getAttribute("data-mpf-region")
  if (!el || !region) return null
  return { region, name: el.getAttribute("name") ?? "", value: el.value ?? "", id: el.id }
}

function restoreFocus(focus: Focus) {
  if (!focus) return
  const root = document.querySelector(`[data-mpf-region="${CSS.escape(focus.region)}"]`)
  if (!root) return
  let target: HTMLElement | null = null
  if (focus.id) target = root.querySelector<HTMLElement>(`#${CSS.escape(focus.id)}`)
  if (!target && focus.name) {
    const candidates = root.querySelectorAll<HTMLInputElement>(`[name="${CSS.escape(focus.name)}"]`)
    target = Array.from(candidates).find((c) => c.value === focus.value) ?? candidates[0] ?? null
  }
  target?.focus({ preventScroll: true })
}

function live(): HTMLElement {
  let el = document.getElementById("mpf-live")
  if (!el) {
    el = document.createElement("div")
    el.id = "mpf-live"
    el.className = "screen-reader-text mpf-sr"
    el.setAttribute("aria-live", "polite")
    el.setAttribute("aria-atomic", "true")
    document.body.appendChild(el)
  }
  return el
}

export function announce(text: string) {
  const el = live()
  el.textContent = ""
  window.setTimeout(() => {
    el.textContent = text
  }, 50)
}

export type SwapHooks = { after: () => void }

export async function navigate(url: string, push: boolean, focus: Focus, hooks: SwapHooks): Promise<void> {
  const current = regions(document)
  if (!Array.from(current.keys()).includes("results")) {
    window.location.assign(url)
    return
  }
  controller?.abort()
  const mine = new AbortController()
  controller = mine
  document.dispatchEvent(new CustomEvent("mazewp-mpf:before-update", { detail: { url } }))
  const results = current.get("results")
  results?.setAttribute("aria-busy", "true")
  try {
    const response = await fetch(url, { headers: { "X-Mazewp-Mpf": "1", Accept: "text/html" }, credentials: "same-origin", signal: mine.signal })
    if (!response.ok) throw new Error(String(response.status))
    const html = await response.text()
    if (mine.signal.aborted) return
    const doc = new DOMParser().parseFromString(html, "text/html")
    const fresh = regions(doc)
    for (const name of current.keys()) {
      if (!fresh.has(name)) {
        window.location.assign(url)
        return
      }
    }
    for (const [name, el] of current) {
      el.replaceWith(document.adoptNode(fresh.get(name) as Element))
    }
    if (push) window.history.pushState({ mpf: true }, "", url)
    if (doc.title) document.title = doc.title
    hooks.after()
    restoreFocus(focus)
    const total = document.querySelector("[data-mpf-total]")?.textContent?.trim()
    if (total) announce(total)
    const top = document.querySelector('[data-mpf-region="results"]')
    if (push && top && top.getBoundingClientRect().top < 0) top.scrollIntoView({ block: "start" })
    document.dispatchEvent(new CustomEvent("mazewp-mpf:updated", { detail: { url } }))
  } catch (error) {
    if (mine.signal.aborted) return
    window.location.assign(url)
  } finally {
    if (controller === mine) controller = null
    document.querySelector('[data-mpf-region="results"]')?.removeAttribute("aria-busy")
  }
}
