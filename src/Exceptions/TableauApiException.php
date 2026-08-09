<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Exceptions;

use FoundryCo\TableauApi\Http\Response;

/**
 * Thrown when the Tableau REST API returns an error payload.
 *
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_concepts_errors.htm
 */
class TableauApiException extends TableauException
{
    public function __construct(
        string $message,
        public readonly ?string $tableauErrorCode = null,
        public readonly ?string $tableauDetail = null,
        public readonly ?int $httpStatus = null,
        public readonly ?Response $response = null,
    ) {
        parent::__construct($message);
    }

    public static function fromResponse(Response $response): self
    {
        $body = $response->json('error') ?? [];

        $code = $body['code'] ?? null;
        $summary = $body['summary'] ?? 'Unknown Tableau API error';
        $detail = $body['detail'] ?? null;

        $message = trim(sprintf(
            '%s%s (HTTP %d%s)',
            $summary,
            $detail ? ": {$detail}" : '',
            $response->status(),
            $code ? ", Tableau error code {$code}" : '',
        ));

        return new self(
            message: $message,
            tableauErrorCode: $code,
            tableauDetail: $detail,
            httpStatus: $response->status(),
            response: $response,
        );
    }
}
