<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Test Suite Scope
|--------------------------------------------------------------------------
|
| These tests exercise FoundryCo\TableauApi's own logic — request/response
| shaping, pagination, auth session state, JWT construction, error mapping,
| and multi-call workflows — against a mocked Guzzle client (see
| tests/Support/GuzzleMock.php). They intentionally do NOT attempt to model
| or validate the real Tableau REST API's full behavior; canned responses
| are shaped just enough to exercise the library's parsing/paging logic, on
| the assumption that Tableau's actual API conforms to its own documented
| contract.
|
*/
