<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactory;

final class RateLimitSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly RateLimiterFactory $authLimiter,
        private readonly RateLimiterFactory $loginLimiter,
        private readonly RateLimiterFactory $registrationLimiter,
        private readonly RateLimiterFactory $passwordResetLimiter,
        private readonly RateLimiterFactory $refreshLimiter,
        private readonly RateLimiterFactory $adminWriteLimiter,
        private readonly RateLimiterFactory $uploadLimiter,
        private readonly RateLimiterFactory $contentLimiter,
    ) {
    }

    /** @return array<string, string> */
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 24]];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if ('OPTIONS' === $request->getMethod()) {
            return;
        }

        $limiter = $this->limiterFor($request);
        if (null === $limiter) {
            return;
        }

        $ipKey = hash('sha256', $request->getClientIp() ?? 'unknown');
        if ($this->usesEmailKey($request)) {
            // Also enforce a per-IP limit so password spraying across distinct emails is throttled.
            $ipLimit = $this->authLimiter->create($ipKey)->consume(1);
            if (!$ipLimit->isAccepted()) {
                $this->reject($event, $ipLimit->getRetryAfter());

                return;
            }
        }

        $key = $this->key($request);
        $limit = $limiter->create($key)->consume(1);
        if ($limit->isAccepted()) {
            return;
        }

        $this->reject($event, $limit->getRetryAfter());
    }

    private function reject(RequestEvent $event, \DateTimeImmutable $retryAfterAt): void
    {
        $retryAfter = max(1, $retryAfterAt->getTimestamp() - time());
        $response = new JsonResponse(
            ['error' => 'too_many_requests', 'message' => 'Too many requests. Please try again later.'],
            Response::HTTP_TOO_MANY_REQUESTS,
        );
        $response->headers->set('Retry-After', (string) $retryAfter);
        $event->setResponse($response);
    }

    private function limiterFor(Request $request): ?RateLimiterFactory
    {
        $path = $request->getPathInfo();
        $method = $request->getMethod();

        if ('GET' === $method && \in_array($path, ['/api/auth/google/start', '/api/auth/google/callback'], true)) {
            return $this->authLimiter;
        }

        if ('POST' === $method) {
            if (
                1 === preg_match('#^/api/businesses/\d+/reviews$#', $path)
                || 1 === preg_match('#^/api/reservations/[A-Za-z0-9\-]+/cancel$#', $path)
                || str_starts_with($path, '/api/payments/webhook/')
            ) {
                return $this->contentLimiter;
            }

            return match ($path) {
                '/api/auth/login' => $this->loginLimiter,
                '/api/auth/register' => $this->registrationLimiter,
                '/api/auth/forgot-password', '/api/auth/reset-password', '/api/auth/verify-email', '/api/auth/resend-verification', '/api/auth/change-password' => $this->passwordResetLimiter,
                '/api/auth/refresh' => $this->refreshLimiter,
                '/api/auth/google/exchange' => $this->loginLimiter,
                '/api/contact', '/api/newsletter', '/api/reservations', '/api/merchant/register' => $this->contentLimiter,
                '/api/uploads' => $this->uploadLimiter,
                default => str_starts_with($path, '/api/auth/') ? $this->authLimiter : null,
            };
        }

        if (\in_array($method, ['PATCH', 'PUT', 'DELETE'], true) && str_starts_with($path, '/api/admin/')) {
            return $this->adminWriteLimiter;
        }

        return null;
    }

    private function usesEmailKey(Request $request): bool
    {
        return 'POST' === $request->getMethod() && \in_array($request->getPathInfo(), [
            '/api/auth/login',
            '/api/auth/forgot-password',
            '/api/auth/reset-password',
            '/api/auth/register',
            '/api/auth/resend-verification',
        ], true);
    }

    private function key(Request $request): string
    {
        $ip = $request->getClientIp() ?? 'unknown';
        $email = '';
        if ($this->usesEmailKey($request)) {
            $content = $request->getContent();
            if (\strlen($content) <= 8192) {
                $payload = json_decode($content, true);
                if (\is_array($payload) && \is_string($payload['email'] ?? null)) {
                    $email = '|'.strtolower(trim($payload['email']));
                }
            }
        }

        return hash('sha256', $ip.$email);
    }
}
