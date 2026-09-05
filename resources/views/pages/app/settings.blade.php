<x-layout.app :pageTitle="$pageTitle ?? null">
    @php
        $crumbs = [
            ['expr' => "\$t('appNav.dashboard')", 'href' => url('/app')],
            ['expr' => "\$t('settings.title')"],
        ];
        $tabs = [
            ['label' => "\$t('settings.tabProfile')", 'icon' => 'user'],
            ['label' => "\$t('settings.tabLibrary')", 'icon' => 'library'],
            ['label' => "\$t('settings.tabRules')", 'icon' => 'shield'],
            ['label' => "\$t('settings.tabAppearance')", 'icon' => 'palette'],
        ];
    @endphp
    <div x-data="settingsPage()">
        <x-app.page-header title="$t('settings.title')" subtitle="$t('settings.subtitle')"
            :crumbs="$crumbs" />

        <div class="surface-card rounded-2xl border p-5">
            <x-ui.tabs model="tab" :tabs="$tabs" />

            {{-- ================= Perfil ================= --}}
            <div x-show="tab === 0" x-cloak class="mt-6 max-w-2xl space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-heading" x-text="$t('settings.profileTitle')"></h2>
                    <p class="mt-0.5 text-sm text-muted" x-text="$t('settings.profileDesc')"></p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('settings.name')"></label>
                        <input x-model="form.name" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('settings.email')"></label>
                        <input type="email" x-model="form.email" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('settings.role')"></label>
                        <input x-model="form.role" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('settings.organization')"></label>
                        <input x-model="form.organization" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('settings.registration')"></label>
                        <input x-model="form.registration" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                </div>

                <button type="button" @click="saveProfile()"
                    class="h-11 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
                    x-text="$t('common.save')"></button>
            </div>

            {{-- ================= Biblioteca ================= --}}
            <div x-show="tab === 1" x-cloak class="mt-6">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-heading" x-text="$t('settings.libraryTitle')"></h2>
                    <p class="mt-0.5 text-sm text-muted" x-text="$t('settings.libraryDesc')"></p>
                </div>

                <div class="grid gap-5 md:grid-cols-3">
                    <template x-for="branch in $store.library.branches" :key="branch.id">
                        <article class="overflow-hidden rounded-xl border border-themed">
                            <img :src="$img(branch.coverSeed, 480, 240)" alt="" loading="lazy" class="h-28 w-full object-cover" />
                            <div class="p-4">
                                <h3 class="text-sm font-semibold text-heading" x-text="branch.name"></h3>
                                <p class="mt-1 text-xs text-muted" x-text="branch.address"></p>
                                <dl class="mt-3 space-y-1.5 border-t border-themed pt-3 text-xs">
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-muted" x-text="$t('home.weekdays')"></dt>
                                        <dd class="font-medium text-heading" x-text="branch.weekdays"></dd>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-muted" x-text="$t('home.saturday')"></dt>
                                        <dd class="font-medium text-heading" x-text="branch.saturday"></dd>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-muted" x-text="$t('footer.help')"></dt>
                                        <dd class="font-medium text-heading" x-text="branch.phone"></dd>
                                    </div>
                                </dl>
                            </div>
                        </article>
                    </template>
                </div>
            </div>

            {{-- ================= Regras ================= --}}
            <div x-show="tab === 2" x-cloak class="mt-6 space-y-6">
                <div>
                    <h2 class="text-base font-semibold text-heading" x-text="$t('settings.rulesTitle')"></h2>
                    <p class="mt-0.5 max-w-2xl text-sm text-muted" x-text="$t('settings.rulesDesc')"></p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] text-sm">
                        <thead>
                            <tr class="border-b border-themed text-left text-xs tracking-wide text-muted uppercase">
                                <th class="py-2 pr-4 font-medium" x-text="$t('how.profileCol')"></th>
                                <th class="py-2 pr-4 font-medium" x-text="$t('settings.termDays')"></th>
                                <th class="py-2 pr-4 font-medium" x-text="$t('settings.maxItems')"></th>
                                <th class="py-2 font-medium" x-text="$t('settings.maxRenewals')"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[color:var(--tx-border)]">
                            <template x-for="profile in profiles" :key="profile">
                                <tr>
                                    <td class="py-3 pr-4 font-medium text-heading" x-text="$t('profile.' + profile)"></td>
                                    <td class="py-3 pr-4">
                                        <input type="number" min="0" x-model.number="draft.term[profile].days"
                                            class="focus-ring h-10 w-24 rounded-lg border border-themed bg-transparent px-3 text-sm text-body" />
                                    </td>
                                    <td class="py-3 pr-4">
                                        <input type="number" min="0" x-model.number="draft.term[profile].maxItems"
                                            class="focus-ring h-10 w-24 rounded-lg border border-themed bg-transparent px-3 text-sm text-body" />
                                    </td>
                                    <td class="py-3 pr-4">
                                        <input type="number" min="0" x-model.number="draft.term[profile].maxRenewals"
                                            class="focus-ring h-10 w-24 rounded-lg border border-themed bg-transparent px-3 text-sm text-body" />
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="grid max-w-2xl gap-4 border-t border-themed pt-5 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('settings.finePerDay')"></label>
                        <input type="number" min="0" step="0.5" x-model.number="draft.finePerDay"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                        <p class="text-xs text-muted" x-text="$t('how.fineDesc')"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('settings.holdValidDays')"></label>
                        <input type="number" min="0" x-model.number="draft.holdValidDays"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                        <p class="text-xs text-muted" x-text="$t('how.holdTitle')"></p>
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-sm font-medium text-heading" x-text="$t('settings.fineExempt')"></p>
                    <div class="flex flex-wrap gap-3">
                        <template x-for="profile in profiles" :key="profile">
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm transition"
                                :class="draft.fineExempt.includes(profile) ? 'border-brand-500 bg-brand-25 dark:bg-brand-500/10' : 'border-themed'">
                                <input type="checkbox" :checked="draft.fineExempt.includes(profile)"
                                    @change="toggleExempt(profile)" class="h-4 w-4 rounded border-themed accent-brand-500" />
                                <span x-text="$t('profile.' + profile)"></span>
                            </label>
                        </template>
                    </div>
                </div>

                <button type="button" @click="saveRules()"
                    class="h-11 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
                    x-text="$t('common.save')"></button>
            </div>

            {{-- ================= Aparência ================= --}}
            <div x-show="tab === 3" x-cloak class="mt-6 max-w-2xl space-y-6">
                <h2 class="text-base font-semibold text-heading" x-text="$t('settings.appearanceTitle')"></h2>

                <div class="flex items-center justify-between gap-4 rounded-xl border border-themed p-4">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-heading" x-text="$t('settings.darkMode')"></p>
                        <p class="mt-0.5 text-xs text-muted" x-text="$t('settings.darkModeDesc')"></p>
                    </div>
                    <x-ui.switch-toggle checked="$store.ui.darkMode" change="$store.ui.toggleDarkMode()" />
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-heading" x-text="$t('settings.language')"></label>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="language in $store.ui.languages" :key="language.code">
                            <button type="button" @click="$store.ui.setLang(language.code)"
                                class="flex h-11 items-center gap-2 rounded-lg border px-4 text-sm font-medium transition"
                                :class="$store.ui.lang === language.code
                                    ? 'border-brand-500 bg-brand-25 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400'
                                    : 'border-themed text-body hover:bg-gray-50 dark:hover:bg-gray-800'">
                                <span aria-hidden x-text="language.flag"></span>
                                <span x-text="language.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="rounded-xl border border-dashed border-themed p-4">
                    <p class="flex items-center gap-2 text-sm font-medium text-heading">
                        <x-icon name="refresh-cw" :size="16" class="text-brand-500" />
                        <span x-text="$t('settings.dataTitle')"></span>
                    </p>
                    <p class="mt-1 text-xs text-muted" x-text="$t('settings.dataDesc')"></p>
                    <button type="button" @click="resetData()"
                        class="mt-3 h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                        x-text="$t('common.reset')"></button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function settingsPage() {
                const rules = $store.library.rules;
                return {
                    tab: 0,
                    profiles: ['aluno', 'professor', 'comunidade'],
                    form: {
                        name: $store.auth.user?.name ?? '',
                        email: $store.auth.user?.email ?? '',
                        role: $store.auth.user?.role ?? '',
                        organization: $store.auth.user?.organization ?? '',
                        registration: $store.auth.user?.registration ?? '',
                    },
                    // Rascunho local: as regras só valem depois de salvar, e é o
                    // store que as telas leem.
                    draft: {
                        term: {
                            aluno: { ...rules.term.aluno },
                            professor: { ...rules.term.professor },
                            comunidade: { ...rules.term.comunidade },
                        },
                        finePerDay: rules.finePerDay,
                        fineExempt: [...rules.fineExempt],
                        holdValidDays: rules.holdValidDays,
                    },

                    saveProfile() {
                        $store.auth.updateProfile(this.form);
                        $store.ui.notifySuccess($t('settings.saved'));
                    },
                    saveRules() {
                        $store.library.updateRules(JSON.parse(JSON.stringify(this.draft)));
                        $store.ui.notifySuccess($t('settings.rulesSaved'));
                    },
                    toggleExempt(profile) {
                        const i = this.draft.fineExempt.indexOf(profile);
                        if (i === -1) this.draft.fineExempt.push(profile);
                        else this.draft.fineExempt.splice(i, 1);
                    },
                    resetData() {
                        $store.library.reset();
                        $store.ui.notifySuccess($t('settings.resetDone'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
