@extends('layouts.admin')
@section('title', 'Information content')
@section('description', 'Edit the guidance shared by More Information and the ITPath chatbot.')
@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('information') }}" class="dashboard-link">View More Information</a>
        <a href="{{ route('admin.information.create') }}" class="dashboard-button">Add section</a>
    </div>
    <section class="dashboard-panel overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th scope="col">Section</th><th scope="col">Updated (MYT)</th><th scope="col">Manage</th></tr></thead>
            <tbody>
                @forelse ($sections as $section)
                    <tr>
                        <td class="font-medium">{{ $section->title }}<span class="block text-xs font-normal text-slate-500">{{ $section->slug }}</span></td>
                        <td class="whitespace-nowrap">{{ $section->updated_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a') }}</td>
                        <td><a href="{{ route('admin.information.edit', $section) }}" class="dashboard-link" aria-label="Edit {{ $section->title }}">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-slate-500">No information sections yet. Add a section to get started.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    {{ $sections->links() }}
@endsection
