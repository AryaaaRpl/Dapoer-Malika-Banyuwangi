@extends('layouts.admin')

@section('title', 'Edit Template WhatsApp')
@section('heading', 'Edit Template: ' . $template->name)

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('admin.whatsapp-templates.index') }}">Template WhatsApp</a>
    <span aria-hidden="true">/</span>
    <span class="text-tinta">{{ $template->name }}</span>
@endsection

@section('header-actions')
    <a href="{{ route('admin.whatsapp-templates.index') }}" class="adm-btn adm-btn--quiet">
        <x-icon name="arrow-left" class="h-4 w-4" />
        <span>Kembali</span>
    </a>

    @if (! $template->is_active)
        <form method="POST" action="{{ route('admin.whatsapp-templates.activate', $template) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="adm-btn adm-btn--primary">Jadikan Template Aktif</button>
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
            <button type="submit" class="adm-btn adm-btn--danger">Hapus Template</button>
        </form>
    @endif
@endsection

@section('content')
    <p class="adm-lede" style="margin-top: 0; margin-bottom: 1.5rem;">
        Ubah isi pesan atau sisipkan data otomatis, lalu periksa hasilnya pada panel pratinjau sebelum menyimpan perubahan.
    </p>

    @php
        $contextKey = $template->context?->context_key ?? '';
    @endphp

    <form method="POST" action="{{ route('admin.whatsapp-templates.update', $template) }}">
        @csrf
        @method('PUT')
        @include('pages.admin.whatsapp-templates.partials._editor', [
            'mode' => 'edit',
            'contexts' => null,
            'template' => $template,
            'contextMetadata' => [$contextKey => $contextMeta],
            'variableCatalogByContext' => [$contextKey => $variableCatalog],
            'initialContextId' => $template->context_id,
            'initialContextKey' => $contextKey,
            'orderCompatibilityWarning' => $orderCompatibilityWarning,
        ])
    </form>
@endsection
