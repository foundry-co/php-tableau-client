<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Auth;

use FoundryCo\TableauApi\Connection;
use FoundryCo\TableauApi\Exceptions\TableauException;

/**
 * Handles Tableau REST API session lifecycle: sign in (PAT or username /
 * password), site switching, and sign out.
 *
 * Sign-in is memoized: calling signIn() repeatedly is cheap and won't hit
 * the network as long as the current session hasn't expired.
 *
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_authentication.htm
 */
final class AuthManager
{
    /**
     * Tableau's default absolute session timeout is 240 minutes; used as a
     * fallback when a signin response doesn't include an explicit
     * estimatedTimeToExpiration.
     */
    private const int DEFAULT_SESSION_LIFETIME_SECONDS = 240 * 60;

    /**
     * Treat the session as expired this many seconds before Tableau
     * actually invalidates it, so an in-flight request never gets rejected
     * mid-way through.
     */
    private const int EXPIRY_BUFFER_SECONDS = 60;

    private ?AuthResult $current = null;

    private ?int $expiresAt = null;

    public function __construct(private readonly Connection $connection)
    {
    }

    public function current(): ?AuthResult
    {
        return $this->current;
    }

    public function isSignedIn(): bool
    {
        return $this->current !== null;
    }

    public function isExpired(): bool
    {
        return $this->expiresAt === null || time() >= $this->expiresAt;
    }

    /**
     * Sign in using whichever credentials are present on the connection's
     * config: a Connected App takes priority over a Personal Access Token,
     * which takes priority over username/password.
     *
     * A no-op if already signed in with a still-valid session — pass
     * `force: true` to always re-authenticate against the server.
     */
    public function signIn(bool $force = false): AuthResult
    {
        if (! $force && $this->isSignedIn() && ! $this->isExpired()) {
            return $this->current;
        }

        $config = $this->connection->config();

        return match (true) {
            $config->usesConnectedApp() => $this->signInWithConnectedApp(
                $config->connectedAppClientId,
                $config->connectedAppSecretId,
                $config->connectedAppSecretValue,
                $config->connectedAppUser,
                $config->connectedAppScopes,
                $config->siteContentUrl ?? '',
            ),
            $config->usesPersonalAccessToken() => $this->signInWithPersonalAccessToken(
                $config->tokenName,
                $config->tokenSecret,
                $config->siteContentUrl ?? '',
            ),
            $config->usesUsernamePassword() => $this->signInWithCredentials(
                $config->username,
                $config->password,
                $config->siteContentUrl ?? '',
            ),
            default => throw new TableauException(
                'No Tableau credentials configured. Provide a Connected App (connected_app_*), a personal access token (token_name/token_secret), or username/password.',
            ),
        };
    }

    /**
     * Sign in via a Tableau Connected App (Direct Trust), authenticating as
     * $subjectUser by minting and signing a short-lived JWT ourselves —
     * no external JWT library required.
     *
     * @param list<string> $scopes
     * @see https://help.tableau.com/current/online/en-us/connected_apps_direct.htm
     */
    public function signInWithConnectedApp(
        string $clientId,
        string $secretId,
        string $secretValue,
        string $subjectUser,
        array $scopes,
        string $siteContentUrl = '',
    ): AuthResult {
        $jwt = ConnectedAppToken::build($clientId, $secretId, $secretValue, $subjectUser, $scopes);

        return $this->performSignIn([
            'credentials' => [
                'jwt' => $jwt,
                'site' => ['contentUrl' => $siteContentUrl],
            ],
        ]);
    }

    public function signInWithPersonalAccessToken(string $tokenName, string $tokenSecret, string $siteContentUrl = ''): AuthResult
    {
        return $this->performSignIn([
            'credentials' => [
                'personalAccessTokenName' => $tokenName,
                'personalAccessTokenSecret' => $tokenSecret,
                'site' => ['contentUrl' => $siteContentUrl],
            ],
        ]);
    }

    public function signInWithCredentials(string $username, string $password, string $siteContentUrl = ''): AuthResult
    {
        return $this->performSignIn([
            'credentials' => [
                'name' => $username,
                'password' => $password,
                'site' => ['contentUrl' => $siteContentUrl],
            ],
        ]);
    }

    /**
     * Switch the current session to a different site without a full
     * sign-out/sign-in cycle. Returns a new AuthResult scoped to that site.
     *
     * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_authentication.htm#switch_site
     */
    public function switchSite(string $siteContentUrl): AuthResult
    {
        $response = $this->connection->post('auth/switchSite', [
            'site' => ['contentUrl' => $siteContentUrl],
        ]);

        $result = AuthResult::fromPayload($response->json());
        $this->applyResult($result);

        return $result;
    }

    public function signOut(): void
    {
        if ($this->current === null) {
            return;
        }

        $this->connection->post('auth/signout');
        $this->current = null;
        $this->expiresAt = null;
        $this->connection->clearCredentials();
    }

    private function performSignIn(array $payload): AuthResult
    {
        $response = $this->connection->post('auth/signin', $payload, withAuth: false);

        $result = AuthResult::fromPayload($response->json());
        $this->applyResult($result);

        return $result;
    }

    private function applyResult(AuthResult $result): void
    {
        $this->current = $result;
        $this->expiresAt = time()
            + ($result->estimatedTimeToExpirationSeconds ?? self::DEFAULT_SESSION_LIFETIME_SECONDS)
            - self::EXPIRY_BUFFER_SECONDS;

        $this->connection->setCredentials($result->token, $result->siteId);
    }
}
