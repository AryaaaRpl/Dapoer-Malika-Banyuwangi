@extends('layouts.admin')

@section('title', 'Template Pesan WhatsApp')
@section('heading', 'Template Pesan WhatsApp')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
    <span aria-hidden="true">/</span>
    <span class="text-tinta">Template WhatsApp</span>
@endsection

@section('header-actions')
    <a href="{{ route('admin.whatsapp-templates.create') }}" class="adm-btn adm-btn--primary">
        <x-icon name="plus" class="h-4 w-4" />
        <span>Buat Template Baru</span>
    </a>
@endsection

@section('content')
    <p class="adm-lede" style="margin-top: 0;">
        Atur format pesan otomatis yang muncul di WhatsApp pelanggan untuk setiap tombol aksi di website. Hanya satu template yang aktif per jenis pesan.
    </p>

    @if ($contexts->isEmpty())
        <div class="adm-empty">
            <span class="dash-empty__icon" aria-hidden="true">
                <x-icon name="message-square" class="h-5 w-5" />
            </span>
            <p>Belum ada jenis pesan WhatsApp yang tersedia. Silakan muat ulang halaman untuk memuat daftar jenis pesan bawaan.</p>
        </div>
    @else
        <div class="dash-stack mt-6">
            @foreach ($contexts as $context)
                @php
                    $meta = $contextMetadata[$context->context_key] ?? null;
                    $catalog = $variableCatalogByContext[$context->context_key] ?? [];
                @endphp
                <section class="dash-card" aria-labelledby="ctx-{{ $context->id }}">
                    <div class="dash-card__head" style="margin-bottom: 0.75rem;">
                        <div class="dash-card__title-group">
                            <span class="dash-icon-badge" aria-hidden="true">
                                <x-icon name="message-circle" class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 id="ctx-{{ $context->id }}" class="adm-h2">{{ $meta['label'] ?? $context->name }}</h2>
                                <p class="adm-lede">{{ $meta['when_used'] ?? $context->description }}</p>
                            </div>
                        </div>
                    </div>

                    @if (count($catalog) > 0)
                        <div class="flex flex-wrap items-center gap-1.5 mt-3">
                            <span class="text-xs font-semibold text-lumut mr-1">Data otomatis yang tersedia:</span>
                            @foreach ($catalog as $var)
                                <span class="adm-tag">{{ $var['label'] ?: $var['key'] }}</span>
                            @endforeach
                        </div>
                    @endif

                    @if ($context->templates->isEmpty())
                        <div class="adm-note" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                            <p>Belum ada template untuk jenis pesan ini.</p>
                            <a href="{{ route('admin.whatsapp-templates.create') }}" class="adm-btn adm-btn--quiet adm-btn--sm">Buat Template Pertama</a>
                        </div>
                    @else
                        <ul class="adm-wa-list">
                            @foreach ($context->templates as $template)
                                @php
                                    $isIncompatible = in_array($template->id, $incompatibleTemplateIds, true);
                                @endphp
                                <li>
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

                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($template->is_active)
                                            <span class="adm-status adm-status--live">Aktif</span>
                                        @else
                                            <span class="adm-status adm-status--draft">Draf</span>
                                        @endif

                                        <a href="{{ route('admin.whatsapp-templates.edit', $template) }}" class="adm-btn adm-btn--quiet adm-btn--sm">
                                            <x-icon name="pencil" class="h-3.5 w-3.5" />
                                            <span>Edit</span>
                                        </a>

                                        @if (! $template->is_active)
                                            <form method="POST" action="{{ route('admin.whatsapp-templates.activate', $template) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Aktifkan</button>
                                            </form>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.whatsapp-templates.destroy', $template) }}"
                                                data-confirm-title="Hapus Template WhatsApp"
                                                data-confirm-message="Hapus template &quot;{{ $template->name }}&quot;? Tindakan ini tidak dapat dibatalkan."
                                                data-confirm-action="Hapus Template"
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
