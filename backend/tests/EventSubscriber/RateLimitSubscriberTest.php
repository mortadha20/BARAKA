<?php

declare(strict_types=1);

namespace App\Tests\EventSubscriber;

use App\EventSubscriber\RateLimitSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class RateLimitSubscriberTest extends TestCase
{
    public function testLoginEnforcesPerIpLimitAcrossDifferentEmails(): void
    {
        $storage = new InMemoryStorage();
        $authFactory = new RateLimiterFactory(['id' => 'auth', 'policy' => 'fixed_window', 'limit' => 2, 'interval' => '1 minute'], $storage);
        $loginFactory = new RateLimiterFactory(['id' => 'login', 'policy' => 'fixed_window', 'limit' => 8, 'interval' => '5 minutes'], $storage);
        $otherFactory = new RateLimiterFactory(['id' => 'other', 'policy' => 'fixed_window', 'limit' => 20, 'interval' => '1 minute'], $storage);

        $subscriber = new RateLimitSubscriber(
            $authFactory,
            $loginFactory,
            $otherFactory,
            $otherFactory,
            $otherFactory,
            $otherFactory,
            $otherFactory,
            $otherFactory,
        );

        $kernel = $this->createStub(HttpKernelInterface::class);

        for ($i = 1; $i <= 3; $i++) {
            $request = Request::create(
                '/api/auth/login',
                'POST',
                server: ['REMOTE_ADDR' => '203.0.113.10'],
                content: json_encode(['email' => "user{$i}@example.com", 'password' => 'secret123'], \JSON_THROW_ON_ERROR),
            );
            $event = new RequestEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST);
            $subscriber->onRequest($event);

            if ($i < 3) {
                self::assertNull($event->getResponse());
            } else {
                $response = $event->getResponse();
                self::assertInstanceOf(Response::class, $response);
                self::assertSame(Response::HTTP_TOO_MANY_REQUESTS, $response->getStatusCode());
            }
        }
    }
}
