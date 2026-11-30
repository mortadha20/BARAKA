<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\GoogleTokenVerifier;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

final class GoogleTokenVerifierTest extends TestCase
{
    private const MODULUS = 'yze6nid9H4jdRlL_TxN2BLhNckv427MdeUFf1YC2tKlVoUuDYdtMN_F5F2HR4tBEAN5Nv-yvpVgXNySjMixr7nuGyqxdY--qMrdvcijrLsu2rQ2NpSG8-bTW4g1EfLGnpLPe2d03BT-8SSJlnWyRHu9C7fOtYAV9-kz81Xxd2R2Iwi5WiZn5XPSPbNAYGINN2SawoewVuBypBdPEi6I9v3vP5vdAB1YcqUuhx03xko-DzhMwJDRSua3MvUQ8YncmI7NWH0IYTy6D7rI0H1uOdkWfK-pbRbb0dxlHh_QLImkgKUqNLsbnoZ0k-q8DeOBl-eXYwAWH2x4OhJZiazL08w';
    private const EXPONENT = 'AQAB';

    public function testSignedTokenWithUnknownSignatureIsRejectedByTheKey(): void
    {
        $verifier = $this->verifier();

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Invalid Google ID token signature.');

        $verifier->verify($this->token($this->claims(), 'nonce-123', 'RS256'), 'nonce-123');
    }

    public function testMalformedTokenIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Malformed Google ID token.');

        $this->verifier()->verify('not-a-jwt', 'nonce-123');
    }

    public function testUnexpectedAlgorithmIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Unsupported Google ID token algorithm.');

        $this->verifier()->verify($this->token($this->claims(), 'nonce-123', 'HS256'), 'nonce-123');
    }

    public function testWrongIssuerIsRejected(): void
    {
        $claims = $this->claims();
        $claims['iss'] = 'https://evil.test';

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Invalid Google token issuer.');

        $this->verifier()->verify($this->token($claims, 'nonce-123', 'RS256'), 'nonce-123');
    }

    public function testUnverifiedEmailIsRejectedBeforeSignatureCheck(): void
    {
        $claims = $this->claims();
        $claims['email_verified'] = false;

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Google account email is not verified.');

        $this->verifier()->verify($this->token($claims, 'nonce-123', 'RS256'), 'nonce-123');
    }

    public function testNonceMismatchIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Invalid Google ID token nonce.');

        $this->verifier()->verify($this->token($this->claims(), 'nonce-123', 'RS256'), 'different-nonce');
    }

    private function verifier(): GoogleTokenVerifier
    {
        $jwks = [
            'keys' => [[
                'kty' => 'RSA',
                'kid' => 'test-key',
                'use' => 'sig',
                'alg' => 'RS256',
                'n' => self::MODULUS,
                'e' => self::EXPONENT,
            ]],
        ];
        $client = new \Symfony\Component\HttpClient\MockHttpClient(
            new MockResponse((string) json_encode($jwks, \JSON_THROW_ON_ERROR)),
        );

        return new GoogleTokenVerifier($client, 'baraka-client-id', 'https://keys.test/certs');
    }

    /** @return array<string, mixed> */
    private function claims(): array
    {
        $now = time();

        return [
            'iss' => 'https://accounts.google.com',
            'aud' => 'baraka-client-id',
            'azp' => 'baraka-client-id',
            'sub' => 'google-sub-123',
            'email' => 'mortadhaboufeden17@gmail.com',
            'email_verified' => true,
            'nonce' => 'nonce-123',
            'iat' => $now - 10,
            'exp' => $now + 600,
        ];
    }

    /** @param array<string, mixed> $claims */
    private function token(array $claims, string $nonce, string $algorithm): string
    {
        $claims['nonce'] = $nonce;
        $header = ['alg' => $algorithm, 'typ' => 'JWT', 'kid' => 'test-key'];
        $signingInput = $this->base64Url((string) json_encode($header, \JSON_THROW_ON_ERROR))
            .'.'
            .$this->base64Url((string) json_encode($claims, \JSON_THROW_ON_ERROR));

        return $signingInput.'.'.$this->base64Url(random_bytes(32));
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
