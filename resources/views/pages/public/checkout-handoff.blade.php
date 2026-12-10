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
                <span class="inline-flex items-center gap-2 rounded-full bg-daun-soft px-3.5 py-1.5 text-xs font-semibold text-daun">
                    Siap dikirim ke WhatsApp resmi
                </span>

                <h1 class="mt-4 font-display text-3xl font-extrabold tracking-[-0.03em] text-tinta sm:text-4xl">
                    Ringkasan Pesanan Anda
                </h1>

                <p class="mt-2 text-sm leading-relaxed text-lumut">
                    Klik tombol di bawah untuk membuka WhatsApp dengan format pesan yang sudah disiapkan. Membuka WhatsApp belum berarti pesanan atau pembayaran telah dikonfirmasi; konfirmasi dan pembayaran disepakati langsung bersama pengelola. Keranjang belanja Anda tetap tersimpan hingga Anda mengosongkannya.
                </p>

                <div class="mt-6 rounded-xl border border-garis bg-kertas p-5">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-lumut">Detail Menu</h2>
                    <ul class="mt-3 divide-y divide-garis text-sm">
                        @foreach ($summary->eligibleItems as $item)
                            <li class="flex items-center justify-between gap-4 py-2.5">
                                <span>
                                    <span class="font-semibold text-tinta">{{ $item->quantity }}x {{ $item->name }}</span>
                                    <span class="block text-xs text-lumut">{{ $item->unitPriceFormatted() }} / pcs</span>
                                </span>
                                <span class="font-semibold text-tinta">{{ $item->lineTotalFormatted() }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-3 flex items-center justify-between border-t border-garis pt-3">
                        <span class="text-sm font-bold text-tinta">Total Harga</span>
                        <span class="font-display text-2xl font-extrabold tabular-nums text-daun">{{ $summary->subtotalFormatted() }}</span>
                    </div>
                </div>

                @if (! empty($messagePreview))
                    <div class="mt-6">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-lumut">Pratinjau Pesan WhatsApp</h2>
                        <pre class="mt-2 whitespace-pre-wrap rounded-xl border border-garis bg-daun-soft/50 p-4 font-sans text-sm leading-relaxed text-tinta">{{ $messagePreview }}</pre>
                    </div>
                @endif

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-12 flex-1 items-center justify-center rounded-xl bg-sambal px-7 text-base font-semibold text-white transition-colors hover:bg-sambal-dark"
                    >
                        Buka WhatsApp Sekarang
                    </a>
                    <a
                        href="{{ route('cart.index') }}"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl border border-garis bg-kertas px-6 text-sm font-semibold text-tinta transition-colors hover:border-tinta"
                    >
                        Kembali ke keranjang
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
