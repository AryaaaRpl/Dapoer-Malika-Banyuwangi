@extends('layouts.admin')

@section('title', 'Pengaturan WhatsApp')
@section('heading', 'Pengaturan WhatsApp')

@section('content')
    <div class="adm-split" style="max-width: 64rem;">
        <section aria-labelledby="wa-settings-form-heading" class="dash-card">
            <h2 id="wa-settings-form-heading" class="adm-h2">Pengaturan WhatsApp</h2>
            <p class="adm-lede">
                Atur nomor WhatsApp resmi yang digunakan sebagai tujuan seluruh tombol pemesanan dan pertanyaan di website publik.
            </p>

            <form method="POST" action="{{ route('admin.whatsapp-settings.update') }}" class="adm-form adm-stack" style="margin-top: 1.5rem;">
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
                    <button type="submit" class="adm-btn adm-btn--primary">Simpan Pengaturan</button>
                </div>
            </form>
        </section>

        <aside aria-labelledby="wa-settings-status-heading" class="adm-aside">
            <h2 id="wa-settings-status-heading" class="adm-h2" style="font-size: 1.0625rem;">Status Konfigurasi Saat Ini</h2>

            <dl class="mt-3">
                <div class="adm-ledger__row" style="font-size: 0.9375rem;">
                    <dt class="leader-dt">Status</dt>
                    <dd style="font-family: inherit; font-size: 0.9375rem; letter-spacing: 0;">
                        @if ($isConfigured)
                            <span class="adm-status adm-status--live">Terkonfigurasi</span>
                        @else
                            <span class="adm-status adm-status--bad">Belum dikonfigurasi</span>
                        @endif
                    </dd>
                </div>

                <div class="adm-ledger__row" style="font-size: 0.9375rem;">
                    <dt class="leader-dt">Nomor aktif</dt>
                    <dd class="adm-mono" style="font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 0.875rem; letter-spacing: 0;">{{ $canonicalNumber ?? 'Belum dikonfigurasi' }}</dd>
                </div>

                <div class="adm-ledger__row" style="font-size: 0.9375rem;">
                    <dt class="leader-dt">Nama bisnis</dt>
                    <dd style="font-family: inherit; font-size: 0.9375rem; font-weight: 600; letter-spacing: 0;">{{ $businessName }}</dd>
                </div>

                <div class="adm-ledger__row" style="font-size: 0.9375rem;">
                    <dt class="leader-dt">Batas panjang URL</dt>
                    <dd class="adm-mono" style="font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 0.875rem; letter-spacing: 0;">{{ $maxUrlLength }} bytes</dd>
                </div>
            </dl>

            <div class="adm-note">
                <p class="font-semibold">Catatan Keputusan Bisnis (OQ-001, OQ-006, OQ-011)</p>
                <p class="mt-1 text-lumut">
                    Pengesahan nomor WhatsApp resmi untuk peluncuran produksi (<code class="adm-mono">OQ-001</code>), otorisasi admin produksi (<code class="adm-mono">OQ-006</code>), dan redaksi template akhir (<code class="adm-mono">OQ-011</code>) tetap menunggu konfirmasi Pemilik Usaha.
                </p>
            </div>
        </aside>
    </div>
@endsection
