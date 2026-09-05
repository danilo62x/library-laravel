<x-layout.app :pageTitle="$pageTitle ?? null">
    @php
        $crumbs = [
            ['expr' => "\$t('appNav.dashboard')", 'href' => url('/app')],
            ['expr' => "\$t('collection.title')"],
        ];
    @endphp
    <div x-data="collectionPage()">
        <x-app.page-header title="$t('collection.title')" subtitle="$t('collection.subtitle')"
            :crumbs="$crumbs">
            <x-slot:action>
                <button type="button" @click="openNew()"
                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="17" />
                    <span x-text="$t('collection.newWork')"></span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <x-ui.filter-bar search="term" searchPlaceholder="$t('catalog.placeholder')">
            <x-ui.filter-select model="subjectId" change="page = 1">
                <option value="" x-text="$t('catalog.anySubject')"></option>
                <template x-for="subject in $store.library.subjects" :key="subject.id">
                    <option :value="String(subject.id)" x-text="subject.name"></option>
                </template>
            </x-ui.filter-select>
        </x-ui.filter-bar>

        <div class="surface-card overflow-hidden rounded-2xl border">
            <template x-if="rows.length === 0">
                <x-ui.empty-state icon="book" title="$t('catalog.empty')" description="$t('catalog.emptyDesc')" />
            </template>

            <div class="overflow-x-auto" x-show="rows.length > 0" x-cloak>
                <table class="w-full min-w-[880px] text-sm">
                    <thead>
                        <tr class="border-b border-themed text-left text-xs tracking-wide text-muted uppercase">
                            <th class="px-5 py-3 font-medium" x-text="$t('collection.colTitle')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('collection.colSubjects')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('collection.colYear')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('collection.colCopies')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('collection.colAvailable')"></th>
                            <th class="px-5 py-3 font-medium" x-text="$t('collection.colValue')"></th>
                            <th class="px-5 py-3 text-right font-medium" x-text="$t('common.actions')"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[color:var(--tx-border)]">
                        <template x-for="row in rows" :key="row.work.id">
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-5 py-3">
                                    <a :href="'/app/obra/' + row.work.id"
                                        class="block max-w-xs truncate font-medium text-heading hover:text-brand-600 dark:hover:text-brand-400"
                                        x-text="row.work.title"></a>
                                    <p class="max-w-xs truncate text-xs text-muted" x-text="row.work.authors.join(', ')"></p>
                                    <p class="font-mono text-[11px] text-muted" x-text="row.work.isbn"></p>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <template x-for="subject in row.subjects" :key="subject.id">
                                            <span class="rounded-full px-2 py-0.5 text-[11px] font-medium"
                                                :style="'background-color: ' + subject.color + '1f; color: ' + subject.color"
                                                x-text="subject.name"></span>
                                        </template>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-body" x-text="row.work.year"></td>
                                <td class="px-5 py-3 tabular-nums text-body" x-text="$number(row.info.total)"></td>
                                <td class="px-5 py-3">
                                    <x-lb.availability-pill info="row.info" size="sm" />
                                </td>
                                <td class="px-5 py-3 tabular-nums text-body" x-text="$money(row.work.replacementValue)"></td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a :href="'/app/obra/' + row.work.id" :title="$t('common.details')"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-gray-100 hover:text-heading dark:hover:bg-gray-800">
                                            <x-icon name="eye" :size="16" />
                                        </a>
                                        <button type="button" @click="openEdit(row.work)" :title="$t('common.edit')"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-gray-100 hover:text-heading dark:hover:bg-gray-800">
                                            <x-icon name="edit" :size="16" />
                                        </button>
                                        <button type="button" @click="remove(row.work)" :title="$t('common.remove')"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-error-50 hover:text-error-500 dark:hover:bg-error-500/10">
                                            <x-icon name="trash" :size="16" />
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

        {{-- ---- Formulário da obra ---- --}}
        <x-ui.modal open="modalOpen" close="modalOpen = false" size="xl"
            title="editingId ? $t('collection.editWork') : $t('collection.newWork')">
            <form @submit.prevent="submit()" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.title')"></label>
                        <input x-model="form.title" required class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.subtitle')"></label>
                        <input x-model="form.subtitle" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.isbn')"></label>
                        <input x-model="form.isbn" required class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.authors')"></label>
                        <input x-model="form.authors" required class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.publisher')"></label>
                        <input x-model="form.publisher" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.edition')"></label>
                        <input x-model="form.edition" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.year')"></label>
                        <input type="number" min="1400" max="2100" x-model="form.year" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.pages')"></label>
                        <input type="number" min="1" x-model="form.pages" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.language')"></label>
                        <select x-model="form.language" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body">
                            <option value="pt-BR">pt-BR</option>
                            <option value="en">en</option>
                            <option value="es">es</option>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.subjects')"></label>
                        <select x-model="form.subjectId" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body">
                            <template x-for="subject in $store.library.subjects" :key="subject.id">
                                <option :value="String(subject.id)" x-text="subject.name"></option>
                            </template>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.replacementValue')"></label>
                        <input type="number" min="0" step="1" x-model="form.replacementValue" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body" />
                        <p class="text-xs text-muted" x-text="$t('work.replacementHint')"></p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-heading" x-text="$t('collection.fields.synopsis')"></label>
                    <textarea rows="4" x-model="form.synopsis" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body"></textarea>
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
            function collectionPage() {
                const blank = () => ({
                    isbn: '',
                    title: '',
                    subtitle: '',
                    authors: '',
                    publisher: '',
                    year: new Date().getFullYear(),
                    edition: '1ª edição',
                    language: 'pt-BR',
                    pages: 200,
                    synopsis: '',
                    subjectId: '1',
                    replacementValue: 80,
                });

                return {
                    term: '',
                    subjectId: '',
                    page: 1,
                    pageSize: 12,
                    modalOpen: false,
                    editingId: null,
                    form: blank(),

                    init() {
                        this.$watch('term', () => {
                            this.page = 1;
                        });
                    },

                    get filtered() {
                        const lib = $store.library;
                        let list = $q.searchWorks(lib.works, this.term);
                        if (this.subjectId) list = list.filter((w) => w.subjectIds.includes(Number(this.subjectId)));
                        return [...list].sort((a, b) => a.title.localeCompare(b.title, 'pt-BR'));
                    },
                    get totalPages() {
                        return Math.max(1, Math.ceil(this.filtered.length / this.pageSize));
                    },
                    get rows() {
                        const lib = $store.library;
                        return this.filtered
                            .slice((this.page - 1) * this.pageSize, this.page * this.pageSize)
                            .map((work) => ({
                                work,
                                // Livres: contagem derivada, nunca campo gravado.
                                info: $q.availabilityOf(lib.copies, lib.loans, work.id),
                                subjects: work.subjectIds
                                    .map((id) => $q.subjectById(lib.subjects, id))
                                    .filter(Boolean),
                            }));
                    },

                    openNew() {
                        this.editingId = null;
                        this.form = blank();
                        this.form.subjectId = String($store.library.subjects[0]?.id ?? 1);
                        this.modalOpen = true;
                    },
                    openEdit(work) {
                        this.editingId = work.id;
                        this.form = {
                            isbn: work.isbn,
                            title: work.title,
                            subtitle: work.subtitle,
                            authors: work.authors.join(', '),
                            publisher: work.publisher,
                            year: work.year,
                            edition: work.edition,
                            language: work.language,
                            pages: work.pages,
                            synopsis: work.synopsis,
                            subjectId: String(work.subjectIds[0] ?? 1),
                            replacementValue: work.replacementValue,
                        };
                        this.modalOpen = true;
                    },
                    submit() {
                        const f = this.form;
                        $store.library.saveWork({
                            id: this.editingId ?? undefined,
                            isbn: f.isbn,
                            title: f.title,
                            subtitle: f.subtitle,
                            authors: f.authors.split(',').map((a) => a.trim()).filter(Boolean),
                            publisher: f.publisher,
                            year: Number(f.year),
                            edition: f.edition,
                            language: f.language,
                            pages: Number(f.pages),
                            synopsis: f.synopsis,
                            subjectIds: [Number(f.subjectId)],
                            replacementValue: Number(f.replacementValue),
                        });
                        this.modalOpen = false;
                        $store.ui.notifySuccess($t('collection.saved'));
                    },
                    remove(work) {
                        if (!window.confirm($t('collection.removeConfirm'))) return;
                        $store.library.removeWork(work.id);
                        $store.ui.notifySuccess($t('collection.removed'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
