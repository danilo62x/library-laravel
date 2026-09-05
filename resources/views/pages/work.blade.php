<x-layout.public :pageTitle="$pageTitle ?? null">
    @php
        $items = [
            ['expr' => "\$t('nav.home')", 'href' => url('/')],
            ['expr' => "\$t('nav.catalog')", 'href' => url('/acervo')],
            ['expr' => 'work.title'],
        ];
    @endphp
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8" x-data="workPage(@js($slug))">
        {{-- ---- Obra fora do acervo ---- --}}
        <template x-if="!work">
            <div class="mx-auto max-w-3xl py-20">
                <x-ui.empty-state icon="book" title="$t('work.notFound')" description="$t('work.notFoundDesc')">
                    <a href="{{ url('/acervo') }}"
                        class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-brand-600"
                        x-text="$t('work.backToCatalog')"></a>
                </x-ui.empty-state>
            </div>
        </template>

        <template x-if="work">
            <div>
                <x-ui.breadcrumb :items="$items" />

                <div class="mt-6 grid gap-8 lg:grid-cols-[300px_1fr]">
                    {{-- ---- Capa e ação ---- --}}
                    <div>
                        <div class="surface-card rounded-2xl border p-4">
                            <x-lb.work-cover work="work" size="lg" />

                            <div class="mt-4">
                                <x-lb.availability-pill info="info" :detailed="true" />
                                <p class="mt-2 text-xs text-muted" x-text="$t('availability.derived')"></p>
                            </div>

                            <p class="mt-4 flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium"
                                :class="info.available > 0
                                    ? 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-500'
                                    : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'">
                                <x-ui.icon-dyn expr="info.available > 0 ? 'check-circle' : 'clock'"
                                    :names="['check-circle', 'clock']" :size="16" />
                                <span x-text="info.available > 0 ? $t('work.available') : $t('work.unavailable')"></span>
                            </p>

                            <p class="mt-2 text-xs text-muted" x-show="waiting > 0" x-cloak
                                x-text="$t('work.waiting', { count: waiting })"></p>

                            <button type="button" @click="reserve()" :disabled="alreadyIn"
                                class="focus-ring mt-4 flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-500 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60">
                                <x-icon name="bookmark" :size="16" />
                                <span x-text="alreadyIn ? $t('work.reserved') : $t('work.reserve')"></span>
                            </button>

                            <p class="mt-2 text-center text-xs text-brand-600 dark:text-brand-400"
                                x-show="alreadyIn && myPosition > 0" x-cloak
                                x-text="$t('shelf.position', { count: myPosition })"></p>

                            <dl class="mt-5 space-y-2 border-t border-themed pt-4 text-sm">
                                <div class="flex items-baseline justify-between gap-3">
                                    <dt class="text-muted" x-text="$t('work.replacementValue')"></dt>
                                    <dd class="font-medium text-heading" x-text="$money(work.replacementValue)"></dd>
                                </div>
                                <p class="text-xs text-muted" x-text="$t('work.replacementHint')"></p>
                            </dl>
                        </div>
                    </div>

                    {{-- ---- Ficha ---- --}}
                    <div class="min-w-0">
                        <h1 class="text-2xl font-bold text-heading sm:text-title-sm" x-text="work.title"></h1>
                        <p class="mt-1 text-base text-muted" x-text="work.subtitle"></p>
                        <p class="mt-3 text-sm font-medium text-body" x-text="work.authors.join(' · ')"></p>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <template x-for="subject in subjects" :key="subject.id">
                                <a :href="'/acervo?assunto=' + subject.slug"
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium transition hover:opacity-80"
                                    :style="'background-color: ' + subject.color + '1f; color: ' + subject.color">
                                    <x-ui.icon-dyn expr="subject.icon"
                                        :names="['book-open', 'clock', 'activity', 'cpu', 'palette', 'sparkles', 'shield', 'graduation', 'star', 'heart']"
                                        :size="13" />
                                    <span x-text="subject.name"></span>
                                </a>
                            </template>
                        </div>

                        <section class="mt-8">
                            <h2 class="text-base font-semibold text-heading" x-text="$t('work.synopsis')"></h2>
                            <p class="mt-2 text-sm leading-relaxed text-body" x-text="work.synopsis"></p>
                        </section>

                        <dl class="mt-8 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-themed pt-6 sm:grid-cols-3">
                            <template x-for="fact in facts" :key="fact.label">
                                <div>
                                    <dt class="text-xs tracking-wide text-muted uppercase" x-text="fact.label"></dt>
                                    <dd class="mt-1 text-sm font-medium text-heading" x-text="fact.value"></dd>
                                </div>
                            </template>
                        </dl>

                        {{-- ---- Exemplares: a disponibilidade é a soma disto ---- --}}
                        <section class="mt-10">
                            <h2 class="text-base font-semibold text-heading" x-text="$t('work.copies')"></h2>
                            <p class="mt-1 text-sm text-muted" x-text="$t('work.copiesDesc')"></p>

                            <div class="mt-4 space-y-2">
                                <template x-for="copy in workCopies" :key="copy.id">
                                    <x-lb.copy-row copy="copy" />
                                </template>
                            </div>
                        </section>

                        {{-- ---- Fila ---- --}}
                        <section class="mt-10" x-show="queueLength > 0" x-cloak>
                            <h2 class="text-base font-semibold text-heading" x-text="$t('holds.title')"></h2>
                            <p class="mt-1 text-sm text-muted"
                                x-text="$t('how.holdDesc', { days: $store.library.rules.holdValidDays })"></p>
                            <div class="surface-card mt-4 rounded-xl border px-4">
                                <x-lb.hold-queue holds="workHolds" />
                            </div>
                        </section>
                    </div>
                </div>

                {{-- ---- Relacionadas ---- --}}
                <section class="mt-14 border-t border-themed pt-10" x-show="related.length > 0" x-cloak>
                    <h2 class="mb-5 text-xl font-bold text-heading" x-text="$t('work.related')"></h2>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                        <template x-for="item in related" :key="item.id">
                            <x-lb.work-card work="item" view="'grid'" />
                        </template>
                    </div>
                </section>

                <p class="mt-10 text-xs text-muted" x-text="$t('work.acquiredAt') + ' ' + $date(work.addedAt)"></p>
            </div>
        </template>
    </div>

    @push('scripts')
        <script>
            function workPage(slug) {
                return {
                    slug,

                    get work() {
                        return $q.workBySlug($store.library.works, this.slug) || null;
                    },
                    get info() {
                        // Disponibilidade derivada dos exemplares, nunca de um campo.
                        return this.work
                            ? $q.availabilityOf($store.library.copies, $store.library.loans, this.work.id)
                            : { total: 0, available: 0, onLoan: 0, maintenance: 0, lost: 0 };
                    },
                    get workCopies() {
                        return this.work ? $q.copiesOfWork($store.library.copies, this.work.id) : [];
                    },
                    get workHolds() {
                        return this.work ? $store.library.holds.filter((h) => h.workId === this.work.id) : [];
                    },
                    get queueLength() {
                        return this.work ? $q.holdQueue($store.library.holds, this.work.id).length : 0;
                    },
                    get related() {
                        return this.work ? $q.relatedWorks($store.library.works, this.work, 6) : [];
                    },
                    get subjects() {
                        if (!this.work) return [];
                        return this.work.subjectIds
                            .map((id) => $q.subjectById($store.library.subjects, id))
                            .filter(Boolean);
                    },
                    get waiting() {
                        return this.work ? $q.waitingCount($store.library.holds, this.work.id) : 0;
                    },
                    get myPosition() {
                        return this.work
                            ? $q.positionOf($store.library.holds, this.work.id, window.VISITOR_READER_ID)
                            : 0;
                    },
                    get alreadyIn() {
                        return this.workHolds.some(
                            (h) =>
                                h.readerId === window.VISITOR_READER_ID &&
                                (h.status === 'fila' || h.status === 'disponivel')
                        );
                    },
                    get facts() {
                        const w = this.work;
                        if (!w) return [];
                        return [
                            { label: $t('work.isbn'), value: w.isbn },
                            { label: $t('work.publisher'), value: w.publisher },
                            { label: $t('work.year'), value: String(w.year) },
                            { label: $t('work.edition'), value: w.edition },
                            { label: $t('work.language'), value: w.language },
                            { label: $t('work.pages'), value: $number(w.pages) },
                        ];
                    },

                    reserve() {
                        if (!this.work) return;
                        const hold = $store.library.createHold(this.work.id, window.VISITOR_READER_ID, $store.clock.now);
                        if (!hold) {
                            $store.ui.notifyWarning($t('work.reserved'));
                            return;
                        }
                        $store.ui.notifySuccess(
                            hold.status === 'disponivel' ? $t('work.reserveReady') : $t('work.reserveDone')
                        );
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
