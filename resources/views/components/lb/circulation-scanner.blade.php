@props([
    'read' => '',
    'suggest' => '[]',
    'placeholder' => "\$t('circulation.scanPlaceholder')",
])
{{-- O campo de tombo do balcão, com leitura simulada —
     porte de components/lb/CirculationScanner.tsx.

     O leitor de código de barras de uma biblioteca digita o tombo e dá Enter —
     é exatamente o que este campo faz. O botão "simular leitura" sorteia um
     tombo plausível para a aba atual, para a demonstração não exigir que
     ninguém decore um número.

     `$read` é o corpo do callback e recebe o exemplar lido em `copy`. --}}
<div x-data="{
        value: '',
        error: '',
        submit(raw) {
            const tombo = String(raw || '').trim();
            if (!tombo) return;
            const copy = $q.copyByTombo($store.library.copies, tombo);
            if (!copy) {
                this.error = $t('circulation.scanNotFound', { tombo });
                return;
            }
            this.error = '';
            this.value = '';
            this.onRead(copy);
        },
        onRead(copy) { {{ $read }} },
        simulate() {
            const pool = ({{ $suggest }} || []).length ? {{ $suggest }} : $store.library.copies;
            if (!pool.length) return;
            // Sem aleatoriedade real: gira pela lista a partir do relógio, para a
            // demonstração variar sem depender de um sorteio escondido.
            const copy = pool[Math.floor(Date.now() / 1000) % pool.length];
            this.value = copy.tombo;
            this.submit(copy.tombo);
        },
    }">
    <form @submit.prevent="submit(value)" class="flex flex-col gap-2 sm:flex-row">
        <div class="relative flex-1">
            <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted">
                <x-icon name="barcode" :size="18" />
            </span>
            <input x-model="value" @input="error = ''" :placeholder="{{ $placeholder }}"
                class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent pr-3 pl-10 font-mono text-sm text-body" />
        </div>
        <div class="flex gap-2">
            <button type="submit"
                class="flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                <x-icon name="check" :size="16" />
                <span x-text="$t('common.confirm')"></span>
            </button>
            <button type="button" @click="simulate()"
                class="flex h-11 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                <x-icon name="zap" :size="16" />
                <span x-text="$t('circulation.scanSimulate')"></span>
            </button>
        </div>
    </form>

    <p class="mt-2 text-xs" :class="error ? 'text-error-500' : 'text-muted'"
        x-text="error ? error : $t('circulation.scanHint')"></p>
</div>
