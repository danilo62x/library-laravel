<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8" x-data="howPage()">
        <header class="mb-10 text-center">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                <x-icon name="help" :size="24" />
            </span>
            <h1 class="mt-5 text-2xl font-bold text-heading sm:text-title-sm" x-text="$t('how.title')"></h1>
            <p class="mx-auto mt-2 max-w-2xl text-sm text-muted" x-text="$t('how.subtitle')"></p>
        </header>

        {{-- ---- Prazo por perfil ---- --}}
        <section class="surface-card rounded-2xl border p-6">
            <h2 class="text-lg font-semibold text-heading" x-text="$t('how.termsTitle')"></h2>
            <p class="mt-1 text-sm text-muted" x-text="$t('how.termsDesc')"></p>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[420px] text-sm">
                    <thead>
                        <tr class="border-b border-themed text-left text-xs tracking-wide text-muted uppercase">
                            <th class="py-2 pr-4 font-medium" x-text="$t('how.profileCol')"></th>
                            <th class="py-2 pr-4 font-medium" x-text="$t('how.daysCol')"></th>
                            <th class="py-2 pr-4 font-medium" x-text="$t('how.itemsCol')"></th>
                            <th class="py-2 font-medium" x-text="$t('how.renewalsCol')"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[color:var(--tx-border)]">
                        <template x-for="profile in profiles" :key="profile">
                            <tr>
                                <td class="py-3 pr-4 font-medium text-heading" x-text="$t('profile.' + profile)"></td>
                                <td class="py-3 pr-4 text-body"
                                    x-text="$t('common.daysCount', { count: rules.term[profile].days })"></td>
                                <td class="py-3 pr-4 text-body" x-text="rules.term[profile].maxItems"></td>
                                <td class="py-3 text-body" x-text="rules.term[profile].maxRenewals"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- ---- Renovação ---- --}}
        <section class="surface-card mt-6 rounded-2xl border p-6">
            <h2 class="text-lg font-semibold text-heading" x-text="$t('how.renewTitle')"></h2>
            <p class="mt-1 text-sm text-muted" x-text="$t('how.renewDesc')"></p>

            <ul class="mt-5 space-y-3">
                <template x-for="item in refusals" :key="item.icon">
                    <li class="flex items-start gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg" :class="item.tone">
                            <x-ui.icon-dyn expr="item.icon" :names="['users', 'undo', 'alert-circle']" :size="17" />
                        </span>
                        <p class="pt-1.5 text-sm text-body" x-text="item.text"></p>
                    </li>
                </template>
            </ul>
        </section>

        {{-- ---- Multa ---- --}}
        <section class="surface-card mt-6 rounded-2xl border p-6">
            <h2 class="text-lg font-semibold text-heading" x-text="$t('how.fineTitle')"></h2>
            <p class="mt-1 text-sm text-muted" x-text="$t('how.fineDesc')"></p>

            <p class="mt-4 rounded-xl bg-gray-50 px-4 py-3 font-mono text-sm text-body dark:bg-gray-900/50"
                x-text="$t('how.fineFormula', { value: $money(rules.finePerDay) })"></p>

            <p class="mt-4 text-sm text-body"
                x-text="$t('how.fineExample', { cap: $money(exampleCap), amount: $money(exampleAmount) })"></p>

            <template x-for="profile in rules.fineExempt" :key="profile">
                <p class="mt-3 flex items-center gap-2 rounded-lg bg-success-50 px-3 py-2 text-sm text-success-700 dark:bg-success-500/10 dark:text-success-500">
                    <x-icon name="shield-check" :size="16" />
                    <span x-text="$t('how.fineExempt', { profile: $t('profile.' + profile) })"></span>
                </p>
            </template>
        </section>

        {{-- ---- Fila ---- --}}
        <section class="surface-card mt-6 rounded-2xl border p-6">
            <h2 class="text-lg font-semibold text-heading" x-text="$t('how.holdTitle')"></h2>
            <p class="mt-2 text-sm text-body" x-text="$t('how.holdDesc', { days: rules.holdValidDays })"></p>
        </section>

        {{-- ---- FAQ ---- --}}
        <section class="mt-10">
            <h2 class="mb-4 text-lg font-semibold text-heading" x-text="$t('how.faqTitle')"></h2>
            <div class="surface-card divide-y divide-[color:var(--tx-border)] overflow-hidden rounded-2xl border">
                <template x-for="(key, i) in faqKeys" :key="key">
                    <div>
                        <button type="button" @click="open = open === i ? null : i" :aria-expanded="open === i"
                            class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left">
                            <span class="text-sm font-medium text-heading" x-text="$t('how.faq.' + key)"></span>
                            <x-icon name="chevron-down" :size="18"
                                class="shrink-0 text-muted transition-transform" ::class="open === i ? 'rotate-180' : ''" />
                        </button>
                        <p x-show="open === i" x-cloak class="px-5 pb-5 text-sm leading-relaxed text-body"
                            x-text="$t('how.faq.' + key.replace('q', 'a'))"></p>
                    </div>
                </template>
            </div>
        </section>

        <div class="mt-10 text-center">
            <a href="{{ url('/acervo') }}"
                class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-6 text-sm font-medium text-white transition hover:bg-brand-600">
                <x-icon name="search" :size="16" />
                <span x-text="$t('home.hero.cta')"></span>
            </a>
        </div>
    </div>

    @push('scripts')
        <script>
            function howPage() {
                return {
                    open: 0,
                    profiles: ['aluno', 'professor', 'comunidade'],
                    faqKeys: ['q1', 'q2', 'q3', 'q4', 'q5'],
                    // O exemplo da multa usa a mesma conta da tela de devolução:
                    // 6 dias de atraso, teto no valor de reposição.
                    exampleCap: 120,
                    exampleDays: 6,

                    get rules() {
                        return $store.library.rules;
                    },
                    get exampleAmount() {
                        return Math.min(this.exampleDays * this.rules.finePerDay, this.exampleCap);
                    },
                    get refusals() {
                        return [
                            {
                                icon: 'users',
                                text: $t('how.renewQueue'),
                                tone: 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-500',
                            },
                            {
                                icon: 'undo',
                                text: $t('how.renewLimit'),
                                tone: 'bg-blue-light-50 text-blue-light-600 dark:bg-blue-light-500/15 dark:text-blue-light-500',
                            },
                            {
                                icon: 'alert-circle',
                                text: $t('how.renewLate'),
                                tone: 'bg-error-50 text-error-500 dark:bg-error-500/15',
                            },
                        ];
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
