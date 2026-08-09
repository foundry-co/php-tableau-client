<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Http;

/**
 * Normalized HTTP response returned by {@see \FoundryCo\TableauApi\Connection}
 * for every request it sends via Guzzle.
 */
final readonly class Response
{
    private array $decoded;

    public function __construct(
        public int $status,
        public array $headers,
        public string $rawBody,
    ) {
        $this->decoded = json_decode($this->rawBody, true) ?? [];
    }

    public function json(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->decoded;
        }

        $value = $this->decoded;

        foreach (explode('.', $key) as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    public function body(): string
    {
        return $this->rawBody;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function header(string $name): ?string
    {
        foreach ($this->headers as $headerName => $values) {
            if (strcasecmp($headerName, $name) === 0) {
                return is_array($values) ? ($values[0] ?? null) : $values;
            }
        }

        return null;
    }

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function failed(): bool
    {
        return ! $this->successful();
    }
}
