@extends('layouts.admin')

@section('title', 'Dasbor Admin')
@section('eyebrow', 'Dasbor Operasional')
@section('heading', 'Ringkasan Katalog & Sistem')

@section('content')
    <section aria-labelledby="section-overview">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="section-overview" class="font-display text-lg font-extrabold tracking-[-0.02em] text-tinta">
                Statistik Produk
            </h2>
            @if (! $productsAvailable)
                <span class="rounded border border-garis bg-daun-soft px-2.5 py-1 text-xs font-medium text-lumut">
                    Tabel produk belum tersedia (menunggu migrasi)
                </span>
            @endif
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ([
                ['label' => 'Total Produk', 'value' => $productMetrics['total'], 'tone' => 'text-tinta'],
                ['label' => 'Produk Tayang', 'value' => $productMetrics['published'], 'tone' => 'text-daun'],
                ['label' => 'Draf', 'value' => $productMetrics['draft'], 'tone' => 'text-lumut'],
                ['label' => 'Diarsipkan', 'value' => $productMetrics['archived'], 'tone' => 'text-lumut'],
                ['label' => 'Terhapus Sementara', 'value' => $productMetrics['soft_deleted'], 'tone' => 'text-sambal'],
            ] as $card)
                <article class="rounded-lg border border-garis bg-white/75 p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-lumut">{{ $card['label'] }}</p>
                    @if ($productsAvailable)
                        <p class="mt-2 font-display text-3xl font-extrabold tracking-[-0.03em] {{ $card['tone'] }}">{{ $card['value'] }}</p>
                    @else
                        <p class="mt-2 text-sm font-semibold text-lumut">Belum tersedia</p>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="section-categories-wa" class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="rounded-lg border border-garis bg-white/75 p-6">
            <div class="flex items-start justify-between gap-3">
                <h2 id="section-categories-wa" class="font-display text-lg font-extrabold tracking-[-0.02em] text-tinta">
                    Statistik Kategori
                </h2>
                @if (! $categoriesAvailable)
                    <span class="rounded border border-garis bg-daun-soft px-2 py-0.5 text-[11px] font-medium text-lumut">
                        Tabel belum tersedia
                    </span>
                @endif
            </div>

            @if ($categoriesAvailable)
                <dl class="mt-4 grid grid-cols-2 gap-4">
                    <div class="rounded-md border border-garis bg-kertas p-4">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-lumut">Total Kategori</dt>
                        <dd class="mt-1 font-display text-2xl font-extrabold tracking-[-0.02em] text-tinta">{{ $categoryMetrics['total'] }}</dd>
                    </div>
                    <div class="rounded-md border border-garis bg-kertas p-4">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-lumut">Kategori Aktif</dt>
                        <dd class="mt-1 font-display text-2xl font-extrabold tracking-[-0.02em] text-daun">{{ $categoryMetrics['active'] }}</dd>
                    </div>
                </dl>
            @else
                <p class="mt-3 text-sm leading-relaxed text-lumut">
                    Tabel <code class="rounded bg-daun-soft px-1.5 py-0.5 text-xs">categories</code> belum dimigrasi. Jumlah kategori akan tampil otomatis setelah skema kategori tersedia.
                </p>
            @endif
        </div>

        <div class="rounded-lg border border-garis bg-white/75 p-6">
            <div class="flex items-start justify-between gap-3">
                <h2 class="font-display text-lg font-extrabold tracking-[-0.02em] text-tinta">
                    Template WhatsApp
                </h2>
                @if (! $whatsappAvailable)
                    <span class="rounded border border-garis bg-daun-soft px-2 py-0.5 text-[11px] font-medium text-lumut">
                        Tabel belum tersedia
                    </span>
                @endif
            </div>

            @if ($whatsappAvailable)
                <dl class="mt-4 grid grid-cols-2 gap-4">
                    <div class="rounded-md border border-garis bg-kertas p-4">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-lumut">Konteks Terdaftar</dt>
                        <dd class="mt-1 font-display text-2xl font-extrabold tracking-[-0.02em] text-tinta">{{ $whatsappMetrics['contexts'] }}</dd>
                    </div>
                    <div class="rounded-md border border-garis bg-kertas p-4">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-lumut">Template Aktif</dt>
                        <dd class="mt-1 font-display text-2xl font-extrabold tracking-[-0.02em] text-daun">{{ $whatsappMetrics['active_templates'] }}</dd>
                    </div>
                </dl>
            @else
                <p class="mt-3 text-sm leading-relaxed text-lumut">
                    Tabel template WhatsApp belum tersedia pada database aktif saat ini.
                </p>
            @endif
        </div>
    </section>

    <section aria-labelledby="section-recent-products" class="rounded-lg border border-garis bg-white/75 p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="section-recent-products" class="font-display text-lg font-extrabold tracking-[-0.02em] text-tinta">
                Produk Terbaru
            </h2>
            <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold uppercase tracking-[0.12em] text-daun hover:text-sambal">
                Kelola Produk &rarr;
            </a>
        </div>

        @if (! $productsAvailable)
            <p class="mt-3 text-sm text-lumut">
                Data produk terbaru belum tersedia karena tabel <code class="rounded bg-daun-soft px-1.5 py-0.5 text-xs">products</code> belum dimigrasi.
            </p>
        @elseif (count($recentProducts) === 0)
            <p class="mt-3 text-sm text-lumut">
                Belum ada produk yang tersimpan di database.
            </p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-garis text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold uppercase tracking-[0.12em] text-lumut">
                            <th scope="col" class="py-3 pr-4">Nama Produk</th>
                            <th scope="col" class="py-3 pr-4">Kategori</th>
                            <th scope="col" class="py-3 pr-4">Harga</th>
                            <th scope="col" class="py-3 pr-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis/70">
                        @foreach ($recentProducts as $product)
                            <tr>
                                <td class="py-3 pr-4 font-medium text-tinta">
                                    <a href="{{ route('admin.products.edit', $product->id) }}" class="hover:text-sambal">
                                        {{ $product->name }}
                                    </a>
                                </td>
                                <td class="py-3 pr-4 text-lumut">{{ $product->category_name ?? '—' }}</td>
                                <td class="py-3 pr-4 text-tinta">Rp {{ number_format((int) $product->price, 0, ',', '.') }}</td>
                                <td class="py-3 pr-4">
                                    @if ($product->archived_at !== null)
                                        <span class="rounded bg-daun-soft px-2 py-0.5 text-xs font-medium text-lumut">Diarsipkan</span>
                                    @elseif ($product->is_published)
                                        <span class="rounded bg-daun-soft px-2 py-0.5 text-xs font-semibold text-daun">Tayang</span>
                                    @else
                                        <span class="rounded bg-daun-soft px-2 py-0.5 text-xs font-medium text-lumut">Draf</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section aria-labelledby="section-quick-nav">
        <h2 id="section-quick-nav" class="font-display text-lg font-extrabold tracking-[-0.02em] text-tinta">
            Navigasi Cepat Modul
        </h2>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('admin.products.index') }}" class="group rounded-lg border border-garis bg-white/75 p-5 transition-colors hover:border-daun">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-display text-base font-extrabold tracking-[-0.02em] text-tinta group-hover:text-daun">Produk</h3>
                    <span class="rounded bg-daun px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-kertas">Aktif</span>
                </div>
                <p class="mt-2 text-xs leading-relaxed text-lumut">Pengelolaan katalog produk, harga, ketersediaan, lifecycle, dan galeri gambar.</p>
                <p class="mt-3 text-[11px] font-semibold text-daun">Buka modul &rarr;</p>
            </a>

            <a href="{{ route('admin.categories.index') }}" class="group rounded-lg border border-garis bg-white/75 p-5 transition-colors hover:border-daun">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-display text-base font-extrabold tracking-[-0.02em] text-tinta group-hover:text-daun">Kategori</h3>
                    <span class="rounded bg-daun px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-kertas">Aktif</span>
                </div>
                <p class="mt-2 text-xs leading-relaxed text-lumut">Pengelompokan jenis makanan dan aktivasi kategori katalog publik.</p>
                <p class="mt-3 text-[11px] font-semibold text-daun">Buka modul &rarr;</p>
            </a>

            <div class="rounded-lg border border-garis bg-white/75 p-5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-display text-base font-extrabold tracking-[-0.02em] text-tinta">Template WhatsApp</h3>
                    <span class="rounded bg-daun-soft px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-lumut">Segera</span>
                </div>
                <p class="mt-2 text-xs leading-relaxed text-lumut">Template pesan kontekstual dengan variabel tervalidasi.</p>
                <p class="mt-3 text-[11px] font-medium text-lumut">Modul CRUD belum diaktifkan</p>
            </div>

            <div class="rounded-lg border border-garis bg-white/75 p-5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-display text-base font-extrabold tracking-[-0.02em] text-tinta">Pengaturan</h3>
                    <span class="rounded bg-daun-soft px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-lumut">Segera</span>
                </div>
                <p class="mt-2 text-xs leading-relaxed text-lumut">Konfigurasi nomor WhatsApp bisnis resmi dan parameter operasional.</p>
                <p class="mt-3 text-[11px] font-medium text-lumut">Modul belum diaktifkan</p>
            </div>
        </div>
    </section>
@endsection
