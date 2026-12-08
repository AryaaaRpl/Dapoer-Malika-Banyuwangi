@extends('layouts.admin')

@section('title', 'Dasbor Admin')
@section('heading', 'Ringkasan Katalog & Sistem')

@section('content')
    <section aria-labelledby="section-overview" class="adm-section">
        <h2 id="section-overview" class="adm-h2">Statistik Produk</h2>

        @if ($productsAvailable)
            <p class="adm-lede">
                {{ $productMetrics['published'] }} dari {{ $productMetrics['total'] }} produk sedang tayang di website.
                @if ($productMetrics['draft'] > 0)
                    {{ $productMetrics['draft'] }} produk masih berstatus draf dan belum terlihat pelanggan.
                @endif
            </p>

            <dl class="adm-ledger mt-6">
                <div class="adm-ledger__row">
                    <dt class="leader-dt">Total produk</dt>
                    <dd>{{ $productMetrics['total'] }}</dd>
                </div>
                <div class="adm-ledger__row">
                    <dt class="leader-dt">Produk tayang</dt>
                    <dd class="text-daun">{{ $productMetrics['published'] }}</dd>
                </div>
                <div class="adm-ledger__row">
                    <dt class="leader-dt">Draf</dt>
                    <dd>{{ $productMetrics['draft'] }}</dd>
                </div>
                <div class="adm-ledger__row">
                    <dt class="leader-dt">Diarsipkan</dt>
                    <dd>{{ $productMetrics['archived'] }}</dd>
                </div>
                <div class="adm-ledger__row">
                    <dt class="leader-dt">Terhapus sementara</dt>
                    <dd class="{{ $productMetrics['soft_deleted'] > 0 ? 'text-sambal' : '' }}">{{ $productMetrics['soft_deleted'] }}</dd>
                </div>
            </dl>
        @else
            <p class="adm-note">Tabel produk belum tersedia (menunggu migrasi). Angka produk akan muncul otomatis setelah migrasi dijalankan.</p>
        @endif
    </section>

    <section aria-labelledby="section-categories-wa" class="adm-section">
        <h2 id="section-categories-wa" class="sr-only">Statistik kategori dan template WhatsApp</h2>

        <div class="adm-ledger-pair">
            <div>
                <h3 class="adm-h2">Statistik Kategori</h3>

                @if ($categoriesAvailable)
                    <dl class="mt-4">
                        <div class="adm-ledger__row">
                            <dt class="leader-dt">Total kategori</dt>
                            <dd>{{ $categoryMetrics['total'] }}</dd>
                        </div>
                        <div class="adm-ledger__row">
                            <dt class="leader-dt">Kategori aktif</dt>
                            <dd class="text-daun">{{ $categoryMetrics['active'] }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="adm-note">
                        Tabel <code class="adm-mono">categories</code> belum dimigrasi. Jumlah kategori akan tampil otomatis setelah skema kategori tersedia.
                    </p>
                @endif
            </div>

            <div>
                <h3 class="adm-h2">Template WhatsApp</h3>

                @if ($whatsappAvailable)
                    <dl class="mt-4">
                        <div class="adm-ledger__row">
                            <dt class="leader-dt">Konteks terdaftar</dt>
                            <dd>{{ $whatsappMetrics['contexts'] }}</dd>
                        </div>
                        <div class="adm-ledger__row">
                            <dt class="leader-dt">Template aktif</dt>
                            <dd class="text-daun">{{ $whatsappMetrics['active_templates'] }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="adm-note">Tabel template WhatsApp belum tersedia pada database aktif saat ini.</p>
                @endif
            </div>
        </div>
    </section>

    <section aria-labelledby="section-recent-products" class="adm-section">
        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <h2 id="section-recent-products" class="adm-h2">Produk Terbaru</h2>
            <a href="{{ route('admin.products.index') }}" class="adm-link">Kelola produk</a>
        </div>

        @if (! $productsAvailable)
            <p class="adm-empty">
                Data produk terbaru belum tersedia karena tabel <code class="adm-mono">products</code> belum dimigrasi.
            </p>
        @elseif (count($recentProducts) === 0)
            <p class="adm-empty">Belum ada produk yang tersimpan di database.</p>
        @else
            <div class="adm-table-wrap mt-3">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Nama produk</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Harga</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentProducts as $product)
                            <tr>
                                <td class="adm-table__main">
                                    <a href="{{ route('admin.products.edit', $product->id) }}" class="hover:text-sambal">{{ $product->name }}</a>
                                </td>
                                <td class="text-lumut">{{ $product->category_name ?? 'â€”' }}</td>
                                <td>Rp {{ number_format((int) $product->price, 0, ',', '.') }}</td>
                                <td>
                                    @if ($product->archived_at !== null)
                                        <span class="adm-status adm-status--muted">Diarsipkan</span>
                                    @elseif ($product->is_published)
                                        <span class="adm-status adm-status--live">Tayang</span>
                                    @else
                                        <span class="adm-status adm-status--draft">Draf</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
