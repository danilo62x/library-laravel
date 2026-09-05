@props([
    'label' => "''",
    'value' => "''",
    'icon' => 'chart',
    'accent' => 'brand',
    'hint' => null,
])
{{-- KPI do painel do balcão — porte de components/lb/KpiCard.tsx.
     `$label`, `$value` e `$hint` são expressões Alpine. --}}
@php
    $bg = [
        'brand' => 'bg-brand-50 dark:bg-brand-500/15',
        'success' => 'bg-success-50 dark:bg-success-500/15',
        'warning' => 'bg-warning-50 dark:bg-warning-500/15',
        'error' => 'bg-error-50 dark:bg-error-500/15',
        'info' => 'bg-blue-light-50 dark:bg-blue-light-500/15',
    ][$accent];
    $fg = [
        'brand' => 'text-brand-500',
        'success' => 'text-success-600',
        'warning' => 'text-warning-600',
        'error' => 'text-error-500',
        'info' => 'text-blue-light-500',
    ][$accent];
@endphp
<div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm text-muted" x-text="{{ $label }}"></p>
            <p class="mt-2 text-title-sm font-bold text-heading" x-text="{{ $value }}"></p>
            @if ($hint)
                <p class="mt-1 text-xs text-muted" x-text="{{ $hint }}"></p>
            @endif
        </div>
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $bg }}">
            <x-icon :name="$icon" :size="21" class="{{ $fg }}" />
        </span>
    </div>
    @isset($footer)
        <div class="mt-4 border-t border-themed pt-3 text-xs text-muted">{{ $footer }}</div>
    @endisset
</div>
