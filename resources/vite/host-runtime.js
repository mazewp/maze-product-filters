/**
 * The contract between the admin bundle (host) and an extension's bundle. The host bundles React and the libraries that
 * carry context or singleton state once, and publishes them on `window.MazewpMpfApp.runtime`. An extension's build
 * externalises the same module ids to that object, so both bundles share one React.
 *
 * Keep the two halves in sync: `src/main.tsx` publishes, an extension's Vite config consumes through `hostRuntimePlugin`.
 */
export const HOST_RUNTIME_GLOBAL = 'window.MazewpMpfApp.runtime'

export const HOST_RUNTIME_MODULES = {
    react: 'React',
    'react-dom': 'ReactDOM',
    'react-dom/client': 'ReactDOMClient',
    'react/jsx-runtime': 'jsxRuntime',
    'radix-ui': 'Radix',
    sonner: 'Sonner',
    '@mazewordpress/ui/provider': 'MazeUiProvider',
}

/** Radix primitives the host guarantees. */
export const HOST_RADIX_PRIMITIVES = ['AlertDialog', 'Checkbox', 'Collapsible', 'Dialog', 'DropdownMenu', 'Label', 'Popover', 'Progress', 'RadioGroup', 'ScrollArea', 'Select', 'Separator', 'Slot', 'Switch', 'Tabs', 'Toggle', 'ToggleGroup', 'Tooltip']
