@php
    $title = 'Keranjang Belanja — Dapoer Malika Banyuwangi';
    $description = 'Periksa daftar menu di keranjang belanja Anda sebelum melanjutkan pemesanan melalui WhatsApp resmi Dapoer Malika Banyuwangi.';
    $canonical = route('cart.index');
@endphp

@extends('layouts.public')

@section('content')
    <section class="bg-kertas py-10 sm:py-16">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-garis pb-6">
                <div>
                    <span class="dm-eyebrow">Pesanan Anda</span>
                    <h1 class="mt-3 font-display text-3xl font-bold tracking-[-0.02em] text-tinta sm:text-5xl">
                        Keranjang Belanja
                    </h1>
                    @if (! $summary->isEmpty())
                        <p class="mt-2 text-sm text-lumut">
                            <span class="font-semibold tabular-nums text-tinta">{{ $summary->totalQuantity }}</span> porsi/item siap dikonfirmasi melalui WhatsApp resmi.
                        </p>
                    @endif
                </div>

                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-sambal underline underline-offset-4 hover:text-sambal-dark">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    <span>Lanjut pilih menu</span>
                </a>
            </div>

            @if (session('cart_status'))
                <div role="status" class="mt-6 flex items-center gap-2 rounded-xl border border-emerald-border bg-emerald-soft px-4 py-3 text-sm font-medium text-emerald">
                    <x-icon name="check-circle-2" class="h-4 w-4 shrink-0" />
                    <span>{{ session('cart_status') }}</span>
                </div>
            @endif

            @if (session('cart_error'))
                <div role="alert" class="mt-6 flex items-center gap-2 rounded-xl border border-sambal-border bg-sambal-soft px-4 py-3 text-sm font-medium text-sambal-dark">
                    <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                    <span>{{ session('cart_error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mt-6 rounded-xl border border-sambal-border bg-sambal-soft px-4 py-3 text-sm font-medium text-sambal-dark">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($summary->isEmpty())
                <div class="mt-8">
                    <x-ui.empty-state
                        icon="shopping-bag"
                        title="Keranjang belanja masih kosong"
                        description="Silakan pilih menu favorit Anda dari katalog untuk mulai menyusun pesanan."
                    >
                        <a href="{{ route('catalog.index') }}" class="dm-btn dm-btn-primary dm-btn-lg">
                            Lihat Katalog Menu
                        </a>
                    </x-ui.empty-state>
                </div>
            @else
                @if ($summary->hasStaleItems())
                    <div role="alert" class="mt-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                        <x-icon name="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />
                        <div>
                            <p class="font-bold">Perhatian: Beberapa item di keranjang tidak lagi tersedia</p>
                            <p class="mt-1 text-amber-900">
                                Harga dan ketersediaan diperbarui otomatis dari sistem. Hapus item yang ditandai tidak tersedia di bawah sebelum melanjutkan checkout ke WhatsApp.
                            </p>
                        </div>
                    </div>
                @endif

                <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-10">
                    {{-- Cart Items --}}
                    <div class="space-y-4 lg:col-span-8">
                        <div class="divide-y divide-garis overflow-hidden rounded-2xl border border-garis bg-kartu">
                            @foreach ($summary->items as $item)
                                <article @class([
                                    'flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6',
                                    'bg-sambal-soft/50' => ! $item->isEligible,
                                ])>
                                    <div class="flex items-start gap-4">
                                        <div class="h-20 w-24 shrink-0 overflow-hidden rounded-xl border border-garis bg-daun-soft">
                                            @if ($item->imageUrl !== null)
                                                <img src="{{ $item->imageUrl }}" alt="{{ $item->imageAlt }}" class="h-full w-full object-cover">
                                            @else
                                                <div class="grid h-full w-full place-items-center text-lumut">
                                                    <x-icon name="utensils-crossed" class="h-5 w-5" />
                                                </div>
                                            @endif
                                        </div>

                                        <div class="min-w-0">
                                            @if ($item->categoryName)
                                                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-lumut">{{ $item->categoryName }}</p>
                                            @endif

                                            <h2 class="mt-0.5 font-display text-lg font-bold text-tinta sm:text-xl">
                                                @if ($item->slug !== null)
                                                    <a href="{{ route('products.show', $item->slug) }}" class="transition-colors hover:text-sambal">{{ $item->name }}</a>
                                                @else
                                                    {{ $item->name }}
                                                @endif
                                            </h2>

                                            @if ($item->isEligible)
                                                <p class="mt-1 text-sm text-lumut">
                                                    Harga satuan: <span class="font-semibold tabular-nums text-tinta">{{ $item->unitPriceFormatted() }}</span>
                                                </p>
                                                <p class="mt-0.5 text-sm font-bold tabular-nums text-tinta">
                                                    Subtotal: <span class="text-sambal">{{ $item->lineTotalFormatted() }}</span>
                                                </p>
                                            @else
                                                <p class="mt-1 text-sm font-semibold text-sambal-dark">
                                                    {{ $item->ineligibleReason }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2.5 sm:justify-end">
                                        @if ($item->isEligible)
                                            <form method="POST" action="{{ route('cart.items.update', $item->productId) }}" class="flex items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <label for="qty-{{ $item->productId }}" class="sr-only">Jumlah {{ $item->name }}</label>
                                                <div class="inline-flex items-center overflow-hidden rounded-xl border border-garis bg-kertas" data-qty-control>
                                                    <button type="button" data-qty-dec aria-label="Kurangi {{ $item->name }}" class="grid h-10 w-9 cursor-pointer place-items-center text-tinta hover:bg-daun-soft">
                                                        <x-icon name="minus" class="h-3.5 w-3.5" />
                                                    </button>
                                                    <input
                                                        id="qty-{{ $item->productId }}"
                                                        type="number"
                                                        name="quantity"
                                                        value="{{ $item->quantity }}"
                                                        min="0"
                                                        data-qty-input
                                                        class="h-10 w-12 border-x border-garis bg-kartu text-center text-sm font-bold tabular-nums text-tinta focus:outline-none"
                                                    >
                                                    <button type="button" data-qty-inc aria-label="Tambah {{ $item->name }}" class="grid h-10 w-9 cursor-pointer place-items-center text-tinta hover:bg-daun-soft">
                                                        <x-icon name="plus" class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                                <button type="submit" class="inline-flex min-h-10 cursor-pointer items-center rounded-xl border border-garis bg-kertas px-3.5 text-xs font-semibold text-tinta transition-colors hover:border-tinta">
                                                    Ubah
                                                </button>
                                            </form>
                                        @endif

                                        <form
                                            method="POST"
                                            action="{{ route('cart.items.destroy', $item->productId) }}"
                                            data-confirm-title="Hapus Item dari Keranjang"
                                            data-confirm-message="Hapus {{ $item->name }} dari keranjang belanja?"
                                            data-confirm-action="Hapus Item"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-10 cursor-pointer items-center gap-1 rounded-xl border border-sambal-border bg-sambal-soft px-3 text-xs font-semibold text-sambal-dark transition-colors hover:border-sambal hover:bg-sambal hover:text-white">
                                                <x-icon name="trash-2" class="h-3.5 w-3.5" />
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div class="flex justify-end pt-1">
                            <form
                                method="POST"
                                action="{{ route('cart.clear') }}"
                                data-confirm-title="Kosongkan Keranjang"
                                data-confirm-message="Semua menu yang ada di keranjang akan dihapus. Lanjutkan?"
                                data-confirm-action="Kosongkan"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 text-sm font-semibold text-lumut underline underline-offset-4 hover:text-sambal-dark">
                                    <x-icon name="trash-2" class="h-4 w-4" />
                                    <span>Kosongkan keranjang</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Checkout Summary --}}
                    <aside class="lg:col-span-4">
                        <div class="sticky top-24 rounded-2xl border border-garis bg-kartu p-6 sm:p-7">
                            <h2 class="font-display text-2xl font-bold tracking-[-0.02em] text-tinta">
                                Ringkasan Pesanan
                            </h2>

                            <dl class="mt-4 space-y-3 border-t border-garis pt-4 text-sm">
                                <div class="flex items-center justify-between">
                                    <dt class="text-lumut">Total item layak pesan</dt>
                                    <dd class="font-semibold tabular-nums text-tinta">{{ $summary->totalQuantity }} pcs</dd>
                                </div>
                                <div class="flex items-center justify-between border-t border-garis pt-3 text-base">
                                    <dt class="font-bold text-tinta">Total Harga</dt>
                                    <dd class="font-sans text-2xl font-bold tabular-nums text-sambal">{{ $summary->subtotalFormatted() }}</dd>
                                </div>
                            </dl>

                            <p class="mt-3 text-xs leading-relaxed text-lumut">
                                Total dihitung otomatis dari harga resmi di server. Pembayaran disepakati langsung melalui WhatsApp resmi.
                            </p>

                            @if (! $whatsappConfigured)
                                <div role="status" class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-950">
                                    <p class="font-bold">Nomor WhatsApp Resmi Belum Dikonfigurasi</p>
                                    <p class="mt-1 text-amber-900">
                                        Pengelola belum mengatur nomor WhatsApp resmi toko. Pemesanan via WhatsApp belum dapat dilakukan saat ini.
                                    </p>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('cart.checkout') }}" class="mt-6 space-y-4">
                                @csrf
                                <div>
                                    <label for="customer_name" class="block text-sm font-semibold text-tinta">
                                        Nama Pemesan <span class="font-normal text-lumut">(opsional)</span>
                                    </label>
                                    <input
                                        id="customer_name"
                                        type="text"
                                        name="customer_name"
                                        value="{{ old('customer_name') }}"
                                        maxlength="100"
                                        placeholder="Contoh: Budi Santoso"
                                        class="mt-1.5 min-h-11 w-full rounded-xl border border-garis bg-kertas px-3.5 text-sm text-tinta placeholder:text-lumut focus:border-tinta focus:bg-kartu focus:outline-none"
                                    >
                                </div>

                                <button
                                    type="submit"
                                    @disabled(! $summary->canCheckout() || ! $whatsappConfigured)
                                    class="inline-flex min-h-12 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-sambal px-6 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark disabled:cursor-not-allowed disabled:bg-garis disabled:text-lumut"
                                >
                                    <x-icon name="message-circle" class="h-4 w-4" />
                                    <span>Pesan via WhatsApp</span>
                                </button>
                            </form>
                        </div>
                    </aside>
                </div>
            @endif
        </div>
    </section>
@endsection
