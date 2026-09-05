<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" x-data="catalogPage()">
        <header class="mb-6">
            <h1 class="text-2xl font-bold text-heading sm:text-title-sm" x-text="$t('catalog.title')"></h1>
            <p class="mt-1 text-sm text-muted" x-text="$t('catalog.subtitle')"></p>
        </header>

        <x-ui.filter-bar search="filters.term" searchPlaceholder="$t('catalog.placeholder')">
            <x-ui.filter-select model="filters.subjectId" change="page = 1">
                <option value="" x-text="$t('catalog.anySubject')"></option>
                <template x-for="subject in $store.library.subjects" :key="subject.id">
                    <option :value="String(subject.id)" x-text="subject.name"></option>
                </template>
            </x-ui.filter-select>

            <x-ui.filter-select model="filters.language" change="page = 1">
                <option value="" x-text="$t('catalog.anyLanguage')"></option>
                <template x-for="code in languages" :key="code">
                    <option :value="code" x-text="code"></option>
                </template>
            </x-ui.filter-select>

            <x-ui.filter-select model="filters.year" change="page = 1">
                <option value="" x-text="$t('catalog.anyYear')"></option>
                <option value="2020-2026">2020 — 2026</option>
                <option value="2013-2019">2013 — 2019</option>
                <option value="2005-2012">2005 — 2012</option>
            </x-ui.filter-select>

            <x-ui.filter-select model="filters.sort" label="$t('common.sortBy')" change="page = 1">
                <template x-for="sort in sorts" :key="sort">
                    <option :value="sort" x-text="$t('catalog.sort.' + sort)"></option>
                </template>
            </x-ui.filter-select>

            <label class="flex cursor-pointer items-center gap-2 text-sm text-body">
                <input type="checkbox" x-model="filters.onlyAvailable" @change="page = 1"
                    class="h-4 w-4 rounded border-themed accent-brand-500" />
                <span x-text="$t('catalog.onlyAvailable')"></span>
            </label>

            <x-slot:action>
                <div class="flex items-center gap-2">
                    <div class="inline-flex overflow-hidden rounded-lg border border-themed">
                        <button type="button" @click="$store.ui.setCatalogView('grid')" :aria-label="$t('common.grid')"
                            class="flex h-9 w-9 items-center justify-center transition"
                            :class="$store.ui.catalogView === 'grid' ? 'bg-brand-500 text-white' : 'text-muted hover:text-heading'">
                            <x-icon name="grid" :size="16" />
                        </button>
                        <button type="button" @click="$store.ui.setCatalogView('list')" :aria-label="$t('common.list')"
                            class="flex h-9 w-9 items-center justify-center transition"
                            :class="$store.ui.catalogView === 'list' ? 'bg-brand-500 text-white' : 'text-muted hover:text-heading'">
                            <x-icon name="list" :size="16" />
                        </button>
                    </div>
                    <button type="button" x-show="hasFilters" x-cloak @click="clear()"
                        class="h-9 rounded-lg border border-themed px-3 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                        x-text="$t('common.clearFilters')"></button>
                </div>
            </x-slot:action>
        </x-ui.filter-bar>

        <p class="mb-4 text-sm text-muted" x-text="$t('catalog.found', { count: results.length })"></p>

        <template x-if="pageItems.length === 0">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="book" title="$t('catalog.empty')" description="$t('catalog.emptyDesc')">
                    <button type="button" @click="clear()"
                        class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-brand-600"
                        x-text="$t('common.clearFilters')"></button>
                </x-ui.empty-state>
            </div>
        </template>

        <template x-if="pageItems.length > 0">
            <div>
                <div :class="$store.ui.catalogView === 'grid'
                        ? 'grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6'
                        : 'grid gap-3'">
                    <template x-for="work in pageItems" :key="work.id">
                        <x-lb.work-card work="work" view="$store.ui.catalogView" />
                    </template>
                </div>

                <div class="mt-10">
                    <x-ui.pagination page="page" totalPages="totalPages" change="page = $event" />
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
        <script>
            function catalogPage() {
                // A URL manda: /acervo?q=...&assunto=...&ordem=...
                const params = new URLSearchParams(window.location.search);
                const subjectSlug = params.get('assunto');

                return {
                    page: 1,
                    pageSize: 12,
                    sorts: ['recent', 'title', 'author', 'year', 'popular'],
                    filters: {
                        term: params.get('q') || '',
                        subjectId: '',
                        language: '',
                        year: '',
                        onlyAvailable: false,
                        sort: params.get('ordem') || 'recent',
                    },

                    init() {
                        if (subjectSlug) {
                            const subject = $q.subjectBySlug($store.library.subjects, subjectSlug);
                            if (subject) this.filters.subjectId = String(subject.id);
                        }
                        // Digitar na busca sempre volta para a primeira página.
                        this.$watch('filters.term', () => {
                            this.page = 1;
                        });
                    },

                    get languages() {
                        return [...new Set($store.library.works.map((w) => w.language))].sort();
                    },
                    get results() {
                        return $q.filterWorks($store.library.works, $store.library.copies, $store.library.loans, {
                            term: this.filters.term,
                            subjectId: this.filters.subjectId ? Number(this.filters.subjectId) : null,
                            language: this.filters.language,
                            year: this.filters.year,
                            onlyAvailable: this.filters.onlyAvailable,
                            sort: this.filters.sort,
                        });
                    },
                    get totalPages() {
                        return Math.max(1, Math.ceil(this.results.length / this.pageSize));
                    },
                    get pageItems() {
                        return this.results.slice((this.page - 1) * this.pageSize, this.page * this.pageSize);
                    },
                    get hasFilters() {
                        const f = this.filters;
                        return Boolean(f.term || f.subjectId || f.language || f.year || f.onlyAvailable);
                    },
                    clear() {
                        this.filters = { term: '', subjectId: '', language: '', year: '', onlyAvailable: false, sort: 'recent' };
                        this.page = 1;
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
