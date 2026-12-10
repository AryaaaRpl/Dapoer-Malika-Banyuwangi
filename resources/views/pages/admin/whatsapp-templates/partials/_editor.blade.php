@php
    /** @var string $mode 'create' | 'edit' */
    /** @var \Illuminate\Support\Collection<int, \App\Models\WhatsAppTemplateContext>|null $contexts */
    /** @var \App\Models\WhatsAppTemplate|null $template */
    /** @var array<string, array{label: string, when_used: string, guidance: string}> $contextMetadata */
    /** @var array<string, list<array<string, mixed>>> $variableCatalogByContext */
    /** @var string|null $initialContextKey */
    /** @var int|string|null $initialContextId */
    /** @var list<string> $previewWarnings */
    $previewOutput = session('preview_output');
    $previewWarnings = session('preview_warnings', []);
    $previewMetrics = session('preview_metrics', null);
@endphp

<div
    class="adm-editor"
    data-wa-template-editor
    data-preview-url="{{ route('admin.whatsapp-templates.preview') }}"
    data-csrf-token="{{ csrf_token() }}"
    data-contexts-meta='@json($contextMetadata)'
    data-variables-catalog='@json($variableCatalogByContext)'
    data-initial-context-key="{{ $initialContextKey }}"
>
    {{-- Kolom kiri: form editor dan pemilih data otomatis --}}
    <div class="adm-editor__main adm-stack" style="min-width: 0;">
        @if ($mode === 'create')
            <div>
                <label for="context_id" class="adm-label">1. Pilih jenis pesan WhatsApp</label>
                <p class="adm-hint">Tentukan di tombol mana format pesan ini akan digunakan oleh pelanggan.</p>
                <select id="context_id" name="context_id" required data-wa-context-select class="adm-input">
                    @foreach ($contexts as $context)
                        @php
                            $meta = $contextMetadata[$context->context_key] ?? null;
                        @endphp
                        <option
                            value="{{ $context->id }}"
                            data-context-key="{{ $context->context_key }}"
                            @selected((string) old('context_id', $initialContextId) === (string) $context->id)
                        >
                            {{ $meta['label'] ?? $context->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @else
            <input type="hidden" id="context_id" name="context_id" value="{{ $initialContextId }}" data-wa-context-input>
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis pb-4">
                <div>
                    <p class="adm-hint" style="margin-top: 0;">Jenis pesan</p>
                    <p class="adm-table__main text-base">
                        {{ $contextMetadata[$initialContextKey]['label'] ?? ($template?->context?->name ?? $initialContextKey) }}
                    </p>
                </div>
                @if ($template?->is_active)
                    <span class="adm-status adm-status--live">Sedang Aktif</span>
                @else
                    <span class="adm-status adm-status--draft">Draf</span>
                @endif
            </div>
        @endif

        {{-- Penjelasan konteks dinamis --}}
        <div class="adm-note" style="margin-top: 0;" data-wa-context-guidance>
            <p class="font-semibold" data-wa-guidance-when>{{ $contextMetadata[$initialContextKey]['when_used'] ?? '' }}</p>
            <p class="mt-1" data-wa-guidance-tip>{{ $contextMetadata[$initialContextKey]['guidance'] ?? '' }}</p>
        </div>

        {{-- Nama template --}}
        <div>
            <label for="name" class="adm-label">{{ $mode === 'create' ? '2. Beri nama template' : 'Nama template' }}</label>
            <p class="adm-hint">Nama internal untuk memudahkan Anda mengenali format pesan ini (tidak dilihat pelanggan).</p>
            <input
                id="name"
                name="name"
                type="text"
                required
                maxlength="120"
                value="{{ old('name', $template?->name ?? '') }}"
                placeholder="cth: Format Pesanan Keranjang Utama"
                class="adm-input"
            >
        </div>

        {{-- Editor isi pesan --}}
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="body" class="adm-label">{{ $mode === 'create' ? '3. Susun isi pesan WhatsApp' : 'Isi pesan WhatsApp' }}</label>
                <button type="button" data-wa-preview-trigger class="adm-btn adm-btn--quiet adm-btn--sm">
                    <x-icon name="refresh-cw" class="h-3.5 w-3.5" />
                    <span>Perbarui Pratinjau</span>
                </button>
            </div>
            <p id="body-help" class="adm-hint">
                Tulis pesan seperti mengetik chat WhatsApp biasa. Untuk menyisipkan data otomatis (seperti nama menu, daftar pesanan, atau total harga), klik tombol data otomatis di bawah tanpa perlu mengetik tanda kurung secara manual.
            </p>

            <textarea
                id="body"
                name="body"
                rows="8"
                required
                maxlength="4000"
                aria-describedby="body-help body-errors"
                data-wa-body-input
                placeholder="Contoh:&#10;Halo Dapoer Malika Banyuwangi, saya ingin memesan:&#10;&#10;(Klik tombol Daftar Menu Pesanan &amp; Total Harga Pesanan di bawah untuk menyisipkan data otomatis)"
                class="adm-input"
            >{{ old('body', $template?->body ?? '') }}</textarea>

            <div id="body-errors" aria-live="polite" class="adm-error @if (! $errors->has('body')) hidden @endif" data-wa-body-errors>
                @foreach ($errors->get('body') as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        </div>

        {{-- Pemilih data otomatis (klik untuk menyisipkan) --}}
        <section class="adm-section">
            <h2 class="adm-h2" style="font-size: 1.0625rem;">Sisipkan Data Otomatis</h2>
            <p class="adm-hint">Klik tombol untuk menyisipkan di posisi kursor.</p>

            <div id="wa-variable-picker" data-wa-variable-picker class="adm-picker">
                @foreach ($variableCatalogByContext[$initialContextKey] ?? [] as $var)
                    @php
                        $isRequired = ! empty($var['required']);
                        $isSingleOnly = ! empty($var['single_product_only']);
                    @endphp
                    <button type="button" data-wa-insert-var="{{ $var['key'] }}" class="adm-pick">
                        <span class="adm-pick__top">
                            <span class="adm-pick__label">{{ $var['label'] ?: $var['key'] }}</span>
                            <span class="adm-pick__add">+ Sisipkan</span>
                        </span>
                        <span class="adm-pick__desc">{{ $var['human_description'] ?: $var['description'] }}</span>
                        <span class="adm-pick__meta">
                            @if ($isSingleOnly)
                                <span class="adm-tag adm-tag--warn">Khusus 1 Menu</span>
                            @elseif ($isRequired)
                                <span class="adm-tag adm-tag--ok">Siap Pakai</span>
                            @else
                                <span class="adm-tag">Opsional</span>
                            @endif
                            @if (! empty($var['example']))
                                <span>Contoh: {{ \Illuminate\Support\Str::limit($var['example'], 34) }}</span>
                            @endif
                        </span>
                    </button>
                @endforeach
            </div>
        </section>

        @if ($mode === 'create')
            <label class="adm-check">
                <input type="checkbox" name="activate_now" value="1" @checked(old('activate_now'))>
                Langsung aktifkan sebagai template utama setelah disimpan
            </label>
        @endif

        <div class="adm-formfoot">
            <button type="submit" class="adm-btn adm-btn--primary">
                {{ $mode === 'create' ? 'Simpan Template' : 'Simpan Perubahan' }}
            </button>
            @if ($mode === 'create')
                <button
                    type="submit"
                    formaction="{{ route('admin.whatsapp-templates.preview') }}"
                    formmethod="POST"
                    data-wa-preview-fallback
                    class="adm-btn adm-btn--quiet"
                >
                    Pratinjau Pesan
                </button>
            @endif
            <a href="{{ route('admin.whatsapp-templates.index') }}" class="adm-btn adm-btn--quiet">Kembali ke Daftar</a>
        </div>
    </div>

    {{-- Kolom kanan: pratinjau langsung WhatsApp --}}
    <aside class="adm-sticky" style="min-width: 0;">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="adm-h2" style="font-size: 1.0625rem;">Pratinjau Tampilan WhatsApp</h2>
                <p class="adm-hint">Menggunakan data contoh otomatis (bukan pesanan asli).</p>
            </div>
            <span class="adm-status adm-status--muted" data-wa-preview-status>Siap</span>
        </div>

        <div class="adm-bubble" aria-live="polite">
            <pre id="wa-preview-output" data-wa-preview-output>{{ $previewOutput ?? '' }}</pre>
            <p data-wa-preview-empty class="adm-hint @if (! empty($previewOutput)) hidden @endif" style="font-style: italic; margin-top: 0;">
                Ketik isi pesan atau klik salah satu tombol data otomatis untuk melihat hasil pesan yang akan diterima admin di WhatsApp.
            </p>
        </div>

        {{-- Indikator panjang karakter dan tautan --}}
        <div class="mt-3 flex flex-wrap justify-between gap-2 text-xs text-lumut" data-wa-preview-metrics>
            <span>
                Panjang pesan:
                <strong class="text-tinta tabular-nums" data-wa-char-count>{{ $previewMetrics['char_count'] ?? 0 }}</strong>
                karakter
            </span>
            <span>
                Tautan WhatsApp:
                <strong class="text-tinta tabular-nums" data-wa-url-length>{{ $previewMetrics['url_length'] ?? 0 }}</strong>
                /
                <span class="tabular-nums" data-wa-max-url>{{ $previewMetrics['max_url_length'] ?? config('whatsapp.max_url_length', 2048) }}</span>
            </span>
        </div>

        {{-- Peringatan kompatibilitas dan catatan opsional --}}
        <div
            data-wa-preview-warnings
            class="mt-4 space-y-2 @if (empty($previewWarnings) && empty($orderCompatibilityWarning)) hidden @endif"
        >
            @if (! empty($orderCompatibilityWarning))
                <div class="adm-note" style="margin-top: 0;">{{ $orderCompatibilityWarning }}</div>
            @endif
            @foreach ($previewWarnings as $warning)
                <div class="adm-note" style="margin-top: 0;">{{ $warning }}</div>
            @endforeach
        </div>
    </aside>
</div>
