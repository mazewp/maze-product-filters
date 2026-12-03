import * as React from "react"
import { registry } from "../host/registry"
import { ErrorBoundary } from "./ErrorBoundary"

/** A named place on a screen where an extension can add something. A crash there stays there. */
export function Slot({ name, ...props }: { name: string } & Record<string, unknown>) {
  const { slots } = React.useSyncExternalStore(registry.subscribe, registry.snapshot)
  const items = slots[name]
  if (!items?.length) return null
  return (
    <>
      {items.map((item) => (
        <ErrorBoundary key={item.id}>
          <item.component {...props} />
        </ErrorBoundary>
      ))}
    </>
  )
}
