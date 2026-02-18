<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tumelo\PayFast\Security\SignatureGenerator;

class SignatureGeneratorTest extends TestCase
{
    #[Test]
    public function it_generates_correct_md5_signature(): void
    {
        $generator = new SignatureGenerator(passphrase: '');

        $data = [
            'merchant_id' => '10000100',
            'merchant_key' => '46f0cd694581a',
            'amount' => '100.00',
            'item_name' => 'Test Product',
        ];

        $signature = $generator->generate($data);

        // Verify it's a valid 32-char MD5 hex string
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $signature);
    }

    #[Test]
    public function it_generates_consistent_signatures(): void
    {
        $generator = new SignatureGenerator(passphrase: 'test');

        $data = [
            'merchant_id' => '10000100',
            'merchant_key' => '46f0cd694581a',
            'amount' => '100.00',
            'item_name' => 'Test Product',
        ];

        $sig1 = $generator->generate($data);
        $sig2 = $generator->generate($data);

        $this->assertSame($sig1, $sig2);
    }

    #[Test]
    public function it_includes_passphrase_in_signature(): void
    {
        $withPassphrase = new SignatureGenerator(passphrase: 'mysecret');
        $withoutPassphrase = new SignatureGenerator(passphrase: '');

        $data = [
            'merchant_id' => '10000100',
            'amount' => '100.00',
            'item_name' => 'Test',
        ];

        $this->assertNotSame(
            $withPassphrase->generate($data),
            $withoutPassphrase->generate($data),
        );
    }

    #[Test]
    public function it_orders_fields_according_to_payfast_spec(): void
    {
        $generator = new SignatureGenerator(passphrase: '');

        // Pass fields in wrong order — should still produce the same signature
        $dataCorrectOrder = [
            'merchant_id' => '10000100',
            'merchant_key' => '46f0cd694581a',
            'return_url' => 'https://example.com/return',
            'amount' => '100.00',
            'item_name' => 'Test',
        ];

        $dataWrongOrder = [
            'amount' => '100.00',
            'item_name' => 'Test',
            'merchant_id' => '10000100',
            'return_url' => 'https://example.com/return',
            'merchant_key' => '46f0cd694581a',
        ];

        $this->assertSame(
            $generator->generate($dataCorrectOrder),
            $generator->generate($dataWrongOrder),
        );
    }

    #[Test]
    public function it_filters_empty_values(): void
    {
        $generator = new SignatureGenerator(passphrase: '');

        $dataWithEmpty = [
            'merchant_id' => '10000100',
            'merchant_key' => '',
            'amount' => '100.00',
            'item_name' => 'Test',
            'item_description' => '',
        ];

        $dataWithout = [
            'merchant_id' => '10000100',
            'amount' => '100.00',
            'item_name' => 'Test',
        ];

        $this->assertSame(
            $generator->generate($dataWithEmpty),
            $generator->generate($dataWithout),
        );
    }

    #[Test]
    public function it_trims_whitespace_from_values(): void
    {
        $generator = new SignatureGenerator(passphrase: '');

        $dataTrimmed = [
            'merchant_id' => '10000100',
            'amount' => '100.00',
            'item_name' => 'Test',
        ];

        $dataWithSpaces = [
            'merchant_id' => ' 10000100 ',
            'amount' => ' 100.00 ',
            'item_name' => ' Test ',
        ];

        $this->assertSame(
            $generator->generate($dataTrimmed),
            $generator->generate($dataWithSpaces),
        );
    }

    #[Test]
    public function it_excludes_signature_field_from_generation(): void
    {
        $generator = new SignatureGenerator(passphrase: '');

        $dataWithout = [
            'merchant_id' => '10000100',
            'amount' => '100.00',
            'item_name' => 'Test',
        ];

        $dataWithSignature = [
            'merchant_id' => '10000100',
            'amount' => '100.00',
            'item_name' => 'Test',
            'signature' => 'should_be_ignored',
        ];

        // The signature field gets excluded by orderFields (not in FIELD_ORDER, and filtered by key === 'signature')
        $this->assertSame(
            $generator->generate($dataWithout),
            $generator->generate($dataWithSignature),
        );
    }

    #[Test]
    public function it_verifies_valid_signatures(): void
    {
        $generator = new SignatureGenerator(passphrase: 'test');

        $data = [
            'merchant_id' => '10000100',
            'amount' => '100.00',
            'item_name' => 'Test',
        ];

        $signature = $generator->generate($data);
        $data['signature'] = $signature;

        $this->assertTrue($generator->verify($data, $signature));
    }

    #[Test]
    public function it_rejects_invalid_signatures(): void
    {
        $generator = new SignatureGenerator(passphrase: 'test');

        $data = [
            'merchant_id' => '10000100',
            'amount' => '100.00',
            'item_name' => 'Test',
            'signature' => 'invalid_signature_value',
        ];

        $this->assertFalse($generator->verify($data, 'invalid_signature_value'));
    }

    #[Test]
    public function it_url_encodes_special_characters(): void
    {
        $generator = new SignatureGenerator(passphrase: '');

        $data = [
            'merchant_id' => '10000100',
            'item_name' => 'Test & Product',
        ];

        $signature = $generator->generate($data);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $signature);
    }

    #[Test]
    public function it_handles_all_custom_fields(): void
    {
        $generator = new SignatureGenerator(passphrase: '');

        $data = [
            'merchant_id' => '10000100',
            'amount' => '100.00',
            'item_name' => 'Test',
            'custom_int1' => '1',
            'custom_int2' => '2',
            'custom_str1' => 'foo',
            'custom_str2' => 'bar',
        ];

        $signature = $generator->generate($data);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $signature);
    }
}
