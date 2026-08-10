<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use Generator;
use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_workbooks_and_views.htm
 */
final class Views extends Resource
{
    public function list(?string $filterExpression = null, int $pageSize = 100): Generator
    {
        $query = $filterExpression !== null ? ['filter' => $filterExpression] : [];

        return $this->paginate('views', 'views', 'view', $query, $pageSize);
    }

    public function get(string $viewId): Response
    {
        return $this->httpGet("views/{$viewId}");
    }

    public function imageData(string $viewId, array $options = []): string
    {
        return $this->httpGet("views/{$viewId}/image", $options)->body();
    }

    public function pdfData(string $viewId, array $options = []): string
    {
        return $this->httpGet("views/{$viewId}/pdf", $options)->body();
    }

    public function csvData(string $viewId, array $options = []): string
    {
        return $this->httpGet("views/{$viewId}/data", $options)->body();
    }

    public function previewImage(string $workbookId, string $viewId): string
    {
        return $this->httpGet("workbooks/{$workbookId}/views/{$viewId}/previewImage")->body();
    }
}
