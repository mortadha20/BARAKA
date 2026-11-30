<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Service\SecurityCookieService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Protects cookie-authenticated state changes. Bearer-authenticated endpoints
 * are not vulnerable to classic CSRF because browsers never attach the header
 * automatically.
 */
final class CsrfProtectionSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly SecurityCookieService $cookies)
    {
    }

    /** @return array<string, string> */
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 25]];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$this->requiresToken($request)) {
            return;
        }

        $cookie = (string) $request->cookies->get(SecurityCookieService::CSRF_COOKIE, '');
        $header = (string) $request->headers->get(SecurityCookieService::CSRF_HEADER, '');
        if ('' === $cookie || '' === $header || !hash_equals($cookie, $header)) {
            $response = new JsonResponse(
                ['error' => 'csrf_invalid', 'message' => 'Invalid security token. Please refresh the page.'],
                Response::HTTP_FORBIDDEN,
            );
            $event->setResponse($response);
        }
    }

    private function requiresToken(Request $request): bool
    {
        if ('POST' !== $request->getMethod()) {
            return false;
        }

        $path = $request->getPathInfo();
        if ('/api/auth/refresh' === $path) {
            return true;
        }

        return '/api/auth/logout' === $path && !$request->headers->has('Authorization');
    }
}
