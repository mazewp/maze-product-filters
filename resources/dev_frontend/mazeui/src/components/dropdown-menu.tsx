"use client"

import * as React from "react"
import { useKeepScrollFromDialogLock } from "@/lib/scroll-lock"
import { cn } from "@/lib/utils"
import { CheckIcon, ChevronRightIcon, CircleIcon } from "lucide-react"
import { DropdownMenu as DropdownMenuPrimitive } from "radix-ui"

/** @since 0.1.0 */
function DropdownMenu({
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.Root>) {
  return <DropdownMenuPrimitive.Root data-slot="dropdown-menu" {...props} />
}

/** @since 0.1.0 */
function DropdownMenuPortal({
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.Portal>) {
  return (
    <DropdownMenuPrimitive.Portal data-slot="dropdown-menu-portal" {...props} />
  )
}

/** @since 0.1.0 */
function DropdownMenuTrigger({
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.Trigger>) {
  return (
    <DropdownMenuPrimitive.Trigger
      data-slot="dropdown-menu-trigger"
      {...props}
    />
  )
}

/** @since 0.1.0 */
function DropdownMenuContent({
  className,
  sideOffset = 4,
  ref,
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.Content>) {
  // mazeui patch: the wheel and touch scroll a long menu opened with `modal={false}` from a modal dialog or sheet,
  // whose scroll lock otherwise cancels them, the menu being portalled out of the dialog; a modal menu has its own lock
  // and behaves as before (stock: a non-modal menu does not scroll there).
  const contentRef = useKeepScrollFromDialogLock(ref)

  return (
    <DropdownMenuPrimitive.Portal>
      <DropdownMenuPrimitive.Content
        ref={contentRef}
        data-slot="dropdown-menu-content"
        sideOffset={sideOffset}
        // mazeui patch: the MazeUI look — 6px radius, 1px edge, 0.25rem padding, the overlay shadow, a column
        // with 2px between items (stock: a block).
        className={cn(
          "z-50 flex max-h-(--radix-dropdown-menu-content-available-height) min-w-[8rem] origin-(--radix-dropdown-menu-content-transform-origin) flex-col gap-0.5 overflow-x-hidden overflow-y-auto rounded-md border bg-popover p-1 text-popover-foreground shadow-md data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=closed]:zoom-out-95 data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95",
          className
        )}
        {...props}
      />
    </DropdownMenuPrimitive.Portal>
  )
}

/** @since 0.1.0 */
function DropdownMenuGroup({
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.Group>) {
  return (
    <DropdownMenuPrimitive.Group data-slot="dropdown-menu-group" {...props} />
  )
}

/** @since 0.1.0 */
function DropdownMenuItem({
  className,
  inset,
  variant = "default",
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.Item> & {
  inset?: boolean
  variant?: "default" | "destructive"
}) {
  return (
    <DropdownMenuPrimitive.Item
      data-slot="dropdown-menu-item"
      data-inset={inset}
      data-variant={variant}
      // mazeui patch: the MazeUI look — 0.25rem 0.625rem padding, 14 px on a 21 px line, 4px radius, no
      // transition, the hovered-surface fill on focus; 14 px icons in the light icon grey that darken on focus; a
      // destructive item in the strong red on a subtle red fill (stock: px-2 py-1.5, 16 px icons, destructive/10).
      className={cn(
        "relative flex cursor-default items-center gap-2 rounded-sm px-2.5 py-1 text-sm/normal outline-hidden select-none focus:bg-accent focus:text-accent-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-60 data-[inset]:ps-8 data-[variant=destructive]:text-destructive-strong data-[variant=destructive]:focus:bg-destructive-subtle data-[variant=destructive]:focus:text-destructive-strong [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-3.5 [&_svg:not([class*='text-'])]:text-control-hover focus:[&_svg:not([class*='text-'])]:text-muted-foreground data-[variant=destructive]:*:[svg]:text-destructive-strong!",
        className
      )}
      {...props}
    />
  )
}

/** @since 0.1.0 */
function DropdownMenuCheckboxItem({
  className,
  children,
  checked,
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.CheckboxItem>) {
  return (
    <DropdownMenuPrimitive.CheckboxItem
      data-slot="dropdown-menu-checkbox-item"
      // mazeui patch: the MazeUI look — as DropdownMenuItem, with the 14 px check in the icon column
      // (stock: py-1.5 pe-2, a 16 px check).
      className={cn(
        "relative flex cursor-default items-center gap-2 rounded-sm py-1 pe-2.5 ps-8 text-sm/normal outline-hidden select-none focus:bg-accent focus:text-accent-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-60 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-3.5 [&_svg:not([class*='text-'])]:text-control-hover focus:[&_svg:not([class*='text-'])]:text-muted-foreground",
        className
      )}
      checked={checked}
      {...props}
    >
      <span className="pointer-events-none absolute start-2.5 flex size-3.5 items-center justify-center">
        <DropdownMenuPrimitive.ItemIndicator>
          <CheckIcon className="size-3.5" />
        </DropdownMenuPrimitive.ItemIndicator>
      </span>
      {children}
    </DropdownMenuPrimitive.CheckboxItem>
  )
}

/** @since 0.1.0 */
function DropdownMenuRadioGroup({
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.RadioGroup>) {
  return (
    <DropdownMenuPrimitive.RadioGroup
      data-slot="dropdown-menu-radio-group"
      {...props}
    />
  )
}

/** @since 0.1.0 */
function DropdownMenuRadioItem({
  className,
  children,
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.RadioItem>) {
  return (
    <DropdownMenuPrimitive.RadioItem
      data-slot="dropdown-menu-radio-item"
      // mazeui patch: the MazeUI look — as DropdownMenuItem, with a small dot in the icon column (stock:
      // py-1.5 pe-2, an 8 px dot).
      className={cn(
        "relative flex cursor-default items-center gap-2 rounded-sm py-1 pe-2.5 ps-8 text-sm/normal outline-hidden select-none focus:bg-accent focus:text-accent-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-60 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-3.5 [&_svg:not([class*='text-'])]:text-control-hover focus:[&_svg:not([class*='text-'])]:text-muted-foreground",
        className
      )}
      {...props}
    >
      <span className="pointer-events-none absolute start-2.5 flex size-3.5 items-center justify-center">
        <DropdownMenuPrimitive.ItemIndicator>
          <CircleIcon className="size-1.5 fill-current" />
        </DropdownMenuPrimitive.ItemIndicator>
      </span>
      {children}
    </DropdownMenuPrimitive.RadioItem>
  )
}

/** @since 0.1.0 */
function DropdownMenuLabel({
  className,
  inset,
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.Label> & {
  inset?: boolean
}) {
  return (
    <DropdownMenuPrimitive.Label
      data-slot="dropdown-menu-label"
      data-inset={inset}
      // mazeui patch: the MazeUI look — a muted semibold group heading, padded as the items (stock: px-2
      // py-1.5, medium weight in the text colour).
      className={cn(
        "px-2.5 py-1 text-sm/normal font-semibold text-muted-foreground data-[inset]:ps-8",
        className
      )}
      {...props}
    />
  )
}

/** @since 0.1.0 */
function DropdownMenuSeparator({
  className,
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.Separator>) {
  return (
    <DropdownMenuPrimitive.Separator
      data-slot="dropdown-menu-separator"
      // mazeui patch: the MazeUI look — a 1px rule as wide as the items; the menu's 2px gap spaces it (stock:
      // -mx-1 my-1).
      className={cn("h-px shrink-0 bg-border", className)}
      {...props}
    />
  )
}

/** @since 0.1.0 */
function DropdownMenuShortcut({
  className,
  ...props
}: React.ComponentProps<"span">) {
  return (
    <span
      data-slot="dropdown-menu-shortcut"
      className={cn(
        "ms-auto text-xs tracking-widest text-muted-foreground",
        // mazeui patch: the hint's own first letter sets its direction, so "⌘L" keeps its order on a right-to-left
        // page, as Kbd and CommandShortcut (stock: the page's direction shows "L⌘").
        "[unicode-bidi:plaintext]",
        className
      )}
      {...props}
    />
  )
}

/** @since 0.1.0 */
function DropdownMenuSub({
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.Sub>) {
  return <DropdownMenuPrimitive.Sub data-slot="dropdown-menu-sub" {...props} />
}

/** @since 0.1.0 */
function DropdownMenuSubTrigger({
  className,
  inset,
  children,
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.SubTrigger> & {
  inset?: boolean
}) {
  return (
    <DropdownMenuPrimitive.SubTrigger
      data-slot="dropdown-menu-sub-trigger"
      data-inset={inset}
      // mazeui patch: the MazeUI look — as DropdownMenuItem, and the hovered-surface fill while its submenu
      // is open; a 12 px chevron (stock: px-2 py-1.5, a 16 px chevron).
      className={cn(
        "flex cursor-default items-center gap-2 rounded-sm px-2.5 py-1 text-sm/normal outline-hidden select-none focus:bg-accent focus:text-accent-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-60 data-[inset]:ps-8 data-[state=open]:bg-accent data-[state=open]:text-accent-foreground [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-3.5 [&_svg:not([class*='text-'])]:text-control-hover focus:[&_svg:not([class*='text-'])]:text-muted-foreground data-[state=open]:[&_svg:not([class*='text-'])]:text-muted-foreground",
        className
      )}
      {...props}
    >
      {children}
      {/* mazeui patch: the chevron points the way the submenu opens, so it turns in RTL (stock: always right). */}
      <ChevronRightIcon className="ms-auto size-3 rtl:rotate-180" />
    </DropdownMenuPrimitive.SubTrigger>
  )
}

/** @since 0.1.0 */
function DropdownMenuSubContent({
  className,
  ...props
}: React.ComponentProps<typeof DropdownMenuPrimitive.SubContent>) {
  return (
    <DropdownMenuPrimitive.SubContent
      data-slot="dropdown-menu-sub-content"
      // mazeui patch: the MazeUI look — as DropdownMenuContent, with the overlay shadow (stock: shadow-lg).
      // mazeui patch: a long submenu stops at the room in the window and scrolls, as the menu does (stock: it is
      // cut off, its last items out of reach).
      className={cn(
        "z-50 flex max-h-(--radix-dropdown-menu-content-available-height) min-w-[8rem] origin-(--radix-dropdown-menu-content-transform-origin) flex-col gap-0.5 overflow-x-hidden overflow-y-auto rounded-md border bg-popover p-1 text-popover-foreground shadow-md data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=closed]:zoom-out-95 data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95",
        className
      )}
      {...props}
    />
  )
}

export {
  DropdownMenu,
  DropdownMenuPortal,
  DropdownMenuTrigger,
  DropdownMenuContent,
  DropdownMenuGroup,
  DropdownMenuLabel,
  DropdownMenuItem,
  DropdownMenuCheckboxItem,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuSeparator,
  DropdownMenuShortcut,
  DropdownMenuSub,
  DropdownMenuSubTrigger,
  DropdownMenuSubContent,
}
