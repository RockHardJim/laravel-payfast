<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Tests\Unit;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tumelo\PayFast\Exceptions\InvalidSignatureException;
use Tumelo\PayFast\Exceptions\MerchantValidationException;
use Tumelo\PayFast\Security\ItnValidator;
use Tumelo\PayFast\Security\SignatureGenerator;
use Tumelo\PayFast\Tests\TestCase;

class ItnValidatorTest extends TestCase
{
    private SignatureGenerator $signatureGenerator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signatureGenerator = new SignatureGenerator(passphrase: 'testpassphrase');
    }

    #[Test]
    public function it_validates_ip_in_allowed_range(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
            validateIp: true,
            allowedIps: ['197.97.145.144/28'],
        );

        // IP within range should not throw
        $validator->validateSourceIp('197.97.145.150');

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_ip_outside_allowed_range(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
            validateIp: true,
            allowedIps: ['197.97.145.144/28'],
        );

        $this->expectException(MerchantValidationException::class);
        $this->expectExceptionMessage('not in the list of allowed PayFast IPs');

        $validator->validateSourceIp('192.168.1.1');
    }

    #[Test]
    public function it_rejects_null_ip(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
            validateIp: true,
            allowedIps: ['197.97.145.144/28'],
        );

        $this->expectException(MerchantValidationException::class);

        $validator->validateSourceIp(null);
    }

    #[Test]
    public function it_validates_exact_ip_match(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
            validateIp: true,
            allowedIps: ['10.0.0.1'],
        );

        $validator->validateSourceIp('10.0.0.1');

        $this->assertTrue(true);
    }

    #[Test]
    public function it_validates_correct_signature(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
        );

        $data = [
            'merchant_id' => '10000100',
            'amount_gross' => '100.00',
            'item_name' => 'Test',
        ];

        $data['signature'] = $this->signatureGenerator->generate($data);

        // Should not throw
        $validator->validateItnSignature($data);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_invalid_signature(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
        );

        $data = [
            'merchant_id' => '10000100',
            'amount_gross' => '100.00',
            'signature' => 'invalid',
        ];

        $this->expectException(InvalidSignatureException::class);

        $validator->validateItnSignature($data);
    }

    #[Test]
    public function it_rejects_missing_signature(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
        );

        $this->expectException(InvalidSignatureException::class);
        $this->expectExceptionMessage('No signature provided');

        $validator->validateItnSignature(['merchant_id' => '10000100']);
    }

    #[Test]
    public function it_validates_matching_merchant_id(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
        );

        $validator->validateMerchantId(['merchant_id' => '10000100']);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_mismatched_merchant_id(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
        );

        $this->expectException(MerchantValidationException::class);
        $this->expectExceptionMessage('Merchant ID mismatch');

        $validator->validateMerchantId(['merchant_id' => '99999']);
    }

    #[Test]
    public function it_validates_matching_amount(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
        );

        $validator->validateAmount(['amount_gross' => '100.00'], 100.00);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_mismatched_amount(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
        );

        $this->expectException(MerchantValidationException::class);
        $this->expectExceptionMessage('Amount mismatch');

        $validator->validateAmount(['amount_gross' => '50.00'], 100.00);
    }

    #[Test]
    public function it_allows_small_rounding_differences(): void
    {
        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
        );

        // Within 0.01 tolerance (100.01 vs 100.00 = 0.01 difference, which is within tolerance)
        $validator->validateAmount(['amount_gross' => '100.01'], 100.00);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_confirms_with_payfast_server(): void
    {
        Http::fake([
            'sandbox.payfast.co.za/*' => Http::response('VALID', 200),
        ]);

        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
            testing: true,
        );

        $validator->confirmWithPayFast(['merchant_id' => '10000100']);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'sandbox.payfast.co.za/eng/query/validate'));
    }

    #[Test]
    public function it_fails_when_payfast_returns_invalid(): void
    {
        Http::fake([
            'sandbox.payfast.co.za/*' => Http::response('INVALID', 200),
        ]);

        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
            testing: true,
        );

        $this->expectException(MerchantValidationException::class);
        $this->expectExceptionMessage('server confirmation failed');

        $validator->confirmWithPayFast(['merchant_id' => '10000100']);
    }

    #[Test]
    public function full_validation_pipeline_passes(): void
    {
        Http::fake([
            'sandbox.payfast.co.za/*' => Http::response('VALID', 200),
        ]);

        $validator = new ItnValidator(
            signatureGenerator: $this->signatureGenerator,
            merchantId: '10000100',
            validateIp: false,
            validateSignature: true,
            testing: true,
        );

        $data = [
            'merchant_id' => '10000100',
            'amount_gross' => '100.00',
            'item_name' => 'Test',
        ];
        $data['signature'] = $this->signatureGenerator->generate($data);

        $request = Request::create('/webhook', 'POST', $data);
        $result = $validator->validate($request, 100.00);

        $this->assertSame('10000100', $result['merchant_id']);
    }
}
