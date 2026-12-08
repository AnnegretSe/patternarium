// PDF viewer built on pdf.js, bundled locally. Fonts, CMaps, colour profiles and
// decoders come from public/vendor/pdfjs (copied by scripts/copy-pdfjs-assets.mjs),
// never from a CDN.
import * as pdfjsLib from 'pdfjs-dist'
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url'
import 'pdfjs-dist/web/pdf_viewer.css'

pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl

// pdf_viewer.mjs reads the library from this global, so import it afterwards.
globalThis.pdfjsLib = pdfjsLib
let viewerModule = import('pdfjs-dist/web/pdf_viewer.mjs')

export async function mount(root) {
    let { EventBus, PDFLinkService, PDFViewer } = await viewerModule
    let container = root.querySelector('[data-pdf-container]')
    let find = (selector) => root.querySelector(selector)

    let eventBus = new EventBus()
    let linkService = new PDFLinkService({ eventBus })
    let viewer = new PDFViewer({ container, eventBus, linkService })
    linkService.setViewer(viewer)

    eventBus.on('pagesinit', () => {
        viewer.currentScaleValue = 'page-width'
    })
    eventBus.on('pagechanging', ({ pageNumber }) => {
        find('[data-page]').textContent = pageNumber
    })
    eventBus.on('scalechanging', ({ scale }) => {
        find('[data-zoom]').textContent = Math.round(scale * 100) + ' %'
    })

    let actions = {
        previous: () => viewer.previousPage(),
        next: () => viewer.nextPage(),
        'zoom-in': () => viewer.increaseScale(),
        'zoom-out': () => viewer.decreaseScale(),
        'fit-width': () => (viewer.currentScaleValue = 'page-width'),
        'fit-page': () => (viewer.currentScaleValue = 'page-fit'),
    }
    root.querySelectorAll('[data-action]').forEach((button) => {
        button.addEventListener('click', () => actions[button.dataset.action]())
    })

    let onKey = (event) => {
        if (event.target.closest('input, textarea, select')) return
        if (event.key === '+' || event.key === '=') actions['zoom-in']()
        if (event.key === '-') actions['zoom-out']()
    }
    document.addEventListener('keydown', onKey)

    let assets = root.dataset.assets
    let task = pdfjsLib.getDocument({
        url: root.dataset.src,
        cMapUrl: assets + 'cmaps/',
        cMapPacked: true,
        standardFontDataUrl: assets + 'standard_fonts/',
        wasmUrl: assets + 'wasm/',
        iccUrl: assets + 'iccs/',
        isEvalSupported: false,
        enableXfa: false,
    })

    // Free memory (large A0 or projector files) when leaving the page.
    document.addEventListener('livewire:navigating', () => {
        document.removeEventListener('keydown', onKey)
        task.destroy()
    }, { once: true })

    try {
        let pdf = await task.promise
        viewer.setDocument(pdf)
        linkService.setDocument(pdf)
        find('[data-pages]').textContent = pdf.numPages
        find('[data-page]').textContent = 1
        find('[data-status]').hidden = true
    } catch (error) {
        console.error(error)
        find('[data-status]').hidden = true
        find('[data-error]').hidden = false
    }
}
