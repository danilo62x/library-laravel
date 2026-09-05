@props([
    'kind' => 'copy',
    'value' => "''",
    'size' => 'md',
])
{{-- Um selo para cada vocabulário do domínio, com a mesma gramática visual —
     porte de components/lb/StatusPill.tsx. `$value` é uma expressão Alpine.

     As tabelas de tom viram um objeto JS montado aqui em PHP: dentro de um
     atributo do Alpine, dois `{` colados virariam um eco do Blade. --}}
@php
    $toneClass = [
        'brand' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400',
        'success' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
        'warning' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500',
        'error' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500',
        'info' => 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-500',
        'gray' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    ];
    $dotClass = [
        'brand' => 'bg-brand-500',
        'success' => 'bg-success-500',
        'warning' => 'bg-warning-500',
        'error' => 'bg-error-500',
        'info' => 'bg-blue-light-500',
        'gray' => 'bg-gray-400',
    ];
    $tones = [
        'copy' => ['acervo' => 'success', 'emprestado' => 'warning', 'manutencao' => 'info', 'extraviado' => 'error'],
        'loan' => ['ativo' => 'success', 'devolvido' => 'gray', 'atrasado' => 'error'],
        'hold' => ['fila' => 'brand', 'disponivel' => 'success', 'retirada' => 'gray', 'expirada' => 'warning', 'cancelada' => 'gray'],
        'fine' => ['aberta' => 'error', 'paga' => 'success', 'isenta' => 'info'],
        'profile' => ['aluno' => 'brand', 'professor' => 'info', 'comunidade' => 'gray'],
    ][$kind];
    $prefix = [
        'copy' => 'copyState',
        'loan' => 'loanStatus',
        'hold' => 'holdStatus',
        'fine' => 'fineStatus',
        'profile' => 'profile',
    ][$kind];

    $jsMap = function (array $map, array $classes) {
        $parts = [];
        foreach ($map as $value => $tone) {
            $parts[] = "'{$value}': '{$classes[$tone]}'";
        }

        return '{ '.implode(', ', $parts).' }';
    };
    $toneJs = $jsMap($tones, $toneClass);
    $dotJs = $jsMap($tones, $dotClass);
    $pad = $size === 'sm' ? 'px-2 py-0.5 text-[11px]' : 'px-2.5 py-1 text-xs';
@endphp
<span x-data="{ get pillValue() { return {{ $value }} } }"
    class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full font-medium {{ $pad }}"
    :class="({!! $toneJs !!})[pillValue]">
    <span class="h-1.5 w-1.5 rounded-full" :class="({!! $dotJs !!})[pillValue]"></span>
    <span x-text="$t('{{ $prefix }}.' + pillValue)"></span>
</span>
