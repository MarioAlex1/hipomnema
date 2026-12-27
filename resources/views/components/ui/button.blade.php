@props([
    'variant' => 'primary',
    'tag' => 'button',
])

@php
    $classes = match ($variant) {
        'secondary' => 'border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:bg-[var(--bg-surface-hover)] hover:text-[var(--text-primary)]',
        'ghost' => 'text-[var(--text-secondary)] hover:bg-[var(--bg-surface-hover)] hover:text-[var(--text-primary)]',
        'danger' => 'bg-[var(--status-error)] text-white hover:opacity-90',
        default => 'bg-[var(--accent-primary)] text-white hover:bg-[var(--accent-hover)]',
    };
@endphp

<{{ $tag }} {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold theme-transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent-primary)] focus-visible:ring-offset-2 {$classes}"]) }}>
    {{ $slot }}
</{{ $tag }}>
