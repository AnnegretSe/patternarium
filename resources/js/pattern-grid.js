// Keyboard and mouse helpers for the library grid and list (SPEC: Bedienung bleibt vorn).
// Arrow keys move between patterns (the grid's columns are read from the layout), Home/End
// jump to the first/last, Enter opens (native link), Space toggles the selection,
// Ctrl/Cmd+click selects instead of opening. Selection itself lives in Livewire.
export function patternGrid() {
    return {
        items() {
            return [...this.$el.querySelectorAll('[data-nav-item]')]
        },

        // Items in the first row share their top edge; that count is the number of columns.
        columns(items) {
            const top = items[0]?.closest('[data-pattern-item]').getBoundingClientRect().top
            const count = items.findIndex((item) => item.closest('[data-pattern-item]').getBoundingClientRect().top !== top)
            return count === -1 ? items.length : count
        },

        toggle(element) {
            element.closest('[data-pattern-item]')?.querySelector('[data-select]')?.click()
        },

        onKeydown(event) {
            if (event.altKey || event.ctrlKey || event.metaKey) return
            const items = this.items()
            const index = items.indexOf(document.activeElement)
            if (index === -1) return

            if (event.key === ' ') {
                event.preventDefault()
                this.toggle(items[index])
                return
            }

            const columns = this.columns(items)
            const target = {
                ArrowRight: index + 1,
                ArrowLeft: index - 1,
                ArrowDown: index + columns,
                ArrowUp: index - columns,
                Home: 0,
                End: items.length - 1,
            }[event.key]
            if (target === undefined) return
            event.preventDefault()
            items[Math.max(0, Math.min(items.length - 1, target))].focus()
        },

        onClick(event) {
            if (!(event.ctrlKey || event.metaKey)) return
            const link = event.target.closest('[data-nav-item]')
            if (!link) return
            event.preventDefault()
            event.stopPropagation()
            this.toggle(link)
        },
    }
}
