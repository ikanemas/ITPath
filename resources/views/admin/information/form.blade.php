@extends('layouts.admin')
@section('title', $information->exists ? 'Edit information section' : 'Add information section')
@section('description', 'Use clear, plain language to help users understand their career interests.')
@section('content')
    @php
        $isRiasec = $information->slug === 'riasec';
        $items = old('items', $information->items ?? []);
        $items = is_array($items) ? $items : [];
        if (! $isRiasec && count($items) < 30) {
            $items[] = ['title' => '', 'body' => ''];
        }
    @endphp
    <form method="POST" action="{{ $information->exists ? route('admin.information.update', $information) : route('admin.information.store') }}" class="space-y-6">
        @csrf
        @if ($information->exists) @method('PUT') @endif
        <section class="dashboard-panel space-y-5">
            <x-admin-field name="title" label="Section title" :value="$information->title" required maxlength="255" />
            <x-admin-field name="slug" label="Section link identifier" :value="$information->slug" :readonly="$information->exists" required maxlength="100" placeholder="planning-your-career" />
            <p class="text-sm text-slate-500">Use lowercase words separated by hyphens. The identifier stays fixed after creation so saved links keep working.</p>
            <x-admin-field name="body" label="Main content" :value="$information->body" :multiline="true" rows="7" required maxlength="20000" />
        </section>
        <section class="dashboard-panel space-y-5">
            <h2 class="text-lg font-semibold">{{ $isRiasec ? 'The six interest areas' : 'Additional details (optional)' }}</h2>
            <p class="text-sm text-slate-500">{{ $isRiasec ? 'Keep the six area titles and update their explanations below.' : 'Complete the blank row to add a detail. Save to add another, or clear both fields to remove a detail.' }}</p>
            @foreach ($items as $index => $item)
                <fieldset class="space-y-3 rounded-lg border border-slate-200 p-4">
                    <legend class="px-1 text-sm font-semibold">Detail {{ $loop->iteration }}</legend>
                    <div>
                        <label for="item-title-{{ $index }}" class="admin-label">Title</label>
                        <input id="item-title-{{ $index }}" name="items[{{ $index }}][title]" value="{{ is_array($item) ? ($item['title'] ?? '') : '' }}" class="admin-input" maxlength="255" @readonly($isRiasec) @required($isRiasec)>
                    </div>
                    <div>
                        <label for="item-body-{{ $index }}" class="admin-label">Explanation</label>
                        <textarea id="item-body-{{ $index }}" name="items[{{ $index }}][body]" rows="3" class="admin-input" maxlength="5000" @required($isRiasec)>{{ is_array($item) ? ($item['body'] ?? '') : '' }}</textarea>
                    </div>
                </fieldset>
            @endforeach
        </section>
        <div class="flex items-center gap-4">
            <button type="submit" class="dashboard-button">Save section</button>
            <a href="{{ route('admin.information.index') }}" class="dashboard-link">Back to sections</a>
        </div>
    </form>
    @if ($information->exists && ! in_array($information->slug, ['riasec', 'understanding-results', 'emasco'], true))
        <details class="mt-10 rounded-lg border border-red-200 bg-white p-5">
            <summary class="cursor-pointer font-medium text-red-700">Delete this section</summary>
            <p class="mt-3 text-sm text-slate-600">This removes the section from More Information and chatbot guidance.</p>
            <form method="POST" action="{{ route('admin.information.destroy', $information) }}" class="mt-4">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg bg-red-700 px-4 py-2 font-medium text-white hover:bg-red-800">Delete section permanently</button>
            </form>
        </details>
    @endif
@endsection
