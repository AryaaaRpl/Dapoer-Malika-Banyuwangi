@extends('layouts.admin')

@section('title', 'Edit Produk')
@section('heading', 'Edit Produk: ' . $product->name)

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('admin.products.index') }}">Produk</a>
    <span aria-hidden="true">/</span>
    <span class="text-tinta">{{ $product->name }}</span>
@endsection

@section('header-actions')
    <a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn--quiet">
        <x-icon name="arrow-left" class="h-4 w-4" />
        <span>Kembali</span>
    </a>
@endsection

@section('content')
    <div class="adm-split">
        <div>
            {{-- Product Attributes Form --}}
            <section class="adm-section" style="margin-top: 0;">
                <h2 class="adm-h2">Informasi Produk</h2>
                <p class="adm-lede">Perbarui detail menu, harga resmi, ketersediaan, dan metadata pencarian.</p>

                <form method="POST" action="{{ route('admin.products.update', $product) }}" class="adm-stack" style="margin-top: 1.5rem;" data-loading-form>
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="category_id" class="adm-label">Kategori</label>
                        <select id="category_id" name="category_id" required class="adm-input">
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>
                                    {{ $category->name }}{{ $category->is_active ? '' : ' (Nonaktif)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="adm-grid-2">
                        <div>
                            <label for="name" class="adm-label">Nama produk</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $product->name) }}"
                                required
                                maxlength="180"
                                placeholder="Contoh: Nasi Tempong Ayam"
                                class="adm-input"
                            >
                        </div>

                        <div>
                            <label for="slug" class="adm-label">Slug</label>
                            <input
                                id="slug"
                                name="slug"
                                type="text"
                                value="{{ old('slug', $product->slug) }}"
                                required
                                maxlength="200"
                                placeholder="Contoh: nasi-tempong-ayam"
                                class="adm-input adm-mono"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="price_display" class="adm-label">Harga (Rupiah, bilangan bulat)</label>
                        @php
                            $rawPrice = old('price', $product->price);
                            $formattedPrice = ($rawPrice !== null && $rawPrice !== '' && is_numeric($rawPrice))
                                ? number_format((int) $rawPrice, 0, ',', '.')
                                : (is_string($rawPrice) ? $rawPrice : '');
                        @endphp
                        <div class="adm-affix">
                            <span>Rp</span>
                            <input
                                id="price_display"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                data-rupiah-input
                                data-rupiah-target="price"
                                value="{{ $formattedPrice }}"
                                placeholder="Contoh: 25.000"
                                required
                            >
                            <input type="hidden" id="price" name="price" value="{{ $rawPrice }}">
                        </div>
                    </div>

                    <div>
                        <label for="description" class="adm-label">Deskripsi</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            required
                            maxlength="10000"
                            placeholder="Contoh: Nasi hangat dengan sambal tempong khas Banyuwangi, ayam goreng, lalapan, dan lauk pelengkap."
                            class="adm-input"
                        >{{ old('description', $product->description) }}</textarea>
                    </div>

                    <div class="rounded-xl border border-garis bg-kertas p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-lumut mb-2">Opsi Ketersediaan &amp; Sorotan</p>
                        <label for="is_available" class="adm-check">
                            <input id="is_available" type="checkbox" name="is_available" value="1" @checked(old('is_available', $product->is_available))>
                            Produk tersedia
                        </label>
                        <label for="is_featured" class="adm-check">
                            <input id="is_featured" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))>
                            Produk unggulan
                        </label>
                    </div>

                    <fieldset class="adm-section">
                        <legend class="adm-h2" style="font-size: 1.0625rem;">Untuk mesin pencari (SEO)</legend>

                        <div class="adm-grid-2" style="margin-top: 1rem;">
                            <div>
                                <label for="meta_title" class="adm-label">Meta Title (SEO)</label>
                                <input
                                    id="meta_title"
                                    name="meta_title"
                                    type="text"
                                    value="{{ old('meta_title', $product->meta_title) }}"
                                    maxlength="160"
                                    placeholder="Contoh: Nasi Tempong Ayam — Dapoer Malika"
                                    class="adm-input"
                                >
                            </div>
                            <div>
                                <label for="meta_description" class="adm-label">Meta Description (SEO)</label>
                                <input
                                    id="meta_description"
                                    name="meta_description"
                                    type="text"
                                    value="{{ old('meta_description', $product->meta_description) }}"
                                    maxlength="320"
                                    placeholder="Contoh: Pesan Nasi Tempong Ayam khas Banyuwangi segar dan nikmat via WhatsApp."
                                    class="adm-input"
                                >
                            </div>
                        </div>
                    </fieldset>

                    <div class="adm-formfoot">
                        <button type="submit" class="adm-btn adm-btn--primary">Simpan Perubahan</button>
                    </div>
                </form>
            </section>

            {{-- Product Gallery Management --}}
            @if (! $product->trashed())
                <section aria-labelledby="gallery-heading" class="adm-section">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="gallery-heading" class="adm-h2">Galeri Gambar ({{ $product->images->count() }})</h2>
                        <span class="adm-hint" style="margin-top: 0;">Maks 5 MB/file (JPG, PNG, WebP)</span>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.products.images.store', $product) }}"
                        enctype="multipart/form-data"
                        data-loading-form
                    >
                        @csrf
                        <div class="adm-dropzone">
                            <label for="images-upload" class="sr-only">Pilih gambar produk</label>
                            <input
                                id="images-upload"
                                name="images[]"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp"
                                required
                                data-upload-preview-input
                                data-upload-preview-target="#upload-preview-grid"
                            >
                            <button type="submit" class="adm-btn adm-btn--primary">
                                <x-icon name="upload" class="h-4 w-4" />
                                <span>Unggah Gambar</span>
                            </button>
                        </div>
                        <div id="upload-preview-grid" data-upload-preview-grid class="adm-upload-preview hidden" aria-live="polite"></div>
                    </form>

                    @if ($product->images->isEmpty())
                        <div class="adm-empty">
                            <span class="dash-empty__icon" aria-hidden="true">
                                <x-icon name="image" class="h-5 w-5" />
                            </span>
                            <p>Belum ada gambar. Produk berstatus Draf boleh tanpa gambar, tetapi wajib memiliki minimal satu gambar untuk ditayangkan.</p>
                        </div>
                    @else
                        <div class="adm-gallery">
                            @foreach ($product->images as $index => $image)
                                <article class="adm-gallery__card">
                                    <div class="adm-gallery__img">
                                        <img
                                            src="{{ $image->disk === 'public' ? '/storage/' . ltrim($image->path, '/') : \Illuminate\Support\Facades\Storage::disk($image->disk)->url($image->path) }}"
                                            alt="{{ $image->alt_text ?? $product->name }}"
                                            loading="lazy"
                                            decoding="async"
                                        >
                                    </div>
                                    <div class="adm-gallery__meta">
                                        <span>Urutan #{{ $image->sort_order }}</span>
                                        @if ($image->is_primary)
                                            <span class="adm-status adm-status--draft">Utama</span>
                                        @endif
                                    </div>

                                    <div class="adm-gallery__tools">
                                        @if ($product->images->count() > 1 && $index > 0)
                                            @php
                                                $ids = $product->images->pluck('id')->all();
                                                $movedLeft = $ids;
                                                [$movedLeft[$index - 1], $movedLeft[$index]] = [$movedLeft[$index], $movedLeft[$index - 1]];
                                            @endphp
                                            <form method="POST" action="{{ route('admin.products.images.reorder', $product) }}">
                                                @csrf
                                                @method('PATCH')
                                                @foreach ($movedLeft as $orderedId)
                                                    <input type="hidden" name="order[]" value="{{ $orderedId }}">
                                                @endforeach
                                                <button type="submit" aria-label="Geser gambar ke kiri" class="adm-btn adm-btn--quiet adm-btn--sm">
                                                    <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                                                </button>
                                            </form>
                                        @endif

                                        @if ($product->images->count() > 1 && $index < $product->images->count() - 1)
                                            @php
                                                $ids = $product->images->pluck('id')->all();
                                                $movedRight = $ids;
                                                [$movedRight[$index], $movedRight[$index + 1]] = [$movedRight[$index + 1], $movedRight[$index]];
                                            @endphp
                                            <form method="POST" action="{{ route('admin.products.images.reorder', $product) }}">
                                                @csrf
                                                @method('PATCH')
                                                @foreach ($movedRight as $orderedId)
                                                    <input type="hidden" name="order[]" value="{{ $orderedId }}">
                                                @endforeach
                                                <button type="submit" aria-label="Geser gambar ke kanan" class="adm-btn adm-btn--quiet adm-btn--sm">
                                                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                                </button>
                                            </form>
                                        @endif

                                        @if (! $image->is_primary)
                                            <form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="adm-btn adm-btn--quiet adm-btn--sm">Jadikan Utama</button>
                                            </form>
                                        @endif

                                        <form
                                            method="POST"
                                            action="{{ route('admin.products.images.destroy', [$product, $image]) }}"
                                            data-confirm-title="Hapus Gambar Galeri"
                                            data-confirm-message="Hapus gambar ini dari galeri produk?"
                                            data-confirm-action="Hapus Gambar"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="adm-btn adm-btn--danger adm-btn--sm">Hapus</button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </div>

        {{-- Lifecycle Actions Panel --}}
        <aside class="adm-aside">
            <h2 class="adm-h2" style="font-size: 1.125rem;">Status Lifecycle</h2>
            <div class="mt-3">
                @if ($product->trashed())
                    <span class="adm-status adm-status--bad">Soft Deleted (Tempat Sampah)</span>
                @elseif ($product->archived_at !== null)
                    <span class="adm-status adm-status--muted">Archived (Diarsipkan)</span>
                @elseif ($product->is_published)
                    <span class="adm-status adm-status--live">Published (Tayang)</span>
                @else
                    <span class="adm-status adm-status--draft">Draft (Draf)</span>
                @endif
            </div>

            @if (! $product->trashed() && ! $product->is_published && $product->archived_at === null && $product->images->isEmpty())
                <div class="adm-note">
                    Unggah minimal 1 gambar di galeri sebelum menayangkan produk ke website publik.
                </div>
            @endif

            <div class="adm-stack mt-5">
                @if ($product->trashed())
                    <form method="POST" action="{{ route('admin.products.restore', $product) }}">
                        @csrf
                        <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">Pulihkan ke Draf</button>
                    </form>
                @elseif ($product->archived_at !== null)
                    <form method="POST" action="{{ route('admin.products.unarchive', $product) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">Keluarkan dari Arsip (ke Draf)</button>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('admin.products.destroy', $product) }}"
                        data-confirm-title="Pindahkan ke Tempat Sampah"
                        data-confirm-message="Pindahkan produk &quot;{{ $product->name }}&quot; ke tempat sampah?"
                        data-confirm-action="Pindahkan"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="adm-btn adm-btn--danger adm-btn--block">Pindahkan ke Tempat Sampah</button>
                    </form>
                @else
                    @if ($product->is_published)
                        <form method="POST" action="{{ route('admin.products.unpublish', $product) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="adm-btn adm-btn--quiet adm-btn--block">Kembalikan ke Draf</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.products.publish', $product) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">Tayangkan Produk</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('admin.products.archive', $product) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="adm-btn adm-btn--quiet adm-btn--block">Arsipkan Produk</button>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('admin.products.destroy', $product) }}"
                        data-confirm-title="Pindahkan ke Tempat Sampah"
                        data-confirm-message="Produk &quot;{{ $product->name }}&quot; akan dipindahkan ke tempat sampah dan tidak lagi tayang di publik. Lanjutkan?"
                        data-confirm-action="Pindahkan"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="adm-btn adm-btn--danger adm-btn--block">Pindahkan ke Tempat Sampah</button>
                    </form>
                @endif
            </div>
        </aside>
    </div>
@endsection
