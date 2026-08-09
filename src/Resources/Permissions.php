<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use FoundryCo\TableauApi\Http\Response;

/**
 * Generic capability-based permissions for any content type Tableau exposes
 * permissions on: workbooks, datasources, projects, flows, views.
 *
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_permissions.htm
 */
final class Permissions extends Resource
{
    private const array CONTENT_TYPES = ['workbooks', 'datasources', 'projects', 'flows', 'views'];

    public function get(string $contentType, string $contentId): Response
    {
        return $this->httpGet($this->endpoint($contentType, $contentId));
    }

    /**
     * @param 'user'|'group' $granteeType
     * @param list<string> $capabilities Capability names, e.g. "Read", "Write", "ExportData" mapped to "Allow".
     */
    public function grant(string $contentType, string $contentId, string $granteeType, string $granteeId, array $capabilities, string $mode = 'Allow'): Response
    {
        return $this->httpPut($this->endpoint($contentType, $contentId), [
            'permissions' => [
                'capabilities' => [
                    'capability' => array_map(
                        static fn (string $name) => ['name' => $name, 'mode' => $mode],
                        $capabilities,
                    ),
                ],
                'granteeCapabilities' => [[
                    $granteeType => ['id' => $granteeId],
                    'capabilities' => [
                        'capability' => array_map(
                            static fn (string $name) => ['name' => $name, 'mode' => $mode],
                            $capabilities,
                        ),
                    ],
                ]],
            ],
        ]);
    }

    public function revoke(string $contentType, string $contentId, string $granteeType, string $granteeId, string $capability, string $mode = 'Allow'): Response
    {
        return $this->httpDelete("{$this->endpoint($contentType, $contentId)}/{$granteeType}s/{$granteeId}/{$capability}/{$mode}");
    }

    public function deleteAllForGrantee(string $contentType, string $contentId, string $granteeType, string $granteeId, array $capabilities): void
    {
        foreach ($capabilities as $capability => $mode) {
            $this->revoke($contentType, $contentId, $granteeType, $granteeId, $capability, $mode);
        }
    }

    private function endpoint(string $contentType, string $contentId): string
    {
        if (! in_array($contentType, self::CONTENT_TYPES, true)) {
            throw new \InvalidArgumentException("Unsupported permissions content type [{$contentType}]. Expected one of: ".implode(', ', self::CONTENT_TYPES));
        }

        return "{$contentType}/{$contentId}/permissions";
    }
}
