@extends('layouts.admin')
@section('title', $career->exists ? 'Edit career' : 'Add career')
@section('description', 'Changes appear in the career directory and apply to future recommendations.')
@section('content')
    <form method="POST" action="{{ $career->exists ? route('admin.careers.update', $career) : route('admin.careers.store') }}" class="space-y-6">
        @csrf
        @if ($career->exists) @method('PUT') @endif
        <section class="dashboard-panel space-y-5">
            <h2 class="text-lg font-semibold">Career details</h2>
            <x-admin-field name="name" label="Career name" :value="$career->name" required maxlength="255" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin-field name="onet_soc_code" label="O*NET occupation code" :value="$career->onet_soc_code" placeholder="15-1252.00" required pattern="[0-9]{2}-[0-9]{4}\.[0-9]{2}" />
                <div>
                    <label for="is_active" class="admin-label">Include in new recommendations</label>
                    <select id="is_active" name="is_active" class="admin-input" required>
                        <option value="1" @selected((string) old('is_active', (int) $career->is_active) === '1')>Active</option>
                        <option value="0" @selected((string) old('is_active', (int) $career->is_active) === '0')>Inactive</option>
                    </select>
                </div>
            </div>
            <x-admin-field name="description" label="Job scope" :value="$career->description" :multiline="true" rows="6" maxlength="20000" />
            <p class="text-sm text-slate-500">Deactivate a career to stop future recommendations. Its directory entry and saved assessment recommendations remain available.</p>
        </section>
        <section class="dashboard-panel space-y-5">
            <div><h2 class="text-lg font-semibold">Career interest profile</h2><p class="mt-1 text-sm text-slate-500">Enter the six O*NET interest scores from 1 to 7, using a verified source.</p></div>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                @foreach (['realistic', 'investigative', 'artistic', 'social', 'enterprising', 'conventional'] as $area)
                    <x-admin-field :name="$area" :label="ucfirst($area)" :value="$career->interestProfile?->$area" type="number" min="1" max="7" step="0.01" required />
                @endforeach
            </div>
            <x-admin-field name="source_reference" label="Profile source" :value="$career->interestProfile?->source_reference" required maxlength="255" placeholder="O*NET Interests dataset" />
            <x-admin-field name="onet_version" label="O*NET version (optional)" :value="$career->interestProfile?->onet_version" maxlength="255" />
        </section>
        <section class="dashboard-panel space-y-5">
            <div><h2 class="text-lg font-semibold">eMASCO mapping</h2><p class="mt-1 text-sm text-slate-500">Optional. Clear both the code and title to remove a mapping.</p></div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin-field name="emasco_code" label="eMASCO code" :value="$career->mapping?->emasco_code" maxlength="255" />
                <x-admin-field name="emasco_title" label="eMASCO occupation title" :value="$career->mapping?->emasco_title" maxlength="255" />
            </div>
            <x-admin-field name="mapping_notes" label="Mapping notes (optional)" :value="$career->mapping?->mapping_notes" :multiline="true" rows="3" maxlength="5000" />
        </section>
        <div class="flex items-center gap-4">
            <button type="submit" class="dashboard-button">Save career</button>
            <a href="{{ route('admin.careers.index') }}" class="dashboard-link">Back to careers</a>
        </div>
    </form>
@endsection
