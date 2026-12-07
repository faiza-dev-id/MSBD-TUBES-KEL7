@props([
    'label' => 'Berkas',
    'hint' => null,
    'existingName' => null,
    'requiredLabel' => false,
    'showLabel' => true,
])
@php($disabled = $attributes->has('disabled'))
<div class="space-y-1">
    @if ($showLabel)
        <span class="block text-xs font-semibold text-mute">
            {{ $label }}@if ($requiredLabel) <span class="text-bad">*</span>@endif
        </span>
    @endif
    <label
        data-file-dropzone
        @if ($existingName) data-file-existing-name="{{ $existingName }}" @endif
        class="file-dropzone group flex min-h-24 items-center gap-3 rounded-xl border-2 border-dashed border-blue-300 bg-white px-4 py-3 text-sm transition hover:border-blue-500 hover:bg-blue-50 focus-within:border-blue-500 focus-within:ring-4 focus-within:ring-blue-100 {{ $disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }}"
    >
        <input
            type="file"
            data-file-dropzone-input
            {{ $attributes->merge(['class' => 'sr-only', 'aria-label' => $label]) }}
        >

        <span data-file-dropzone-empty @if ($existingName) hidden @endif class="flex min-w-0 flex-1 items-center gap-3">
            <x-icon name="upload" size="w-7 h-7 text-blue-600" />
            <span class="min-w-0">
                <span class="block text-sm text-blue-700">Klik untuk memilih file atau seret file ke sini</span>
                @if ($hint)
                    <span class="block text-xs text-mute" @if ($attributes->has('data-pengajuan-bukti')) data-pengajuan-bukti-hint @endif>{{ $hint }}</span>
                @endif
            </span>
        </span>

        <span data-file-dropzone-selected @unless ($existingName) hidden @endunless class="flex min-w-0 flex-1 items-center gap-3">
            <x-icon name="file" size="w-6 h-6 text-blue-600" />
            <span class="min-w-0 flex-1">
                <span data-file-name class="nama-file block truncate font-semibold text-ink">{{ $existingName }}</span>
                <span data-file-size class="block text-xs text-mute"></span>
            </span>
            <span data-file-button class="shrink-0 rounded-full border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">Ganti file</span>
        </span>
    </label>
</div>
