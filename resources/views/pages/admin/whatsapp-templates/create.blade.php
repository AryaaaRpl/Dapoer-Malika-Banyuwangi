@extends('layouts.admin')

@section('title', 'Buat Template WhatsApp')
@section('heading', 'Buat Template Pesan Baru')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('admin.whatsapp-templates.index') }}">Template WhatsApp</a>
    <span aria-hidden="true">/</span>
    <span class="text-tinta">Buat Baru</span>
@endsection

@section('header-actions')
    <a href="{{ route('admin.whatsapp-templates.index') }}" class="adm-btn adm-btn--quiet">
        <x-icon name="arrow-left" class="h-4 w-4" />
        <span>Kembali</span>
    </a>
@endsection

@section('content')
    <p class="adm-lede" style="margin-top: 0; margin-bottom: 1.5rem;">
        Susun format pesan WhatsApp otomatis yang mudah dibaca. Pilih jenis pesan, tulis kalimat sapaan, lalu klik tombol data otomatis untuk menyisipkan detail pesanan atau menu.
    </p>

    @if ($contexts->isEmpty())
        <div class="adm-empty">
            <span class="dash-empty__icon" aria-hidden="true">
                <x-icon name="message-square" class="h-5 w-5" />
            </span>
            <p>Jenis pesan WhatsApp belum tersedia saat ini. Silakan muat ulang halaman atau hubungi pengelola sistem.</p>
        </div>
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
