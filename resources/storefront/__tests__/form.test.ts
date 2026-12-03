// @vitest-environment jsdom
import { describe, expect, it } from "vitest"
import { Codec, formQuery, type Entry } from "../url"

const form = (html: string) => {
  document.body.innerHTML = `<form>${html}</form>`
  return document.querySelector("form") as HTMLFormElement
}

describe("formQuery: the panel form as WooCommerce reads it", () => {
  it("joins repeated and list fields into comma lists", () => {
    const q = formQuery(form(`
      <input type="checkbox" name="filter_color[]" value="red" checked>
      <input type="checkbox" name="filter_color[]" value="blue" checked>
      <input type="checkbox" name="filter_color[]" value="green">
      <input type="hidden" name="query_type_color" value="or">`))
    expect(q.filter_color).toBe("red,blue")
    expect(q.query_type_color).toBe("or")
  })

  it("drops blank values but keeps the field", () => {
    const q = formQuery(form(`<input name="mpf_q" value="  "><input name="min_price" value="">`))
    expect(q.mpf_q).toBe("")
    expect(q.min_price).toBe("")
  })

  it("combines a range sent as two boxes into one min-max value", () => {
    expect(formQuery(form(`<input name="mpf_m_watt__min" value="10"><input name="mpf_m_watt__max" value="">`)).mpf_m_watt).toBe("10-")
    expect(formQuery(form(`<input name="mpf_m_watt__min" value=""><input name="mpf_m_watt__max" value="">`)).mpf_m_watt).toBeUndefined()
  })

  it("gives the canonical URL through the codec, whatever the form order", () => {
    const spec: Entry[] = [
      { facet: "f_color", kind: "terms", param: "filter_color", taxonomy: "pa_color", logic: "or", logic_param: "query_type_color" },
      { facet: "f_price", kind: "price", param: "price" },
      { facet: "f_watt", kind: "range", param: "mpf_m_watt" },
    ]
    const codec = new Codec(spec, [], [0, 500])
    const q = formQuery(form(`
      <input type="checkbox" name="filter_color[]" value="Red" checked>
      <input type="checkbox" name="filter_color[]" value="blue" checked>
      <input name="min_price" value="0"><input name="max_price" value="120">
      <input name="mpf_m_watt__min" value="300"><input name="mpf_m_watt__max" value="100">`))
    expect(codec.serialize(codec.parse(q))).toBe("filter_color=blue,red&query_type_color=or&max_price=120&mpf_m_watt=100-300")
  })
})
