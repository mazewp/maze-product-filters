/**
 * The mobile drawer (P5-06): below the preset's breakpoint the panel's body moves into a modal <dialog> opened by
 * "Filters (n)". Escape closes it, focus returns to the button, the page behind does not scroll.
 */

export type Drawer = { isOpen: () => boolean; close: () => void; destroy: () => void }

export function initDrawer(root: HTMLElement, breakpoint: number, labels: { title: string; close: string }): Drawer {
  const button = root.querySelector<HTMLButtonElement>(".mpf-open")
  const body = root.querySelector<HTMLElement>(".mpf-panel__body")
  if (!button || !body || breakpoint <= 0 || typeof HTMLDialogElement === "undefined") {
    return { isOpen: () => false, close: () => undefined, destroy: () => undefined }
  }
  const dialog = document.createElement("dialog")
  dialog.className = "mpf-drawer"
  dialog.setAttribute("aria-label", labels.title)
  const head = document.createElement("div")
  head.className = "mpf-drawer__head"
  const title = document.createElement("p")
  title.className = "mpf-drawer__title"
  title.textContent = labels.title
  const close = document.createElement("button")
  close.type = "button"
  close.className = "mpf-drawer__close"
  close.setAttribute("aria-label", labels.close)
  close.textContent = "×"
  head.append(title, close)
  dialog.append(head)
  root.append(dialog)
  const query = window.matchMedia(`(max-width: ${breakpoint - 1}px)`)

  const place = () => {
    if (query.matches) {
      button.hidden = false
      if (body.parentElement !== dialog) dialog.append(body)
    } else {
      if (dialog.open) dialog.close()
      button.hidden = true
      if (body.parentElement !== root) root.insertBefore(body, dialog)
    }
  }
  const unlock = () => document.documentElement.classList.remove("mpf-locked")
  button.addEventListener("click", () => {
    dialog.showModal()
    document.documentElement.classList.add("mpf-locked")
    button.setAttribute("aria-expanded", "true")
  })
  close.addEventListener("click", () => dialog.close())
  dialog.addEventListener("close", () => {
    unlock()
    button.setAttribute("aria-expanded", "false")
    button.focus({ preventScroll: true })
  })
  query.addEventListener("change", place)
  place()
  return {
    isOpen: () => dialog.open,
    close: () => {
      if (dialog.open) dialog.close()
    },
    destroy: () => {
      query.removeEventListener("change", place)
      unlock()
    },
  }
}
