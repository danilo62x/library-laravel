@props([
    'model' => 'reader',
    'limit' => 6,
])
{{-- Busca de leitor no balcão — porte de components/lb/ReaderPicker.tsx.

     Cada resultado já mostra o que decide o empréstimo: o perfil (que define
     prazo e limite), quantos itens a pessoa tem em mãos contra o máximo do
     perfil, e se o cadastro está suspenso.

     `$model` é a expressão Alpine que guarda o leitor escolhido — o componente
     escreve nela ao selecionar e a zera no botão de remover. --}}
<div x-data="{
        term: '',
        get picked() { return {{ $model }} },
        get results() {
            const q = this.term.trim().toLowerCase();
            if (!q) return [];
            return $store.library.readers
                .filter((r) =>
                    r.name.toLowerCase().includes(q) ||
                    r.email.toLowerCase().includes(q) ||
                    r.registration.toLowerCase().includes(q)
                )
                .slice(0, {{ (int) $limit }});
        },
        inHandLabel(reader) {
            return reader.registration + ' · ' + $t('circulation.inHand', {
                items: $q.activeLoansOfReader($store.library.loans, reader.id).length,
                max: $store.library.rules.term[reader.profile].maxItems,
            });
        },
        choose(reader) {
            {{ $model }} = reader;
            this.term = '';
        },
        clear() {
            {{ $model }} = null;
        },
    }">
    {{-- ---- Leitor escolhido ---- --}}
    <template x-if="picked">
        <div class="flex items-center gap-3 rounded-xl border border-brand-300 bg-brand-25 p-4 dark:border-brand-500/40 dark:bg-brand-500/10">
            <x-ui.avatar src="picked.avatar" name="picked.name" size="md" />
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-heading" x-text="picked.name"></p>
                <p class="truncate text-xs text-muted" x-text="inHandLabel(picked)"></p>
            </div>
            <x-lb.status-pill kind="profile" value="picked.profile" size="sm" />
            <button type="button" @click="clear()" :aria-label="$t('common.remove')"
                class="flex h-8 w-8 items-center justify-center rounded-full text-muted hover:text-heading">
                <x-icon name="x" :size="16" />
            </button>
        </div>
    </template>

    {{-- ---- Busca ---- --}}
    <template x-if="!picked">
        <div>
            <div class="relative">
                <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted">
                    <x-icon name="search" :size="16" />
                </span>
                <input x-model="term" :placeholder="$t('circulation.readerPlaceholder')"
                    class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent pr-3 pl-9 text-sm text-body" />
            </div>

            <ul x-show="term.trim()" x-cloak
                class="mt-2 divide-y divide-[color:var(--tx-border)] overflow-hidden rounded-xl border border-themed">
                <template x-for="reader in results" :key="reader.id">
                    <li>
                        <button type="button" @click="choose(reader)"
                            class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-gray-50 dark:hover:bg-gray-800">
                            <x-ui.avatar src="reader.avatar" name="reader.name" size="sm" />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-heading" x-text="reader.name"></span>
                                <span class="block truncate text-xs text-muted" x-text="inHandLabel(reader)"></span>
                            </span>
                            <template x-if="!reader.active">
                                <span class="rounded-full bg-error-50 px-2 py-0.5 text-[11px] font-medium text-error-600 dark:bg-error-500/15 dark:text-error-500"
                                    x-text="$t('readers.suspended')"></span>
                            </template>
                            <x-lb.status-pill kind="profile" value="reader.profile" size="sm" />
                        </button>
                    </li>
                </template>
                <template x-if="results.length === 0">
                    <li class="px-4 py-6 text-center text-sm text-muted" x-text="$t('circulation.noReader')"></li>
                </template>
            </ul>
        </div>
    </template>
</div>
