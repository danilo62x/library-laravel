{{-- Rodapé do site público — porte de components/layout/PublicFooter.tsx. --}}
@php
    $subjects = array_slice(\App\Support\LbData::subjects(), 0, 4);
    $branches = \App\Support\LbData::branches();
@endphp
<footer class="surface-card border-t border-themed">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-col items-start justify-between gap-8 lg:flex-row">
            <div class="max-w-sm min-w-0">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-white">
                        <x-icon name="library" :size="18" />
                    </span>
                    <span class="text-lg font-bold text-heading" x-text="$t('brand')"></span>
                </a>
                <p class="mt-4 text-sm text-muted" x-text="$t('footer.tagline')"></p>
            </div>

            <div class="flex min-w-0 flex-wrap gap-x-10 gap-y-2 text-sm">
                <a href="{{ url('/acervo') }}" class="text-muted transition hover:text-brand-600" x-text="$t('nav.catalog')"></a>
                @foreach ($subjects as $subject)
                    <a href="{{ url('/acervo?assunto=' . $subject['slug']) }}" class="text-muted transition hover:text-brand-600">{{ $subject['name'] }}</a>
                @endforeach
                <a href="{{ url('/como-funciona') }}" class="text-muted transition hover:text-brand-600" x-text="$t('nav.howItWorks')"></a>
                <a href="{{ url('/minha-estante') }}" class="text-muted transition hover:text-brand-600" x-text="$t('nav.myShelf')"></a>
            </div>
        </div>

        <div class="mt-10 grid gap-6 border-t border-themed pt-8 sm:grid-cols-3">
            @foreach ($branches as $branch)
                <div>
                    <p class="text-sm font-semibold text-heading">{{ $branch['name'] }}</p>
                    <p class="mt-1 text-xs text-muted">{{ $branch['address'] }}</p>
                    <p class="mt-0.5 text-xs text-muted">{{ $branch['weekdays'] }} · {{ $branch['phone'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-8 flex flex-col items-center justify-between gap-4 border-t border-themed pt-6 sm:flex-row">
            <p class="text-xs text-muted" x-text="'© {{ date('Y') }} ' + $t('brand') + '. ' + $t('footer.rights')"></p>
            <div class="flex flex-wrap items-center justify-center gap-4 text-xs text-muted">
                <a href="{{ url('/como-funciona') }}" class="hover:text-brand-500" x-text="$t('footer.notice')"></a>
                <a href="#" class="hover:text-brand-500" x-text="$t('footer.privacy')"></a>
                <a href="#" class="hover:text-brand-500" x-text="$t('footer.terms')"></a>
            </div>
        </div>
    </div>
</footer>
