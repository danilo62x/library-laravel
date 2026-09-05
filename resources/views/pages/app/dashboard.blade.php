<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="dashboardPage()">
        <x-app.page-header title="$t('dashboard.title')" subtitle="$t('dashboard.subtitle')">
            <x-slot:action>
                <a href="{{ url('/app/circulacao') }}"
                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="barcode" :size="17" />
                    <span x-text="$t('dashboard.goCirculation')"></span>
                </a>
            </x-slot:action>
        </x-app.page-header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-lb.kpi-card label="$t('dashboard.loansToday')" value="$number(kpis.loansToday)" icon="book-open" accent="brand">
                <x-slot:footer>
                    <span x-text="$t('dashboard.activeLoans') + ': ' + $number(kpis.activeLoans)"></span>
                </x-slot:footer>
            </x-lb.kpi-card>
            <x-lb.kpi-card label="$t('dashboard.returnsToday')" value="$number(kpis.returnsToday)" icon="undo" accent="success">
                <x-slot:footer>
                    <span x-text="$t('dashboard.readyHolds') + ': ' + $number(kpis.readyHolds)"></span>
                </x-slot:footer>
            </x-lb.kpi-card>
            <x-lb.kpi-card label="$t('dashboard.overdue')" value="$number(kpis.overdue)" icon="alert-circle" accent="error">
                <x-slot:footer>
                    <span x-text="$t('dashboard.usage') + ': ' + $percent(usage)"></span>
                </x-slot:footer>
            </x-lb.kpi-card>
            {{-- A multa em aberto é somada agora, empréstimo a empréstimo. --}}
            <x-lb.kpi-card label="$t('dashboard.openFines')" value="$money(kpis.openFines)" icon="banknote" accent="warning">
                <x-slot:footer>
                    <span x-text="$t('fines.memoDesc')"></span>
                </x-slot:footer>
            </x-lb.kpi-card>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            {{-- ---- Circulação por dia ---- --}}
            <section class="surface-card rounded-2xl border p-5 xl:col-span-2">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-heading" x-text="$t('dashboard.circulation')"></h2>
                    <p class="mt-0.5 text-sm text-muted" x-text="$t('dashboard.circulationDesc')"></p>
                </div>
                <div class="min-w-0" x-ref="chart"></div>
            </section>

            {{-- ---- Mais emprestadas ---- --}}
            <section class="surface-card rounded-2xl border p-5">
                <h2 class="mb-4 text-base font-semibold text-heading" x-text="$t('dashboard.topWorks')"></h2>
                <ul class="space-y-3">
                    <template x-for="(row, i) in top" :key="row.work.id">
                        <li class="flex items-center gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-xs font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400"
                                x-text="i + 1"></span>
                            <div class="min-w-0 flex-1">
                                <a :href="'/app/obra/' + row.work.id"
                                    class="block truncate text-sm font-medium text-heading hover:text-brand-600 dark:hover:text-brand-400"
                                    x-text="row.work.title"></a>
                                <p class="truncate text-xs text-muted" x-text="row.work.authors.join(', ')"></p>
                            </div>
                            <span class="shrink-0 text-sm font-semibold tabular-nums text-heading" x-text="$number(row.count)"></span>
                        </li>
                    </template>
                </ul>
            </section>
        </div>

        {{-- ---- Atrasos críticos ---- --}}
        <section class="surface-card mt-6 rounded-2xl border">
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-themed p-5">
                <div>
                    <h2 class="text-base font-semibold text-heading" x-text="$t('dashboard.criticalOverdue')"></h2>
                    <p class="mt-0.5 text-sm text-muted" x-text="$t('dashboard.criticalDesc')"></p>
                </div>
                <a href="{{ url('/app/multas') }}"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">
                    <span x-text="$t('appNav.fines')"></span>
                    <x-icon name="arrow-right" :size="16" />
                </a>
            </div>

            <template x-if="critical.length === 0">
                <x-ui.empty-state icon="check-circle" title="$t('dashboard.noOverdue')" />
            </template>

            <ul class="divide-y divide-[color:var(--tx-border)]" x-show="critical.length > 0" x-cloak>
                <template x-for="row in critical" :key="row.loan.id">
                    <li class="flex flex-wrap items-center gap-3 p-4 sm:px-5">
                        <x-ui.avatar src="row.reader.avatar" name="row.reader.name" size="sm" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-heading" x-text="row.work.title"></p>
                            <p class="truncate text-xs text-muted" x-text="row.caption"></p>
                        </div>
                        <span class="text-sm font-semibold tabular-nums text-error-600 dark:text-error-500"
                            x-text="$t('due.late', { count: row.late })"></span>
                        <x-lb.due-badge loan="row.loan" size="sm" />
                    </li>
                </template>
            </ul>
        </section>
    </div>

    @push('scripts')
        <script>
            function dashboardPage() {
                return {
                    days: 14,
                    chart: null,

                    // O "agora" da página inteira: um valor só, passado para
                    // todas as derivações.
                    get now() {
                        return $store.clock.now;
                    },
                    get kpis() {
                        const lib = $store.library;
                        return $q.dashboardKpis(
                            lib.loans, lib.copies, lib.works, lib.readers, lib.fines, lib.holds, lib.rules, this.now
                        );
                    },
                    get usage() {
                        return $q.collectionUsage($store.library.copies, $store.library.loans);
                    },
                    get series() {
                        return $q.circulationByDay($store.library.loans, this.days, this.now);
                    },
                    get top() {
                        const lib = $store.library;
                        return $q.mostBorrowed(lib.works, lib.loans, lib.copies, 5);
                    },
                    get critical() {
                        const lib = $store.library;
                        const now = this.now;
                        return $q
                            .overdueLoans(lib.loans, now)
                            .slice(0, 6)
                            .map((loan) => {
                                const copy = $q.copyById(lib.copies, loan.copyId);
                                const work = copy ? $q.workById(lib.works, copy.workId) : undefined;
                                const reader = $q.readerById(lib.readers, loan.readerId);
                                if (!copy || !work || !reader) return null;
                                return {
                                    loan,
                                    work,
                                    reader,
                                    late: $q.lateDaysOf(loan, now),
                                    caption: reader.name + ' · ' + copy.tombo + ' · ' + $t('due.dueAt') + ' ' + $date(loan.dueAt),
                                };
                            })
                            .filter(Boolean);
                    },

                    chartOptions() {
                        const dark = $store.ui.darkMode;
                        const fg = dark ? '#98a2b3' : '#667085';
                        const grid = dark ? '#1f2937' : '#e4e7ec';
                        const series = this.series;
                        return {
                            chart: { type: 'area', height: 300, fontFamily: 'Outfit, sans-serif', foreColor: fg, toolbar: { show: false }, zoom: { enabled: false } },
                            colors: ['#7a5af8', '#12b76a'],
                            grid: { borderColor: grid, strokeDashArray: 4 },
                            tooltip: { theme: dark ? 'dark' : 'light' },
                            legend: { position: 'top', horizontalAlign: 'right', labels: { colors: fg } },
                            dataLabels: { enabled: false },
                            stroke: { curve: 'smooth', width: 2 },
                            fill: { type: 'gradient', gradient: { opacityFrom: 0.3, opacityTo: 0 } },
                            xaxis: {
                                categories: series.map((p) => lbFormat.dayMonth(p.date)),
                                labels: { rotate: 0, hideOverlappingLabels: true },
                                tickAmount: 6,
                                axisBorder: { show: false },
                                tooltip: { enabled: false },
                            },
                            yaxis: { labels: { formatter: (v) => String(Math.round(v)) } },
                            series: [
                                { name: $t('dashboard.loansSeries'), data: series.map((p) => p.loans) },
                                { name: $t('dashboard.returnsSeries'), data: series.map((p) => p.returns) },
                            ],
                        };
                    },
                    init() {
                        this.$nextTick(() => this.render());
                        // Refaz o gráfico quando muda a circulação, o tema ou o idioma.
                        Alpine.effect(() => {
                            $store.library.loans.length;
                            $store.ui.darkMode;
                            $store.ui.lang;
                            this.$nextTick(() => this.render());
                        });
                    },
                    render() {
                        const el = this.$refs.chart;
                        if (!el) return;
                        if (this.chart) {
                            this.chart.destroy();
                            this.chart = null;
                        }
                        this.chart = new ApexCharts(el, this.chartOptions());
                        this.chart.render();
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
