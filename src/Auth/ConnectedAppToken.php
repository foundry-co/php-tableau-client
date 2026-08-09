<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Auth;

use Firebase\JWT\JWT;

/**
 * Builds the signed JWT Tableau Connected Apps (Direct Trust) expect in
 * `credentials.jwt` at sign-in, in place of a Personal Access Token or
 * username/password.
 *
 * @see https://help.tableau.com/current/online/en-us/connected_apps_direct.htm
 */
final class ConnectedAppToken
{
    /** Tableau rejects Connected App JWTs with a lifetime longer than 10 minutes. */
    private const int MAX_TTL_SECONDS = 600;

    /**
     * @param list<string> $scopes
     * @param string $subjectUser The Tableau *username* to impersonate — see the README's
     *                             "Obtaining your Tableau credentials" section for exactly
     *                             which value that is.
     */
    public static function build(
        string $clientId,
        string $secretId,
        string $secretValue,
        string $subjectUser,
        array $scopes,
        int $ttlSeconds = 300,
    ): string {
        $payload = [
            'iss' => $clientId,
            'exp' => time() + min($ttlSeconds, self::MAX_TTL_SECONDS),
            'jti' => bin2hex(random_bytes(16)),
            'aud' => 'tableau',
            'sub' => $subjectUser,
            'scp' => $scopes,
        ];

        return JWT::encode($payload, $secretValue, 'HS256', $secretId, ['iss' => $clientId]);
    }
}
