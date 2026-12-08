<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppSetting;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single source of truth for the configured WhatsApp Business Number (SRS FR-018).
 *
 * Reads the persisted singleton record from `whatsapp_settings` when present,
 * falling back to `config('whatsapp.business_number')` only when unpersisted.
 */
final class WhatsAppSettingsService
{
    public function __construct(
        private readonly WhatsAppPhoneNormalizer $phoneNormalizer,
    ) {}

    public function currentRecord(): ?WhatsAppSetting
    {
        if (! Schema::hasTable('whatsapp_settings')) {
            return null;
        }

        return WhatsAppSetting::query()
            ->where('setting_key', WhatsAppSetting::SINGLETON_KEY)
            ->first();
    }

    public function getConfiguredRawNumber(): ?string
    {
        $record = $this->currentRecord();
        if ($record !== null && trim((string) $record->phone_number) !== '') {
            return $record->phone_number;
        }

        $envValue = config('whatsapp.business_number');

        return is_string($envValue) && trim($envValue) !== '' ? $envValue : null;
    }

    public function getNormalizedNumber(): ?string
    {
        return $this->phoneNormalizer->normalize($this->getConfiguredRawNumber());
    }

    public function isConfigured(): bool
    {
        return $this->getNormalizedNumber() !== null;
    }

    public function getNationalNumberForInput(): string
    {
        return $this->phoneNormalizer->toNationalInput($this->getNormalizedNumber());
    }

    public function saveBusinessNumber(string $rawInput): WhatsAppSetting
    {
        $canonical = $this->phoneNormalizer->normalizeIndonesian($rawInput);

        if ($canonical === null) {
            throw new DomainException(
                'Nomor WhatsApp tidak valid. Masukkan nomor Indonesia yang benar setelah +62 (contoh: 81234567890, 9–13 digit).',
            );
        }

        return DB::transaction(function () use ($canonical): WhatsAppSetting {
            $existing = WhatsAppSetting::query()
                ->where('setting_key', WhatsAppSetting::SINGLETON_KEY)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $existing->phone_number = $canonical;
                $existing->save();

                return $existing->refresh();
            }

            $now = now();
            $inserted = DB::table('whatsapp_settings')->insertOrIgnore([
                'setting_key' => WhatsAppSetting::SINGLETON_KEY,
                'label' => 'Utama',
                'phone_number' => $canonical,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($inserted === 0) {
                $winner = WhatsAppSetting::query()
                    ->where('setting_key', WhatsAppSetting::SINGLETON_KEY)
                    ->lockForUpdate()
                    ->firstOrFail();

                $winner->phone_number = $canonical;
                $winner->save();

                return $winner->refresh();
            }

            return WhatsAppSetting::query()
                ->where('setting_key', WhatsAppSetting::SINGLETON_KEY)
                ->firstOrFail();
        });
    }
}
