<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Config;

/**
 * Immutable connection configuration for the Tableau REST API client.
 */
final readonly class TableauConfig
{
    public function __construct(
        public string $serverUrl,
        public string $apiVersion = '3.24',
        public ?string $siteContentUrl = '',
        public ?string $tokenName = null,
        public ?string $tokenSecret = null,
        public ?string $username = null,
        public ?string $password = null,
        public ?string $connectedAppClientId = null,
        public ?string $connectedAppSecretId = null,
        public ?string $connectedAppSecretValue = null,
        public ?string $connectedAppUser = null,
        /** @var list<string> */
        public array $connectedAppScopes = ['tableau:content:read', 'tableau:content:write'],
        public int $timeout = 30,
        public int $connectTimeout = 10,
        public bool $verifySsl = true,
        public int $retryTimes = 2,
        public int $retryMilliseconds = 250,
        public ?string $userAgent = 'foundry-co/tableau-api',
    ) {
    }

    public static function fromArray(array $config): self
    {
        return new self(
            serverUrl: rtrim((string) ($config['server_url'] ?? ''), '/'),
            apiVersion: (string) ($config['api_version'] ?? '3.24'),
            siteContentUrl: (string) ($config['site_content_url'] ?? ''),
            tokenName: $config['token_name'] ?? null,
            tokenSecret: $config['token_secret'] ?? null,
            username: $config['username'] ?? null,
            password: $config['password'] ?? null,
            connectedAppClientId: $config['connected_app_client_id'] ?? null,
            connectedAppSecretId: $config['connected_app_secret_id'] ?? null,
            connectedAppSecretValue: $config['connected_app_secret_value'] ?? null,
            connectedAppUser: $config['connected_app_user'] ?? null,
            connectedAppScopes: $config['connected_app_scopes'] ?? ['tableau:content:read', 'tableau:content:write'],
            timeout: (int) ($config['timeout'] ?? 30),
            connectTimeout: (int) ($config['connect_timeout'] ?? 10),
            verifySsl: (bool) ($config['verify_ssl'] ?? true),
            retryTimes: (int) ($config['max_retries'] ?? 2),
            retryMilliseconds: (int) ($config['retry_delay_ms'] ?? 250),
            userAgent: $config['user_agent'] ?? 'foundry-co/tableau-api',
        );
    }

    public function baseApiUrl(): string
    {
        return "{$this->serverUrl}/api/{$this->apiVersion}";
    }

    public function usesConnectedApp(): bool
    {
        return ! empty($this->connectedAppClientId)
            && ! empty($this->connectedAppSecretId)
            && ! empty($this->connectedAppSecretValue)
            && ! empty($this->connectedAppUser);
    }

    public function usesPersonalAccessToken(): bool
    {
        return ! empty($this->tokenName) && ! empty($this->tokenSecret);
    }

    public function usesUsernamePassword(): bool
    {
        return ! empty($this->username) && ! empty($this->password);
    }

    public function withSiteContentUrl(string $siteContentUrl): self
    {
        return new self(
            serverUrl: $this->serverUrl,
            apiVersion: $this->apiVersion,
            siteContentUrl: $siteContentUrl,
            tokenName: $this->tokenName,
            tokenSecret: $this->tokenSecret,
            username: $this->username,
            password: $this->password,
            connectedAppClientId: $this->connectedAppClientId,
            connectedAppSecretId: $this->connectedAppSecretId,
            connectedAppSecretValue: $this->connectedAppSecretValue,
            connectedAppUser: $this->connectedAppUser,
            connectedAppScopes: $this->connectedAppScopes,
            timeout: $this->timeout,
            connectTimeout: $this->connectTimeout,
            verifySsl: $this->verifySsl,
            retryTimes: $this->retryTimes,
            retryMilliseconds: $this->retryMilliseconds,
            userAgent: $this->userAgent,
        );
    }
}
