@extends('layouts.admin')

@section('title', 'Template Pesan WhatsApp')
@section('heading', 'Template Pesan WhatsApp')

@section('header-actions')
    <a href="{{ route('admin.whatsapp-templates.create') }}" class="adm-btn adm-btn--primary">+ Buat Template Baru</a>
@endsection

@section('content')
    <p class="adm-lede" style="margin-top: 0;">
        Atur format pesan otomatis yang muncul di WhatsApp pelanggan untuk setiap tombol aksi di website. Hanya satu template yang aktif per jenis pesan.
    </p>

    @if ($contexts->isEmpty())
        <p class="adm-empty">
            Belum ada jenis pesan WhatsApp yang tersedia. Silakan muat ulang halaman untuk memuat daftar jenis pesan bawaan.
        </p>
    @else
        <div style="margin-top: 1rem;">
            @foreach ($contexts as $context)
                @php
                    $meta = $contextMetadata[$context->context_key] ?? null;
                    $catalog = $variableCatalogByContext[$context->context_key] ?? [];
                @endphp
                <section class="adm-section" aria-labelledby="ctx-{{ $context->id }}">
                    <h2 id="ctx-{{ $context->id }}" class="adm-h2">{{ $meta['label'] ?? $context->name }}</h2>
                    <p class="adm-lede">{{ $meta['when_used'] ?? $context->description }}</p>

                    @if (count($catalog) > 0)
                        <p class="adm-hint">
                            Data otomatis yang tersedia:
                            @foreach ($catalog as $var)
                                {{ $var['label'] ?: $var['key'] }}{{ $loop->last ? '.' : ',' }}
                            @endforeach
                        </p>
                    @endif

                    @if ($context->templates->isEmpty())
                        <div class="adm-note" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                            <p>Belum ada template untuk jenis pesan ini.</p>
                            <a href="{{ route('admin.whatsapp-templates.create') }}" class="adm-btn adm-btn--quiet adm-btn--sm">Buat Template Pertama</a>
                        </div>
                    @else
                        <ul class="mt-4">
                            @foreach ($context->templates as $template)
                                @php
                                    $isIncompatible = in_array($template->id, $incompatibleTemplateIds, true);
                                @endphp
                                <li style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 0.75rem 1.5rem; padding: 1rem 0; border-top: 1px solid var(--color-garis);">
                                    <div style="flex: 1 1 20rem; min-width: 0;">
                                        <p class="adm-table__main">{{ $template->name }}</p>
                                        <p class="adm-table__sub">
                                            {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $template->body) ?? '', 95) }}
                                        </p>
                                        @if ($isIncompatible)
                                            <p class="adm-note" style="margin-top: 0.5rem; padding: 0.375rem 0.75rem; font-size: 0.8125rem;">
                                                Khusus 1 menu (perlu diperbarui untuk keranjang multi-menu). Edit template sebelum mengaktifkan.
                                            </p>
                                        @endif
                                    </div>

                                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                                        @if ($template->is_active)
                                            <span class="adm-status adm-status--live">Aktif</span>
                                        @else
                                            <span class="adm-status adm-status--draft">Draf</span>
                                        @endif

                                        <a href="{{ route('admin.whatsapp-templates.edit', $template) }}" class="adm-btn adm-btn--quiet adm-btn--sm">Edit</a>

                                        @if (! $template->is_active)
                                            <form method="POST" action="{{ route('admin.whatsapp-templates.activate', $template) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Aktifkan</button>
                                            </form>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.whatsapp-templates.destroy', $template) }}"
                                                onsubmit="return confirm('Hapus template ini?');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="adm-btn adm-btn--danger adm-btn--sm">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
@endsection
