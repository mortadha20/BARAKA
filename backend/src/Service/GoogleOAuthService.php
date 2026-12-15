<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\OAuthExchangeCode;
use App\Entity\User;
use App\Entity\UserProfile;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class GoogleOAuthService
{
    public const COOKIE = 'google_oauth';
    private const STATE_TTL = 600;
    private const CODE_TTL = 120;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HttpClientInterface $httpClient,
        private readonly GoogleTokenVerifier $tokenVerifier,
        private readonly TokenService $tokenService,
        private readonly AdminProvisioner $adminProvisioner,
        private readonly AuditLogger $audit,
        private readonly UserPasswordHasherInterface $passwordHasher,
        #[Autowire('%env(GOOGLE_CLIENT_ID)%')] private readonly string $clientId,
        #[Autowire('%env(GOOGLE_CLIENT_SECRET)%')] private readonly string $clientSecret,
        #[Autowire('%env(GOOGLE_REDIRECT_URI)%')] private readonly string $redirectUri,
        #[Autowire('%env(GOOGLE_OAUTH_TOKEN_URL)%')] private readonly string $tokenUrl,
        #[Autowire('%env(PUBLIC_APP_URL)%')] private readonly string $publicAppUrl,
        #[Autowire('%env(APP_SECRET)%')] private readonly string $appSecret,
        #[Autowire('%env(bool:COOKIE_SECURE)%')] private readonly bool $secure,
    ) {
    }

    /** @return array{url: string, cookie: Cookie} */
    public function start(Request $request, ?User $user, bool $link): array
    {
        $this->assertConfigured();
        if ($link && null === $user) {
            throw new AccessDeniedHttpException('Sign in before linking a Google account.');
        }

        $state = $this->random();
        $nonce = $this->random();
        $verifier = $this->random();
        $data = [
            'state' => $state,
            'nonce' => $nonce,
            'verifier' => $verifier,
            'userId' => $link ? $user?->getId() : null,
            'issuedAt' => time(),
        ];

        $query = http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'access_type' => 'online',
            'prompt' => 'select_account',
        ], '', '&', \PHP_QUERY_RFC3986);

        return [
            'url' => 'https://accounts.google.com/o/oauth2/v2/auth?'.$query,
            'cookie' => $this->stateCookie($request, $data),
        ];
    }

    public function callback(Request $request, string $code, string $state): string
    {
        $data = $this->readState($request, $state);
        try {
            $tokens = $this->exchangeCodeForTokens($code, (string) $data['verifier']);
            $idToken = (string) ($tokens['id_token'] ?? '');
            if ('' === $idToken) {
                throw new \DomainException('Google did not return an ID token.');
            }
            $claims = $this->tokenVerifier->verify($idToken, (string) $data['nonce']);
            $user = $this->resolveUser($claims, $data);
            $redirect = $this->frontendUrl('/auth/google/callback', ['code' => $this->createExchangeCode($user)]);
            $this->audit->record('auth.google.success', 'User', (string) $user->getId());
        } catch (\DomainException $exception) {
            $this->audit->record('auth.google.failed', 'User', null, ['reason' => substr($exception->getMessage(), 0, 100)]);
            $redirect = $this->frontendUrl('/connexion', ['error' => 'google_auth_failed']);
        }

        return $redirect;
    }

    public function errorRedirect(string $reason): string
    {
        $this->audit->record('auth.google.failed', 'User', null, ['reason' => substr($reason, 0, 100)]);

        return $this->frontendUrl('/connexion', ['error' => 'google_access_denied' === $reason ? 'google_access_denied' : 'google_auth_failed']);
    }

    public function clearStateCookie(Request $request, \Symfony\Component\HttpFoundation\Response $response): void
    {
        $response->headers->clearCookie(self::COOKIE, '/api/auth', null, $this->secure || $request->isSecure(), true, Cookie::SAMESITE_LAX);
    }

    /** @return array{accessToken: string, accessTokenExpiresAt: string, user: User} */
    public function exchange(string $code): array
    {
        $entity = $this->entityManager->getRepository(OAuthExchangeCode::class)
            ->findOneBy(['codeHash' => hash('sha256', $code)]);
        if (!$entity instanceof OAuthExchangeCode || !$entity->isValidAt(new \DateTimeImmutable())) {
            throw new \InvalidArgumentException('Invalid or expired Google exchange code.');
        }

        $entity->consume();
        $user = $entity->getUser();
        if ('ACTIVE' !== $user->getStatus()->value) {
            $this->entityManager->flush();
            throw new \InvalidArgumentException('Account is suspended.');
        }

        $tokens = $this->tokenService->issueTokenPair($user);
        $this->entityManager->flush();
        $this->audit->record('auth.google.exchanged', 'User', (string) $user->getId());

        return [
            'accessToken' => $tokens['accessToken'],
            'accessTokenExpiresAt' => $tokens['accessTokenExpiresAt'],
            'refreshToken' => $tokens['refreshToken'],
            'refreshTokenExpiresAt' => $tokens['refreshTokenExpiresAt'],
            'user' => $user,
        ];
    }

    /** @param array<string, mixed> $claims @param array<string, mixed> $state */
    private function resolveUser(array $claims, array $state): User
    {
        $email = strtolower(trim((string) $claims['email']));
        $sub = (string) $claims['sub'];
        $repository = $this->entityManager->getRepository(User::class);
        $user = $repository->findOneBy(['googleSub' => $sub]);

        if (null !== ($state['userId'] ?? null)) {
            $linked = $this->entityManager->find(User::class, (int) $state['userId']);
            if (null === $linked || !hash_equals($linked->getEmail(), $email)) {
                throw new \DomainException('Google email does not match the account to link.');
            }
            if (null !== $user && $user !== $linked) {
                throw new \DomainException('This Google account is already linked to another user.');
            }
            $user = $linked;
        }

        if (null === $user) {
            $user = $repository->findOneBy(['email' => $email]);
            if (null === $user) {
                $user = new User();
                $user->setEmail($email)
                    ->setFirstName($this->safeName($claims['given_name'] ?? null, 'Google'))
                    ->setLastName($this->safeName($claims['family_name'] ?? null, 'User'))
                    ->setPassword($this->passwordHasher->hashPassword($user, bin2hex(random_bytes(32))));
                $profile = new UserProfile();
                $profile->setUser($user);
                $user->setProfile($profile);
                $this->entityManager->persist($user);
            } elseif (null !== $user->getGoogleSub() && !hash_equals($user->getGoogleSub(), $sub)) {
                throw new \DomainException('This account is linked to another Google identity.');
            } elseif (null === $user->getGoogleSub() && !$user->isEmailVerified()) {
                // Neutralize pre-hijacked unverified password accounts before verifying via Google.
                $user->setPassword($this->passwordHasher->hashPassword($user, bin2hex(random_bytes(32))))
                    ->setVerificationTokenHash(null)
                    ->setVerificationTokenExpiresAt(null)
                    ->setResetTokenHash(null)
                    ->setResetTokenExpiresAt(null);
                $this->tokenService->revokeUserTokens($user);
            }
        }

        $user->setGoogleSub($sub);
        if (!$user->isEmailVerified()) {
            $user->setEmailVerifiedAt(new \DateTimeImmutable());
        }
        $this->adminProvisioner->syncPrimaryRole($user);
        if ('ACTIVE' !== $user->getStatus()->value) {
            throw new \DomainException('Account is suspended.');
        }
        $user->touch();
        $this->entityManager->flush();

        return $user;
    }

    private function createExchangeCode(User $user): string
    {
        $code = $this->random();
        $entity = new OAuthExchangeCode();
        $entity->setUser($user)
            ->setCodeHash(hash('sha256', $code))
            ->setExpiresAt((new \DateTimeImmutable())->modify('+'.self::CODE_TTL.' seconds'));
        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        return $code;
    }

    /** @return array<string, mixed> */
    private function exchangeCodeForTokens(string $code, string $verifier): array
    {
        $response = $this->httpClient->request('POST', $this->tokenUrl, [
            'timeout' => 10,
            'max_duration' => 10,
            'body' => [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'code' => $code,
                'code_verifier' => $verifier,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $this->redirectUri,
            ],
        ]);
        if (200 !== $response->getStatusCode()) {
            throw new \DomainException('Google token exchange failed.');
        }
        $data = json_decode($response->getContent(), true);

        return \is_array($data) ? $data : [];
    }

    /** @return array<string, mixed> */
    private function readState(Request $request, string $state): array
    {
        $raw = (string) $request->cookies->get(self::COOKIE, '');
        $separator = strrpos($raw, '.');
        if (false === $separator) {
            throw new \DomainException('Missing Google OAuth state.');
        }
        $payload = substr($raw, 0, $separator);
        $signature = substr($raw, $separator + 1);
        $expected = hash_hmac('sha256', $payload, $this->appSecret);
        if (!hash_equals($expected, $signature)) {
            throw new \DomainException('Invalid Google OAuth state.');
        }
        $data = json_decode($this->base64UrlDecode($payload), true);
        if (!\is_array($data) || !hash_equals((string) ($data['state'] ?? ''), $state)) {
            throw new \DomainException('Google OAuth state mismatch.');
        }
        if (!\is_numeric($data['issuedAt'] ?? null) || time() - (int) $data['issuedAt'] > self::STATE_TTL) {
            throw new \DomainException('Expired Google OAuth state.');
        }

        return $data;
    }

    private function stateCookie(Request $request, array $data): Cookie
    {
        $payload = $this->base64UrlEncode((string) json_encode($data, \JSON_THROW_ON_ERROR));
        $value = $payload.'.'.hash_hmac('sha256', $payload, $this->appSecret);

        return new Cookie(
            self::COOKIE,
            $value,
            0,
            '/api/auth',
            null,
            $this->secure || $request->isSecure(),
            true,
            false,
            Cookie::SAMESITE_LAX,
        );
    }

    /** @param array<string, string> $params */
    private function frontendUrl(string $path, array $params): string
    {
        $parts = parse_url($this->publicAppUrl);
        $origin = \is_array($parts) && \in_array($parts['scheme'] ?? null, ['http', 'https'], true) && isset($parts['host'])
            ? $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '')
            : 'http://localhost:5173';

        return $origin.$path.('' === $params ? '' : '?'.http_build_query($params, '', '&', \PHP_QUERY_RFC3986));
    }

    private function safeName(mixed $value, string $default): string
    {
        if (!\is_string($value)) {
            return $default;
        }
        $clean = preg_replace('/[^\p{L}\p{M} \-]/u', '', $value) ?: '';

        return substr(trim($clean), 0, 90) ?: $default;
    }

    private function assertConfigured(): void
    {
        if ('' === trim($this->clientId) || '' === trim($this->clientSecret) || '' === trim($this->redirectUri) || '' === trim($this->tokenUrl)) {
            throw new ServiceUnavailableHttpException('Google OAuth is not configured.');
        }
    }

    private function random(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        $remainder = \strlen($value) % 4;
        $padding = 0 === $remainder ? '' : str_repeat('=', 4 - $remainder);

        return (string) base64_decode(strtr($value, '-_', '+/').$padding, true);
    }
}
