<x-layout.app :pageTitle="$pageTitle ?? null">
    @php
        $crumbs = [
            ['expr' => "\$t('appNav.dashboard')", 'href' => url('/app')],
            ['expr' => "\$t('collection.title')", 'href' => url('/app/acervo')],
            ['expr' => 'work.title'],
        ];
        $tabs = [
            ['label' => "\$t('workAdmin.tabRecord')", 'icon' => 'file-text'],
            ['label' => "\$t('workAdmin.tabCopies') + ' (' + workCopies.length + ')'", 'icon' => 'layers'],
            ['label' => "\$t('workAdmin.tabHistory')", 'icon' => 'clock'],
        ];
    @endphp
    <div x-data="workAdminPage({{ (int) $workId }})">
        {{-- ---- Obra inexistente ---- --}}
        <template x-if="!work">
            <div>
                <x-app.page-header title="$t('workAdmin.notFound')" />
                <div class="surface-card rounded-2xl border">
                    <x-ui.empty-state icon="book" title="$t('workAdmin.notFound')">
                        <a href="{{ url('/app/acervo') }}"
                            class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-brand-600"
                            x-text="$t('collection.title')"></a>
                    </x-ui.empty-state>
                </div>
            </div>
        </template>

        <template x-if="work">
            <div>
                <x-app.page-header title="work.title" subtitle="work.authors.join(', ')"
                    :crumbs="$crumbs" />

                <div class="surface-card rounded-2xl border p-5">
                    <x-ui.tabs model="tab" :tabs="$tabs" />

                    {{-- ================= Ficha ================= --}}
                    <div x-show="tab === 0" x-cloak class="mt-6 grid gap-6 lg:grid-cols-[220px_1fr]">
                        <div>
                            <x-lb.work-cover work="work" size="md" />
                            <div class="mt-3">
                                <x-lb.availability-pill info="info" :detailed="true" />
                            </div>
                            <p class="mt-2 text-xs text-muted" x-text="$t('availability.derived')"></p>
                            <a :href="'/obra/' + work.slug"
                                class="mt-4 flex h-10 items-center justify-center gap-2 rounded-lg border border-themed text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                <x-icon name="external-link" :size="15" />
                                <span x-text="$t('appNav.viewSite')"></span>
                            </a>
                        </div>

                        <div class="min-w-0">
                            <h2 class="text-lg font-semibold text-heading" x-text="work.title"></h2>
                            <p class="text-sm text-muted" x-text="work.subtitle"></p>
                            <p class="mt-2 text-sm font-medium text-body" x-text="work.authors.join(' · ')"></p>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <template x-for="subject in subjects" :key="subject.id">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                                        :style="'background-color: ' + subject.color + '1f; color: ' + subject.color">
                                        <x-ui.icon-dyn expr="subject.icon"
                                            :names="['book-open', 'clock', 'activity', 'cpu', 'palette', 'sparkles', 'shield', 'graduation', 'star', 'heart']"
                                            :size="13" />
                                        <span x-text="subject.name"></span>
                                    </span>
                                </template>
                            </div>

                            <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-themed pt-5 sm:grid-cols-3">
                                <template x-for="fact in facts" :key="fact.label">
                                    <div>
                                        <dt class="text-xs tracking-wide text-muted uppercase" x-text="fact.label"></dt>
                                        <dd class="mt-1 text-sm font-medium text-heading" x-text="fact.value"></dd>
                                    </div>
                                </template>
                            </dl>

                            <div class="mt-6 border-t border-themed pt-5">
                                <p class="text-xs tracking-wide text-muted uppercase" x-text="$t('work.synopsis')"></p>
                                <p class="mt-2 text-sm leading-relaxed text-body" x-text="work.synopsis"></p>
                            </div>
                        </div>
                    </div>

                    {{-- ================= Exemplares ================= --}}
                    <div x-show="tab === 1" x-cloak class="mt-6">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <p class="text-sm text-muted" x-text="$t('work.copiesDesc')"></p>
                            <button type="button" @click="addCopy()"
                                class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                                <x-icon name="plus" :size="16" />
                                <span x-text="$t('workAdmin.addCopy')"></span>
                            </button>
                        </div>

                        <div class="space-y-2">
                            <template x-for="copy in workCopies" :key="copy.id">
                                <x-lb.copy-row copy="copy">
                                    <x-slot:actions>
                                        <div class="flex items-center gap-1">
                                            <button type="button" @click="openWriteOff(copy)" :title="$t('workAdmin.writeOff')"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-gray-100 hover:text-heading dark:hover:bg-gray-800">
                                                <x-icon name="wrench" :size="16" />
                                            </button>
                                            <button type="button" @click="removeCopy(copy)" :title="$t('common.remove')"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-error-50 hover:text-error-500 dark:hover:bg-error-500/10">
                                                <x-icon name="trash" :size="16" />
                                            </button>
                                        </div>
                                    </x-slot:actions>
                                </x-lb.copy-row>
                            </template>
                        </div>
                    </div>

                    {{-- ================= Histórico ================= --}}
                    <div x-show="tab === 2" x-cloak class="mt-6">
                        <template x-if="history.length === 0">
                            <x-ui.empty-state icon="clock" title="$t('workAdmin.historyEmpty')" />
                        </template>

                        <div class="overflow-x-auto" x-show="history.length > 0" x-cloak>
                            <table class="w-full min-w-[720px] text-sm">
                                <thead>
                                    <tr class="border-b border-themed text-left text-xs tracking-wide text-muted uppercase">
                                        <th class="py-3 pr-4 font-medium" x-text="$t('common.copy')"></th>
                                        <th class="py-3 pr-4 font-medium" x-text="$t('workAdmin.colReader')"></th>
                                        <th class="py-3 pr-4 font-medium" x-text="$t('workAdmin.colLent')"></th>
                                        <th class="py-3 pr-4 font-medium" x-text="$t('workAdmin.colDue')"></th>
                                        <th class="py-3 pr-4 font-medium" x-text="$t('workAdmin.colReturned')"></th>
                                        <th class="py-3 pr-4 font-medium" x-text="$t('common.status')"></th>
                                        <th class="py-3 font-medium" x-text="$t('workAdmin.colBy')"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[color:var(--tx-border)]">
                                    <template x-for="row in history" :key="row.loan.id">
                                        <tr>
                                            <td class="py-3 pr-4 font-mono text-xs text-body" x-text="row.tombo"></td>
                                            <td class="py-3 pr-4 text-body" x-text="row.readerName"></td>
                                            <td class="py-3 pr-4 text-body" x-text="$date(row.loan.lentAt)"></td>
                                            <td class="py-3 pr-4 text-body" x-text="$date(row.loan.dueAt)"></td>
                                            <td class="py-3 pr-4 text-body" x-text="row.loan.returnedAt ? $date(row.loan.returnedAt) : '—'"></td>
                                            <td class="py-3 pr-4">
                                                <x-lb.status-pill kind="loan" value="row.status" size="sm" />
                                            </td>
                                            <td class="py-3 text-xs text-muted" x-text="row.loan.lentBy"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- ---- Baixa do exemplar ---- --}}
        <x-ui.modal open="writeOff !== null" close="writeOff = null" title="$t('workAdmin.writeOffTitle')"
            subtitle="writeOff ? $t('workAdmin.writeOffDesc', { tombo: writeOff.tombo }) : ''">
            <div class="space-y-4">
                <div class="space-y-2">
                    <template x-for="state in states" :key="state">
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-3 transition"
                            :class="nextState === state ? 'border-brand-500 bg-brand-25 dark:bg-brand-500/10' : 'border-themed'">
                            <input type="radio" name="state" :value="state" x-model="nextState"
                                class="h-4 w-4 accent-brand-500" />
                            <x-lb.status-pill kind="copy" value="state" size="sm" />
                        </label>
                    </template>
                </div>

                <div class="space-y-1.5" x-show="nextState !== 'acervo'" x-cloak>
                    <label for="note" class="block text-sm font-medium text-heading" x-text="$t('workAdmin.noteLabel')"></label>
                    <textarea id="note" rows="2" x-model="note"
                        class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body"></textarea>
                </div>

                <div class="flex justify-end gap-2 border-t border-themed pt-4">
                    <button type="button" @click="writeOff = null"
                        class="h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                        x-text="$t('common.cancel')"></button>
                    <button type="button" @click="confirmWriteOff()"
                        class="h-10 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
                        x-text="$t('common.confirm')"></button>
                </div>
            </div>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            function workAdminPage(workId) {
                return {
                    workId,
                    tab: 0,
                    writeOff: null,
                    nextState: 'manutencao',
                    note: '',
                    states: ['acervo', 'manutencao', 'extraviado'],

                    get work() {
                        return $q.workById($store.library.works, this.workId) || null;
                    },
                    get info() {
                        return this.work
                            ? $q.availabilityOf($store.library.copies, $store.library.loans, this.work.id)
                            : { total: 0, available: 0, onLoan: 0, maintenance: 0, lost: 0 };
                    },
                    get workCopies() {
                        return this.work ? $q.copiesOfWork($store.library.copies, this.work.id) : [];
                    },
                    get subjects() {
                        if (!this.work) return [];
                        return this.work.subjectIds
                            .map((id) => $q.subjectById($store.library.subjects, id))
                            .filter(Boolean);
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
                            { label: $t('work.replacementValue'), value: $money(w.replacementValue) },
                            { label: $t('work.acquiredAt'), value: $date(w.addedAt) },
                            { label: $t('common.copy'), value: $number(this.info.total) },
                        ];
                    },
                    get history() {
                        const lib = $store.library;
                        if (!this.work) return [];
                        const now = $store.clock.now;
                        return $q
                            .loansOfWork(lib.loans, lib.copies, this.work.id)
                            .slice(0, 30)
                            .map((loan) => {
                                const copy = $q.copyById(lib.copies, loan.copyId);
                                const reader = $q.readerById(lib.readers, loan.readerId);
                                return {
                                    loan,
                                    tombo: copy ? copy.tombo : '—',
                                    readerName: reader ? reader.name : '—',
                                    status: $q.loanStatus(loan, now),
                                };
                            });
                    },

                    addCopy() {
                        if (!this.work) return;
                        const created = $store.library.saveCopy({
                            workId: this.work.id,
                            shelf: this.workCopies[0]?.shelf ?? '',
                            state: 'acervo',
                        });
                        $store.ui.notifySuccess($t('workAdmin.copySaved') + ' — ' + created.tombo);
                    },
                    removeCopy(copy) {
                        $store.library.removeCopy(copy.id);
                        $store.ui.notifySuccess($t('workAdmin.copyRemoved'));
                    },
                    openWriteOff(copy) {
                        this.writeOff = copy;
                        this.nextState = copy.state === 'acervo' ? 'manutencao' : 'acervo';
                        this.note = copy.note ?? '';
                    },
                    confirmWriteOff() {
                        if (!this.writeOff) return;
                        $store.library.setCopyState(
                            this.writeOff.id,
                            this.nextState,
                            this.nextState === 'acervo' ? '' : this.note
                        );
                        this.writeOff = null;
                        this.note = '';
                        $store.ui.notifySuccess($t('workAdmin.stateChanged'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
