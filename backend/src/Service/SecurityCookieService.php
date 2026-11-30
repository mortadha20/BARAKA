<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityCookieService
{
    public const REFRESH_COOKIE = 'refresh_token';
    public const CSRF_COOKIE = 'baraka_csrf';
    public const CSRF_HEADER = 'X-CSRF-Token';

    public function __construct(
        #[Autowire('%env(bool:COOKIE_SECURE)%')] private readonly bool $secure,
    ) {
    }

    public function attachSessionCookies(Response $response, Request $request, string $refreshToken, string $refreshExpiresAt, ?string $csrfToken = null): void
    {
        $expiry = 'now' === $refreshExpiresAt ? 1 : (new \DateTimeImmutable($refreshExpiresAt))->getTimestamp();
        $secure = $this->secure || $request->isSecure();

        $response->headers->setCookie(new Cookie(
            self::REFRESH_COOKIE,
            $refreshToken,
            $expiry,
            '/api/auth',
            null,
            $secure,
            true,
            false,
            Cookie::SAMESITE_STRICT,
        ));

        $response->headers->setCookie(new Cookie(
            self::CSRF_COOKIE,
            $csrfToken ?? bin2hex(random_bytes(32)),
            $expiry,
            '/',
            null,
            $secure,
            false,
            false,
            Cookie::SAMESITE_STRICT,
        ));
    }

    public function attachClearedCookies(Response $response, Request $request): void
    {
        $secure = $this->secure || $request->isSecure();
        $response->headers->clearCookie(self::REFRESH_COOKIE, '/api/auth', null, $secure, true, Cookie::SAMESITE_STRICT);
        $response->headers->clearCookie(self::CSRF_COOKIE, '/', null, $secure, false, Cookie::SAMESITE_STRICT);
    }
}
