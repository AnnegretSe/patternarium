<x-pdf-viewer
    :src="route('pattern-files.inline', $patternFile)"
    :download-url="route('pattern-files.download', $patternFile)"
    :back-url="route('patterns.show', $pattern)"
    :back-label="__('files.viewer.back', ['title' => $pattern->title])"
    :name="$patternFile->original_name"
/>
