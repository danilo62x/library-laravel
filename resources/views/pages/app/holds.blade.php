<x-layout.app :pageTitle="$pageTitle ?? null">
    @php
        $crumbs = [
            ['expr' => "\$t('appNav.dashboard')", 'href' => url('/app')],
            ['expr' => "\$t('holds.title')"],
        ];
    @endphp
    <div x-data="holdsPage()">
        <x-app.page-header title="$t('holds.title')" subtitle="$t('holds.subtitle')"
            :crumbs="$crumbs">
            <x-slot:action>
                <button type="button" @click="handleRefresh()"
                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="refresh-cw" :size="17" />
                    <span x-text="$t('holds.refresh')"></span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div x-show="ready.length > 0" x-cloak
            class="mb-5 flex flex-wrap items-center gap-3 rounded-xl border border-success-200 bg-success-50 p-4 text-sm text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-500">
            <x-icon name="bookmark" :size="18" />
            <span class="font-medium" x-text="$t('holds.readyBanner', { count: ready.length })"></span>
            <span x-show="expiredNow > 0" x-cloak
                class="rounded-full bg-warning-100 px-2.5 py-1 text-xs font-medium text-warning-700 dark:bg-warning-500/20 dark:text-warning-500"
                x-text="$t('holds.expiredToday') + ' · ' + expiredNow"></span>
        </div>

        <x-ui.filter-bar search="term" searchPlaceholder="$t('catalog.placeholder')">
            <x-ui.filter-select model="status">
                <option value="" x-text="$t('holds.anyStatus')"></option>
                <template x-for="s in statuses" :key="s">
                    <option :value="s" x-text="$t('holdStatus.' + s)"></option>
                </template>
            </x-ui.filter-select>
        </x-ui.filter-bar>

        <template x-if="groups.length === 0">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="bookmark" title="$t('holds.empty')" description="$t('holds.emptyDesc')" />
            </div>
        </template>

        <div class="space-y-5" x-show="groups.length > 0" x-cloak>
            <template x-for="group in groups" :key="group.work.id">
                <section class="surface-card rounded-2xl border">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-themed p-5">
                        <div class="min-w-0">
                            <a :href="'/app/obra/' + group.work.id"
                                class="truncate text-base font-semibold text-heading hover:text-brand-600 dark:hover:text-brand-400"
                                x-text="$t('holds.queueOf', { title: group.work.title })"></a>
                            <p class="truncate text-xs text-muted" x-text="group.work.authors.join(', ')"></p>
                        </div>
                        <x-lb.availability-pill info="group.info" size="sm" />
                    </div>

                    <div class="px-5">
                        <x-lb.hold-queue holds="group.holds" :showClosed="true">
                            <x-slot:actions>
                                <template x-if="hold.status === 'disponivel' || hold.status === 'fila'">
                                    <div class="flex items-center gap-1">
                                        <button type="button" x-show="hold.status === 'disponivel'" x-cloak
                                            @click="pickUp(hold)"
                                            class="flex h-8 items-center gap-1.5 rounded-lg border border-themed px-2.5 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                            <x-icon name="check" :size="14" />
                                            <span x-text="$t('holds.pickUp')"></span>
                                        </button>
                                        <button type="button" @click="cancel(hold)" :title="$t('holds.cancel')"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-error-50 hover:text-error-500 dark:hover:bg-error-500/10">
                                            <x-icon name="x" :size="16" />
                                        </button>
                                    </div>
                                </template>
                            </x-slot:actions>
                        </x-lb.hold-queue>
                    </div>
                </section>
            </template>
        </div>

        <p class="mt-5 text-xs text-muted" x-text="$t('how.holdDesc', { days: $store.library.rules.holdValidDays })"></p>
    </div>

    @push('scripts')
        <script>
            function holdsPage() {
                return {
                    term: '',
                    status: '',
                    statuses: ['fila', 'disponivel', 'retirada', 'expirada', 'cancelada'],

                    get now() {
                        return $store.clock.now;
                    },
                    get ready() {
                        return $store.library.holds.filter((h) => h.status === 'disponivel');
                    },
                    get expiredNow() {
                        return this.ready.filter((h) => $q.holdExpired(h, this.now)).length;
                    },
                    /**
                     * Uma fila por obra: agrupar aqui deixa a posição visível como
                     * o que ela é — um índice na ordem de chegada, não um número
                     * gravado na reserva.
                     */
                    get groups() {
                        const lib = $store.library;
                        const term = this.term.trim().toLowerCase();
                        const byWork = new Map();

                        for (const hold of lib.holds) {
                            if (this.status && hold.status !== this.status) continue;
                            const work = $q.workById(lib.works, hold.workId);
                            if (!work) continue;
                            if (term && !work.title.toLowerCase().includes(term)) continue;
                            byWork.set(hold.workId, [...(byWork.get(hold.workId) ?? []), hold]);
                        }

                        return [...byWork.entries()]
                            .map(([workId, holds]) => ({
                                work: $q.workById(lib.works, workId),
                                holds,
                                info: $q.availabilityOf(lib.copies, lib.loans, workId),
                            }))
                            .sort((a, b) => {
                                const open = (g) =>
                                    g.holds.filter((h) => h.status === 'fila' || h.status === 'disponivel').length;
                                return open(b) - open(a);
                            });
                    },

                    handleRefresh() {
                        // O `now` da página entra como parâmetro: a mesma passada,
                        // repetida com a mesma data, produz sempre a mesma fila.
                        const result = $store.library.refreshHolds(this.now);
                        if (result.expired.length || result.promoted) $store.ui.notifySuccess($t('holds.refreshDone'));
                        else $store.ui.notify($t('holds.refreshNothing'), 'info');
                    },
                    pickUp(hold) {
                        $store.library.pickUpHold(hold.id, this.now);
                        $store.ui.notifySuccess($t('holds.pickedUp'));
                    },
                    cancel(hold) {
                        $store.library.cancelHold(hold.id);
                        $store.ui.notifySuccess($t('holds.canceled'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
