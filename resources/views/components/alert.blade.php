@props(['type' => 'info', 'message' => ''])

@php
    $styles = match ($type) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-red-200 bg-red-50 text-red-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        default => 'border-sky-200 bg-sky-50 text-sky-800',
    };
@endphp

<div {{ $attributes->merge(['class' => "mb-4 rounded-lg border px-4 py-3 text-sm {$styles}"]) }}>
    <p>{{ $message }}</p>
    {{ $slot }}
</div>
