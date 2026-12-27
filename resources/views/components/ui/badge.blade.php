@props(['variant' => 'neutral'])

@php
    $classes = match ($variant) {
        'success' => 'bg-[var(--status-success-bg)] text-[var(--status-success)] border-[var(--status-success-border)]',
        'warning' => 'bg-[var(--status-warning-bg)] text-[var(--status-warning)] border-[var(--status-warning-border)]',
        'danger' => 'bg-[var(--status-error-bg)] text-[var(--status-error)] border-[var(--status-error-border)]',
        'info' => 'bg-[var(--accent-bg)] text-[var(--accent-primary)] border-[var(--accent-border)]',
        default => 'bg-[var(--bg-surface-hover)] text-[var(--text-secondary)] border-[var(--border-subtle)]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium {$classes}"]) }}>
    {{ $slot }}
</span>
