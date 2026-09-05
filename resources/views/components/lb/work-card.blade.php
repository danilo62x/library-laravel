@props([
    'work' => 'work',
    'view' => "'grid'",
    'footer' => 'null',
])
{{-- Card da obra na vitrine e na busca — porte de components/lb/WorkCard.tsx.

     A disponibilidade vem de `$q.availabilityOf`, calculada aqui a partir de
     `copies` e `loans` — o card não recebe nem guarda um "disponível".
     `$view` é uma expressão Alpine, para o acervo alternar grade/lista sem
     recarregar. --}}
<div x-data="{
        buildCard(work, footer) {
            if (!work) return null;
            return {
                work,
                info: $q.availabilityOf($store.library.copies, $store.library.loans, work.id),
                subject: $q.subjectById($store.library.subjects, work.subjectIds[0]),
                authors: work.authors.join(', '),
                footer,
            };
        },
        get card() { return this.buildCard({{ $work }}, {{ $footer }}) },
        get isList() { return ({{ $view }}) === 'list' },
    }" class="contents">
    {{-- ---- Lista ---- --}}
    <template x-if="card && isList">
        <a :href="'/obra/' + card.work.slug"
            class="surface-card group flex gap-4 rounded-xl border p-4 transition hover:shadow-theme-md">
            <div class="w-16 shrink-0 sm:w-20">
                <x-lb.work-cover work="card.work" size="sm" />
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-heading group-hover:text-brand-600 dark:group-hover:text-brand-400"
                    x-text="card.work.title"></p>
                <p class="truncate text-xs text-muted" x-text="card.authors"></p>
                <p class="mt-1 text-xs text-muted"
                    x-text="card.work.publisher + ' · ' + card.work.year + ' · ' + card.work.edition"></p>
                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                    <x-lb.availability-pill info="card.info" size="sm" />
                    <template x-if="card.subject">
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium"
                            :style="'background-color: ' + card.subject.color + '1f; color: ' + card.subject.color"
                            x-text="card.subject.name"></span>
                    </template>
                </div>
            </div>
            <div class="hidden shrink-0 flex-col items-end justify-center text-right sm:flex">
                <span class="text-xs text-muted" x-text="$t('common.copiesCount', { count: card.info.total })"></span>
                <template x-if="card.footer">
                    <span class="mt-1 text-xs font-medium text-heading" x-text="card.footer"></span>
                </template>
            </div>
        </a>
    </template>

    {{-- ---- Grade ---- --}}
    <template x-if="card && !isList">
        <a :href="'/obra/' + card.work.slug"
            class="surface-card group flex flex-col overflow-hidden rounded-xl border transition hover:shadow-theme-md">
            <div class="relative isolate p-3 pb-0">
                <x-lb.work-cover work="card.work" size="md" />
            </div>
            <div class="flex flex-1 flex-col p-4 pt-3">
                <p class="line-clamp-2 text-sm font-semibold text-heading group-hover:text-brand-600 dark:group-hover:text-brand-400"
                    x-text="card.work.title"></p>
                <p class="mt-1 truncate text-xs text-muted" x-text="card.authors"></p>
                <div class="mt-auto pt-3">
                    <x-lb.availability-pill info="card.info" size="sm" />
                    <template x-if="card.footer">
                        <p class="mt-2 text-[11px] text-muted" x-text="card.footer"></p>
                    </template>
                </div>
            </div>
        </a>
    </template>
</div>
