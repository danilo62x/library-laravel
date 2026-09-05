<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8" x-data="myShelfPage()">
        <header class="mb-8">
            <h1 class="text-2xl font-bold text-heading sm:text-title-sm" x-text="$t('shelf.title')"></h1>
            <p class="mt-1 text-sm text-muted" x-text="$t('shelf.subtitle')"></p>

            <template x-if="me">
                <div class="surface-card mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border p-4">
                    <x-lb.status-pill kind="profile" value="me.profile" />
                    <p class="text-sm text-body" x-text="$t('shelf.profileRule', {
                            profile: $t('profile.' + me.profile),
                            days: term.days,
                            items: term.maxItems,
                            renewals: term.maxRenewals,
                        })"></p>
                </div>
            </template>
        </header>

        <div class="grid gap-8 lg:grid-cols-[1fr_340px]">
            <div class="min-w-0 space-y-10">
                {{-- ---- Empréstimos ativos ---- --}}
                <section>
                    <h2 class="mb-4 flex items-center gap-2 text-base font-semibold text-heading">
                        <x-icon name="book" :size="18" class="text-brand-500" />
                        <span x-text="$t('shelf.activeLoans')"></span>
                        <span class="text-sm font-normal text-muted" x-text="'(' + active.length + ')'"></span>
                    </h2>

                    <template x-if="active.length === 0">
                        <div class="surface-card rounded-2xl border">
                            <x-ui.empty-state icon="book" title="$t('shelf.activeEmpty')" description="$t('shelf.activeEmptyDesc')">
                                <a href="{{ url('/acervo') }}"
                                    class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-brand-600"
                                    x-text="$t('nav.catalog')"></a>
                            </x-ui.empty-state>
                        </div>
                    </template>

                    <div class="space-y-3" x-show="active.length > 0" x-cloak>
                        <template x-for="row in active" :key="row.loan.id">
                            <x-lb.loan-row loan="row.loan" copy="row.copy" work="row.work">
                                <x-slot:extra>
                                    <template x-if="row.note">
                                        <p class="flex items-center gap-1.5 text-xs"
                                            :class="row.noteTone === 'warning' ? 'text-warning-600 dark:text-warning-500' : 'text-muted'">
                                            <template x-if="row.noteTone === 'warning'">
                                                <span class="contents"><x-icon name="alert-circle" :size="13" /></span>
                                            </template>
                                            <span x-text="row.note"></span>
                                        </p>
                                    </template>
                                </x-slot:extra>
                                <x-slot:actions>
                                    <button type="button" @click="handleRenew(row.loan.id)" :disabled="!row.check.ok"
                                        class="flex h-9 items-center gap-1.5 rounded-lg border border-themed px-3 text-sm font-medium text-body transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:hover:bg-gray-800">
                                        <x-icon name="undo" :size="15" />
                                        <span x-text="$t('shelf.renew')"></span>
                                    </button>
                                </x-slot:actions>
                            </x-lb.loan-row>
                        </template>
                    </div>
                </section>

                {{-- ---- Reservas ---- --}}
                <section>
                    <h2 class="mb-4 flex items-center gap-2 text-base font-semibold text-heading">
                        <x-icon name="bookmark" :size="18" class="text-brand-500" />
                        <span x-text="$t('shelf.myHolds')"></span>
                        <span class="text-sm font-normal text-muted" x-text="'(' + openHolds.length + ')'"></span>
                    </h2>

                    <template x-if="openHolds.length === 0">
                        <p class="surface-card rounded-xl border px-4 py-8 text-center text-sm text-muted"
                            x-text="$t('shelf.holdsEmpty')"></p>
                    </template>

                    <div class="space-y-3" x-show="openHolds.length > 0" x-cloak>
                        <template x-for="row in openHolds" :key="row.hold.id">
                            <div class="surface-card flex items-center gap-4 rounded-xl border p-4">
                                <img :src="$img(row.work.coverSeed, 80, 120)" alt="" width="40" height="60" loading="lazy"
                                    class="h-15 w-10 shrink-0 rounded object-cover" />
                                <div class="min-w-0 flex-1">
                                    <a :href="'/obra/' + row.work.slug"
                                        class="truncate text-sm font-semibold text-heading hover:text-brand-600 dark:hover:text-brand-400"
                                        x-text="row.work.title"></a>
                                    <p class="mt-0.5 text-xs text-muted" x-text="row.caption"></p>
                                </div>
                                <x-lb.status-pill kind="hold" value="row.hold.status" size="sm" />
                                <button type="button" @click="cancelHold(row.hold.id)"
                                    class="flex h-9 items-center rounded-lg border border-themed px-3 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                                    x-text="$t('shelf.cancelHold')"></button>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- ---- Histórico ---- --}}
                <section>
                    <h2 class="mb-4 flex items-center gap-2 text-base font-semibold text-heading">
                        <x-icon name="clock" :size="18" class="text-brand-500" />
                        <span x-text="$t('shelf.history')"></span>
                    </h2>

                    <template x-if="history.length === 0">
                        <p class="surface-card rounded-xl border px-4 py-8 text-center text-sm text-muted"
                            x-text="$t('shelf.historyEmpty')"></p>
                    </template>

                    <div class="space-y-3" x-show="history.length > 0" x-cloak>
                        <template x-for="row in history" :key="row.loan.id">
                            <x-lb.loan-row loan="row.loan" copy="row.copy" work="row.work" />
                        </template>
                    </div>
                </section>
            </div>

            {{-- ---- Multas ---- --}}
            <aside class="space-y-4">
                <div class="surface-card rounded-2xl border p-5">
                    <h2 class="flex items-center gap-2 text-base font-semibold text-heading">
                        <x-icon name="banknote" :size="18" class="text-error-500" />
                        <span x-text="$t('shelf.openFines')"></span>
                    </h2>

                    <div class="mt-3 flex items-baseline justify-between gap-3 rounded-xl bg-gray-50 px-4 py-3 dark:bg-gray-900/50">
                        <span class="text-sm text-muted" x-text="$t('shelf.debt')"></span>
                        <span class="text-xl font-bold tabular-nums"
                            :class="debt > 0 ? 'text-error-600 dark:text-error-500' : 'text-success-600'"
                            x-text="$money(debt)"></span>
                    </div>

                    <template x-if="myFines.length === 0">
                        <p class="mt-4 text-center text-sm text-muted" x-text="$t('shelf.finesEmpty')"></p>
                    </template>

                    <div class="mt-4 space-y-4" x-show="myFines.length > 0" x-cloak>
                        <template x-for="row in myFines" :key="row.fine.id">
                            <div class="rounded-xl border border-themed p-4">
                                <p class="truncate text-sm font-semibold text-heading" x-text="row.title"></p>
                                <p class="mt-0.5 mb-3 text-xs text-muted"
                                    x-text="$t('due.dueAt') + ' ' + $date(row.loan.dueAt)"></p>
                                <x-lb.fine-memo breakdown="row.breakdown" growing="row.loan.returnedAt === null" :compact="true" />
                            </div>
                        </template>
                    </div>
                </div>

                <a href="{{ url('/como-funciona') }}"
                    class="surface-card flex items-center gap-3 rounded-2xl border p-4 transition hover:shadow-theme-md">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                        <x-icon name="help" :size="20" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-heading" x-text="$t('how.title')"></p>
                        <p class="truncate text-xs text-muted" x-text="$t('how.subtitle')"></p>
                    </div>
                </a>
            </aside>
        </div>
    </div>

    @push('scripts')
        <script>
            function myShelfPage() {
                return {
                    get me() {
                        return $q.readerById($store.library.readers, window.VISITOR_READER_ID) || null;
                    },
                    get term() {
                        const rules = $store.library.rules;
                        return this.me ? rules.term[this.me.profile] : rules.term.aluno;
                    },
                    get myLoans() {
                        return $q.loansOfReader($store.library.loans, window.VISITOR_READER_ID);
                    },
                    /** Empréstimos em mãos, já com a resposta da renovação por linha. */
                    get active() {
                        const lib = $store.library;
                        const now = $store.clock.now;
                        return this.myLoans
                            .filter((l) => l.returnedAt === null)
                            .map((loan) => {
                                const copy = $q.copyById(lib.copies, loan.copyId);
                                const work = copy ? $q.workById(lib.works, copy.workId) : undefined;
                                if (!copy || !work) return null;
                                const check = lib.renewCheck(loan.id, now);
                                let note = '';
                                let noteTone = 'muted';
                                if (!check.ok && check.reason === 'fila') {
                                    note = $t('circulation.renewRefusedQueue', { count: check.waiting ?? 0 });
                                    noteTone = 'warning';
                                } else if (!check.ok && check.reason === 'limite') {
                                    note = $t('circulation.renewRefusedLimit', { used: check.used, max: check.max });
                                } else if (loan.renewals > 0) {
                                    note = $t('common.renewalsCount', { count: loan.renewals });
                                }
                                return { loan, copy, work, check, note, noteTone };
                            })
                            .filter(Boolean);
                    },
                    get history() {
                        const lib = $store.library;
                        return this.myLoans
                            .filter((l) => l.returnedAt !== null)
                            .slice(0, 8)
                            .map((loan) => {
                                const copy = $q.copyById(lib.copies, loan.copyId);
                                const work = copy ? $q.workById(lib.works, copy.workId) : undefined;
                                return copy && work ? { loan, copy, work } : null;
                            })
                            .filter(Boolean);
                    },
                    get openHolds() {
                        const lib = $store.library;
                        const now = $store.clock.now;
                        return $q
                            .holdsOfReader(lib.holds, window.VISITOR_READER_ID)
                            .filter((h) => h.status === 'fila' || h.status === 'disponivel')
                            .map((hold) => {
                                const work = $q.workById(lib.works, hold.workId);
                                if (!work) return null;
                                const left = $q.holdDaysLeft(hold, now);
                                const caption =
                                    hold.status === 'disponivel' && hold.expiresAt
                                        ? $t('shelf.readyUntil', { date: $date(hold.expiresAt) }) +
                                          ' · ' +
                                          $t('shelf.expiresIn', { count: left })
                                        : $t('shelf.position', {
                                              count: $q.positionOf(lib.holds, hold.workId, window.VISITOR_READER_ID),
                                          });
                                return { hold, work, caption };
                            })
                            .filter(Boolean);
                    },
                    /** Multas em aberto do visitante, com a memória recalculada agora. */
                    get myFines() {
                        const lib = $store.library;
                        const now = $store.clock.now;
                        const mine = this.myLoans;
                        return lib.fines
                            .filter((f) => f.status === 'aberta' && mine.some((l) => l.id === f.loanId))
                            .map((fine) => {
                                const loan = mine.find((l) => l.id === fine.loanId);
                                const work = lib.workOfLoan(loan);
                                return {
                                    fine,
                                    loan,
                                    breakdown: lib.fineOf(fine.loanId, now),
                                    title: work ? work.title : '—',
                                };
                            });
                    },
                    get debt() {
                        return $store.library.debtOf(window.VISITOR_READER_ID, $store.clock.now);
                    },

                    handleRenew(loanId) {
                        const result = $store.library.renew(loanId, $store.clock.now);
                        if (result.ok && result.dueAt) {
                            $store.ui.notifySuccess($t('shelf.renewed', { date: $date(result.dueAt) }));
                            return;
                        }
                        if (result.reason === 'fila') {
                            $store.ui.notifyError($t('circulation.renewRefusedQueue', { count: result.waiting ?? 0 }));
                        } else if (result.reason === 'limite') {
                            $store.ui.notifyError($t('circulation.renewRefusedLimit', { used: result.used, max: result.max }));
                        } else {
                            $store.ui.notifyError($t('circulation.renewRefusedLate', { days: result.lateDays ?? 0 }));
                        }
                    },
                    cancelHold(holdId) {
                        $store.library.cancelHold(holdId);
                        $store.ui.notifySuccess($t('shelf.cancelDone'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
