<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\SecurityCookieService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityCookieServiceTest extends TestCase
{
    public function testSessionCookiesAreHardened(): void
    {
        $service = new SecurityCookieService(false);
        $response = new Response();
        $request = Request::create('/api/auth/login', 'POST');

        $service->attachSessionCookies($response, $request, 'refresh-value', '2030-01-01T00:00:00+00:00', 'csrf-value');

        $cookies = $response->headers->getCookies();
        self::assertCount(2, $cookies);

        $refresh = $cookies[0];
        self::assertSame('refresh_token', $refresh->getName());
        self::assertSame('refresh-value', $refresh->getValue());
        self::assertSame('/api/auth', $refresh->getPath());
        self::assertTrue($refresh->isHttpOnly());
        self::assertFalse($refresh->isSecure());
        self::assertSame('strict', $refresh->getSameSite());

        $csrf = $cookies[1];
        self::assertSame('baraka_csrf', $csrf->getName());
        self::assertSame('csrf-value', $csrf->getValue());
        self::assertSame('/', $csrf->getPath());
        self::assertFalse($csrf->isHttpOnly());
        self::assertSame('strict', $csrf->getSameSite());
    }

    public function testSecureModeMarksBothCookiesSecure(): void
    {
        $service = new SecurityCookieService(true);
        $response = new Response();

        $service->attachSessionCookies($response, Request::create('/api/auth/login', 'POST'), 'refresh', '2030-01-01T00:00:00+00:00');

        foreach ($response->headers->getCookies() as $cookie) {
            self::assertTrue($cookie->isSecure());
        }
    }

    public function testLogoutClearsBothCookies(): void
    {
        $service = new SecurityCookieService(false);
        $response = new Response();

        $service->attachClearedCookies($response, Request::create('/api/auth/logout', 'POST'));

        $cookies = $response->headers->getCookies();
        self::assertCount(2, $cookies);
        self::assertSame('refresh_token', $cookies[0]->getName());
        self::assertSame('baraka_csrf', $cookies[1]->getName());
    }
}
