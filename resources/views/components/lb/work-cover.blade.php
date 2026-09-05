@props([
    'work' => 'work',
    'size' => 'md',
    'imgClass' => '',
])
{{-- Capa da obra em proporção de livro (2:3) — porte de components/lb/WorkCover.tsx.
     A imagem é determinística pela semente da obra, e `object-cover` liga o
     fundo escuro de segurança do app.css: se a foto não carregar, o selo de
     disponibilidade sobreposto continua legível. --}}
@php
    $dims = ['sm' => [160, 230], 'md' => [320, 460], 'lg' => [520, 740]];
    [$w, $h] = $dims[$size] ?? $dims['md'];
@endphp
<img :src="$img(({{ $work }}).coverSeed, {{ $w }}, {{ $h }})" :alt="({{ $work }}).title"
    loading="lazy" width="{{ $w }}" height="{{ $h }}"
    class="aspect-[2/3] w-full rounded-lg object-cover {{ $imgClass }}" />
