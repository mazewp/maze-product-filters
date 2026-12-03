import { Badge } from "@mazewordpress/ui/badge"
import { statusLabel, statusVariant } from "../lib/facets"
import type { PresetStatus } from "../lib/types"

export function StatusBadge({ status }: { status: PresetStatus }) {
  return <Badge variant={statusVariant(status)}>{statusLabel(status)}</Badge>
}
