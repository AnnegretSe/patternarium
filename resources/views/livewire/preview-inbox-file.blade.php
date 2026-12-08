<x-pdf-viewer
    :src="route('inbox-files.inline', $inboxFile)"
    :download-url="route('inbox-files.download', $inboxFile)"
    :back-url="route('inbox')"
    :back-label="__('inbox.back')"
    :name="$inboxFile->original_name"
/>
