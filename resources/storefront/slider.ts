/**
 * The price slider (P5-08): two range inputs over one track, kept in step with the two number inputs that carry
 * the values (and work without JavaScript). A change is committed when a handle is released.
 */

export function initSlider(box: HTMLElement, commit: () => void) {
  const ranges = box.querySelector<HTMLElement>(".mpf-price__ranges")
  const lo = box.querySelector<HTMLInputElement>('[data-mpf-end="min"]')
  const hi = box.querySelector<HTMLInputElement>('[data-mpf-end="max"]')
  const min = box.querySelector<HTMLInputElement>('input[name="min_price"]')
  const max = box.querySelector<HTMLInputElement>('input[name="max_price"]')
  if (!ranges || !lo || !hi || !min || !max) return
  ranges.hidden = false
  const floor = Number(box.dataset.min ?? lo.min)
  const ceil = Number(box.dataset.max ?? lo.max)
  const paint = () => {
    const span = ceil - floor || 1
    box.style.setProperty("--mpf-from", `${((Number(lo.value) - floor) / span) * 100}%`)
    box.style.setProperty("--mpf-to", `${((Number(hi.value) - floor) / span) * 100}%`)
  }
  const fromRanges = (moved: HTMLInputElement) => {
    if (Number(lo.value) > Number(hi.value)) {
      if (moved === lo) lo.value = hi.value
      else hi.value = lo.value
    }
    min.value = lo.value
    max.value = hi.value
    paint()
  }
  const fromInputs = () => {
    lo.value = String(Math.max(floor, Math.min(ceil, Number(min.value) || floor)))
    hi.value = String(Math.max(floor, Math.min(ceil, Number(max.value) || ceil)))
    paint()
  }
  for (const input of [lo, hi]) {
    input.addEventListener("input", () => fromRanges(input))
    input.addEventListener("change", (event) => {
      event.stopPropagation()
      fromRanges(input)
      commit()
    })
  }
  for (const input of [min, max]) input.addEventListener("input", fromInputs)
  paint()
}
