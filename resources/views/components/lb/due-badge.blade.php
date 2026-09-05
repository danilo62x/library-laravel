@props([
    'loan' => 'loan',
    'now' => '$store.clock.now',
    'size' => 'md',
])
{{-- Semáforo do prazo — porte de components/lb/DueBadge.tsx.

     Verde com mais de três dias, âmbar de zero a três, vermelho em atraso — e
     cinza quando o exemplar já voltou. Tudo derivado do vencimento e do `now`
     recebido, nunca de um campo de situação gravado no empréstimo.

     Os três ícones possíveis ficam em <template x-if> FORA do <svg>, via
     <x-ui.icon-dyn>: dentro de <svg> o parser não cria o `content` do template
     no namespace certo e o Alpine estoura no cloneNode. --}}
@php
    $pad = $size === 'sm' ? 'px-2 py-0.5 text-[11px]' : 'px-2.5 py-1 text-xs';
@endphp
<span x-data="{
        buildBadge(loan, at) {
            if (!loan) return null;
            if (loan.returnedAt !== null) {
                return {
                    tone: 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
                    icon: 'check',
                    text: $t('due.returned', { date: $date(loan.returnedAt) }),
                };
            }
            const late = $q.lateDaysOf(loan, at);
            if (late > 0) {
                return {
                    tone: 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500',
                    icon: 'alert-circle',
                    text: $t('due.late', { count: late }),
                };
            }
            const left = $q.daysLeft(loan, at);
            return {
                tone: left <= 3
                    ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500'
                    : 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
                icon: 'clock',
                text: left === 0 ? $t('due.today') : $t('due.left', { count: left }),
            };
        },
        get badge() { return this.buildBadge({{ $loan }}, {{ $now }}) },
    }"
    x-show="badge" x-cloak
    class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full font-medium {{ $pad }}"
    :class="badge ? badge.tone : ''">
    <x-ui.icon-dyn expr="badge ? badge.icon : ''" :names="['check', 'alert-circle', 'clock']" :size="12" :strokeWidth="2.4" />
    <span x-text="badge ? badge.text : ''"></span>
</span>
