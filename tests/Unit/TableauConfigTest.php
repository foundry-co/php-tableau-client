<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Config\TableauConfig;

it('trims a trailing slash off the server url and defaults optional fields', function () {
    $config = TableauConfig::fromArray(['server_url' => 'https://tableau.example.com/']);

    expect($config->serverUrl)->toBe('https://tableau.example.com')
        ->and($config->apiVersion)->toBe('3.24')
        ->and($config->siteContentUrl)->toBe('')
        ->and($config->timeout)->toBe(30)
        ->and($config->retryTimes)->toBe(2);
});

it('builds the versioned base api url', function () {
    $config = TableauConfig::fromArray([
        'server_url' => 'https://tableau.example.com',
        'api_version' => '3.20',
    ]);

    expect($config->baseApiUrl())->toBe('https://tableau.example.com/api/3.20');
});

it('reads renamed config keys for retry behavior', function () {
    $config = TableauConfig::fromArray([
        'server_url' => 'https://x',
        'max_retries' => 5,
        'retry_delay_ms' => 999,
    ]);

    expect($config->retryTimes)->toBe(5)
        ->and($config->retryMilliseconds)->toBe(999);
});

describe('credential precedence detection', function () {
    it('detects a connected app when all four fields are present', function () {
        $config = TableauConfig::fromArray([
            'server_url' => 'https://x',
            'connected_app_client_id' => 'c',
            'connected_app_secret_id' => 's',
            'connected_app_secret_value' => 'v',
            'connected_app_user' => 'u',
        ]);

        expect($config->usesConnectedApp())->toBeTrue();
    });

    it('does not detect a connected app when any field is missing', function () {
        $config = TableauConfig::fromArray([
            'server_url' => 'https://x',
            'connected_app_client_id' => 'c',
            'connected_app_secret_id' => 's',
            // secret_value and user missing
        ]);

        expect($config->usesConnectedApp())->toBeFalse();
    });

    it('detects a personal access token', function () {
        $config = TableauConfig::fromArray([
            'server_url' => 'https://x',
            'token_name' => 'n',
            'token_secret' => 's',
        ]);

        expect($config->usesPersonalAccessToken())->toBeTrue()
            ->and($config->usesUsernamePassword())->toBeFalse();
    });

    it('detects username/password', function () {
        $config = TableauConfig::fromArray([
            'server_url' => 'https://x',
            'username' => 'alice',
            'password' => 'secret',
        ]);

        expect($config->usesUsernamePassword())->toBeTrue()
            ->and($config->usesPersonalAccessToken())->toBeFalse();
    });
});

it('withSiteContentUrl returns a new immutable instance with only the site changed', function () {
    $original = TableauConfig::fromArray([
        'server_url' => 'https://x',
        'site_content_url' => 'default',
        'token_name' => 'n',
        'token_secret' => 's',
    ]);

    $switched = $original->withSiteContentUrl('marketing');

    expect($switched)->not->toBe($original)
        ->and($switched->siteContentUrl)->toBe('marketing')
        ->and($original->siteContentUrl)->toBe('default')
        ->and($switched->tokenName)->toBe('n');
});
