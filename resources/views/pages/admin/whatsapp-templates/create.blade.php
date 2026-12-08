@extends('layouts.admin')

@section('title', 'Buat Template WhatsApp')
@section('heading', 'Buat Template Pesan Baru')

@section('header-actions')
    <a href="{{ route('admin.whatsapp-templates.index') }}" class="adm-btn adm-btn--quiet">&larr; Kembali</a>
@endsection

@section('content')
    <p class="adm-lede" style="margin-top: 0; margin-bottom: 1.75rem;">
        Susun format pesan WhatsApp otomatis yang mudah dibaca. Pilih jenis pesan, tulis kalimat sapaan, lalu klik tombol data otomatis untuk menyisipkan detail pesanan atau menu.
    </p>

    @if ($contexts->isEmpty())
        <p class="adm-empty">
            Jenis pesan WhatsApp belum tersedia saat ini. Silakan muat ulang halaman atau hubungi pengelola sistem.
        </p>
    @else
        @php
            $initialContextId = old('context_id', $contexts->first()?->id);
            $selectedContext = $contexts->firstWhere('id', (int) $initialContextId) ?? $contexts->first();
            $initialContextKey = $selectedContext?->context_key ?? '';
        @endphp

        <form method="POST" action="{{ route('admin.whatsapp-templates.store') }}">
            @csrf
            @include('pages.admin.whatsapp-templates.partials._editor', [
                'mode' => 'create',
                'contexts' => $contexts,
                'template' => null,
                'contextMetadata' => $contextMetadata,
                'variableCatalogByContext' => $variableCatalogByContext,
                'initialContextId' => $initialContextId,
                'initialContextKey' => $initialContextKey,
                'orderCompatibilityWarning' => null,
            ])
        </form>
    @endif
@endsection
