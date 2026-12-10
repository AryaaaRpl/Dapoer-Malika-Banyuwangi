@props([
    'variant' => 'neutral', // live | draft | archived | danger | featured | neutral
    'dot' => true,
])

@php
    $classes = match ($variant) {
        'live' => 'border border-emerald-border bg-emerald-soft text-emerald',
        'draft' => 'border border-amber-200 bg-amber-50 text-amber-800',
        'archived' => 'border border-garis bg-kertas text-lumut',
        'danger' => 'border border-sambal-border bg-sambal-soft text-sambal-dark',
        'featured' => 'bg-sambal text-white',
        default => 'border border-garis bg-kertas text-tinta',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap {$classes}"]) }}>
    @if ($dot && $variant !== 'featured')
        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
