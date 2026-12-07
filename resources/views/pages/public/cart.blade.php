@php
    $title = 'Keranjang Belanja — Dapoer Malika Banyuwangi';
    $description = 'Periksa daftar menu di keranjang belanja Anda sebelum melanjutkan pemesanan melalui WhatsApp resmi Dapoer Malika Banyuwangi.';
    $canonical = route('cart.index');
@endphp

@extends('layouts.public')

@section('content')
    <section class="bg-kertas py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-garis pb-6">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-widest text-daun">Pemesanan</p>
                    <h1 class="mt-1 font-display text-3xl font-extrabold tracking-[-0.03em] text-tinta sm:text-5xl">
                        Keranjang Belanja
                    </h1>
                </div>

                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-sambal underline underline-offset-4 hover:text-sambal-dark">
                    &larr; Lanjut pilih menu
                </a>
            </div>

            @if (session('cart_status'))
                <div role="status" class="mt-6 rounded-xl border border-daun/30 bg-daun-soft px-4 py-3 text-sm font-medium text-daun">
                    {{ session('cart_status') }}
                </div>
            @endif

            @if (session('cart_error'))
                <div role="alert" class="mt-6 rounded-xl border border-sambal/40 bg-sambal/10 px-4 py-3 text-sm font-medium text-sambal-dark">
                    {{ session('cart_error') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mt-6 rounded-xl border border-sambal/40 bg-sambal/10 px-4 py-3 text-sm font-medium text-sambal-dark">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($summary->isEmpty())
                <div class="mt-8 rounded-2xl border border-garis bg-white p-8 text-center sm:p-14">
                    <h2 class="font-display text-2xl font-bold tracking-[-0.02em] text-tinta">
                        Keranjang belanja masih kosong
                    </h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-lumut">
                        Silakan pilih menu favorit Anda dari katalog untuk mulai menyusun pesanan.
                    </p>
                    <a href="{{ route('catalog.index') }}" class="mt-6 inline-flex min-h-12 items-center justify-center rounded-lg bg-sambal px-7 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark">
                        Lihat Katalog Menu
                    </a>
                </div>
            @else
                @if ($summary->hasStaleItems())
                    <div role="alert" class="mt-6 rounded-xl border border-kunyit bg-kunyit/20 p-4 text-sm text-tinta">
                        <p class="font-bold">Perhatian: Beberapa item di keranjang tidak lagi tersedia</p>
                        <p class="mt-1 text-lumut">
                            Harga dan ketersediaan diperbarui otomatis dari sistem. Hapus item yang ditandai tidak tersedia di bawah sebelum melanjutkan checkout ke WhatsApp.
                        </p>
                    </div>
                @endif

                <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                    {{-- Cart Items --}}
                    <div class="space-y-4 lg:col-span-8">
                        @foreach ($summary->items as $item)
                            <article @class([
                                'flex flex-col gap-4 rounded-xl border bg-white p-4 sm:flex-row sm:items-center sm:justify-between',
                                'border-garis' => $item->isEligible,
                                'border-sambal/50 bg-sambal/5' => ! $item->isEligible,
                            ])>
                                <div class="flex items-start gap-4">
                                    <div class="h-20 w-24 shrink-0 overflow-hidden rounded-lg bg-daun-soft">
                                        @if ($item->imageUrl !== null)
                                            <img src="{{ $item->imageUrl }}" alt="{{ $item->imageAlt }}" class="h-full w-full object-cover">
                                        @endif
                                    </div>

                                    <div>
                                        @if ($item->categoryName)
                                            <p class="text-xs font-semibold uppercase tracking-wide text-lumut">{{ $item->categoryName }}</p>
                                        @endif

                                        <h2 class="font-display text-lg font-bold text-tinta">
                                            @if ($item->slug !== null)
                                                <a href="{{ route('products.show', $item->slug) }}" class="hover:text-sambal">{{ $item->name }}</a>
                                            @else
                                                {{ $item->name }}
                                            @endif
                                        </h2>

                                        @if ($item->isEligible)
                                            <p class="mt-1 text-sm text-lumut">
                                                Harga satuan: <span class="font-semibold text-tinta">{{ $item->unitPriceFormatted() }}</span>
                                            </p>
                                            <p class="mt-0.5 text-sm font-bold text-daun">
                                                Subtotal: {{ $item->lineTotalFormatted() }}
                                            </p>
                                        @else
                                            <p class="mt-1 text-sm font-semibold text-sambal-dark">
                                                {{ $item->ineligibleReason }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-3 sm:justify-end">
                                    @if ($item->isEligible)
                                        <form method="POST" action="{{ route('cart.items.update', $item->productId) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <label for="qty-{{ $item->productId }}" class="sr-only">Jumlah {{ $item->name }}</label>
                                            <input
                                                id="qty-{{ $item->productId }}"
                                                type="number"
                                                name="quantity"
                                                value="{{ $item->quantity }}"
                                                min="0"
                                                class="min-h-11 w-20 rounded-lg border border-garis bg-kertas px-3 text-sm font-semibold text-tinta focus:border-daun focus:outline-none"
                                            >
                                            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-garis bg-white px-3 text-xs font-semibold text-tinta transition-colors hover:border-tinta">
                                                Ubah
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('cart.items.destroy', $item->productId) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-sambal/40 px-3 text-xs font-semibold text-sambal-dark transition-colors hover:bg-sambal hover:text-white">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach

                        <div class="flex justify-end pt-2">
                            <form method="POST" action="{{ route('cart.clear') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-11 items-center text-sm font-semibold text-lumut underline underline-offset-4 hover:text-sambal-dark">
                                    Kosongkan keranjang
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Checkout Summary --}}
                    <aside class="lg:col-span-4">
                        <div class="rounded-2xl border border-garis bg-white p-6">
                            <h2 class="font-display text-xl font-extrabold tracking-[-0.02em] text-tinta">
                                Ringkasan Pesanan
                            </h2>

                            <dl class="mt-4 space-y-3 border-t border-garis pt-4 text-sm">
                                <div class="flex items-center justify-between">
                                    <dt class="text-lumut">Total item layak pesan</dt>
                                    <dd class="font-semibold text-tinta">{{ $summary->totalQuantity }} pcs</dd>
                                </div>
                                <div class="flex items-center justify-between border-t border-garis pt-3 text-base">
                                    <dt class="font-bold text-tinta">Total Harga</dt>
                                    <dd class="font-display text-2xl font-extrabold text-daun">{{ $summary->subtotalFormatted() }}</dd>
                                </div>
                            </dl>

                            <p class="mt-3 text-xs leading-relaxed text-lumut">
                                Total dihitung otomatis dari harga resmi di server. Pembayaran disepakati langsung melalui WhatsApp resmi.
                            </p>

                            @if (! $whatsappConfigured)
                                <div role="status" class="mt-5 rounded-xl border border-kunyit bg-kunyit/20 p-4 text-xs leading-relaxed text-tinta">
                                    <p class="font-bold">Nomor WhatsApp Resmi Belum Dikonfigurasi</p>
                                    <p class="mt-1 text-lumut">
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
                                        class="mt-1.5 min-h-11 w-full rounded-lg border border-garis bg-kertas px-3.5 text-sm text-tinta placeholder:text-lumut focus:border-daun focus:outline-none"
                                    >
                                </div>

                                <button
                                    type="submit"
                                    @disabled(! $summary->canCheckout() || ! $whatsappConfigured)
                                    class="inline-flex min-h-12 w-full items-center justify-center rounded-lg bg-sambal px-6 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark disabled:cursor-not-allowed disabled:bg-garis disabled:text-lumut"
                                >
                                    Pesan via WhatsApp
                                </button>
                            </form>
                        </div>
                    </aside>
                </div>
            @endif
        </div>
    </section>
@endsection
