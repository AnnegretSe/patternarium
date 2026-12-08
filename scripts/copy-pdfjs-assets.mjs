// Copies the data files pdf.js loads at runtime (fonts, CMaps, colour profiles,
// WASM decoders) into public/vendor/pdfjs, so nothing is fetched from a CDN.
import { cpSync, mkdirSync, rmSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

let root = join(dirname(fileURLToPath(import.meta.url)), '..')
let source = join(root, 'node_modules', 'pdfjs-dist')
let target = join(root, 'public', 'vendor', 'pdfjs')

rmSync(target, { recursive: true, force: true })
mkdirSync(target, { recursive: true })
for (let folder of ['cmaps', 'standard_fonts', 'iccs', 'wasm']) {
    cpSync(join(source, folder), join(target, folder), { recursive: true })
}
console.log('pdf.js assets copied to public/vendor/pdfjs')
