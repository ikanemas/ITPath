@props(['id', 'name', 'label', 'value', 'required' => false, 'limit' => 5000, 'rows' => 4])
<div data-article-editor="{{ route('admin.information.preview') }}">
    <label class="admin-label" for="{{ $id }}">{{ $label }}</label>
    <div class="mb-2 flex flex-wrap items-center gap-1" role="group" aria-label="{{ $label }} formatting">
        @foreach (['bold' => 'Bold', 'italic' => 'Italic', 'heading' => 'Heading', 'bullet' => '• List', 'number' => '1. List', 'quote' => 'Quote', 'link' => 'Link'] as $action => $caption)
            <button type="button" data-format="{{ $action }}" class="article-tool">{{ $caption }}</button>
        @endforeach
        <button type="button" class="article-tool ml-auto" data-preview aria-expanded="false" aria-controls="{{ $id }}-preview">Preview</button>
    </div>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="admin-input" maxlength="{{ $limit }}" @required($required)>{{ is_string($value) ? $value : '' }}</textarea>
    <div hidden id="{{ $id }}-preview" class="article-content mt-3 rounded-lg border border-slate-200 bg-white p-4" aria-live="polite"></div>
</div>
