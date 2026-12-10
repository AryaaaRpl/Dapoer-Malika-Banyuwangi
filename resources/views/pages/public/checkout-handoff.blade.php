@php
    $title = 'Konfirmasi Pesanan WhatsApp — Dapoer Malika Banyuwangi';
    $description = 'Lanjutkan pengiriman pesanan Anda melalui WhatsApp resmi Dapoer Malika Banyuwangi.';
    $canonical = route('cart.index');
@endphp

@extends('layouts.public')

@section('content')
    <section class="bg-kertas py-10 sm:py-16">
        <div class="mx-auto max-w-3xl px-5 sm:px-8">
            <div class="rounded-2xl border border-garis bg-kartu p-6 sm:p-10">
                <x-ui.badge variant="live">Siap dikirim ke WhatsApp resmi</x-ui.badge>

                <h1 class="mt-4 font-display text-3xl font-bold tracking-[-0.02em] text-tinta sm:text-4xl">
                    Ringkasan Pesanan Anda
                </h1>

                <p class="mt-2.5 text-sm leading-relaxed text-lumut">
                    Klik tombol di bawah untuk membuka WhatsApp dengan format pesan yang sudah disiapkan. Membuka WhatsApp belum berarti pesanan atau pembayaran telah dikonfirmasi; konfirmasi dan pembayaran disepakati langsung bersama pengelola. Keranjang belanja Anda tetap tersimpan hingga Anda mengosongkannya.
                </p>

                <div class="mt-6 rounded-xl border border-garis bg-kertas p-5 sm:p-6">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-lumut">Detail Menu</h2>
                    <ul class="mt-3 divide-y divide-garis text-sm">
                        @foreach ($summary->eligibleItems as $item)
                            <li class="flex items-center justify-between gap-4 py-3">
                                <span>
                                    <span class="font-semibold text-tinta">{{ $item->quantity }}x {{ $item->name }}</span>
                                    <span class="block text-xs tabular-nums text-lumut">{{ $item->unitPriceFormatted() }} / pcs</span>
                                </span>
                                <span class="font-bold tabular-nums text-tinta">{{ $item->lineTotalFormatted() }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-3 flex items-center justify-between border-t border-garis pt-4">
                        <span class="text-sm font-bold text-tinta">Total Harga</span>
                        <span class="font-sans text-2xl font-bold tabular-nums text-sambal">{{ $summary->subtotalFormatted() }}</span>
                    </div>
                </div>

                @if (! empty($messagePreview))
                    <div class="mt-6">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-lumut">Pratinjau Pesan WhatsApp</h2>
                        <pre class="mt-2 whitespace-pre-wrap rounded-xl border border-emerald-border bg-emerald-soft/60 p-4 font-sans text-sm leading-relaxed text-tinta">{{ $messagePreview }}</pre>
                    </div>
                @endif

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-sambal px-7 text-base font-semibold text-white transition-colors hover:bg-sambal-dark"
                    >
                        <x-icon name="message-circle" class="h-5 w-5" />
                        <span>Buka WhatsApp Sekarang</span>
                    </a>
                    <a
                        href="{{ route('cart.index') }}"
                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-garis bg-kertas px-6 text-sm font-semibold text-tinta transition-colors hover:border-tinta"
                    >
                        <x-icon name="arrow-left" class="h-4 w-4" />
                        <span>Kembali ke keranjang</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
