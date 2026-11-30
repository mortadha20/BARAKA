<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Validates Google ID tokens entirely on the backend: signature, issuer,
 * audience, expiry, nonce and email verification are all checked.
 */
final class GoogleTokenVerifier
{
    private const ISSUERS = ['https://accounts.google.com', 'accounts.google.com'];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(GOOGLE_CLIENT_ID)%')] private readonly string $clientId,
        #[Autowire('%env(GOOGLE_OAUTH_JWKS_URL)%')] private readonly string $jwksUrl,
    ) {
    }

    /** @return array<string, mixed> */
    public function verify(string $idToken, string $expectedNonce): array
    {
        $parts = explode('.', $idToken);
        if (3 !== \count($parts)) {
            throw new \DomainException('Malformed Google ID token.');
        }

        $header = json_decode($this->base64UrlDecode($parts[0]), true);
        $claims = json_decode($this->base64UrlDecode($parts[1]), true);
        if (!\is_array($header) || !\is_array($claims)) {
            throw new \DomainException('Malformed Google ID token.');
        }

        if ('RS256' !== ($header['alg'] ?? null) || !\is_string($header['kid'] ?? null)) {
            throw new \DomainException('Unsupported Google ID token algorithm.');
        }

        $now = time();
        if (!\in_array($claims['iss'] ?? null, self::ISSUERS, true)) {
            throw new \DomainException('Invalid Google token issuer.');
        }
        $audience = $claims['aud'] ?? null;
        $audienceOk = \is_string($audience)
            ? hash_equals($this->clientId, $audience)
            : \is_array($audience) && \in_array($this->clientId, $audience, true);
        if (!$audienceOk) {
            throw new \DomainException('Invalid Google token audience.');
        }
        if (isset($claims['azp']) && !hash_equals($this->clientId, (string) $claims['azp'])) {
            throw new \DomainException('Invalid Google token authorized party.');
        }
        if (!\is_numeric($claims['exp'] ?? null) || (int) $claims['exp'] <= $now) {
            throw new \DomainException('Expired Google ID token.');
        }
        if (!\is_numeric($claims['iat'] ?? null) || (int) $claims['iat'] > $now + 60 || (int) $claims['iat'] < $now - 86400) {
            throw new \DomainException('Invalid Google ID token issuance time.');
        }
        if (!\is_string($claims['nonce'] ?? null) || !hash_equals($expectedNonce, $claims['nonce'])) {
            throw new \DomainException('Invalid Google ID token nonce.');
        }
        if (true !== ($claims['email_verified'] ?? null) || !\is_string($claims['email'] ?? null) || '' === $claims['email']) {
            throw new \DomainException('Google account email is not verified.');
        }
        if (!\is_string($claims['sub'] ?? null) || '' === $claims['sub']) {
            throw new \DomainException('Missing Google account identifier.');
        }

        $this->verifySignature($parts[0].'.'.$parts[1], $this->base64UrlDecode($parts[2]), (string) $header['kid']);

        return $claims;
    }

    private function verifySignature(string $signingInput, string $signature, string $keyId): void
    {
        $response = $this->httpClient->request('GET', $this->jwksUrl, ['timeout' => 8, 'max_duration' => 8]);
        if (200 !== $response->getStatusCode()) {
            throw new \DomainException('Unable to load Google signing keys.');
        }
        $jwks = json_decode($response->getContent(), true);
        $key = null;
        if (\is_array($jwks) && \is_array($jwks['keys'] ?? null)) {
            foreach ($jwks['keys'] as $candidate) {
                if (\is_array($candidate) && ($candidate['kid'] ?? null) === $keyId && 'RSA' === ($candidate['kty'] ?? null)) {
                    $key = $candidate;
                    break;
                }
            }
        }
        if (null === $key || !\is_string($key['n'] ?? null) || !\is_string($key['e'] ?? null)) {
            throw new \DomainException('Google signing key not found.');
        }

        $publicKey = self::jwkToPem($key['n'], $key['e']);
        $result = openssl_verify($signingInput, $signature, $publicKey, \OPENSSL_ALGO_SHA256);
        if (1 !== $result) {
            throw new \DomainException('Invalid Google ID token signature.');
        }
    }

    private function base64UrlDecode(string $value): string
    {
        $remainder = \strlen($value) % 4;
        $padding = 0 === $remainder ? '' : str_repeat('=', 4 - $remainder);

        return (string) base64_decode(strtr($value, '-_', '+/').$padding, true);
    }

    private static function jwkToPem(string $modulus, string $exponent): string
    {
        $n = self::asn1Integer(self::base64UrlDecodeStatic($modulus));
        $e = self::asn1Integer(self::base64UrlDecodeStatic($exponent));
        $rsa = "\x30".self::asn1Length(\strlen($n.$e)).$n.$e;
        $algorithm = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $bitString = "\x03".self::asn1Length(\strlen("\x00".$rsa))."\x00".$rsa;
        $subjectPublicKey = "\x30".self::asn1Length(\strlen($algorithm.$bitString)).$algorithm.$bitString;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($subjectPublicKey), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private static function base64UrlDecodeStatic(string $value): string
    {
        $remainder = \strlen($value) % 4;
        $padding = 0 === $remainder ? '' : str_repeat('=', 4 - $remainder);

        return (string) base64_decode(strtr($value, '-_', '+/').$padding, true);
    }

    private static function asn1Integer(string $bytes): string
    {
        $bytes = ltrim($bytes, "\x00");
        if ('' === $bytes) {
            $bytes = "\x00";
        }
        if (0x80 & \ord($bytes[0])) {
            $bytes = "\x00".$bytes;
        }

        return "\x02".self::asn1Length(\strlen($bytes)).$bytes;
    }

    private static function asn1Length(int $length): string
    {
        if ($length < 128) {
            return \chr($length);
        }
        $binary = '';
        while ($length > 0) {
            $binary = \chr($length & 0xff).$binary;
            $length >>= 8;
        }

        return \chr(0x80 | \strlen($binary)).$binary;
    }
}
