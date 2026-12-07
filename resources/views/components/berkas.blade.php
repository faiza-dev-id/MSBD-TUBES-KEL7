@props(['label', 'name', 'wajib' => false, 'hint' => null])
<x-file-dropzone
    :label="$label"
    :hint="$hint"
    :required-label="$wajib"
    :name="$name"
    accept=".pdf,.jpg,.jpeg,.png"
    :data-nama="$label"
    :data-wajib="$wajib ? '1' : null"
/>