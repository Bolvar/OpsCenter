@props(['severity'])

@php
    $styles = match ($severity->value ?? $severity) {
        'critical' => 'bg-red-100 text-red-800',
        'high' => 'bg-orange-100 text-orange-800',
        'medium' => 'bg-yellow-100 text-yellow-800',
        'low' => 'bg-blue-100 text-blue-800',
        'informational' => 'bg-slate-100 text-slate-700',
        default => 'bg-slate-100 text-slate-700',
    };
    $label = $severity instanceof \App\Enums\IncidentSeverity ? $severity->label() : ucfirst($severity);
@endphp

<span {{ $attributes->merge(['class' => "inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {$styles}"]) }}>
    {{ $label }}
</span>
