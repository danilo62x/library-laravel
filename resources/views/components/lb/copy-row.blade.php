@props([
    'copy' => 'copy',
    'loans' => '$store.library.loans',
    'readers' => '$store.library.readers',
    'selected' => 'false',
    'select' => null,
])
{{-- Uma linha da lista de exemplares: tombo, localização e situação —
     porte de components/lb/CopyRow.tsx.

     A situação exibida é `$q.copyStateOf`, que combina o estado do objeto com o
     empréstimo ativo: um exemplar marcado "no acervo" mas com empréstimo em
     aberto aparece como emprestado, e é quem está com ele que a linha mostra. --}}
<div x-data="{
        buildRow(copy, loans, readers) {
            if (!copy) return null;
            const active = $q.activeLoanOfCopy(loans, copy.id);
            const holder = active ? $q.readerById(readers, active.readerId) : undefined;
            return {
                copy,
                state: $q.copyStateOf(copy, loans),
                note: holder
                    ? holder.name + ' · ' + $t('due.dueAt') + ' ' + $date(active.dueAt)
                    : copy.note
                        ? copy.note
                        : $t('work.acquiredAt') + ' ' + $date(copy.acquiredAt),
            };
        },
        get row() { return this.buildRow({{ $copy }}, {{ $loans }}, {{ $readers }}) },
    }"
    @if ($select) @click="{{ $select }}" role="button" tabindex="0" @endif
    class="flex w-full items-center gap-3 rounded-xl border px-4 py-3 text-left transition {{ $select ? 'cursor-pointer hover:border-brand-300' : '' }}"
    :class="({{ $selected }}) ? 'border-brand-500 bg-brand-25 dark:bg-brand-500/10' : 'border-themed'">
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-muted dark:bg-gray-800">
        <x-icon name="barcode" :size="18" />
    </span>

    <div class="min-w-0 flex-1">
        <p class="flex flex-wrap items-center gap-x-2 text-sm font-semibold text-heading">
            <span class="font-mono" x-text="row ? row.copy.tombo : ''"></span>
            <span class="text-xs font-normal text-muted" x-text="row ? row.copy.shelf : ''"></span>
        </p>
        <p class="mt-0.5 truncate text-xs text-muted" x-text="row ? row.note : ''"></p>
    </div>

    <template x-if="row">
        <span class="contents">
            <x-lb.status-pill kind="copy" value="row.state" size="sm" />
        </span>
    </template>
    @isset($actions)
        <div class="shrink-0">{{ $actions }}</div>
    @endisset
</div>
