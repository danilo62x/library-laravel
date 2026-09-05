<x-layout.app :pageTitle="$pageTitle ?? null">
    @php
        $crumbs = [
            ['expr' => "\$t('appNav.dashboard')", 'href' => url('/app')],
            ['expr' => "\$t('readers.title')"],
        ];
    @endphp
    <div x-data="readersPage()">
        <x-app.page-header title="$t('readers.title')" subtitle="$t('readers.subtitle')"
            :crumbs="$crumbs">
            <x-slot:action>
                <button type="button" @click="openNew()"
                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="user-plus" :size="17" />
                    <span x-text="$t('readers.new')"></span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <x-ui.filter-bar search="term" searchPlaceholder="$t('circulation.readerPlaceholder')">
            <x-ui.filter-select model="profile" change="page = 1">
                <option value="" x-text="$t('readers.anyProfile')"></option>
                <template x-for="p in profiles" :key="p">
                    <option :value="p" x-text="$t('profile.' + p)"></option>
                </template>
            </x-ui.filter-select>

            <label class="flex cursor-pointer items-center gap-2 text-sm text-body">
                <input type="checkbox" x-model="onlySuspended" @change="page = 1"
                    class="h-4 w-4 rounded border-themed accent-brand-500" />
                <span x-text="$t('readers.onlySuspended')"></span>
            </label>
        </x-ui.filter-bar>

        <div class="surface-card overflow-hidden rounded-2xl border">
            <template x-if="rows.length === 0">
                <x-ui.empty-state icon="users" title="$t('common.noResults')" />
            </template>

            <div class="overflow-x-auto" x-show="rows.length > 0" x-cloak>
                <table class="w-full min-w-[820px] text-sm">
                    <thead>
                        <tr class="border-b border-themed text-left text-xs tracking-wide text-muted uppercase">
                            <th class="px-5 py-3 font-medium" x-text="$t('readers.colName')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('readers.colProfile')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('readers.colRegistration')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('readers.colInHand')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('readers.colDebt')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('readers.colStatus')"></th>
                            <th class="px-5 py-3 text-right font-medium" x-text="$t('common.actions')"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[color:var(--tx-border)]">
                        <template x-for="row in rows" :key="row.reader.id">
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-5 py-3">
                                    <button type="button" @click="detailId = row.reader.id" class="flex items-center gap-3 text-left">
                                        <x-ui.avatar src="row.reader.avatar" name="row.reader.name" size="sm" />
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-heading" x-text="row.reader.name"></span>
                                            <span class="block truncate text-xs text-muted" x-text="row.reader.email"></span>
                                        </span>
                                    </button>
                                </td>
                                <td class="px-5 py-3">
                                    <x-lb.status-pill kind="profile" value="row.reader.profile" size="sm" />
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-body" x-text="row.reader.registration"></td>
                                <td class="px-5 py-3 tabular-nums text-body"
                                    x-text="$t('readers.inHandOf', { items: row.inHand, max: row.max })"></td>
                                <td class="px-5 py-3 tabular-nums"
                                    :class="row.debt > 0 ? 'font-medium text-error-600 dark:text-error-500' : 'text-body'"
                                    x-text="$money(row.debt)"></td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                                        :class="row.reader.active
                                            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                                            : 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'">
                                        <span class="h-1.5 w-1.5 rounded-full"
                                            :class="row.reader.active ? 'bg-success-500' : 'bg-error-500'"></span>
                                        <span x-text="row.reader.active ? $t('readers.active') : $t('readers.suspended')"></span>
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" @click="openEdit(row.reader)" :title="$t('common.edit')"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-gray-100 hover:text-heading dark:hover:bg-gray-800">
                                            <x-icon name="edit" :size="16" />
                                        </button>
                                        <button type="button" @click="$store.library.toggleReaderActive(row.reader.id)"
                                            :title="row.reader.active ? $t('readers.suspend') : $t('readers.reactivate')"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-gray-100 hover:text-heading dark:hover:bg-gray-800">
                                            <x-ui.icon-dyn expr="row.reader.active ? 'ban' : 'user-check'"
                                                :names="['ban', 'user-check']" :size="16" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6">
            <x-ui.pagination page="page" totalPages="totalPages" change="page = $event" />
        </div>

        {{-- ---- Ficha do leitor ---- --}}
        <x-ui.drawer open="detail !== null" close="detailId = null" title="$t('readers.detailTitle')"
            subtitle="detail ? detail.reader.name : ''">
            <template x-if="detail">
                <div class="space-y-6">
                    <div class="flex items-center gap-3">
                        <x-ui.avatar src="detail.reader.avatar" name="detail.reader.name" size="lg" />
                        <div class="min-w-0">
                            <p class="truncate text-base font-semibold text-heading" x-text="detail.reader.name"></p>
                            <p class="truncate text-sm text-muted" x-text="detail.reader.email"></p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                <x-lb.status-pill kind="profile" value="detail.reader.profile" size="sm" />
                                <span class="font-mono text-xs text-muted" x-text="detail.reader.registration"></span>
                            </div>
                        </div>
                    </div>

                    <dl class="grid grid-cols-2 gap-4 rounded-xl border border-themed p-4 text-sm">
                        <div>
                            <dt class="text-xs tracking-wide text-muted uppercase" x-text="$t('readers.colInHand')"></dt>
                            <dd class="mt-1 font-medium text-heading"
                                x-text="$t('readers.inHandOf', { items: detail.loans.length, max: detail.max })"></dd>
                        </div>
                        <div>
                            <dt class="text-xs tracking-wide text-muted uppercase" x-text="$t('readers.colDebt')"></dt>
                            <dd class="mt-1 font-medium"
                                :class="detail.debt > 0 ? 'text-error-600 dark:text-error-500' : 'text-heading'"
                                x-text="$money(detail.debt)"></dd>
                        </div>
                    </dl>

                    <section>
                        <h3 class="mb-3 text-sm font-semibold text-heading" x-text="$t('readers.loansOf')"></h3>
                        <template x-if="detail.loans.length === 0">
                            <p class="text-sm text-muted" x-text="$t('circulation.noActiveLoans')"></p>
                        </template>
                        <ul class="space-y-2" x-show="detail.loans.length > 0" x-cloak>
                            <template x-for="row in detail.loans" :key="row.loan.id">
                                <li class="flex items-center gap-3 rounded-lg border border-themed px-3 py-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-heading" x-text="row.title"></p>
                                        <p class="truncate font-mono text-xs text-muted" x-text="row.tombo"></p>
                                    </div>
                                    <x-lb.due-badge loan="row.loan" size="sm" />
                                </li>
                            </template>
                        </ul>
                    </section>

                    <section>
                        <h3 class="mb-3 text-sm font-semibold text-heading" x-text="$t('readers.holdsOf')"></h3>
                        <template x-if="detail.holds.length === 0">
                            <p class="text-sm text-muted" x-text="$t('shelf.holdsEmpty')"></p>
                        </template>
                        <ul class="space-y-2" x-show="detail.holds.length > 0" x-cloak>
                            <template x-for="row in detail.holds" :key="row.hold.id">
                                <li class="flex items-center gap-3 rounded-lg border border-themed px-3 py-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-heading" x-text="row.title"></p>
                                        <p class="truncate text-xs text-muted"
                                            x-text="$t('holds.createdAt') + ' ' + $date(row.hold.createdAt)"></p>
                                    </div>
                                    <x-lb.status-pill kind="hold" value="row.hold.status" size="sm" />
                                </li>
                            </template>
                        </ul>
                    </section>
                </div>
            </template>
        </x-ui.drawer>

        {{-- ---- Formulário ---- --}}
        <x-ui.modal open="modalOpen" close="modalOpen = false" size="lg"
            title="editingId ? $t('readers.edit') : $t('readers.new')">
            <form @submit.prevent="submit()" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('readers.fields.name')"></label>
                        <input x-model="form.name" required class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('readers.fields.email')"></label>
                        <input type="email" x-model="form.email" required class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('readers.fields.document')"></label>
                        <input x-model="form.document" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('readers.fields.registration')"></label>
                        <input x-model="form.registration" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('readers.fields.profile')"></label>
                        <select x-model="form.profile" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body">
                            <template x-for="p in profiles" :key="p">
                                <option :value="p"
                                    x-text="$t('profile.' + p) + ' — ' + $t('common.daysCount', { count: $store.library.rules.term[p].days })"></option>
                            </template>
                        </select>
                        <p class="text-xs text-muted" x-text="$t('how.termsDesc')"></p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-themed pt-4">
                    <button type="button" @click="modalOpen = false"
                        class="h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                        x-text="$t('common.cancel')"></button>
                    <button type="submit"
                        class="h-10 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
                        x-text="$t('common.save')"></button>
                </div>
            </form>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            function readersPage() {
                const blank = () => ({ name: '', email: '', document: '', profile: 'comunidade', registration: '' });

                return {
                    term: '',
                    profile: '',
                    onlySuspended: false,
                    page: 1,
                    pageSize: 12,
                    profiles: ['aluno', 'professor', 'comunidade'],
                    detailId: null,
                    editingId: null,
                    modalOpen: false,
                    form: blank(),

                    init() {
                        this.$watch('term', () => {
                            this.page = 1;
                        });
                    },

                    get now() {
                        return $store.clock.now;
                    },
                    get filtered() {
                        const q = this.term.trim().toLowerCase();
                        return $store.library.readers.filter((reader) => {
                            if (this.profile && reader.profile !== this.profile) return false;
                            if (this.onlySuspended && reader.active) return false;
                            if (!q) return true;
                            return (
                                reader.name.toLowerCase().includes(q) ||
                                reader.email.toLowerCase().includes(q) ||
                                reader.registration.toLowerCase().includes(q)
                            );
                        });
                    },
                    get totalPages() {
                        return Math.max(1, Math.ceil(this.filtered.length / this.pageSize));
                    },
                    get rows() {
                        const lib = $store.library;
                        const now = this.now;
                        return this.filtered
                            .slice((this.page - 1) * this.pageSize, this.page * this.pageSize)
                            .map((reader) => ({
                                reader,
                                inHand: $q.activeLoansOfReader(lib.loans, reader.id).length,
                                max: lib.rules.term[reader.profile].maxItems,
                                // O débito é a soma das multas em aberto, refeita agora.
                                debt: lib.debtOf(reader.id, now),
                            }));
                    },
                    get detail() {
                        if (this.detailId === null) return null;
                        const lib = $store.library;
                        const reader = $q.readerById(lib.readers, this.detailId);
                        if (!reader) return null;
                        const now = this.now;
                        return {
                            reader,
                            max: lib.rules.term[reader.profile].maxItems,
                            debt: lib.debtOf(reader.id, now),
                            loans: $q.activeLoansOfReader(lib.loans, reader.id).map((loan) => {
                                const copy = $q.copyById(lib.copies, loan.copyId);
                                const work = copy ? $q.workById(lib.works, copy.workId) : undefined;
                                return { loan, tombo: copy ? copy.tombo : '', title: work ? work.title : '—' };
                            }),
                            holds: $q
                                .holdsOfReader(lib.holds, reader.id)
                                .filter((h) => h.status === 'fila' || h.status === 'disponivel')
                                .map((hold) => {
                                    const work = $q.workById(lib.works, hold.workId);
                                    return { hold, title: work ? work.title : '—' };
                                }),
                        };
                    },

                    openNew() {
                        this.editingId = null;
                        this.form = blank();
                        this.modalOpen = true;
                    },
                    openEdit(reader) {
                        this.editingId = reader.id;
                        this.form = {
                            name: reader.name,
                            email: reader.email,
                            document: reader.document,
                            profile: reader.profile,
                            registration: reader.registration,
                        };
                        this.modalOpen = true;
                    },
                    submit() {
                        $store.library.saveReader({ id: this.editingId ?? undefined, ...this.form });
                        this.modalOpen = false;
                        $store.ui.notifySuccess($t('readers.saved'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
