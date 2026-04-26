@props([
    'value' => '',
    'placeholder' => 'Tulis konten...',
])

@php
    $editorHtml = \App\Support\Ppdb\RichTextContent::forEditor((string) $value);
@endphp

<div class="overflow-hidden rounded-2xl border border-slate-300 bg-white shadow-sm focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500" data-rich-text-editor>
    <div class="flex flex-wrap gap-1 border-b border-slate-200 bg-slate-50 px-3 py-2">
        <button type="button" class="rich-text-toolbar-button" data-rich-text-command="formatBlock" data-rich-text-value="p">P</button>
        <button type="button" class="rich-text-toolbar-button" data-rich-text-command="formatBlock" data-rich-text-value="h2">H2</button>
        <button type="button" class="rich-text-toolbar-button" data-rich-text-command="formatBlock" data-rich-text-value="h3">H3</button>
        <button type="button" class="rich-text-toolbar-button" data-rich-text-command="bold">B</button>
        <button type="button" class="rich-text-toolbar-button italic" data-rich-text-command="italic">I</button>
        <button type="button" class="rich-text-toolbar-button underline" data-rich-text-command="underline">U</button>
        <button type="button" class="rich-text-toolbar-button" data-rich-text-command="insertUnorderedList">List</button>
        <button type="button" class="rich-text-toolbar-button" data-rich-text-command="insertOrderedList">1. List</button>
        <button type="button" class="rich-text-toolbar-button" data-rich-text-command="formatBlock" data-rich-text-value="blockquote">Quote</button>
        <button type="button" class="rich-text-toolbar-button" data-rich-text-link>Link</button>
        <button type="button" class="rich-text-toolbar-button" data-rich-text-command="removeFormat">Clear</button>
    </div>

    <div
        class="rich-text-editor-surface ppdb-rich-content min-h-72 max-h-[34rem] overflow-y-auto px-4 py-4 text-sm leading-7 text-slate-800 outline-none"
        contenteditable="true"
        data-placeholder="{{ $placeholder }}"
        data-rich-text-surface
    >{!! $editorHtml !== '' ? $editorHtml : '<p><br></p>' !!}</div>

    <textarea {{ $attributes->merge(['class' => 'sr-only']) }} data-rich-text-input>{{ $editorHtml }}</textarea>
</div>
