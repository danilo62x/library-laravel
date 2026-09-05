{{-- <head> compartilhado + bootstrap de window.LB para todos os layouts. --}}
<meta charset="UTF-8" />
<link rel="icon" type="image/svg+xml" href="/favicon.svg" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="manifest" href="/manifest.webmanifest" />
<meta name="theme-color" content="#7a5af8" />
<title>{{ isset($pageTitle) && $pageTitle ? $pageTitle . ' · ' : '' }}Acervo — Biblioteca</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>
    // Dados canônicos compartilhados com os stores do Alpine
    // (espelha library/react src/data + src/stores).
    //
    // Repare no que NÃO está aqui: nenhuma obra traz "disponível" e nenhuma
    // multa traz valor. Os dois saem de derivação no cliente, em LBQ.
    window.LB = {
        subjects: @json(\App\Support\LbData::subjects()),
        branches: @json(\App\Support\LbData::branches()),
        works: @json(\App\Support\LbData::works()),
        copies: @json(\App\Support\LbData::copies()),
        readers: @json(\App\Support\LbData::readers()),
        loans: @json(\App\Support\LbData::loans()),
        holds: @json(\App\Support\LbData::holds()),
        fines: @json(\App\Support\LbData::fines()),
        rules: @json(\App\Support\LbData::rules()),
        seededAt: {{ \App\Support\LbData::nowMs() }},
        seedTtlMs: {{ \App\Support\LbData::SEED_TTL_MS }},
        visitorReaderId: {{ \App\Support\LbData::VISITOR_READER_ID }},
        user: @json(session('user')),
        demo: { email: @json(\App\Support\MockUsers::DEMO_EMAIL), password: @json(\App\Support\MockUsers::DEMO_PASSWORD) },
    };
</script>
@stack('head')
