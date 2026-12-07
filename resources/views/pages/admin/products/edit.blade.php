@extends('layouts.admin')

@section('title', 'Edit Produk')
@section('eyebrow', 'Katalog')
@section('heading', 'Edit Produk: ' . $product->name)

@section('header-actions')
    <a
        href="{{ route('admin.products.index') }}"
        class="inline-flex min-h-10 items-center justify-center rounded-md border border-garis bg-kertas px-4 text-xs font-semibold uppercase tracking-[0.12em] text-tinta hover:border-daun"
    >
        &larr; Kembali
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            {{-- Product Attributes Form --}}
            <section class="rounded-lg border border-garis bg-white/80 p-6">
                <h2 class="font-display text-lg font-extrabold tracking-[-0.02em] text-tinta">Informasi Produk</h2>

                <form method="POST" action="{{ route('admin.products.update', $product) }}" class="mt-4 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="category_id" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Kategori</label>
                        <select
                            id="category_id"
                            name="category_id"
                            required
                            class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                        >
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>
                                    {{ $category->name }}{{ $category->is_active ? '' : ' (Nonaktif)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Nama Produk</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $product->name) }}"
                                required
                                maxlength="180"
                                class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="slug" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Slug</label>
                            <input
                                id="slug"
                                name="slug"
                                type="text"
                                value="{{ old('slug', $product->slug) }}"
                                required
                                maxlength="200"
                                class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 font-mono text-sm text-tinta focus:border-daun focus:outline-none"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="price" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Harga (Rupiah, bilangan bulat)</label>
                        <input
                            id="price"
                            name="price"
                            type="number"
                            min="0"
                            step="1"
                            value="{{ old('price', $product->price) }}"
                            required
                            class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none sm:max-w-xs"
                        >
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Deskripsi</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            required
                            maxlength="10000"
                            class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                        >{{ old('description', $product->description) }}</textarea>
                    </div>

                    <div class="flex flex-wrap gap-6">
                        <label class="inline-flex items-center gap-2.5 text-sm font-medium text-tinta">
                            <input
                                type="checkbox"
                                name="is_available"
                                value="1"
                                @checked(old('is_available', $product->is_available))
                                class="h-4 w-4 rounded border-garis text-daun focus:ring-sambal"
                            >
                            Produk tersedia
                        </label>

                        <label class="inline-flex items-center gap-2.5 text-sm font-medium text-tinta">
                            <input
                                type="checkbox"
                                name="is_featured"
                                value="1"
                                @checked(old('is_featured', $product->is_featured))
                                class="h-4 w-4 rounded border-garis text-daun focus:ring-sambal"
                            >
                            Produk unggulan
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-4 border-t border-garis pt-4 sm:grid-cols-2">
                        <div>
                            <label for="meta_title" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Meta Title (SEO)</label>
                            <input
                                id="meta_title"
                                name="meta_title"
                                type="text"
                                value="{{ old('meta_title', $product->meta_title) }}"
                                maxlength="160"
                                class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2 text-sm text-tinta focus:border-daun focus:outline-none"
                            >
                        </div>
                        <div>
                            <label for="meta_description" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Meta Description (SEO)</label>
                            <input
                                id="meta_description"
                                name="meta_description"
                                type="text"
                                value="{{ old('meta_description', $product->meta_description) }}"
                                maxlength="320"
                                class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2 text-sm text-tinta focus:border-daun focus:outline-none"
                            >
                        </div>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-md bg-daun px-6 text-xs font-semibold uppercase tracking-[0.14em] text-kertas transition-colors hover:bg-sambal"
                        >
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </section>

            {{-- Product Gallery Management --}}
            @if (! $product->trashed())
                <section aria-labelledby="gallery-heading" class="rounded-lg border border-garis bg-white/80 p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="gallery-heading" class="font-display text-lg font-extrabold tracking-[-0.02em] text-tinta">
                            Galeri Gambar ({{ $product->images->count() }})
                        </h2>
                        <span class="text-xs text-lumut">Maks 5 MB/file (JPG, PNG, WebP)</span>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.products.images.store', $product) }}"
                        enctype="multipart/form-data"
                        class="mt-4 flex flex-col gap-3 rounded-md border border-dashed border-garis bg-kertas p-4 sm:flex-row sm:items-center"
                    >
                        @csrf
                        <div class="flex-1">
                            <label for="images-upload" class="sr-only">Pilih gambar produk</label>
                            <input
                                id="images-upload"
                                name="images[]"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp"
                                required
                                class="block w-full text-sm text-lumut file:mr-4 file:rounded-md file:border-0 file:bg-daun file:px-4 file:py-2 file:text-xs file:font-semibold file:uppercase file:tracking-wider file:text-kertas hover:file:bg-sambal"
                            >
                        </div>
                        <button
                            type="submit"
                            class="inline-flex min-h-10 items-center justify-center rounded-md bg-daun px-5 text-xs font-semibold uppercase tracking-[0.12em] text-kertas hover:bg-sambal"
                        >
                            Unggah Gambar
                        </button>
                    </form>

                    @if ($product->images->isEmpty())
                        <p class="mt-4 text-sm text-lumut">
                            Belum ada gambar. Produk berstatus Draf boleh tanpa gambar, tetapi wajib memiliki minimal satu gambar untuk ditayangkan.
                        </p>
                    @else
                        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($product->images as $index => $image)
                                <article class="flex flex-col justify-between rounded-lg border border-garis bg-kertas p-3">
                                    <div>
                                        <div class="aspect-4/3 overflow-hidden rounded bg-daun-soft">
                                            <img
                                                src="{{ $image->disk === 'public' ? '/storage/' . ltrim($image->path, '/') : \Illuminate\Support\Facades\Storage::disk($image->disk)->url($image->path) }}"
                                                alt="{{ $image->alt_text ?? $product->name }}"
                                                class="h-full w-full object-cover"
                                            >
                                        </div>
                                        <div class="mt-2.5 flex items-center justify-between gap-2 text-xs">
                                            <span class="font-mono text-lumut">Urutan #{{ $image->sort_order }}</span>
                                            @if ($image->is_primary)
                                                <span class="rounded bg-kunyit px-2 py-0.5 text-[11px] font-semibold text-tinta">Utama</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-garis pt-3">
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
                                                <button
                                                    type="submit"
                                                    aria-label="Geser gambar ke kiri"
                                                    class="rounded border border-garis px-2 py-1 text-xs font-semibold text-lumut hover:border-daun hover:text-tinta"
                                                >
                                                    &larr;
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
                                                <button
                                                    type="submit"
                                                    aria-label="Geser gambar ke kanan"
                                                    class="rounded border border-garis px-2 py-1 text-xs font-semibold text-lumut hover:border-daun hover:text-tinta"
                                                >
                                                    &rarr;
                                                </button>
                                            </form>
                                        @endif

                                        @if (! $image->is_primary)
                                            <form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="rounded border border-daun px-2.5 py-1 text-xs font-semibold text-daun hover:bg-daun hover:text-kertas"
                                                >
                                                    Jadikan Utama
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="rounded border border-sambal/40 px-2.5 py-1 text-xs font-semibold text-sambal hover:bg-sambal hover:text-white"
                                            >
                                                Hapus
                                            </button>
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
        <aside class="space-y-4">
            <section class="rounded-lg border border-garis bg-white/80 p-5">
                <h2 class="font-display text-base font-extrabold text-tinta">Status Lifecycle</h2>
                <div class="mt-3">
                    @if ($product->trashed())
                        <span class="inline-block rounded bg-sambal/15 px-3 py-1 text-xs font-semibold text-sambal">Soft Deleted (Tempat Sampah)</span>
                    @elseif ($product->archived_at !== null)
                        <span class="inline-block rounded bg-daun-soft px-3 py-1 text-xs font-semibold text-lumut">Archived (Diarsipkan)</span>
                    @elseif ($product->is_published)
                        <span class="inline-block rounded bg-daun-soft px-3 py-1 text-xs font-semibold text-daun">Published (Tayang)</span>
                    @else
                        <span class="inline-block rounded bg-daun-soft px-3 py-1 text-xs font-semibold text-lumut">Draft (Draf)</span>
                    @endif
                </div>

                <div class="mt-4 space-y-2.5">
                    @if ($product->trashed())
                        <form method="POST" action="{{ route('admin.products.restore', $product) }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex min-h-10 w-full items-center justify-center rounded-md bg-daun px-4 text-xs font-semibold uppercase tracking-[0.12em] text-kertas hover:bg-sambal"
                            >
                                Pulihkan ke Draf
                            </button>
                        </form>
                    @elseif ($product->archived_at !== null)
                        <form method="POST" action="{{ route('admin.products.unarchive', $product) }}">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="inline-flex min-h-10 w-full items-center justify-center rounded-md bg-daun px-4 text-xs font-semibold uppercase tracking-[0.12em] text-kertas hover:bg-sambal"
                            >
                                Keluarkan dari Arsip (ke Draf)
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="inline-flex min-h-10 w-full items-center justify-center rounded-md border border-sambal px-4 text-xs font-semibold uppercase tracking-[0.12em] text-sambal hover:bg-sambal hover:text-white"
                            >
                                Pindahkan ke Tempat Sampah
                            </button>
                        </form>
                    @else
                        @if ($product->is_published)
                            <form method="POST" action="{{ route('admin.products.unpublish', $product) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="inline-flex min-h-10 w-full items-center justify-center rounded-md border border-daun px-4 text-xs font-semibold uppercase tracking-[0.12em] text-daun hover:bg-daun hover:text-kertas"
                                >
                                    Kembalikan ke Draf
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.products.publish', $product) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="inline-flex min-h-10 w-full items-center justify-center rounded-md bg-daun px-4 text-xs font-semibold uppercase tracking-[0.12em] text-kertas hover:bg-sambal"
                                >
                                    Tayangkan Produk
                                </button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('admin.products.archive', $product) }}">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="inline-flex min-h-10 w-full items-center justify-center rounded-md border border-garis px-4 text-xs font-semibold uppercase tracking-[0.12em] text-lumut hover:border-daun hover:text-tinta"
                            >
                                Arsipkan Produk
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="inline-flex min-h-10 w-full items-center justify-center rounded-md border border-sambal px-4 text-xs font-semibold uppercase tracking-[0.12em] text-sambal hover:bg-sambal hover:text-white"
                            >
                                Pindahkan ke Tempat Sampah
                            </button>
                        </form>
                    @endif
                </div>
            </section>
        </aside>
    </div>
@endsection
