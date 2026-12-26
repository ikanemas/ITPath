@extends('layouts.admin')
@section('title', 'Careers')
@section('description', 'Maintain job scopes, RIASEC profiles, and eMASCO mappings.')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('admin.careers.index') }}" class="flex flex-wrap items-end gap-3">
            <x-admin-field name="search" label="Search careers or O*NET codes" :value="$search" type="search" maxlength="100" />
            <button type="submit" class="dashboard-button">Search</button>
            @if ($search !== '') <a href="{{ route('admin.careers.index') }}" class="dashboard-link py-3">Clear</a> @endif
        </form>
        <a href="{{ route('admin.careers.create') }}" class="dashboard-button">Add career</a>
    </div>
    <section class="dashboard-panel overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th scope="col">Career</th><th scope="col">Recommendations</th><th scope="col">eMASCO</th><th scope="col">Manage</th></tr></thead>
            <tbody>
                @forelse ($careers as $career)
                    <tr>
                        <td class="font-medium">{{ $career->name }}<span class="block text-xs font-normal text-slate-500">{{ $career->onet_soc_code }}</span></td>
                        <td><span class="fit-badge">{{ $career->is_active ? 'Active' : 'Inactive' }}</span>@unless ($career->interestProfile)<span class="mt-1 block text-xs text-amber-700">Interest profile missing</span>@endunless</td>
                        <td>{{ $career->mapping?->emasco_code ?? 'Not mapped' }}</td>
                        <td><a href="{{ route('admin.careers.edit', $career) }}" class="dashboard-link" aria-label="Edit {{ $career->name }}">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-slate-500">No careers found. Add a career to get started.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    {{ $careers->links() }}
@endsection
