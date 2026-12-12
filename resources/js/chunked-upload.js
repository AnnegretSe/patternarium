// Uploads files in pieces (App\Uploads\ChunkedUploads) and hands each finished file to
// the Livewire component like a normal upload, via _finishUpload.

let sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms))

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? ''
}

async function request(url, options = {}) {
    let response = await fetch(url, {
        ...options,
        headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json', ...(options.headers ?? {}) },
    })
    let body = await response.json().catch(() => ({}))
    if (!response.ok) {
        let error = new Error(body.message || response.statusText)
        error.status = response.status
        error.body = body
        throw error
    }
    return body
}

// One file: start, send every piece (a failed piece is retried, a 409 tells where the
// server stands), complete. Returns { path, sha256 }. completeWith (e.g. { staging, path }
// for a folder import) goes along with "complete".
// purpose "collection" allows a whole collection export (Settings → Data).
export async function uploadFile(baseUrl, file, { signal, onProgress, completeWith = null, purpose = null }) {
    let { id, chunk_size: chunkSize } = await request(baseUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name: file.name, size: file.size, ...(purpose ? { purpose } : {}) }),
        signal,
    })

    try {
        let offset = 0
        while (offset < file.size) {
            let attempt = 0
            while (true) {
                try {
                    let result = await request(`${baseUrl}/${id}/chunks`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/octet-stream', 'X-Upload-Offset': String(offset) },
                        body: file.slice(offset, offset + chunkSize),
                        signal,
                    })
                    offset = result.received
                    break
                } catch (error) {
                    if (signal.aborted) throw error
                    if (error.status === 409 && Number.isInteger(error.body?.received)) {
                        offset = error.body.received
                        break
                    }
                    // Network errors (no status) and server errors are worth another try.
                    let retryable = !error.status || error.status >= 500
                    if (!retryable || ++attempt > 3) throw error
                    await sleep(1000 * attempt)
                }
            }
            onProgress(offset)
        }

        return await request(`${baseUrl}/${id}/complete`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(completeWith ?? {}),
            signal,
        })
    } catch (error) {
        fetch(`${baseUrl}/${id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrfToken() }, keepalive: true }).catch(() => {})
        throw error
    }
}

// Alpine component behind <x-drop-zone>.
export function chunkedUpload({ model, url, texts, purpose = null }) {
    return {
        over: false,
        uploading: false,
        total: 0,
        sent: 0,
        current: 0,
        count: 0,
        name: '',
        message: '',
        controller: null,

        get percent() {
            return this.total ? Math.floor((this.sent / this.total) * 100) : 0
        },

        get sizeText() {
            let mb = (bytes) => (bytes / 1024 / 1024).toLocaleString(document.documentElement.lang, { maximumFractionDigits: 1 })
            return `${mb(this.sent)} / ${mb(this.total)} MB`
        },

        get fileText() {
            return texts.fileOf.replace(':current', this.current).replace(':total', this.count)
        },

        async upload(fileList) {
            let files = Array.from(fileList ?? [])
            if (!files.length || this.uploading) return

            this.controller = new AbortController()
            this.uploading = true
            this.message = ''
            this.total = files.reduce((sum, file) => sum + file.size, 0)
            this.sent = 0
            this.count = files.length
            this.$el.dispatchEvent(new CustomEvent('livewire-upload-start', { bubbles: true }))

            let done = 0
            try {
                for (let [index, file] of files.entries()) {
                    this.current = index + 1
                    this.name = file.name
                    try {
                        let { path } = await uploadFile(url, file, {
                            signal: this.controller.signal,
                            purpose,
                            onProgress: (bytes) => (this.sent = done + bytes),
                        })
                        await this.$wire.call('_finishUpload', model, [path], true)
                    } catch (error) {
                        if (this.controller.signal.aborted) throw error
                        this.message = texts.failed
                            .replace(':name', file.name)
                            .replace(':reason', error.status ? error.message : texts.network)
                    }
                    done += file.size
                    this.sent = done
                }
            } catch {
                this.message = texts.cancelled
            } finally {
                this.uploading = false
                this.controller = null
                this.$el.dispatchEvent(new CustomEvent('livewire-upload-finish', { bubbles: true }))
            }
        },

        cancel() {
            this.controller?.abort()
        },
    }
}

// Every file below a dropped folder, with its path ("Schnittmuster/Damen/x.pdf").
// Entries must be taken from the drop event at once; reading them is asynchronous.
async function filesOfEntry(entry) {
    if (entry.isFile) {
        let file = await new Promise((resolve, reject) => entry.file(resolve, reject))
        return [{ file, path: entry.fullPath.replace(/^\//, '') }]
    }
    let reader = entry.createReader()
    let entries = []
    while (true) {
        // readEntries returns at most 100 entries per call.
        let batch = await new Promise((resolve, reject) => reader.readEntries(resolve, reject))
        if (!batch.length) break
        entries.push(...batch)
    }
    let files = []
    for (let child of entries) files.push(...(await filesOfEntry(child)))
    return files
}

// Alpine component of the folder import page (App\Livewire\ImportFolder): uploads every
// file of a folder into the staging area with its relative path, then asks for the preview.
export function folderUpload({ url, texts }) {
    return {
        over: false,
        uploading: false,
        analysing: false,
        total: 0,
        sent: 0,
        current: 0,
        count: 0,
        name: '',
        messages: [],
        controller: null,

        get percent() {
            return this.total ? Math.floor((this.sent / this.total) * 100) : 0
        },

        get sizeText() {
            let mb = (bytes) => (bytes / 1024 / 1024).toLocaleString(document.documentElement.lang, { maximumFractionDigits: 1 })
            return `${mb(this.sent)} / ${mb(this.total)} MB`
        },

        get fileText() {
            return texts.fileOf.replace(':current', this.current).replace(':total', this.count)
        },

        fromInput(event) {
            let files = Array.from(event.target.files ?? []).map((file) => ({ file, path: file.webkitRelativePath || file.name }))
            event.target.value = ''
            this.upload(files)
        },

        async fromDrop(event) {
            let entries = Array.from(event.dataTransfer.items ?? [])
                .map((item) => item.webkitGetAsEntry?.())
                .filter(Boolean)
            let files = []
            if (entries.length) {
                for (let entry of entries) files.push(...(await filesOfEntry(entry)))
            } else {
                files = Array.from(event.dataTransfer.files ?? []).map((file) => ({ file, path: file.name }))
            }
            this.upload(files)
        },

        async upload(files) {
            if (this.uploading) return
            if (!files.length) {
                this.messages = [texts.empty]
                return
            }

            let staging = await this.$wire.startStaging()
            if (!staging) return // no library chosen: the page shows why

            this.controller = new AbortController()
            this.uploading = true
            this.messages = []
            this.total = files.reduce((sum, { file }) => sum + file.size, 0)
            this.sent = 0
            this.count = files.length

            let done = 0
            try {
                for (let [index, { file, path }] of files.entries()) {
                    this.current = index + 1
                    this.name = path
                    try {
                        await uploadFile(url, file, {
                            signal: this.controller.signal,
                            onProgress: (bytes) => (this.sent = done + bytes),
                            completeWith: { staging, path },
                        })
                    } catch (error) {
                        if (this.controller.signal.aborted) throw error
                        this.messages.push(
                            texts.failed.replace(':name', path).replace(':reason', error.status ? error.message : texts.network),
                        )
                    }
                    done += file.size
                    this.sent = done
                }
            } catch {
                this.messages = [texts.cancelled]
                this.uploading = false
                this.controller = null
                await this.$wire.cancel()
                return
            }

            this.uploading = false
            this.controller = null
            this.analysing = true
            await this.$wire.stagingComplete()
            this.analysing = false
        },

        cancel() {
            this.controller?.abort()
        },
    }
}
