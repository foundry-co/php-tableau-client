<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Auth;

use FoundryCo\TableauApi\Connection;
use FoundryCo\TableauApi\Exceptions\TableauException;

/**
 * Handles Tableau REST API session lifecycle: sign in (PAT or username /
 * password), site switching, and sign out.
 *
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_authentication.htm
 */
final class AuthManager
{
    private ?AuthResult $current = null;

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

    /**
     * Sign in using whichever credentials are present on the connection's
     * config: a Personal Access Token takes priority over username/password.
     */
    public function signIn(): AuthResult
    {
        $config = $this->connection->config();

        return match (true) {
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
                'No Tableau credentials configured. Provide either a personal access token (token_name/token_secret) or username/password.',
            ),
        };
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
        $this->connection->setCredentials($result->token, $result->siteId);
    }
}
