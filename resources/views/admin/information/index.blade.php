@extends('layouts.admin')
@section('title', 'Information content')
@section('heading-actions')
    <div class="flex flex-wrap items-center gap-4">
        <a href="{{ route('admin.information.preview-page') }}" class="dashboard-link">Preview page</a>
        <a href="{{ route('admin.information.create') }}" class="dashboard-button">Add section</a>
    </div>
@endsection
@section('content')
    <form method="POST" action="{{ route('admin.information.reorder') }}" data-section-order>
        @csrf
        @method('PUT')
        <section class="dashboard-panel overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th scope="col">Order</th><th scope="col">Section</th><th scope="col">Updated (MYT)</th><th scope="col">Manage</th></tr></thead>
                <tbody>
                    @forelse ($sections as $section)
                        <tr>
                            <td>
                                <input type="hidden" name="order[]" value="{{ $section->id }}">
                                <div class="flex items-center gap-1">
                                    <span draggable="true" class="cursor-grab px-2 text-lg text-slate-500" title="Drag to reorder" aria-hidden="true">⠿</span>
                                    <button type="button" data-move="up" aria-label="Move {{ $section->title }} up" class="article-tool">↑</button>
                                    <button type="button" data-move="down" aria-label="Move {{ $section->title }} down" class="article-tool">↓</button>
                                </div>
                            </td>
                            <td class="font-medium">{{ $section->title }}</td>
                            <td class="whitespace-nowrap">{{ $section->updated_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a') }}</td>
                            <td><a href="{{ route('admin.information.edit', $section) }}" class="dashboard-link" aria-label="Edit {{ $section->title }}">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-slate-500">No information sections yet. Add a section to get started.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        @if ($sections->count() > 1)
            <div class="mt-5 flex items-center gap-4">
                <button type="submit" class="dashboard-button">Save order</button>
                <span role="status" class="text-sm text-slate-600"></span>
            </div>
        @endif
    </form>
@endsection
