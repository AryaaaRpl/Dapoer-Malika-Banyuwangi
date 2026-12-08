<?php

namespace App\Services\WhatsApp;

use InvalidArgumentException;

/**
 * Authoritative, immutable server-side registry of allowed WhatsApp template variables
 * per confirmed context (SRS FR-006, FR-008, BR-003, ADR-007).
 *
 * Note: Individual variable keys and optional fallback text remain provisional
 * pending Business Owner confirmation of OQ-011 (and OQ-009 for `order_items`).
 */
final class WhatsAppVariableRegistry
{
    public const STATUS_PENDING_OQ011 = 'preliminary_pending_oq011';
    public const STATUS_CONDITIONAL_OQ009_OQ011 = 'conditional_pending_oq009_oq011';

    /** @var array<string, array<string, WhatsAppVariableDefinition>> */
    private readonly array $registry;

    public function __construct()
    {
        $businessName = new WhatsAppVariableDefinition(
            key: 'business_name',
            description: 'Official business name (Dapoer Malika Banyuwangi).',
            valueType: 'string',
            required: true,
            trustedSource: 'app_config',
            approvalStatus: self::STATUS_PENDING_OQ011,
            label: 'Nama Toko',
            humanDescription: 'Menampilkan nama resmi usaha Anda.',
            example: 'Dapoer Malika Banyuwangi',
            runtimeAvailability: 'Selalu tersedia',
        );

        $customerName = new WhatsAppVariableDefinition(
            key: 'customer_name',
            description: 'Optional sanitized customer name (control characters/newlines stripped).',
            valueType: 'string',
            required: false,
            trustedSource: 'sanitized_customer_input',
            approvalStatus: self::STATUS_PENDING_OQ011,
            label: 'Nama Pelanggan',
            humanDescription: 'Nama yang diketik pelanggan sebelum mengirim pesan (opsional).',
            example: 'Budi Santoso',
            runtimeAvailability: 'Opsional (kosong jika tidak diisi pelanggan)',
        );

        $productName = new WhatsAppVariableDefinition(
            key: 'product_name',
            description: 'Authoritative product name from the database.',
            valueType: 'string',
            required: true,
            trustedSource: 'database_product',
            approvalStatus: self::STATUS_PENDING_OQ011,
            label: 'Nama Produk',
            humanDescription: 'Nama menu dari katalog.',
            example: 'Nasi Tempong Banyuwangi',
            runtimeAvailability: 'Tersedia pada halaman produk & pesanan 1 menu',
            singleProductOnly: true,
        );

        $productPrice = new WhatsAppVariableDefinition(
            key: 'product_price',
            description: 'Authoritative formatted unit price (IDR) derived from database.',
            valueType: 'formatted_currency',
            required: true,
            trustedSource: 'database_product',
            approvalStatus: self::STATUS_PENDING_OQ011,
            label: 'Harga Produk',
            humanDescription: 'Harga satuan menu resmi dalam Rupiah.',
            example: 'Rp 25.000',
            runtimeAvailability: 'Tersedia pada halaman produk & pesanan 1 menu',
            singleProductOnly: true,
        );

        $inquiryQuantity = new WhatsAppVariableDefinition(
            key: 'quantity',
            description: 'Optional validated positive integer quantity for inquiry.',
            valueType: 'integer',
            required: false,
            trustedSource: 'validated_customer_input',
            approvalStatus: self::STATUS_PENDING_OQ011,
            label: 'Jumlah Ditanyakan',
            humanDescription: 'Jumlah porsi yang ditanyakan pelanggan (opsional).',
            example: '2',
            runtimeAvailability: 'Opsional (kosong jika pelanggan bertanya langsung)',
        );

        $orderQuantity = new WhatsAppVariableDefinition(
            key: 'quantity',
            description: 'Validated positive integer order quantity.',
            valueType: 'integer',
            required: true,
            trustedSource: 'validated_customer_input',
            approvalStatus: self::STATUS_PENDING_OQ011,
            label: 'Jumlah Pesanan (1 Menu)',
            humanDescription: 'Jumlah porsi jika pesanan hanya berisi 1 jenis menu.',
            example: '2',
            runtimeAvailability: 'Khusus pesanan 1 jenis menu (tidak berlaku untuk multi-menu)',
            singleProductOnly: true,
        );

        $orderItems = new WhatsAppVariableDefinition(
            key: 'order_items',
            description: 'Server-formatted order line item(s) list (multi-item cart conditional on OQ-009).',
            valueType: 'formatted_list',
            required: false,
            trustedSource: 'server_computed',
            approvalStatus: self::STATUS_CONDITIONAL_OQ009_OQ011,
            label: 'Daftar Menu Pesanan',
            humanDescription: 'Rincian seluruh menu, jumlah, dan subtotal yang dipesan dari keranjang.',
            example: '- 2x Nasi Tempong Banyuwangi (Rp 25.000) = Rp 50.000',
            runtimeAvailability: 'Selalu tersedia pada checkout keranjang (1 atau banyak menu)',
        );

        $orderTotal = new WhatsAppVariableDefinition(
            key: 'order_total',
            description: 'Server-computed formatted order total (IDR) derived strictly from database prices.',
            valueType: 'formatted_currency',
            required: true,
            trustedSource: 'server_computed',
            approvalStatus: self::STATUS_PENDING_OQ011,
            label: 'Total Harga Pesanan',
            humanDescription: 'Total keseluruhan harga pesanan yang dihitung otomatis oleh sistem.',
            example: 'Rp 50.000',
            runtimeAvailability: 'Selalu tersedia pada checkout keranjang',
        );

        $this->registry = [
            'order' => self::indexByKey([
                $businessName,
                $customerName,
                $productName,
                $productPrice,
                $orderQuantity,
                $orderItems,
                $orderTotal,
            ]),
            'product_inquiry' => self::indexByKey([
                $businessName,
                $customerName,
                $productName,
                $productPrice,
                $inquiryQuantity,
            ]),
            'availability_inquiry' => self::indexByKey([
                $businessName,
                $customerName,
                $productName,
                $productPrice,
                $inquiryQuantity,
            ]),
            'general_contact' => self::indexByKey([
                $businessName,
                $customerName,
            ]),
        ];
    }

    /**
     * @return list<string>
     */
    public function contexts(): array
    {
        return array_keys($this->registry);
    }

    public function hasContext(string $contextKey): bool
    {
        return array_key_exists($contextKey, $this->registry);
    }

    /**
     * @return array<string, WhatsAppVariableDefinition>
     */
    public function forContext(string $contextKey): array
    {
        if (! $this->hasContext($contextKey)) {
            throw new InvalidArgumentException("Unknown WhatsApp template context [{$contextKey}].");
        }

        return $this->registry[$contextKey];
    }

    public function has(string $contextKey, string $variableKey): bool
    {
        if (! $this->hasContext($contextKey)) {
            return false;
        }

        return array_key_exists($variableKey, $this->registry[$contextKey]);
    }

    public function get(string $contextKey, string $variableKey): WhatsAppVariableDefinition
    {
        $variables = $this->forContext($contextKey);

        if (! array_key_exists($variableKey, $variables)) {
            throw new InvalidArgumentException(
                "Variable [{$variableKey}] is not registered for WhatsApp context [{$contextKey}]."
            );
        }

        return $variables[$variableKey];
    }

    /**
     * @return array<string, array<string, WhatsAppVariableDefinition>>
     */
    public function all(): array
    {
        return $this->registry;
    }

    /**
     * Authoritative Indonesian metadata for each supported context.
     *
     * @return array<string, array{label: string, when_used: string, guidance: string}>
     */
    public function contextMetadata(): array
    {
        return [
            'order' => [
                'label' => 'Pesanan Pelanggan',
                'when_used' => 'Digunakan saat pelanggan menekan tombol "Pesan via WhatsApp" dari keranjang belanja.',
                'guidance' => 'Gunakan "Daftar Menu Pesanan" dan "Total Harga Pesanan" agar mendukung pesanan 1 maupun banyak menu sekaligus.',
            ],
            'product_inquiry' => [
                'label' => 'Pertanyaan tentang Produk',
                'when_used' => 'Digunakan saat pelanggan menanyakan detail suatu menu dari halaman detail produk.',
                'guidance' => 'Sertakan Nama Produk dan Harga Produk agar pengelola langsung mengetahui menu yang ditanyakan.',
            ],
            'availability_inquiry' => [
                'label' => 'Pertanyaan Ketersediaan Produk',
                'when_used' => 'Digunakan saat pelanggan menanyakan apakah suatu menu sedang tersedia.',
                'guidance' => 'Tuliskan pertanyaan singkat mengenai ketersediaan stok atau jadwal siap menu tersebut.',
            ],
            'general_contact' => [
                'label' => 'Pesan Kontak Umum',
                'when_used' => 'Digunakan saat pelanggan menekan tombol "Chat via WhatsApp" di halaman utama atau bagian kontak.',
                'guidance' => 'Tuliskan sapaan umum yang ramah untuk memulai percakapan dengan pengelola.',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public function singleProductOnlyKeysForOrder(): array
    {
        return ['product_name', 'product_price', 'quantity'];
    }

    /**
     * @param  list<WhatsAppVariableDefinition>  $definitions
     * @return array<string, WhatsAppVariableDefinition>
     */
    private static function indexByKey(array $definitions): array
    {
        $indexed = [];
        foreach ($definitions as $definition) {
            $indexed[$definition->key] = $definition;
        }

        return $indexed;
    }
}
