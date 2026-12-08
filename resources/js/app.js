import { chunkedUpload, folderUpload } from './chunked-upload.js'
import { patternGrid } from './pattern-grid.js'
import { librarySearch, searchButton } from './library-search.js'

// Alpine comes with Livewire; register components before it starts.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('chunkedUpload', chunkedUpload)
    window.Alpine.data('folderUpload', folderUpload)
    window.Alpine.data('patternGrid', patternGrid)
    window.Alpine.data('librarySearch', librarySearch)
    window.Alpine.data('searchButton', searchButton)
})

// The PDF viewer (pdf.js) is large, so it is only loaded on pages that contain one.
// livewire:navigated fires on the first load and after every wire:navigate.
document.addEventListener('livewire:navigated', () => {
    let root = document.querySelector('[data-pdf-viewer]:not([data-ready])')
    if (!root) return
    root.dataset.ready = ''
    import('./pdf-viewer.js').then(({ mount }) => mount(root))
})
