import { readdirSync, readFileSync } from "node:fs"
import { join } from "node:path"
import { Codec, type Entry, type Query } from "../url"

type Case = { name: string; query: Record<string, unknown>; state: Record<string, unknown>; canonical: string }
type File = { spec: Entry[]; orderbys: string[]; bounds: [number, number] | null; known: Record<string, string[]>; cases: Case[] }

const dir = join(__dirname, "../../../tests/Conformance/url")

for (const name of readdirSync(dir).filter((f) => f.endsWith(".json"))) {
  const file = JSON.parse(readFileSync(join(dir, name), "utf8")) as File
  describe(name, () => {
    for (const c of file.cases) {
      it(c.name, () => {
        const codec = new Codec(file.spec, file.orderbys, file.bounds, file.known)
        const state = codec.parse(c.query as Query)
        const { keep: _keep, ...comparable } = state
        void _keep
        expect(comparable).toEqual(c.state)
        expect(codec.serialize(state)).toBe(c.canonical)
        const again: Query = {}
        new URLSearchParams(c.canonical).forEach((value, key) => {
          again[key] = value
        })
        expect(codec.serialize(codec.parse(again))).toBe(c.canonical)
      })
    }
  })
}
