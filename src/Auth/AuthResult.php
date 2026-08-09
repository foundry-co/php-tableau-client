<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Auth;

/**
 * The credentials envelope returned by a successful sign-in call.
 */
final readonly class AuthResult
{
    public function __construct(
        public string $token,
        public string $siteId,
        public string $siteContentUrl,
        public string $userId,
        public ?int $estimatedTimeToExpirationSeconds = null,
    ) {
    }

    public static function fromPayload(array $payload): self
    {
        $credentials = $payload['credentials'];

        return new self(
            token: $credentials['token'],
            siteId: $credentials['site']['id'],
            siteContentUrl: $credentials['site']['contentUrl'] ?? '',
            userId: $credentials['user']['id'] ?? '',
            estimatedTimeToExpirationSeconds: isset($credentials['estimatedTimeToExpiration'])
                ? self::parseExpiration($credentials['estimatedTimeToExpiration'])
                : null,
        );
    }

    private static function parseExpiration(string $value): ?int
    {
        // Format is HH:MM:SS
        if (! preg_match('/^(\d+):(\d{2}):(\d{2})$/', $value, $matches)) {
            return null;
        }

        return ((int) $matches[1] * 3600) + ((int) $matches[2] * 60) + (int) $matches[3];
    }
}
