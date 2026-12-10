@extends('layouts.admin')

@section('title', 'Dasbor Admin')
@section('heading', 'Ringkasan Katalog & Sistem')

@section('header-actions')
    <a href="{{ route('admin.products.create') }}" class="adm-btn adm-btn--primary">
        <x-icon name="plus" class="h-4 w-4" />
        <span>Tambah Produk</span>
    </a>
@endsection

@section('content')
    <div class="dash-stack">
        {{-- Editorial Greeting & Compact Quick Actions --}}
        <section aria-label="Sambutan Pengelola" class="dash-welcome">
            <div>
                <p class="dash-welcome__eyebrow">Ringkasan Operasional</p>
                <h2 class="dash-welcome__title">Selamat datang, {{ $userName }}</h2>
                <p class="dash-welcome__sub">
                    @if ($productsAvailable)
                        Saat ini terdapat <strong>{{ $productMetrics['published'] }}</strong> produk tayang dari total <strong>{{ $productMetrics['total'] }}</strong> produk terdaftar di etalase Dapoer Malika Banyuwangi.
                    @else
                        Kelola daftar produk, kategori menu, dan pengaturan pesan WhatsApp resmi dari satu tempat.
                    @endif
                </p>
            </div>

            <div class="dash-quick-bar">
                <a href="{{ route('admin.products.index') }}" class="dash-quick-pill">
                    <x-icon name="package" class="h-4 w-4" />
                    <span>Kelola Produk</span>
                </a>
                <a href="{{ route('admin.categories.create') }}" class="dash-quick-pill">
                    <x-icon name="folder-plus" class="h-4 w-4" />
                    <span>Kategori Baru</span>
                </a>
                <a href="{{ route('admin.whatsapp-templates.index') }}" class="dash-quick-pill">
                    <x-icon name="message-square" class="h-4 w-4" />
                    <span>Template WA</span>
                </a>
                <a href="{{ route('admin.whatsapp-settings.index') }}" class="dash-quick-pill">
                    <x-icon name="phone" class="h-4 w-4" />
                    <span>Nomor WA</span>
                </a>
            </div>
        </section>

        {{-- Statistik Produk --}}
        <section aria-labelledby="section-overview" class="dash-card">
            <div class="dash-card__head">
                <div class="dash-card__title-group">
                    <span class="dash-icon-badge dash-icon-badge--accent" aria-hidden="true">
                        <x-icon name="package" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 id="section-overview" class="dash-card__title">Statistik Produk</h2>
                        @if ($productsAvailable)
                            <p class="dash-card__lede">
                                {{ $productMetrics['published'] }} dari {{ $productMetrics['total'] }} produk sedang tayang di website.
                                @if ($productMetrics['draft'] > 0)
                                    {{ $productMetrics['draft'] }} produk masih berstatus draf dan belum terlihat pelanggan.
                                @endif
                            </p>
                        @endif
                    </div>
                </div>
                @if ($productsAvailable)
                    <a href="{{ route('admin.products.index') }}" class="dash-action-link">
                        <span>Buka daftar produk</span>
                        <x-icon name="arrow-up-right" class="h-4 w-4" />
                    </a>
                @endif
            </div>

            @if ($productsAvailable)
                @php
                    $totalProducts = max((int) $productMetrics['total'], 0);
                    $publishedPct = $totalProducts > 0 ? round(($productMetrics['published'] / $totalProducts) * 100, 2) : 0;
                    $draftPct = $totalProducts > 0 ? round(($productMetrics['draft'] / $totalProducts) * 100, 2) : 0;
                    $archivedPct = $totalProducts > 0 ? round(($productMetrics['archived'] / $totalProducts) * 100, 2) : 0;
                    $deletedPct = $totalProducts > 0 ? round(($productMetrics['soft_deleted'] / $totalProducts) * 100, 2) : 0;
                @endphp

                <dl class="dash-kpi-grid">
                    <div class="dash-kpi dash-kpi--primary">
                        <div class="dash-kpi__top">
                            <dt class="dash-kpi__label">Total produk</dt>
                            <span class="dash-kpi__icon" aria-hidden="true">
                                <x-icon name="layers" class="h-4 w-4" />
                            </span>
                        </div>
                        <dd class="dash-kpi__value">{{ $productMetrics['total'] }}</dd>
                    </div>

                    <div class="dash-kpi dash-kpi--live">
                        <div class="dash-kpi__top">
                            <dt class="dash-kpi__label">Produk tayang</dt>
                            <span class="dash-kpi__icon" aria-hidden="true">
                                <x-icon name="check-circle-2" class="h-4 w-4" />
                            </span>
                        </div>
                        <dd class="dash-kpi__value">{{ $productMetrics['published'] }}</dd>
                    </div>

                    <div class="dash-kpi dash-kpi--draft">
                        <div class="dash-kpi__top">
                            <dt class="dash-kpi__label">Draf</dt>
                            <span class="dash-kpi__icon" aria-hidden="true">
                                <x-icon name="file-edit" class="h-4 w-4" />
                            </span>
                        </div>
                        <dd class="dash-kpi__value">{{ $productMetrics['draft'] }}</dd>
                    </div>

                    <div class="dash-kpi">
                        <div class="dash-kpi__top">
                            <dt class="dash-kpi__label">Diarsipkan</dt>
                            <span class="dash-kpi__icon" aria-hidden="true">
                                <x-icon name="archive" class="h-4 w-4" />
                            </span>
                        </div>
                        <dd class="dash-kpi__value">{{ $productMetrics['archived'] }}</dd>
                    </div>

                    <div class="dash-kpi {{ $productMetrics['soft_deleted'] > 0 ? 'dash-kpi--danger' : '' }}">
                        <div class="dash-kpi__top">
                            <dt class="dash-kpi__label">Terhapus sementara</dt>
                            <span class="dash-kpi__icon" aria-hidden="true">
                                <x-icon name="trash-2" class="h-4 w-4" />
                            </span>
                        </div>
                        <dd class="dash-kpi__value">{{ $productMetrics['soft_deleted'] }}</dd>
                    </div>
                </dl>

                @if ($totalProducts > 0)
                    <div class="dash-meter" aria-hidden="true">
                        <div class="dash-meter__track">
                            @if ($productMetrics['published'] > 0)
                                <span class="dash-meter__seg dash-meter__seg--live" style="width: {{ $publishedPct }}%;"></span>
                            @endif
                            @if ($productMetrics['draft'] > 0)
                                <span class="dash-meter__seg dash-meter__seg--draft" style="width: {{ $draftPct }}%;"></span>
                            @endif
                            @if ($productMetrics['archived'] > 0)
                                <span class="dash-meter__seg dash-meter__seg--archive" style="width: {{ $archivedPct }}%;"></span>
                            @endif
                            @if ($productMetrics['soft_deleted'] > 0)
                                <span class="dash-meter__seg dash-meter__seg--danger" style="width: {{ $deletedPct }}%;"></span>
                            @endif
                        </div>
                    </div>
                @endif
            @else
                <div class="dash-notice">
                    <span class="dash-notice__icon" aria-hidden="true">
                        <x-icon name="alert-triangle" class="h-4 w-4" />
                    </span>
                    <p>Tabel produk belum tersedia (menunggu migrasi). Angka produk akan muncul otomatis setelah migrasi dijalankan.</p>
                </div>
            @endif
        </section>

        {{-- Statistik Kategori & WhatsApp --}}
        <section aria-labelledby="section-categories-wa">
            <h2 id="section-categories-wa" class="sr-only">Statistik kategori dan template WhatsApp</h2>

            <div class="dash-pair">
                <div class="dash-card">
                    <div class="dash-card__head">
                        <div class="dash-card__title-group">
                            <span class="dash-icon-badge dash-icon-badge--live" aria-hidden="true">
                                <x-icon name="folder" class="h-5 w-5" />
                            </span>
                            <div>
                                <h3 class="dash-card__title">Statistik Kategori</h3>
                                <p class="dash-card__lede">Kategori aktif muncul di filter menu publik.</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.categories.index') }}" class="dash-action-link">
                            <span>Kelola</span>
                            <x-icon name="arrow-up-right" class="h-4 w-4" />
                        </a>
                    </div>

                    @if ($categoriesAvailable)
                        <dl class="dash-mini-grid">
                            <div class="dash-mini-stat">
                                <dt>Total kategori</dt>
                                <dd>{{ $categoryMetrics['total'] }}</dd>
                            </div>
                            <div class="dash-mini-stat dash-mini-stat--live">
                                <dt>Kategori aktif</dt>
                                <dd>{{ $categoryMetrics['active'] }}</dd>
                            </div>
                        </dl>
                    @else
                        <div class="dash-notice">
                            <span class="dash-notice__icon" aria-hidden="true">
                                <x-icon name="alert-triangle" class="h-4 w-4" />
                            </span>
                            <p>
                                Tabel <code class="adm-mono">categories</code> belum dimigrasi. Jumlah kategori akan tampil otomatis setelah skema kategori tersedia.
                            </p>
                        </div>
                    @endif
                </div>

                <div class="dash-card">
                    <div class="dash-card__head">
                        <div class="dash-card__title-group">
                            <span class="dash-icon-badge dash-icon-badge--draft" aria-hidden="true">
                                <x-icon name="message-square" class="h-5 w-5" />
                            </span>
                            <div>
                                <h3 class="dash-card__title">Template WhatsApp</h3>
                                <p class="dash-card__lede">Format pesan otomatis untuk setiap alur kontak.</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.whatsapp-templates.index') }}" class="dash-action-link">
                            <span>Kelola</span>
                            <x-icon name="arrow-up-right" class="h-4 w-4" />
                        </a>
                    </div>

                    @if ($whatsappAvailable)
                        <dl class="dash-mini-grid">
                            <div class="dash-mini-stat">
                                <dt>Konteks terdaftar</dt>
                                <dd>{{ $whatsappMetrics['contexts'] }}</dd>
                            </div>
                            <div class="dash-mini-stat dash-mini-stat--live">
                                <dt>Template aktif</dt>
                                <dd>{{ $whatsappMetrics['active_templates'] }}</dd>
                            </div>
                        </dl>
                    @else
                        <div class="dash-notice">
                            <span class="dash-notice__icon" aria-hidden="true">
                                <x-icon name="alert-triangle" class="h-4 w-4" />
                            </span>
                            <p>Tabel template WhatsApp belum tersedia pada database aktif saat ini.</p>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Produk Terbaru --}}
        <section aria-labelledby="section-recent-products" class="dash-card dash-card--flush">
            <div class="dash-card__head">
                <div class="dash-card__title-group">
                    <span class="dash-icon-badge" aria-hidden="true">
                        <x-icon name="tag" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 id="section-recent-products" class="dash-card__title">Produk Terbaru</h2>
                        <p class="dash-card__lede">Lima produk yang paling baru diperbarui di katalog.</p>
                    </div>
                </div>
                <a href="{{ route('admin.products.index') }}" class="dash-action-link">
                    <span>Kelola produk</span>
                    <x-icon name="arrow-up-right" class="h-4 w-4" />
                </a>
            </div>

            @if (! $productsAvailable)
                <div class="p-6">
                    <div class="dash-notice">
                        <span class="dash-notice__icon" aria-hidden="true">
                            <x-icon name="alert-triangle" class="h-4 w-4" />
                        </span>
                        <p>
                            Data produk terbaru belum tersedia karena tabel <code class="adm-mono">products</code> belum dimigrasi.
                        </p>
                    </div>
                </div>
            @elseif (count($recentProducts) === 0)
                <div class="dash-empty">
                    <span class="dash-empty__icon" aria-hidden="true">
                        <x-icon name="inbox" class="h-5 w-5" />
                    </span>
                    <p>Belum ada produk yang tersimpan di database.</p>
                    <a href="{{ route('admin.products.create') }}" class="adm-btn adm-btn--primary adm-btn--sm mt-1">
                        <x-icon name="plus" class="h-4 w-4" />
                        <span>Tambah Produk Pertama</span>
                    </a>
                </div>
            @else
                <div class="dash-table-wrap">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th scope="col">Nama produk</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Harga</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="is-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentProducts as $product)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.products.edit', $product->id) }}" class="dash-table__name">{{ $product->name }}</a>
                                    </td>
                                    <td>
                                        <span class="dash-cat-chip">{{ $product->category_name ?? '—' }}</span>
                                    </td>
                                    <td class="dash-price">Rp {{ number_format((int) $product->price, 0, ',', '.') }}</td>
                                    <td>
                                        @if ($product->archived_at !== null)
                                            <span class="dash-badge dash-badge--muted">Diarsipkan</span>
                                        @elseif ($product->is_published)
                                            <span class="dash-badge dash-badge--live">Tayang</span>
                                        @else
                                            <span class="dash-badge dash-badge--draft">Draf</span>
                                        @endif
                                    </td>
                                    <td class="is-right">
                                        <a href="{{ route('admin.products.edit', $product->id) }}" class="adm-btn adm-btn--quiet adm-btn--sm">
                                            Edit
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
