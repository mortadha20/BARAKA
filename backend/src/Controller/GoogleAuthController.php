<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Service\GoogleOAuthService;
use App\Service\SecurityCookieService;
use App\Service\TokenService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class GoogleAuthController extends ApiController
{
    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        private readonly GoogleOAuthService $google,
        private readonly SecurityCookieService $cookies,
        private readonly TokenService $tokenService,
    ) {
        parent::__construct($serializer, $validator);
    }

    #[Route('/api/auth/google/start', methods: ['GET'])]
    public function start(Request $request): JsonResponse
    {
        $user = $this->getUser();
        $link = '1' === (string) $request->query->get('link', '');
        $result = $this->google->start($request, $user instanceof User ? $user : null, $link);
        $response = $this->apiJson(['authorizationUrl' => $result['url']]);
        $response->headers->setCookie($result['cookie']);

        return $response;
    }

    #[Route('/api/auth/google/callback', methods: ['GET'])]
    public function callback(Request $request): RedirectResponse
    {
        $error = (string) $request->query->get('error', '');
        if ('' !== $error) {
            $target = $this->google->errorRedirect($error);
        } else {
            $code = (string) $request->query->get('code', '');
            $state = (string) $request->query->get('state', '');
            try {
                if ('' === $code || '' === $state) {
                    throw new \DomainException('Missing Google callback parameters.');
                }
                $target = $this->google->callback($request, $code, $state);
            } catch (\DomainException) {
                $target = $this->google->errorRedirect('invalid_state');
            }
        }

        $response = new RedirectResponse($target, Response::HTTP_SEE_OTHER);
        $this->google->clearStateCookie($request, $response);

        return $response;
    }

    #[Route('/api/auth/google/exchange', methods: ['POST'])]
    public function exchange(Request $request): JsonResponse
    {
        $code = (string) ($this->payload($request)['code'] ?? '');
        if ('' === $code || \strlen($code) > 256) {
            throw new BadRequestHttpException('A valid Google exchange code is required.');
        }

        try {
            $result = $this->google->exchange($code);
        } catch (\InvalidArgumentException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        $response = $this->apiJson([
            'accessToken' => $result['accessToken'],
            'expiresAt' => $result['accessTokenExpiresAt'],
            'user' => $this->apiSerializer->normalize($result['user'], 'json', ['groups' => ['user:read']]),
        ]);
        $this->cookies->attachSessionCookies($response, $request, $result['refreshToken'], $result['refreshTokenExpiresAt']);

        return $response;
    }
}
