<x-layout.app :pageTitle="$pageTitle ?? null">
    @php
        $crumbs = [
            ['expr' => "\$t('appNav.dashboard')", 'href' => url('/app')],
            ['expr' => "\$t('fines.title')"],
        ];
        $tabs = [
            ['label' => "\$t('fines.tabOpen') + ' (' + countOf('aberta') + ')'", 'icon' => 'banknote'],
            ['label' => "\$t('fines.tabPaid') + ' (' + countOf('paga') + ')'", 'icon' => 'check-circle'],
            ['label' => "\$t('fines.tabWaived') + ' (' + countOf('isenta') + ')'", 'icon' => 'shield-check'],
        ];
    @endphp
    <div x-data="finesPage()">
        <x-app.page-header title="$t('fines.title')" subtitle="$t('fines.subtitle')"
            :crumbs="$crumbs">
            <x-slot:action>
                <div class="rounded-xl border border-themed px-4 py-2 text-right">
                    <p class="text-xs text-muted" x-text="$t('fines.total')"></p>
                    <p class="text-lg font-bold tabular-nums text-error-600 dark:text-error-500" x-text="$money(total)"></p>
                </div>
            </x-slot:action>
        </x-app.page-header>

        <div class="surface-card rounded-2xl border p-5">
            <x-ui.tabs model="tab" :tabs="$tabs" />

            <div class="mt-6">
                <template x-if="visible.length === 0">
                    <x-ui.empty-state icon="banknote" title="$t('fines.empty')" />
                </template>

                <div class="overflow-x-auto" x-show="visible.length > 0" x-cloak>
                    <table class="w-full min-w-[760px] text-sm">
                        <thead>
                            <tr class="border-b border-themed text-left text-xs tracking-wide text-muted uppercase">
                                <th class="py-3 pr-4 font-medium" x-text="$t('fines.colReader')"></th>
                                <th class="py-3 pr-4 font-medium" x-text="$t('fines.colWork')"></th>
                                <th class="py-3 pr-4 font-medium" x-text="$t('due.dueAt')"></th>
                                <th class="py-3 pr-4 font-medium" x-text="$t('fines.colLate')"></th>
                                <th class="py-3 pr-4 font-medium" x-text="$t('fines.colAmount')"></th>
                                <th class="py-3 pr-4 font-medium" x-text="$t('fines.colStatus')"></th>
                                <th class="py-3 text-right font-medium" x-text="$t('common.actions')"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[color:var(--tx-border)]">
                            <template x-for="row in visible" :key="row.fine.id">
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="py-3 pr-4">
                                        <button type="button" @click="detailId = row.fine.id" class="flex items-center gap-3 text-left">
                                            <x-ui.avatar src="row.reader.avatar" name="row.reader.name" size="sm" />
                                            <span class="min-w-0">
                                                <span class="block truncate font-medium text-heading" x-text="row.reader.name"></span>
                                                <span class="block truncate text-xs text-muted" x-text="$t('profile.' + row.reader.profile)"></span>
                                            </span>
                                        </button>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <span class="block max-w-xs truncate text-body" x-text="row.work.title"></span>
                                        <span class="block font-mono text-[11px] text-muted" x-text="row.copy.tombo"></span>
                                    </td>
                                    <td class="py-3 pr-4 text-body" x-text="$date(row.loan.dueAt)"></td>
                                    <td class="py-3 pr-4 tabular-nums text-body"
                                        x-text="$t('common.daysCount', { count: row.breakdown.lateDays })"></td>
                                    <td class="py-3 pr-4">
                                        <span class="font-semibold tabular-nums"
                                            :class="row.breakdown.amount > 0 ? 'text-error-600 dark:text-error-500' : 'text-success-600'"
                                            x-text="$money(row.breakdown.amount)"></span>
                                        <span x-show="row.breakdown.capApplied" x-cloak
                                            class="ml-1.5 rounded-full bg-warning-50 px-1.5 py-0.5 text-[10px] font-medium text-warning-700 dark:bg-warning-500/15 dark:text-warning-500"
                                            x-text="$t('fines.memo.cap')"></span>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <x-lb.status-pill kind="fine" value="row.fine.status" size="sm" />
                                    </td>
                                    <td class="py-3">
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button" @click="detailId = row.fine.id" :title="$t('fines.memoTitle')"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-gray-100 hover:text-heading dark:hover:bg-gray-800">
                                                <x-icon name="calculator" :size="16" />
                                            </button>
                                            <template x-if="row.fine.status === 'aberta'">
                                                <span class="contents">
                                                    <button type="button" @click="settle(row.fine)"
                                                        class="flex h-8 items-center gap-1.5 rounded-lg border border-themed px-2.5 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                                        <x-icon name="check" :size="14" />
                                                        <span x-text="$t('fines.settle')"></span>
                                                    </button>
                                                    <button type="button" @click="waiveId = row.fine.id; reason = ''"
                                                        class="flex h-8 items-center rounded-lg border border-themed px-2.5 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                                                        x-text="$t('fines.waive')"></button>
                                                </span>
                                            </template>
                                            <template x-if="row.fine.status !== 'aberta'">
                                                <button type="button" @click="reopen(row.fine)"
                                                    class="flex h-8 items-center rounded-lg border border-themed px-2.5 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                                                    x-text="$t('fines.reopen')"></button>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ---- Memória do cálculo ---- --}}
        <x-ui.drawer open="detail !== null" close="detailId = null" title="$t('fines.memoTitle')"
            subtitle="detail ? detail.work.title : ''">
            <template x-if="detail">
                <div class="space-y-5">
                    <div class="flex items-center gap-3">
                        <x-ui.avatar src="detail.reader.avatar" name="detail.reader.name" size="md" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-heading" x-text="detail.reader.name"></p>
                            <p class="truncate text-xs text-muted"
                                x-text="detail.copy.tombo + ' · ' + $t('due.dueAt') + ' ' + $date(detail.loan.dueAt)"></p>
                        </div>
                        <x-lb.status-pill kind="fine" value="detail.fine.status" size="sm" />
                    </div>

                    <x-lb.fine-memo breakdown="detail.breakdown" growing="detail.loan.returnedAt === null" />

                    <template x-if="detail.fine.waivedReason">
                        <div class="rounded-xl border border-themed p-4">
                            <p class="text-xs tracking-wide text-muted uppercase" x-text="$t('fines.waiveReason')"></p>
                            <p class="mt-1 text-sm text-body" x-text="detail.fine.waivedReason"></p>
                        </div>
                    </template>

                    <template x-if="detail.fine.settledAt">
                        <p class="text-xs text-muted"
                            x-text="$t('fineStatus.paga') + ' · ' + $date(detail.fine.settledAt)"></p>
                    </template>
                </div>
            </template>
        </x-ui.drawer>

        {{-- ---- Isenção ---- --}}
        <x-ui.modal open="waiveId !== null" close="waiveId = null" title="$t('fines.waive')"
            subtitle="$t('fines.waiveReasonHint')">
            <div class="space-y-4">
                <div class="space-y-1.5">
                    <label for="reason" class="block text-sm font-medium text-heading" x-text="$t('fines.waiveReason')"></label>
                    <textarea id="reason" rows="3" x-model="reason"
                        class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body"></textarea>
                </div>
                <div class="flex justify-end gap-2 border-t border-themed pt-4">
                    <button type="button" @click="waiveId = null"
                        class="h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                        x-text="$t('common.cancel')"></button>
                    <button type="button" @click="confirmWaive()"
                        class="h-10 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
                        x-text="$t('common.confirm')"></button>
                </div>
            </div>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            function finesPage() {
                return {
                    tab: 0,
                    detailId: null,
                    waiveId: null,
                    reason: '',
                    tabStatus: ['aberta', 'paga', 'isenta'],

                    // O valor da multa depende da data consultada: um "agora" só
                    // para a tela toda.
                    get now() {
                        return $store.clock.now;
                    },
                    get rows() {
                        const lib = $store.library;
                        return $q.fineRows(lib.fines, lib.loans, lib.copies, lib.works, lib.readers, lib.rules, this.now);
                    },
                    get total() {
                        const lib = $store.library;
                        return $q.openFineTotal(lib.fines, lib.loans, lib.copies, lib.works, lib.readers, lib.rules, this.now);
                    },
                    countOf(status) {
                        return this.rows.filter((r) => r.fine.status === status).length;
                    },
                    get visible() {
                        const status = this.tabStatus[this.tab];
                        return this.rows.filter((r) => r.fine.status === status).slice(0, 40);
                    },
                    get detail() {
                        if (this.detailId === null) return null;
                        return this.rows.find((r) => r.fine.id === this.detailId) || null;
                    },

                    settle(fine) {
                        $store.library.settleFine(fine.id, 'paga', this.now);
                        $store.ui.notifySuccess($t('fines.settled'));
                    },
                    reopen(fine) {
                        $store.library.settleFine(fine.id, 'aberta', this.now);
                        $store.ui.notifySuccess($t('fines.reopened'));
                    },
                    confirmWaive() {
                        if (this.waiveId === null) return;
                        $store.library.settleFine(this.waiveId, 'isenta', this.now, this.reason);
                        this.waiveId = null;
                        $store.ui.notifySuccess($t('fines.waived'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
