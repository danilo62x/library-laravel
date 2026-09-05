<x-layout.public :pageTitle="$pageTitle ?? null">
    <div x-data="homePage()">
        {{-- ---- Busca em destaque ---- --}}
        <section class="relative isolate overflow-hidden border-b border-themed">
            <div class="absolute inset-0">
                <img :src="$img('hero-biblioteca', 1600, 900)" alt="" class="h-full w-full object-cover" />
                <div class="absolute inset-0 bg-gray-900/80 backdrop-blur-sm"></div>
            </div>

            <div class="relative mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
                <div class="max-w-3xl">
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/90 backdrop-blur">
                        <x-icon name="library" :size="13" />
                        <span x-text="$t('home.hero.eyebrow')"></span>
                    </p>
                    <h1 class="mt-5 text-3xl font-bold text-white sm:text-title-md lg:text-title-lg"
                        x-text="$t('home.hero.title')"></h1>
                    <p class="mt-4 max-w-2xl text-base text-white/80" x-text="$t('home.hero.subtitle')"></p>

                    <form method="GET" action="{{ url('/acervo') }}" class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-gray-400">
                                <x-icon name="search" :size="20" />
                            </span>
                            <input name="q" x-model="term" :placeholder="$t('home.hero.placeholder')" :aria-label="$t('common.search')"
                                class="focus-ring h-13 w-full rounded-xl border border-white/20 bg-white/95 py-3.5 pr-4 pl-12 text-sm text-gray-900 placeholder:text-gray-500 dark:bg-gray-dark/95 dark:text-white" />
                        </div>
                        <button type="submit"
                            class="flex h-13 items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 py-3.5 text-sm font-medium text-white transition hover:bg-brand-600">
                            <x-icon name="search" :size="17" />
                            <span x-text="$t('home.hero.cta')"></span>
                        </button>
                    </form>

                    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-white/70">
                        <a href="{{ url('/acervo') }}" class="inline-flex items-center gap-1.5 hover:text-white">
                            <x-icon name="filter" :size="15" />
                            <span x-text="$t('home.hero.advanced')"></span>
                        </a>
                        <a href="{{ url('/como-funciona') }}" class="inline-flex items-center gap-1.5 hover:text-white">
                            <x-icon name="help" :size="15" />
                            <span x-text="$t('home.hero.secondary')"></span>
                        </a>
                    </div>
                </div>

                <dl class="mt-12 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <template x-for="stat in stats" :key="stat.label">
                        <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                            <dt class="flex items-center gap-2 text-xs text-white/70">
                                <x-ui.icon-dyn expr="stat.icon" :names="['book', 'layers', 'users', 'clock']" :size="15" />
                                <span x-text="stat.label"></span>
                            </dt>
                            <dd class="mt-2 text-2xl font-bold text-white" x-text="stat.value"></dd>
                        </div>
                    </template>
                </dl>
            </div>
        </section>

        {{-- ---- Novidades ---- --}}
        <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-heading sm:text-title-sm" x-text="$t('home.newArrivals')"></h2>
                    <p class="mt-1 text-sm text-muted" x-text="$t('home.newArrivalsDesc')"></p>
                </div>
                <a href="{{ url('/acervo?ordem=recent') }}"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">
                    <span x-text="$t('common.viewAll')"></span>
                    <x-icon name="arrow-right" :size="16" />
                </a>
            </div>

            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                <template x-for="work in arrivals" :key="work.id">
                    <x-lb.work-card work="work" view="'grid'" />
                </template>
            </div>
        </section>

        {{-- ---- Mais emprestados ---- --}}
        <section class="border-y border-themed bg-gray-50 py-14 dark:bg-gray-900/40">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-heading sm:text-title-sm" x-text="$t('home.mostBorrowed')"></h2>
                        <p class="mt-1 text-sm text-muted" x-text="$t('home.mostBorrowedDesc')"></p>
                    </div>
                    <a href="{{ url('/acervo?ordem=popular') }}"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">
                        <span x-text="$t('common.viewAll')"></span>
                        <x-icon name="arrow-right" :size="16" />
                    </a>
                </div>

                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <template x-for="row in popular" :key="row.work.id">
                        <x-lb.work-card work="row.work" view="'list'"
                            footer="$t('home.borrowedTimes', { count: row.count })" />
                    </template>
                </div>
            </div>
        </section>

        {{-- ---- Coleções ---- --}}
        <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="mb-6">
                <h2 class="text-xl font-bold text-heading sm:text-title-sm" x-text="$t('home.subjects')"></h2>
                <p class="mt-1 text-sm text-muted" x-text="$t('home.subjectsDesc')"></p>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                <template x-for="row in subjectRows" :key="row.subject.id">
                    <a :href="'/acervo?assunto=' + row.subject.slug"
                        class="surface-card group flex items-center gap-3 rounded-xl border p-4 transition hover:shadow-theme-md">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg"
                            :style="'background-color: ' + row.subject.color + '1f; color: ' + row.subject.color">
                            <x-ui.icon-dyn expr="row.subject.icon"
                                :names="['book-open', 'clock', 'activity', 'cpu', 'palette', 'sparkles', 'shield', 'graduation', 'star', 'heart']"
                                :size="20" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-heading group-hover:text-brand-600 dark:group-hover:text-brand-400"
                                x-text="row.subject.name"></p>
                            <p class="text-xs text-muted" x-text="$t('common.worksCount', { count: row.count })"></p>
                        </div>
                    </a>
                </template>
            </div>
        </section>

        {{-- ---- Horário e unidades ---- --}}
        <section class="border-t border-themed bg-gray-50 py-14 dark:bg-gray-900/40">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-heading sm:text-title-sm" x-text="$t('home.hours')"></h2>
                    <p class="mt-1 text-sm text-muted" x-text="$t('home.hoursDesc')"></p>
                </div>

                <div class="grid gap-5 md:grid-cols-3">
                    <template x-for="branch in $store.library.branches" :key="branch.id">
                        <article class="surface-card overflow-hidden rounded-2xl border">
                            <img :src="$img(branch.coverSeed, 640, 320)" alt="" loading="lazy" class="h-36 w-full object-cover" />
                            <div class="p-5">
                                <h3 class="text-base font-semibold text-heading" x-text="branch.name"></h3>
                                <p class="mt-1 flex items-start gap-1.5 text-sm text-muted">
                                    <x-icon name="map-pin" :size="15" class="mt-0.5" />
                                    <span x-text="branch.address"></span>
                                </p>
                                <dl class="mt-4 space-y-2 border-t border-themed pt-3 text-sm">
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-muted" x-text="$t('home.weekdays')"></dt>
                                        <dd class="font-medium text-heading" x-text="branch.weekdays"></dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-muted" x-text="$t('home.saturday')"></dt>
                                        <dd class="font-medium text-heading" x-text="branch.saturday"></dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-muted"><x-icon name="phone" :size="14" class="inline" /></dt>
                                        <dd class="font-medium text-heading" x-text="branch.phone"></dd>
                                    </div>
                                </dl>
                            </div>
                        </article>
                    </template>
                </div>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            function homePage() {
                return {
                    term: '',

                    get arrivals() {
                        return $q.newArrivals($store.library.works, 6);
                    },
                    get popular() {
                        return $q.mostBorrowed($store.library.works, $store.library.loans, $store.library.copies, 6);
                    },
                    get subjectRows() {
                        const works = $store.library.works;
                        return $store.library.subjects.map((subject) => ({
                            subject,
                            count: $q.worksOfSubject(works, subject.id).length,
                        }));
                    },
                    get stats() {
                        const lib = $store.library;
                        return [
                            { icon: 'book', label: $t('home.stats.works'), value: $number(lib.works.length) },
                            { icon: 'layers', label: $t('home.stats.copies'), value: $number(lib.copies.length) },
                            {
                                icon: 'users',
                                label: $t('home.stats.readers'),
                                value: $number(lib.readers.filter((r) => r.active).length),
                            },
                            {
                                icon: 'clock',
                                label: $t('home.stats.loans'),
                                value: $number($q.activeLoans(lib.loans).length),
                            },
                        ];
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
