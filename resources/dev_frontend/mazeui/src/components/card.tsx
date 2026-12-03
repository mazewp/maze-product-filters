import * as React from "react"
import { cn } from "@/lib/utils"

/** @since 0.1.0 */
function Card({
  className,
  radius = "xl",
  ...props
}: React.ComponentProps<"div"> & {
  /** The corners: `xl` (12 px, the default) or `md` (6 px). */
  radius?: "md" | "xl"
}) {
  return (
    <div
      data-slot="card"
      data-radius={radius}
      className={cn(
        // mazeui patch: the MazeUI look — no border, a soft shadow-sm, a selectable 12px or 6px radius, 1.125rem
        // padding, 1.5rem between the parts (stock: a border, py-6).
        "flex flex-col gap-6 bg-card py-4.5 text-card-foreground shadow-sm",
        radius === "md" ? "rounded-md" : "rounded-xl",
        className
      )}
      {...props}
    />
  )
}

/** @since 0.1.0 */
function CardHeader({
  className,
  ...props
}: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="card-header"
      // mazeui patch: 1.125rem side padding, matching the card's own (stock: px-6).
      className={cn(
        "@container/card-header grid auto-rows-min grid-rows-[auto_auto] items-start gap-2 px-4.5 has-data-[slot=card-action]:grid-cols-[1fr_auto] [.border-b]:pb-6",
        className
      )}
      {...props}
    />
  )
}

/** @since 0.1.0 */
function CardTitle({
  className,
  ...props
}: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="card-title"
      // mazeui patch: 18px, medium weight (stock: the body size, leading-none, semibold).
      className={cn("text-lg/normal font-medium", className)}
      {...props}
    />
  )
}

/** @since 0.1.0 */
function CardDescription({
  className,
  ...props
}: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="card-description"
      // mazeui patch: 16px in the muted text colour (stock: text-sm).
      className={cn("text-base/normal text-muted-foreground", className)}
      {...props}
    />
  )
}

/** @since 0.1.0 */
function CardAction({
  className,
  ...props
}: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="card-action"
      className={cn(
        "col-start-2 row-span-2 row-start-1 self-start justify-self-end",
        className
      )}
      {...props}
    />
  )
}

/** @since 0.1.0 */
function CardContent({
  className,
  ...props
}: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="card-content"
      // mazeui patch: 1.125rem side padding (stock: px-6).
      className={cn("px-4.5", className)}
      {...props}
    />
  )
}

/** @since 0.1.0 */
function CardFooter({
  className,
  ...props
}: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="card-footer"
      // mazeui patch: 1.125rem side padding (stock: px-6).
      className={cn("flex items-center px-4.5 [.border-t]:pt-6", className)}
      {...props}
    />
  )
}

export {
  Card,
  CardHeader,
  CardFooter,
  CardTitle,
  CardAction,
  CardDescription,
  CardContent,
}
