@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-2xl border border-dashed border-garis bg-kartu px-6 py-12 text-center sm:py-16']) }}>
    <span class="grid h-12 w-12 place-items-center rounded-xl border border-garis bg-kertas text-lumut" aria-hidden="true">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <h2 class="mt-4 font-display text-xl font-bold tracking-[-0.01em] text-tinta sm:text-2xl">
        {{ $title }}
    </h2>
    @if ($description)
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-lumut">
            {{ $description }}
        </p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-6">
            {{ $slot }}
        </div>
    @endif
</div>
