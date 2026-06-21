@props(['status'])

@php
    $styles = match ($status->value ?? $status) {
        'new' => 'bg-blue-100 text-blue-800',
        'queued_for_analysis' => 'bg-sky-100 text-sky-800',
        'analyzing' => 'bg-violet-100 text-violet-800',
        'analyzed' => 'bg-indigo-100 text-indigo-800',
        'autofix_queued' => 'bg-purple-100 text-purple-800',
        'autofix_applying' => 'bg-fuchsia-100 text-fuchsia-800',
        'autofix_committed' => 'bg-cyan-100 text-cyan-800',
        'autofix_failed' => 'bg-red-100 text-red-800',
        'resolved' => 'bg-emerald-100 text-emerald-800',
        'ignored' => 'bg-slate-200 text-slate-700',
        'reopened' => 'bg-orange-100 text-orange-800',
        default => 'bg-slate-100 text-slate-700',
    };
    $label = $status instanceof \App\Enums\IncidentStatus ? $status->label() : ucfirst(str_replace('_', ' ', $status));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {$styles}"]) }}>
    {{ $label }}
</span>
