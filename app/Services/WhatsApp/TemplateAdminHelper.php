<?php

namespace App\Services\WhatsApp;

final class TemplateAdminHelper
{
    public function __construct(
        private readonly WhatsAppVariableRegistry $registry,
    ) {}

    /**
     * @param  list<string>  $errors
     * @return list<string>
     */
    public function mapValidationErrorsToIndonesian(array $errors, ?string $contextKey = null): array
    {
        $mapped = [];

        foreach ($errors as $error) {
            $mapped[] = $this->translateValidationError($error, $contextKey);
        }

        return array_values(array_unique($mapped));
    }

    /**
     * @param  list<string>  $errors
     * @return list<string>
     */
    public function mapLifecycleErrorsToIndonesian(array $errors, ?string $contextKey = null): array
    {
        $mapped = [];

        foreach ($errors as $error) {
            if (str_starts_with($error, 'Cannot delete the active template')) {
                $mapped[] = 'Template yang sedang aktif tidak dapat dihapus. Aktifkan template lain terlebih dahulu sebelum menghapus template ini.';
                continue;
            }

            if (str_starts_with($error, 'Direct deactivation of an active template is prohibited')) {
                $mapped[] = 'Template aktif tidak dapat dinonaktifkan langsung. Aktifkan template lain untuk menggantikannya.';
                continue;
            }

            if (str_starts_with($error, 'Concurrent activation conflict')) {
                $mapped[] = 'Terjadi benturan pembaruan bersamaan saat mengaktifkan template. Silakan muat ulang halaman dan coba lagi.';
                continue;
            }

            if (str_starts_with($error, 'Database integrity failure while deleting')) {
                $mapped[] = 'Terjadi kendala integritas data saat menghapus template. Silakan coba lagi.';
                continue;
            }

            if (str_starts_with($error, 'Unknown WhatsApp template [')) {
                $mapped[] = 'Template WhatsApp tidak ditemukan.';
                continue;
            }

            if (str_contains($error, 'does not belong to context')) {
                $mapped[] = 'Template ini tidak termasuk dalam jenis pesan yang dipilih.';
                continue;
            }

            if (str_contains($error, 'is not provisioned in the database')) {
                $mapped[] = 'Jenis pesan WhatsApp belum tersedia di sistem.';
                continue;
            }

            if ($error === 'Target template no longer exists or no longer belongs to context.') {
                $mapped[] = 'Template sudah tidak tersedia atau telah berpindah jenis pesan.';
                continue;
            }

            $mapped[] = $this->translateValidationError($error, $contextKey);
        }

        return array_values(array_unique($mapped));
    }

    /**
     * @param  list<string>  $warnings
     * @return list<string>
     */
    public function mapValidationWarningsToIndonesian(array $warnings, ?string $contextKey = null): array
    {
        $mapped = [];

        foreach ($warnings as $warning) {
            if (preg_match('/^Variable \[\{\{([a-z0-9_]+)\}\}\] is conditional on unresolved decisions/', $warning, $m) === 1) {
                $label = $this->labelForVariable($contextKey, $m[1]);
                $mapped[] = "Data \"{$label}\" bersifat opsional (contoh: catatan tambahan) dan hanya tampil jika diisi pelanggan.";
                continue;
            }

            if (preg_match('/^Variable \[\{\{([a-z0-9_]+)\}\}\] is pending Business Owner approval/', $warning, $m) === 1) {
                $label = $this->labelForVariable($contextKey, $m[1]);
                $mapped[] = "Data \"{$label}\" tersedia untuk dicoba di pratinjau, namun masih menunggu persetujuan final pemilik usaha.";
                continue;
            }

            $mapped[] = $warning;
        }

        return array_values(array_unique($mapped));
    }

    /**
     * @return list<string>
     */
    public function extractPlaceholders(string $body): array
    {
        preg_match_all('/\{\{([a-z][a-z0-9_]*)\}\}/', $body, $matches);

        return array_values(array_unique($matches[1] ?? []));
    }

    /**
     * @return list<string>
     */
    public function findSingleProductOnlyOrderVariables(string $contextKey, string $body): array
    {
        if ($contextKey !== 'order') {
            return [];
        }

        $placeholders = $this->extractPlaceholders($body);
        $singleOnly = $this->registry->singleProductOnlyKeysForOrder();

        return array_values(array_intersect($placeholders, $singleOnly));
    }

    public function hasSingleProductOnlyOrderVariables(string $contextKey, string $body): bool
    {
        return $this->findSingleProductOnlyOrderVariables($contextKey, $body) !== [];
    }

    /**
     * @param  list<string>  $placeholders
     */
    public function orderCompatibilityWarning(string $contextKey, array $placeholders): ?string
    {
        if ($contextKey !== 'order') {
            return null;
        }

        $singleOnly = array_values(array_intersect(
            $placeholders,
            $this->registry->singleProductOnlyKeysForOrder(),
        ));

        if ($singleOnly === []) {
            return null;
        }

        $labels = array_map(
            fn (string $key): string => $this->labelForVariable($contextKey, $key),
            $singleOnly,
        );

        return 'Data ' . implode(', ', $labels) . ' hanya berlaku untuk pesanan 1 menu saja dan tidak mendukung keranjang multi-menu. Untuk pesanan keranjang, gunakan "Daftar Menu Pesanan" dan "Total Harga Pesanan". Template dengan data 1 menu tidak dapat diaktifkan sebagai template pesanan utama.';
    }

    /**
     * @return array{char_count: int, url_length: int, max_url_length: int, url_exceeds_limit: bool}
     */
    public function estimateUrlMetrics(string $renderedMessage, ?string $phoneNumber = null): array
    {
        $normalizedPhone = preg_replace('/\D+/', '', (string) ($phoneNumber ?? '')) ?: '6281234567890';
        $encoded = rawurlencode($renderedMessage);
        $urlLength = strlen("https://wa.me/{$normalizedPhone}?text={$encoded}");
        $maxLength = max(256, (int) config('whatsapp.max_url_length', 2048));

        return [
            'char_count' => mb_strlen($renderedMessage),
            'url_length' => $urlLength,
            'max_url_length' => $maxLength,
            'url_exceeds_limit' => $urlLength > $maxLength,
        ];
    }

    private function translateValidationError(string $error, ?string $contextKey): string
    {
        if ($error === 'Template context cannot be empty.') {
            return 'Pilih jenis pesan terlebih dahulu sebelum menyimpan template.';
        }

        if (str_starts_with($error, 'Unknown WhatsApp template context')) {
            return 'Jenis pesan yang dipilih tidak dikenali. Silakan muat ulang halaman dan pilih ulang.';
        }

        if ($error === 'Template body cannot be empty.') {
            return 'Isi pesan WhatsApp wajib diisi dan tidak boleh kosong.';
        }

        if (str_starts_with($error, 'Executable PHP or Blade expression syntax')) {
            return 'Isi pesan mengandung karakter atau kode sistem yang tidak diizinkan. Gunakan teks biasa dan tombol sisipkan data otomatis.';
        }

        if (preg_match('/^Malformed or unsupported placeholder syntax/', $error) === 1
            || str_starts_with($error, 'Malformed or unbalanced brace syntax detected')) {
            return 'Ada tanda kurung kurawal "{" atau "}" yang tidak lengkap di dalam pesan. Hapus tanda kurung yang rusak, lalu gunakan tombol sisipkan data otomatis.';
        }

        if (preg_match('/^Variable \[\{\{([a-z0-9_]+)\}\}\] is not registered for context/', $error, $m) === 1) {
            return "Data otomatis \"{$m[1]}\" tidak tersedia untuk jenis pesan ini. Hapus data tersebut lalu pilih dari daftar data yang tersedia di samping.";
        }

        if (preg_match('/^Variable \[\{\{([a-z0-9_]+)\}\}\] is conditional on unresolved/', $error, $m) === 1) {
            $label = $this->labelForVariable($contextKey, $m[1]);
            return "Data \"{$label}\" belum dapat digunakan pada kondisi ini.";
        }

        if (preg_match('/^Variable \[\{\{([a-z0-9_]+)\}\}\] is pending Business Owner approval/', $error, $m) === 1) {
            $label = $this->labelForVariable($contextKey, $m[1]);
            return "Data \"{$label}\" masih menunggu persetujuan pemilik usaha.";
        }

        return $error;
    }

    private function labelForVariable(?string $contextKey, string $variableKey): string
    {
        if ($contextKey !== null && $this->registry->has($contextKey, $variableKey)) {
            $definition = $this->registry->get($contextKey, $variableKey);
            if ($definition->label !== '') {
                return $definition->label;
            }
        }

        return $variableKey;
    }
}
