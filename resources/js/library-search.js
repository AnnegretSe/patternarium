// Ticket 27: the search bar and filter panel above the library grid, and the magnifier in the
// header that drives them. Open/closed lives in Livewire properties ($wire), so a re-render
// never collapses what the user opened.

/** On the library page: reacts to the magnifier ("toggle-search") and the "/" key ("open-search").
 *  The view reports the open state back to the magnifier via x-effect ("search-state"). */
export function librarySearch({ focus = false } = {}) {
    return {
        init() {
            if (focus) {
                // "?search=1" came from the magnifier on another page; it is not worth bookmarking.
                const url = new URL(location.href)
                url.searchParams.delete('search')
                history.replaceState(history.state, '', url)
                this.$nextTick(() => this.$refs.search.focus())
            }
        },

        openSearch() {
            if (!this.$wire.searchOpen && !this.$wire.filtersOpen) this.$wire.filtersWithSearch = true
            this.$wire.searchOpen = true
            this.$wire.filtersOpen = true
            this.$nextTick(() => this.$refs.search.focus())
        },

        closeSearch() {
            this.$wire.searchOpen = false
            if (this.$wire.filtersWithSearch) this.$wire.filtersOpen = false
            this.$wire.filtersWithSearch = false
            document.querySelector('[data-search-button]')?.focus()
        },

        toggleSearch() {
            this.$wire.searchOpen ? this.closeSearch() : this.openSearch()
        },

        toggleFilters() {
            this.$wire.filtersOpen = !this.$wire.filtersOpen
            this.$wire.filtersWithSearch = false
        },
    }
}

/** The magnifier in the header: toggles the search in the library, elsewhere goes there. */
export function searchButton() {
    return {
        expanded: false,

        go(event) {
            if (document.querySelector('[data-library-search]')) {
                window.dispatchEvent(new CustomEvent(event))
            } else {
                window.Livewire.navigate(this.$el.href)
            }
        },

        onSlash(event) {
            const target = event.target
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName) || target.isContentEditable) return
            event.preventDefault()
            this.go('open-search')
        },
    }
}
