<?php

namespace Tests\Unit;

use App\Services\WhatsApp\WhatsAppPhoneNormalizer;
use PHPUnit\Framework\TestCase;

class WhatsAppPhoneNormalizerTest extends TestCase
{
    private WhatsAppPhoneNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalizer = new WhatsAppPhoneNormalizer();
    }

    public function test_normalizes_valid_indonesian_number_formats_to_canonical_62_digits(): void
    {
        $this->assertSame('6281234567890', $this->normalizer->normalizeIndonesian('81234567890'));
        $this->assertSame('6281234567890', $this->normalizer->normalizeIndonesian('081234567890'));
        $this->assertSame('6281234567890', $this->normalizer->normalizeIndonesian('6281234567890'));
        $this->assertSame('6281234567890', $this->normalizer->normalizeIndonesian('+6281234567890'));
        $this->assertSame('6281234567890', $this->normalizer->normalizeIndonesian('+62 812-3456-7890'));
        $this->assertSame('81234567890', $this->normalizer->toNationalInput('6281234567890'));
    }

    public function test_rejects_invalid_prefixes_country_codes_alphabetic_and_out_of_bounds_lengths(): void
    {
        $this->assertNull($this->normalizer->normalizeIndonesian(null));
        $this->assertNull($this->normalizer->normalizeIndonesian(''));
        $this->assertNull($this->normalizer->normalizeIndonesian('   '));
        $this->assertNull($this->normalizer->normalizeIndonesian('8123abc456'));
        $this->assertNull($this->normalizer->normalizeIndonesian('+60123456789'));
        $this->assertNull($this->normalizer->normalizeIndonesian('60123456789'));
        $this->assertNull($this->normalizer->normalizeIndonesian('+12025550123'));
        $this->assertNull($this->normalizer->normalizeIndonesian('6208123456789'));
        $this->assertNull($this->normalizer->normalizeIndonesian('71234567890'));
        $this->assertNull($this->normalizer->normalizeIndonesian('812345')); // too short
        $this->assertNull($this->normalizer->normalizeIndonesian('8123456789012345')); // too long
    }
}
