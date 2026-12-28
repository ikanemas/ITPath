@extends('layouts.admin')
@section('title', 'Information preview')
@section('heading-actions')
    <a href="{{ route('admin.information.index') }}" class="dashboard-link">Back to sections</a>
@endsection
@section('content')
    <div class="app-page-information">
        <livewire:information />
    </div>
@endsection
