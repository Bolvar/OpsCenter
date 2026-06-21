@extends('layouts.app')

@section('title', 'Edit Project - OpsCenter')
@section('heading', 'Edit Project')

@section('content')
    <form method="POST" action="{{ route('projects.update', $project) }}" class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')

        <x-form-input label="Name" name="name" :value="$project->name" required />
        <x-form-input label="Code" name="code" :value="$project->code" required />
        <div>
            <label for="description" class="mb-1 block text-sm font-medium text-slate-700">Description</label>
            <textarea name="description" id="description" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description', $project->description) }}</textarea>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $project->is_active)) class="rounded border-slate-300">
            Active
        </label>

        <div class="flex gap-3">
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Save</button>
            <a href="{{ route('projects.show', $project) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</a>
        </div>
    </form>
@endsection
