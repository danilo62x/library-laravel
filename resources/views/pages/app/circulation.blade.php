<x-layout.app :pageTitle="$pageTitle ?? null">
    @php
        $crumbs = [
            ['expr' => "\$t('appNav.dashboard')", 'href' => url('/app')],
            ['expr' => "\$t('circulation.title')"],
        ];
        $tabs = [
            ['label' => "\$t('circulation.tabLend')", 'icon' => 'book-open'],
            ['label' => "\$t('circulation.tabReturn')", 'icon' => 'undo'],
            ['label' => "\$t('circulation.tabRenew')", 'icon' => 'refresh-cw'],
        ];
    @endphp
    <div x-data="circulationPage()">
        <x-app.page-header title="$t('circulation.title')" subtitle="$t('circulation.subtitle')"
            :crumbs="$crumbs" />

        <div class="surface-card rounded-2xl border p-5">
            <x-ui.tabs model="tab" :tabs="$tabs" />

            {{-- ================= Emprestar ================= --}}
            <div x-show="tab === 0" x-cloak class="mt-6 grid gap-6 lg:grid-cols-2">
                <div class="space-y-5">
                    <div>
                        <p class="mb-2 text-sm font-semibold text-heading" x-text="$t('circulation.pickReader')"></p>
                        <x-lb.reader-picker model="reader" />
                    </div>

                    <div>
                        <p class="mb-2 text-sm font-semibold text-heading" x-text="$t('circulation.pickCopy')"></p>
                        <x-lb.circulation-scanner suggest="freeCopies" read="lendCopy = copy; lendResult = null" />
                    </div>

                    <div x-show="lendCopy" x-cloak>
                        <p class="mb-2 text-xs tracking-wide text-muted uppercase" x-text="$t('circulation.selectedCopy')"></p>
                        <template x-if="lendCopy">
                            <div>
                                <x-lb.copy-row copy="lendCopy" />
                                <p class="mt-2 text-sm text-muted" x-text="lendCopyWork ? lendCopyWork.title : ''"></p>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="confirmLend()" :disabled="!reader || !lendCopy"
                        class="focus-ring flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-500 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-50">
                        <x-icon name="check" :size="17" />
                        <span x-text="$t('circulation.confirmLend')"></span>
                    </button>
                </div>

                <div class="space-y-4">
                    {{-- A regra de prazo aparece ANTES de confirmar: o balcão vê qual
                         perfil mandou no vencimento, não só a data resultante. --}}
                    <template x-if="reader && preview">
                        <div class="surface-card rounded-xl border p-5">
                            <p class="flex items-center gap-2 text-sm font-semibold text-heading">
                                <x-icon name="calendar" :size="16" class="text-brand-500" />
                                <span x-text="$t('circulation.ruleApplied')"></span>
                            </p>
                            <p class="mt-2 text-sm text-body" x-text="$t('circulation.ruleAppliedDesc', {
                                    profile: $t('profile.' + reader.profile),
                                    days: preview.days,
                                    date: $date(preview.dueAt),
                                })"></p>
                            <p x-show="preview.skippedSunday" x-cloak
                                class="mt-2 flex items-start gap-2 rounded-lg bg-warning-50 px-3 py-2 text-xs text-warning-700 dark:bg-warning-500/10 dark:text-warning-500">
                                <x-icon name="info" :size="14" class="mt-0.5" />
                                <span x-text="$t('circulation.ruleSunday')"></span>
                            </p>
                            <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-themed pt-3 text-sm">
                                <x-lb.status-pill kind="profile" value="reader.profile" size="sm" />
                                <span class="text-muted"
                                    x-text="$t('circulation.inHand', { items: inHand, max: preview.maxItems })"></span>
                            </div>
                        </div>
                    </template>

                    <template x-if="lendResult">
                        <div class="rounded-xl border p-4"
                            :class="lendResult.ok
                                ? 'border-success-200 bg-success-50 text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-500'
                                : 'border-error-200 bg-error-50 text-error-600 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-500'">
                            <p class="flex items-center gap-2 text-sm font-semibold">
                                <x-ui.icon-dyn expr="lendResult.ok ? 'check-circle' : 'alert-circle'"
                                    :names="['check-circle', 'alert-circle']" :size="17" />
                                <span x-text="lendResult.message"></span>
                            </p>
                            <p class="mt-2 text-sm" x-show="lendResult.ok && lendResult.sunday" x-cloak
                                x-text="$t('circulation.ruleSunday')"></p>
                        </div>
                    </template>
                </div>
            </div>

            {{-- ================= Devolver ================= --}}
            <div x-show="tab === 1" x-cloak class="mt-6 grid gap-6 lg:grid-cols-2">
                <div class="space-y-5">
                    <div>
                        <p class="mb-1 text-sm font-semibold text-heading" x-text="$t('circulation.returnTitle')"></p>
                        <p class="mb-3 text-sm text-muted" x-text="$t('circulation.returnDesc')"></p>
                        <x-lb.circulation-scanner suggest="outCopies" read="pickReturn(copy)" />
                    </div>

                    <template x-if="returnError">
                        <div class="rounded-xl border border-error-200 bg-error-50 p-4 text-error-600 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-500">
                            <p class="flex items-center gap-2 text-sm font-semibold">
                                <x-icon name="alert-circle" :size="17" />
                                <span x-text="returnError"></span>
                            </p>
                        </div>
                    </template>

                    <template x-if="returnLoan">
                        <div class="surface-card rounded-xl border p-5">
                            <p class="text-sm font-semibold text-heading" x-text="returnWork ? returnWork.title : ''"></p>
                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-muted">
                                <span class="font-mono" x-text="returnLoan.copy.tombo"></span>
                                <span>·</span>
                                <span x-text="returnHolder ? returnHolder.name : ''"></span>
                            </p>
                            <div class="mt-3 flex flex-wrap items-center gap-3">
                                <x-lb.due-badge loan="returnLoan.loan" size="sm" />
                                <span class="text-xs text-muted" x-text="$t('due.dueAt') + ' ' + $date(returnLoan.loan.dueAt)"></span>
                            </div>

                            {{-- A prévia da multa é a mesma conta da baixa, feita no `now` da página. --}}
                            <div class="mt-4" x-show="returnPreview.lateDays > 0" x-cloak>
                                <x-lb.fine-memo breakdown="returnPreview" growing="true" :compact="true" />
                            </div>

                            <button type="button" @click="confirmReturn()"
                                class="focus-ring mt-4 flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-500 text-sm font-medium text-white transition hover:bg-brand-600">
                                <x-icon name="undo" :size="17" />
                                <span x-text="$t('circulation.returnConfirm')"></span>
                            </button>
                        </div>
                    </template>
                </div>

                <div class="space-y-4">
                    <template x-if="returnDone">
                        <div class="space-y-4">
                            <div class="rounded-xl border border-success-200 bg-success-50 p-4 text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-500">
                                <p class="flex items-center gap-2 text-sm font-semibold">
                                    <x-icon name="check-circle" :size="17" />
                                    <span x-text="$t('circulation.returnDone')"></span>
                                </p>
                                <p class="mt-2 text-sm" x-text="returnDone.title"></p>
                            </div>

                            <template x-if="returnDone.fine.lateDays > 0">
                                <div>
                                    <x-lb.fine-memo breakdown="returnDone.fine" />
                                    <p class="mt-2 text-sm text-error-600 dark:text-error-500"
                                        x-text="$t('circulation.returnFine', { amount: $money(returnDone.fine.amount) })"></p>
                                </div>
                            </template>
                            <template x-if="returnDone.fine.lateDays === 0">
                                <div class="rounded-xl border border-blue-light-200 bg-blue-light-50 p-4 text-blue-light-700 dark:border-blue-light-500/30 dark:bg-blue-light-500/10 dark:text-blue-light-500">
                                    <p class="flex items-center gap-2 text-sm font-semibold">
                                        <x-icon name="check" :size="17" />
                                        <span x-text="$t('circulation.returnNoFine')"></span>
                                    </p>
                                </div>
                            </template>

                            {{-- A devolução move a fila: quem estava esperando é chamado,
                                 quem perdeu o prazo cede a vez. --}}
                            <template x-if="returnDone.promotedName">
                                <div class="rounded-xl border border-success-200 bg-success-50 p-4 text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-500">
                                    <p class="flex items-center gap-2 text-sm font-semibold">
                                        <x-icon name="bookmark" :size="17" />
                                        <span x-text="$t('circulation.returnPromoted', { name: returnDone.promotedName })"></span>
                                    </p>
                                </div>
                            </template>
                            <template x-if="returnDone.expired > 0">
                                <div class="rounded-xl border border-warning-200 bg-warning-50 p-4 text-warning-700 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-500">
                                    <p class="flex items-center gap-2 text-sm font-semibold">
                                        <x-icon name="clock" :size="17" />
                                        <span x-text="$t('circulation.returnExpired', { count: returnDone.expired })"></span>
                                    </p>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            {{-- ================= Renovar ================= --}}
            <div x-show="tab === 2" x-cloak class="mt-6 grid gap-6 lg:grid-cols-2">
                <div>
                    <p class="mb-1 text-sm font-semibold text-heading" x-text="$t('circulation.renewTitle')"></p>
                    <p class="mb-3 text-sm text-muted" x-text="$t('circulation.renewDesc')"></p>

                    <template x-if="openLoans.length === 0">
                        <x-ui.empty-state icon="book" title="$t('circulation.noActiveLoans')" />
                    </template>

                    <ul x-show="openLoans.length > 0" x-cloak
                        class="max-h-125 divide-y divide-[color:var(--tx-border)] overflow-y-auto rounded-xl border border-themed">
                        <template x-for="row in openLoans" :key="row.loan.id">
                            <li>
                                <button type="button" @click="renewLoanId = row.loan.id; renewResult = null"
                                    class="flex w-full items-center gap-3 px-4 py-3 text-left transition"
                                    :class="renewLoanId === row.loan.id ? 'bg-brand-25 dark:bg-brand-500/10' : 'hover:bg-gray-50 dark:hover:bg-gray-800'">
                                    <x-ui.avatar src="row.holder.avatar" name="row.holder.name" size="sm" />
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-heading" x-text="row.work.title"></p>
                                        <p class="truncate text-xs text-muted"
                                            x-text="row.holder.name + ' · ' + row.copy.tombo"></p>
                                    </div>
                                    <span x-show="row.waiting > 0" x-cloak
                                        class="shrink-0 rounded-full bg-warning-50 px-2 py-0.5 text-[11px] font-medium text-warning-700 dark:bg-warning-500/15 dark:text-warning-500"
                                        x-text="$t('work.waiting', { count: row.waiting })"></span>
                                    <x-lb.due-badge loan="row.loan" size="sm" />
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>

                <div class="space-y-4">
                    <template x-if="renewTarget">
                        <div class="surface-card rounded-xl border p-5">
                            <p class="text-sm font-semibold text-heading" x-text="renewTarget.work.title"></p>
                            <p class="mt-0.5 text-xs text-muted"
                                x-text="$t('circulation.loanOf', { name: renewTarget.holder.name })"></p>

                            <div class="mt-4">
                                <template x-if="renewCheck.ok">
                                    <div class="rounded-xl border border-success-200 bg-success-50 p-4 text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-500">
                                        <p class="flex items-center gap-2 text-sm font-semibold">
                                            <x-icon name="check-circle" :size="17" />
                                            <span x-text="$t('circulation.renewAllowed', { used: renewCheck.used, max: renewCheck.max })"></span>
                                        </p>
                                        <p class="mt-2 text-sm" x-text="$t('due.dueAt') + ': ' + $date(renewCheck.nextDueAt)"></p>
                                    </div>
                                </template>
                                <template x-if="!renewCheck.ok">
                                    <div class="rounded-xl border border-error-200 bg-error-50 p-4 text-error-600 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-500">
                                        <p class="flex items-center gap-2 text-sm font-semibold">
                                            <x-icon name="alert-circle" :size="17" />
                                            <span x-text="$t('circulation.renewRefused')"></span>
                                        </p>
                                        <p class="mt-2 text-sm" x-text="refusalText(renewCheck)"></p>
                                    </div>
                                </template>
                            </div>

                            <button type="button" @click="confirmRenew()" :disabled="!renewCheck.ok"
                                class="focus-ring mt-4 flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-500 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-50">
                                <x-icon name="undo" :size="17" />
                                <span x-text="$t('circulation.renewConfirm')"></span>
                            </button>
                        </div>
                    </template>

                    <template x-if="renewResult">
                        <div class="rounded-xl border p-4"
                            :class="renewResult.ok
                                ? 'border-success-200 bg-success-50 text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-500'
                                : 'border-error-200 bg-error-50 text-error-600 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-500'">
                            <p class="flex items-center gap-2 text-sm font-semibold">
                                <x-ui.icon-dyn expr="renewResult.ok ? 'check-circle' : 'alert-circle'"
                                    :names="['check-circle', 'alert-circle']" :size="17" />
                                <span x-text="renewResult.message"></span>
                            </p>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- A contagem sai da mesma derivação que a ficha pública usa. --}}
        <p class="mt-4 text-xs text-muted"
            x-text="$t('common.availableCount', { count: freeCopies.length }) + ' · ' + $t('availability.derived')"></p>
    </div>

    @push('scripts')
        <script>
            function circulationPage() {
                return {
                    tab: 0,

                    // Emprestar
                    reader: null,
                    lendCopy: null,
                    lendResult: null,

                    // Devolver
                    returnLoan: null,
                    returnError: '',
                    returnDone: null,

                    // Renovar
                    renewLoanId: null,
                    renewResult: null,

                    init() {
                        // Trocar de aba limpa os avisos da aba anterior.
                        this.$watch('tab', () => {
                            this.lendResult = null;
                            this.returnError = '';
                            this.renewResult = null;
                        });
                    },

                    // Um "agora" por leitura, compartilhado por prazo, multa e fila.
                    get now() {
                        return $store.clock.now;
                    },
                    get freeCopies() {
                        const lib = $store.library;
                        const busy = new Set($q.activeLoans(lib.loans).map((l) => l.copyId));
                        return lib.copies.filter((c) => c.state === 'acervo' && !busy.has(c.id));
                    },
                    get outCopies() {
                        const lib = $store.library;
                        const busy = new Set($q.activeLoans(lib.loans).map((l) => l.copyId));
                        return lib.copies.filter((c) => busy.has(c.id));
                    },

                    // ---- Emprestar ----
                    get preview() {
                        return this.reader
                            ? $q.dueDateFor(this.reader.profile, this.now, $store.library.rules)
                            : null;
                    },
                    get inHand() {
                        return this.reader
                            ? $q.activeLoansOfReader($store.library.loans, this.reader.id).length
                            : 0;
                    },
                    get lendCopyWork() {
                        return this.lendCopy ? $q.workById($store.library.works, this.lendCopy.workId) : null;
                    },
                    confirmLend() {
                        if (!this.reader || !this.lendCopy) return;
                        const result = $store.library.lend(this.lendCopy.id, this.reader.id, this.now, 'Balcão');

                        if (!result.ok) {
                            const message =
                                result.reason === 'limite-itens'
                                    ? $t('circulation.lendRefusedLimit', { inHand: result.inHand, max: result.maxItems })
                                    : result.reason === 'suspenso'
                                        ? $t('circulation.lendRefusedSuspended')
                                        : result.reason === 'exemplar-ocupado'
                                            ? $t('circulation.lendRefusedBusy')
                                            : result.reason === 'reservado'
                                                ? $t('circulation.lendRefusedHold', { name: result.holderName })
                                                : $t('circulation.lendRefusedNoCopy');
                            this.lendResult = { ok: false, message };
                            $store.ui.notifyError(message);
                            return;
                        }

                        const message = $t('circulation.lendDone', { date: $date(result.applied.dueAt) });
                        this.lendResult = { ok: true, message, sunday: result.applied.skippedSunday };
                        $store.ui.notifySuccess(message);
                        this.lendCopy = null;
                    },

                    // ---- Devolver ----
                    get returnWork() {
                        return this.returnLoan
                            ? $q.workById($store.library.works, this.returnLoan.copy.workId)
                            : null;
                    },
                    get returnHolder() {
                        return this.returnLoan
                            ? $q.readerById($store.library.readers, this.returnLoan.loan.readerId)
                            : null;
                    },
                    get returnPreview() {
                        return this.returnLoan
                            ? $store.library.fineOf(this.returnLoan.loan.id, this.now)
                            : { lateDays: 0, steps: [], amount: 0, capApplied: false };
                    },
                    pickReturn(copy) {
                        this.returnDone = null;
                        const loan = $q.activeLoanOfCopy($store.library.loans, copy.id);
                        if (!loan) {
                            this.returnError = $t('circulation.returnNoLoan', { tombo: copy.tombo });
                            this.returnLoan = null;
                            return;
                        }
                        this.returnError = '';
                        this.returnLoan = { loan, copy };
                    },
                    confirmReturn() {
                        if (!this.returnLoan) return;
                        const work = this.returnWork;
                        const result = $store.library.returnCopy(this.returnLoan.loan.id, this.now);
                        if (!result.ok || !result.fine) return;

                        const promoted = result.promoted
                            ? $q.readerById($store.library.readers, result.promoted.readerId)
                            : null;

                        this.returnDone = {
                            fine: result.fine,
                            promotedName: promoted ? promoted.name : null,
                            expired: result.expired ? result.expired.length : 0,
                            title: work ? work.title : '',
                        };
                        this.returnLoan = null;
                        $store.ui.notifySuccess($t('circulation.returnDone'));
                    },

                    // ---- Renovar ----
                    get openLoans() {
                        const lib = $store.library;
                        return $q
                            .activeLoans(lib.loans)
                            .slice()
                            .sort((a, b) => String(a.dueAt).localeCompare(String(b.dueAt)))
                            .slice(0, 40)
                            .map((loan) => {
                                const copy = $q.copyById(lib.copies, loan.copyId);
                                const work = copy ? $q.workById(lib.works, copy.workId) : undefined;
                                const holder = $q.readerById(lib.readers, loan.readerId);
                                if (!copy || !work || !holder) return null;
                                return { loan, copy, work, holder, waiting: $q.waitingCount(lib.holds, work.id) };
                            })
                            .filter(Boolean);
                    },
                    get renewTarget() {
                        if (this.renewLoanId === null) return null;
                        return this.openLoans.find((r) => r.loan.id === this.renewLoanId) || null;
                    },
                    get renewCheck() {
                        return this.renewLoanId !== null
                            ? $store.library.renewCheck(this.renewLoanId, this.now)
                            : { ok: false };
                    },
                    refusalText(check) {
                        if (check.reason === 'fila') return $t('circulation.renewRefusedQueue', { count: check.waiting ?? 0 });
                        if (check.reason === 'limite') return $t('circulation.renewRefusedLimit', { used: check.used, max: check.max });
                        return $t('circulation.renewRefusedLate', { days: check.lateDays ?? 0 });
                    },
                    confirmRenew() {
                        if (this.renewLoanId === null) return;
                        const result = $store.library.renew(this.renewLoanId, this.now);
                        if (result.ok && result.dueAt) {
                            const message = $t('circulation.renewDone', { date: $date(result.dueAt) });
                            this.renewResult = { ok: true, message };
                            $store.ui.notifySuccess(message);
                            return;
                        }
                        const message = this.refusalText(result);
                        this.renewResult = { ok: false, message };
                        $store.ui.notifyError(message);
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
