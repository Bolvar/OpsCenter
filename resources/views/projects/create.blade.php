@extends('layouts.app')

@section('title', 'Create Project - OpsCenter')
@section('heading', 'Create Project')

@section('content')
    <form method="POST" action="{{ route('projects.store') }}" class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf

        <x-form-input label="Name" name="name" required />
        <x-form-input label="Code" name="code" required hint="Unique identifier, e.g. inventory-api" />
        <div>
            <label for="description" class="mb-1 block text-sm font-medium text-slate-700">Description</label>
            <textarea name="description" id="description" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
            Active
        </label>

        <div class="flex gap-3">
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Create</button>
            <a href="{{ route('projects.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</a>
        </div>
    </form>
@endsection
