@props([
    'breakdown' => 'breakdown',
    'growing' => 'false',
    'compact' => false,
])
{{-- A memória do cálculo da multa — porte de components/lb/FineMemo.tsx.

     O componente não faz conta nenhuma: recebe o resultado de `$q.fineFor`
     (atalho: `$store.library.fineOf`) e escreve, linha a linha, como se chegou
     ao valor — dias corridos, valor por dia, subtotal, o teto do valor de
     reposição e, quando é o caso, a isenção do perfil. É o que separa "a multa
     é 18,00" de "a multa é 18,00 porque". --}}
<div x-data="{
        get memo() { return {{ $breakdown }} },
        get growing() { return {{ $growing }} },
        stepLabel(step) {
            switch (step.key) {
                case 'days':
                    return { text: $t('fines.memo.days'), value: step.value, highlight: false };
                case 'perDay':
                    return { text: $t('fines.memo.perDay'), value: $money(Number(step.value)), highlight: false };
                case 'subtotal':
                    return { text: $t('fines.memo.subtotal'), value: $money(Number(step.value)), highlight: false };
                case 'cap':
                    return { text: $t('fines.memo.cap'), value: $money(Number(step.value)), highlight: false };
                case 'capApplied':
                    return { text: $t('fines.memo.capApplied', { value: $money(Number(step.value)) }), value: '', highlight: true };
                default:
                    return { text: $t('fines.memo.exempt', { value: $t('profile.' + step.value) }), value: '', highlight: true };
            }
        },
    }"
    class="{{ $compact ? '' : 'surface-card rounded-xl border p-4' }}">
    @unless ($compact)
        <div class="mb-3">
            <p class="flex items-center gap-2 text-sm font-semibold text-heading">
                <x-icon name="calculator" :size="16" class="text-brand-500" />
                <span x-text="$t('fines.memoTitle')"></span>
            </p>
            <p class="mt-0.5 text-xs text-muted" x-text="$t('fines.memoDesc')"></p>
        </div>
    @endunless

    <dl class="space-y-1.5 text-sm">
        <template x-for="(step, i) in (memo ? memo.steps : [])" :key="step.key + '-' + i">
            <div class="flex items-baseline justify-between gap-3"
                :class="stepLabel(step).highlight ? 'rounded-lg bg-warning-50 px-2 py-1 dark:bg-warning-500/10' : ''">
                <dt :class="stepLabel(step).highlight ? 'text-xs font-medium text-warning-700 dark:text-warning-500' : 'text-muted'"
                    x-text="stepLabel(step).text"></dt>
                <dd class="font-medium tabular-nums text-body" x-show="stepLabel(step).value" x-text="stepLabel(step).value"></dd>
            </div>
        </template>
    </dl>

    <div class="mt-3 flex items-baseline justify-between gap-3 border-t border-themed pt-3">
        <span class="text-sm font-semibold text-heading" x-text="$t('fines.colAmount')"></span>
        <span class="text-lg font-bold tabular-nums"
            :class="memo && memo.amount > 0 ? 'text-error-600 dark:text-error-500' : 'text-success-600'"
            x-text="$money(memo ? memo.amount : 0)"></span>
    </div>

    <template x-if="growing && memo && memo.amount > 0 && !memo.capApplied">
        <p class="mt-2 flex items-center gap-1.5 text-xs text-warning-600 dark:text-warning-500">
            <x-icon name="clock" :size="13" />
            <span x-text="$t('fines.growing')"></span>
        </p>
    </template>
</div>
