<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi;

use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\Exceptions\TableauApiException;
use FoundryCo\TableauApi\Exceptions\TableauException;
use FoundryCo\TableauApi\Http\Response;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Thin wrapper around Guzzle that knows how to talk to the Tableau REST API:
 * base URL resolution, auth token headers, JSON handling, retries, and
 * mapping Tableau's error envelope to exceptions.
 */
final class Connection
{
    private readonly ClientInterface $http;

    private ?string $authToken = null;

    private ?string $siteId = null;

    public function __construct(
        private TableauConfig $config,
        ?ClientInterface $http = null,
    ) {
        $this->http = $http ?? $this->buildDefaultClient($this->config);
    }

    public function config(): TableauConfig
    {
        return $this->config;
    }

    public function withConfig(TableauConfig $config): self
    {
        $this->config = $config;

        return $this;
    }

    public function setCredentials(string $authToken, string $siteId): self
    {
        $this->authToken = $authToken;
        $this->siteId = $siteId;

        return $this;
    }

    public function clearCredentials(): self
    {
        $this->authToken = null;
        $this->siteId = null;

        return $this;
    }

    public function authToken(): ?string
    {
        return $this->authToken;
    }

    public function siteId(): ?string
    {
        return $this->siteId;
    }

    public function isAuthenticated(): bool
    {
        return $this->authToken !== null;
    }

    public function get(string $uri, array $query = [], bool $withAuth = true): Response
    {
        return $this->send('GET', $uri, ['query' => $query], $withAuth);
    }

    public function post(string $uri, array $json = [], bool $withAuth = true): Response
    {
        return $this->send('POST', $uri, ['json' => $json], $withAuth);
    }

    public function put(string $uri, array $json = [], bool $withAuth = true): Response
    {
        return $this->send('PUT', $uri, ['json' => $json], $withAuth);
    }

    public function delete(string $uri, array $json = [], bool $withAuth = true): Response
    {
        return $this->send('DELETE', $uri, ['json' => $json], $withAuth);
    }

    /**
     * Multipart publish requests (workbooks, datasources, flows) require raw
     * body control that the JSON helpers above don't provide.
     */
    public function sendMultipart(string $method, string $uri, array $multipart, array $query = []): Response
    {
        return $this->send(strtoupper($method), $uri, ['multipart' => $multipart, 'query' => $query], true);
    }

    private function send(string $method, string $uri, array $options, bool $withAuth): Response
    {
        $options['headers'] = $this->headers($withAuth);
        $options['http_errors'] = false;

        $attempt = 0;

        while (true) {
            try {
                $response = $this->http->request($method, $this->resolveUri($uri), $options);
                break;
            } catch (GuzzleException $exception) {
                $attempt++;

                if ($attempt > $this->config->retryTimes) {
                    throw new TableauException("HTTP request to Tableau failed: {$exception->getMessage()}", previous: $exception);
                }

                usleep($this->config->retryMilliseconds * 1_000);
            }
        }

        $result = new Response(
            status: $response->getStatusCode(),
            headers: $response->getHeaders(),
            rawBody: (string) $response->getBody(),
        );

        if ($result->failed()) {
            throw TableauApiException::fromResponse($result);
        }

        return $result;
    }

    private function headers(bool $withAuth): array
    {
        $headers = [
            'Accept' => 'application/json',
        ];

        if ($withAuth && $this->authToken !== null) {
            $headers['X-Tableau-Auth'] = $this->authToken;
        }

        return $headers;
    }

    private function resolveUri(string $uri): string
    {
        if (str_contains($uri, '{site}')) {
            if ($this->siteId === null) {
                throw new TableauApiException('This request requires an authenticated site context, but no site is set. Sign in first.');
            }

            $uri = str_replace('{site}', $this->siteId, $uri);
        }

        return ltrim($uri, '/');
    }

    private function buildDefaultClient(TableauConfig $config): GuzzleClient
    {
        return new GuzzleClient([
            'base_uri' => $config->baseApiUrl().'/',
            'timeout' => $config->timeout,
            'connect_timeout' => $config->connectTimeout,
            'verify' => $config->verifySsl,
            'headers' => [
                'User-Agent' => $config->userAgent ?? 'foundry-co/tableau-api',
            ],
        ]);
    }
}
