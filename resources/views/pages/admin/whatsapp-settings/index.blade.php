@extends('layouts.admin')

@section('title', 'Pengaturan WhatsApp')
@section('heading', 'Pengaturan WhatsApp')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
    <span aria-hidden="true">/</span>
    <span class="text-tinta">Pengaturan WhatsApp</span>
@endsection

@section('content')
    <div class="adm-split" style="max-width: 66rem;">
        <div class="space-y-6">
            <section aria-labelledby="wa-settings-form-heading" class="dash-card">
                <div class="dash-card__head">
                    <div class="dash-card__title-group">
                        <span class="dash-icon-badge" aria-hidden="true">
                            <x-icon name="phone" class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 id="wa-settings-form-heading" class="adm-h2">Nomor WhatsApp Bisnis</h2>
                            <p class="adm-lede">
                                Atur nomor WhatsApp resmi yang digunakan sebagai tujuan seluruh tombol pemesanan dan pertanyaan di website publik.
                            </p>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.whatsapp-settings.update') }}" class="adm-stack" data-loading-form>
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="phone_number" class="adm-label">Nomor WhatsApp Bisnis</label>
                        <div class="adm-affix">
                            <span>+62</span>
                            <input
                                id="phone_number"
                                name="phone_number"
                                type="text"
                                inputmode="numeric"
                                autocomplete="tel-national"
                                value="{{ old('phone_number', $nationalNumber) }}"
                                placeholder="81234567890"
                                required
                                maxlength="32"
                                class="adm-mono"
                            >
                        </div>
                        <p class="adm-hint">
                            Masukkan nomor nasional setelah kode negara <code class="adm-mono">+62</code> (contoh: <code class="adm-mono">81234567890</code>). Format akan dinormalisasi menjadi <code class="adm-mono">6281234567890</code>.
                        </p>
                        @error('phone_number')
                            <p class="adm-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="adm-formfoot" style="margin-top: 1.25rem;">
                        <button type="submit" class="adm-btn adm-btn--primary">
                            <x-icon name="check" class="h-4 w-4" />
                            <span>Simpan Pengaturan</span>
                        </button>
                    </div>
                </form>
            </section>

            <section aria-labelledby="wa-validate-heading" class="dash-card">
                <h2 id="wa-validate-heading" class="adm-h2" style="font-size: 1.0625rem;">Uji Validasi Format Nomor (E.164)</h2>
                <p class="adm-hint">
                    Periksa apakah format nomor internasional valid sebelum menyimpannya. Uji coba ini tidak mengubah pengaturan aktif.
                </p>

                <form method="POST" action="{{ route('admin.whatsapp-settings.validate') }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                    @csrf
                    <div class="flex-1">
                        <label for="validate_phone_number" class="adm-label">Nomor uji format</label>
                        <input
                            id="validate_phone_number"
                            name="phone_number"
                            type="text"
                            placeholder="Contoh: +62 812-3456-789"
                            class="adm-input adm-mono"
                        >
                    </div>
                    <button type="submit" class="adm-btn adm-btn--quiet">Uji Format</button>
                </form>

                @if (session('validated_number'))
                    <p class="mt-3 text-sm font-semibold text-emerald">
                        Hasil normalisasi: <code class="adm-mono">{{ session('validated_number') }}</code>
                    </p>
                @endif
            </section>
        </div>

        <aside aria-labelledby="wa-settings-status-heading" class="adm-aside">
            <h2 id="wa-settings-status-heading" class="adm-h2" style="font-size: 1.0625rem;">Status Konfigurasi Saat Ini</h2>

            <dl class="mt-4">
                <div class="adm-ledger__row">
                    <dt>Status</dt>
                    <dd>
                        @if ($isConfigured)
                            <span class="adm-status adm-status--live">Terkonfigurasi</span>
                        @else
                            <span class="adm-status adm-status--bad">Belum dikonfigurasi</span>
                        @endif
                    </dd>
                </div>

                <div class="adm-ledger__row">
                    <dt>Nomor aktif</dt>
                    <dd class="adm-mono">{{ $canonicalNumber ?? 'Belum dikonfigurasi' }}</dd>
                </div>

                <div class="adm-ledger__row">
                    <dt>Nama bisnis</dt>
                    <dd>{{ $businessName }}</dd>
                </div>

                <div class="adm-ledger__row">
                    <dt>Batas panjang URL</dt>
                    <dd class="adm-mono">{{ $maxUrlLength }} bytes</dd>
                </div>
            </dl>

            <div class="adm-note">
                <p class="font-semibold">Catatan Keputusan Bisnis (OQ-001, OQ-006, OQ-011)</p>
                <p class="mt-1">
                    Pengesahan nomor WhatsApp resmi untuk peluncuran produksi (<code class="adm-mono">OQ-001</code>), otorisasi admin produksi (<code class="adm-mono">OQ-006</code>), dan redaksi template akhir (<code class="adm-mono">OQ-011</code>) tetap menunggu konfirmasi Pemilik Usaha.
                </p>
            </div>
        </aside>
    </div>
@endsection
