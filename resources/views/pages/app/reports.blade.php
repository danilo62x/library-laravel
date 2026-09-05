<x-layout.app :pageTitle="$pageTitle ?? null">
    @php
        $crumbs = [
            ['expr' => "\$t('appNav.dashboard')", 'href' => url('/app')],
            ['expr' => "\$t('reports.title')"],
        ];
    @endphp
    <div x-data="reportsPage()">
        <x-app.page-header title="$t('reports.title')" subtitle="$t('reports.subtitle')"
            :crumbs="$crumbs" />

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-lb.kpi-card label="$t('reports.totalLoans')" value="$number($store.library.loans.length)" icon="book-open" accent="brand" />
            <x-lb.kpi-card label="$t('reports.returnRate')" value="$percent(onTimeRate)" icon="check-circle" accent="success" />
            <x-lb.kpi-card label="$t('reports.averageDelay')" value="$t('common.daysCount', { count: delay })"
                icon="clock" accent="warning" hint="$t('reports.averageDelayDesc')" />
            <x-lb.kpi-card label="$t('home.stats.copies')" value="$number($store.library.copies.length)" icon="layers" accent="info" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            {{-- ---- Por mês ---- --}}
            <section class="surface-card rounded-2xl border p-5">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-heading" x-text="$t('reports.byMonth')"></h2>
                    <p class="mt-0.5 text-sm text-muted" x-text="$t('reports.byMonthDesc')"></p>
                </div>
                <div class="min-w-0" x-ref="monthChart"></div>
            </section>

            {{-- ---- Por perfil ---- --}}
            <section class="surface-card rounded-2xl border p-5">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-heading" x-text="$t('reports.byProfile')"></h2>
                    <p class="mt-0.5 text-sm text-muted" x-text="$t('how.termsDesc')"></p>
                </div>
                <div class="min-w-0" x-ref="profileChart"></div>
            </section>
        </div>

        {{-- ---- Por assunto ---- --}}
        <section class="surface-card mt-6 rounded-2xl border p-5">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-heading" x-text="$t('reports.bySubject')"></h2>
                <p class="mt-0.5 text-sm text-muted" x-text="$t('reports.bySubjectDesc')"></p>
            </div>
            <div class="min-w-0" x-ref="subjectChart"></div>
        </section>

        {{-- ---- Acervo parado ---- --}}
        <section class="surface-card mt-6 rounded-2xl border">
            <div class="border-b border-themed p-5">
                <h2 class="text-base font-semibold text-heading" x-text="$t('reports.idle')"></h2>
                <p class="mt-0.5 text-sm text-muted" x-text="$t('reports.idleDesc')"></p>
            </div>

            <template x-if="idle.length === 0">
                <x-ui.empty-state icon="check-circle" title="$t('reports.idleEmpty')" />
            </template>

            <div class="overflow-x-auto" x-show="idle.length > 0" x-cloak>
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr class="border-b border-themed text-left text-xs tracking-wide text-muted uppercase">
                            <th class="px-5 py-3 font-medium" x-text="$t('common.work')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('common.subject')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('reports.idleColLast')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('reports.idleColDays')"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[color:var(--tx-border)]">
                        <template x-for="row in idle" :key="row.work.id">
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-5 py-3">
                                    <a :href="'/app/obra/' + row.work.id"
                                        class="block max-w-sm truncate font-medium text-heading hover:text-brand-600 dark:hover:text-brand-400"
                                        x-text="row.work.title"></a>
                                    <span class="block max-w-sm truncate text-xs text-muted" x-text="row.work.authors.join(', ')"></span>
                                </td>
                                <td class="px-5 py-3">
                                    <template x-if="row.subject">
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium"
                                            :style="'background-color: ' + row.subject.color + '1f; color: ' + row.subject.color"
                                            x-text="row.subject.name"></span>
                                    </template>
                                </td>
                                <td class="px-5 py-3 text-body"
                                    x-text="row.lastLoanAt ? $date(row.lastLoanAt) : $t('common.never')"></td>
                                <td class="px-5 py-3 font-medium tabular-nums text-warning-700 dark:text-warning-500"
                                    x-text="$t('common.daysCount', { count: row.idleDays })"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            function reportsPage() {
                return {
                    profiles: ['aluno', 'professor', 'comunidade'],
                    charts: { month: null, profile: null, subject: null },

                    get now() {
                        return $store.clock.now;
                    },
                    get byMonth() {
                        return $q.circulationByMonth($store.library.loans, 12, this.now);
                    },
                    get bySubject() {
                        const lib = $store.library;
                        return $q.circulationBySubject(lib.loans, lib.copies, lib.works, lib.subjects);
                    },
                    get byProfile() {
                        return $q.circulationByProfile($store.library.loans, $store.library.readers);
                    },
                    get delay() {
                        return $q.averageDelay($store.library.loans, this.now);
                    },
                    get onTimeRate() {
                        const loans = $store.library.loans;
                        const returned = loans.filter((l) => l.returnedAt !== null);
                        if (!returned.length) return 0;
                        return returned.filter((l) => $q.lateDaysOf(l, this.now) === 0).length / returned.length;
                    },
                    get idle() {
                        const lib = $store.library;
                        return $q.idleWorks(lib.works, lib.loans, lib.copies, 90, this.now, 10).map((row) => ({
                            ...row,
                            subject: $q.subjectById(lib.subjects, row.work.subjectIds[0]),
                        }));
                    },

                    base() {
                        const dark = $store.ui.darkMode;
                        return {
                            dark,
                            fg: dark ? '#98a2b3' : '#667085',
                            grid: dark ? '#1f2937' : '#e4e7ec',
                        };
                    },
                    monthOptions() {
                        const b = this.base();
                        const data = this.byMonth;
                        return {
                            chart: { type: 'bar', height: 280, fontFamily: 'Outfit, sans-serif', foreColor: b.fg, toolbar: { show: false } },
                            colors: ['#7a5af8'],
                            grid: { borderColor: b.grid, strokeDashArray: 4 },
                            tooltip: { theme: b.dark ? 'dark' : 'light' },
                            dataLabels: { enabled: false },
                            plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                            xaxis: { categories: data.map((p) => $monthLabel(p.label)) },
                            series: [{ name: $t('dashboard.loansSeries'), data: data.map((p) => p.loans) }],
                        };
                    },
                    profileOptions() {
                        const b = this.base();
                        return {
                            chart: { type: 'donut', height: 280, fontFamily: 'Outfit, sans-serif', foreColor: b.fg },
                            colors: ['#7a5af8', '#0ba5ec', '#98a2b3'],
                            labels: this.profiles.map((p) => $t('profile.' + p)),
                            legend: { position: 'bottom', labels: { colors: b.fg } },
                            tooltip: { theme: b.dark ? 'dark' : 'light' },
                            series: this.profiles.map((p) => this.byProfile[p]),
                        };
                    },
                    subjectOptions() {
                        const b = this.base();
                        const data = this.bySubject;
                        return {
                            chart: { type: 'bar', height: 320, fontFamily: 'Outfit, sans-serif', foreColor: b.fg, toolbar: { show: false } },
                            colors: data.map((row) => row.subject.color),
                            grid: { borderColor: b.grid, strokeDashArray: 4 },
                            tooltip: { theme: b.dark ? 'dark' : 'light' },
                            dataLabels: { enabled: false },
                            plotOptions: { bar: { horizontal: true, borderRadius: 4, distributed: true } },
                            legend: { show: false },
                            xaxis: { categories: data.map((row) => row.subject.name) },
                            series: [{ name: $t('dashboard.loansSeries'), data: data.map((row) => row.count) }],
                        };
                    },

                    init() {
                        this.$nextTick(() => this.renderAll());
                        Alpine.effect(() => {
                            $store.library.loans.length;
                            $store.ui.darkMode;
                            $store.ui.lang;
                            this.$nextTick(() => this.renderAll());
                        });
                    },
                    renderAll() {
                        this.draw('month', this.$refs.monthChart, this.monthOptions());
                        this.draw('profile', this.$refs.profileChart, this.profileOptions());
                        this.draw('subject', this.$refs.subjectChart, this.subjectOptions());
                    },
                    draw(key, el, options) {
                        if (!el) return;
                        if (this.charts[key]) {
                            this.charts[key].destroy();
                            this.charts[key] = null;
                        }
                        this.charts[key] = new ApexCharts(el, options);
                        this.charts[key].render();
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
