@props([
    'info' => 'info',
    'size' => 'md',
    'detailed' => false,
])
{{-- O selo de disponibilidade — porte de components/lb/AvailabilityPill.tsx.

     Recebe a contagem já derivada por `$q.availabilityOf` (ou pelo atalho
     `$store.library.availability`) — nunca um campo gravado na obra. Verde
     quando existe exemplar em `acervo` sem empréstimo ativo, cinza quando não. --}}
@php
    $pad = $size === 'sm' ? 'px-2 py-0.5 text-[11px]' : 'px-2.5 py-1 text-xs';
@endphp
<span class="inline-flex flex-wrap items-center gap-1.5" x-data="{ get info() { return {{ $info }} } }">
    <span class="inline-flex items-center gap-1.5 rounded-full font-medium {{ $pad }}"
        :class="info.available > 0
            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
            : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'">
        <span class="h-1.5 w-1.5 rounded-full" :class="info.available > 0 ? 'bg-success-500' : 'bg-gray-400'"></span>
        <span x-text="info.available > 0 ? $t('availability.available', { count: info.available }) : $t('availability.none')"></span>
    </span>

    @if ($detailed)
        <template x-if="info.onLoan > 0">
            <span class="inline-flex items-center gap-1 rounded-full bg-warning-50 font-medium text-warning-700 dark:bg-warning-500/15 dark:text-warning-500 {{ $pad }}">
                <x-icon name="clock" :size="12" />
                <span x-text="$t('availability.onLoan', { count: info.onLoan })"></span>
            </span>
        </template>
        <template x-if="info.maintenance > 0">
            <span class="inline-flex items-center gap-1 rounded-full bg-blue-light-50 font-medium text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-500 {{ $pad }}">
                <x-icon name="wrench" :size="12" />
                <span x-text="$t('availability.maintenance', { count: info.maintenance })"></span>
            </span>
        </template>
        <template x-if="info.lost > 0">
            <span class="inline-flex items-center gap-1 rounded-full bg-error-50 font-medium text-error-600 dark:bg-error-500/15 dark:text-error-500 {{ $pad }}">
                <x-icon name="alert-circle" :size="12" />
                <span x-text="$t('availability.lost', { count: info.lost })"></span>
            </span>
        </template>
    @endif
</span>
