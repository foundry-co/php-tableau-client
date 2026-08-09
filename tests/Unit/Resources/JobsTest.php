<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\Connection;
use FoundryCo\TableauApi\Resources\Jobs;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;

function jobsResource(array $responses = [], array &$history = []): Jobs
{
    $config = TableauConfig::fromArray(['server_url' => 'https://tableau.example.com']);
    $connection = new Connection($config, mockedClient($responses, $history));
    $connection->setCredentials('token', 'site-1');

    return new Jobs($connection);
}

it('is not finished while status is InProgress and there is no finishCode', function () {
    $jobs = jobsResource();

    expect($jobs->isFinished(['status' => 'InProgress']))->toBeFalse();
});

it('is finished once a finishCode is present, regardless of status text', function () {
    $jobs = jobsResource();

    expect($jobs->isFinished(['status' => 'InProgress', 'finishCode' => '0']))->toBeTrue();
});

it('is finished for a terminal status even without a finishCode', function () {
    $jobs = jobsResource();

    expect($jobs->isFinished(['status' => 'Success']))->toBeTrue()
        ->and($jobs->isFinished(['status' => 'Failed']))->toBeTrue()
        ->and($jobs->isFinished(['status' => 'Cancelled']))->toBeTrue();
});

it('only reports success when finishCode is exactly the string "0"', function () {
    $jobs = jobsResource();

    expect($jobs->succeeded(['finishCode' => '0']))->toBeTrue()
        ->and($jobs->succeeded(['finishCode' => '1']))->toBeFalse()
        ->and($jobs->succeeded(['finishCode' => 0]))->toBeFalse() // int, not the Tableau-shaped string
        ->and($jobs->succeeded([]))->toBeFalse();
});

it('status() unwraps the job envelope from the response', function () {
    $history = [];
    $jobs = jobsResource([['body' => ['job' => ['id' => 'job-1', 'status' => 'Success', 'finishCode' => '0']]]], $history);

    $job = $jobs->status('job-1');

    expect($job)->toBe(['id' => 'job-1', 'status' => 'Success', 'finishCode' => '0'])
        ->and((string) $history[0]['request']->getUri())->toContain('/jobs/job-1');
});
