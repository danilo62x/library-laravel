@props([
    'loan' => 'loan',
    'copy' => 'copy',
    'work' => 'work',
    'reader' => 'null',
    'now' => '$store.clock.now',
    'linkWork' => true,
])
{{-- Linha de empréstimo: obra, exemplar, prazo e ação —
     porte de components/lb/LoanRow.tsx. --}}
<div x-data="{
        buildRow(loan, copy, work, reader) {
            if (!loan || !copy || !work) return null;
            return {
                loan,
                copy,
                work,
                caption: copy.tombo + (reader ? ' · ' + reader.name : '') + ' · ' + $t('due.lentAt') + ' ' + $date(loan.lentAt),
            };
        },
        get row() { return this.buildRow({{ $loan }}, {{ $copy }}, {{ $work }}, {{ $reader }}) },
    }"
    class="surface-card flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-center">
    <img :src="$img(({{ $work }}).coverSeed, 80, 120)" alt="" width="40" height="60" loading="lazy"
        class="h-15 w-10 shrink-0 rounded object-cover" />

    <div class="min-w-0 flex-1">
        @if ($linkWork)
            <a :href="'/obra/' + ({{ $work }}).slug" class="hover:text-brand-600 dark:hover:text-brand-400">
                <p class="truncate text-sm font-semibold text-heading" x-text="({{ $work }}).title"></p>
            </a>
        @else
            <p class="truncate text-sm font-semibold text-heading" x-text="({{ $work }}).title"></p>
        @endif
        <p class="mt-0.5 truncate text-xs text-muted" x-text="row ? row.caption : ''"></p>
        @isset($extra)
            <div class="mt-2">{{ $extra }}</div>
        @endisset
    </div>

    <div class="flex shrink-0 flex-wrap items-center gap-3">
        <div class="text-right">
            <p class="text-[11px] tracking-wide text-muted uppercase" x-text="$t('due.dueAt')"></p>
            <p class="text-sm font-medium text-heading" x-text="$date(({{ $loan }}).dueAt)"></p>
        </div>
        <x-lb.due-badge :loan="$loan" :now="$now" size="sm" />
        @isset($actions)
            {{ $actions }}
        @endisset
    </div>
</div>
