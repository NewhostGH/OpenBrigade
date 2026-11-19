<?php

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure passed to uses() will be bound to each test case.  The
| RefreshDatabase trait is not used globally because most tests only
| need HTTP-level assertions against a mocked or seeded database.
|
*/

// Every printed document reads its model (#118, DocumentModelService): the table exists in every
// feature test, as it does in the app, so tests that build their own schema need not create it.
uses(TestCase::class)->beforeEach(function (): void {
    if (! Schema::hasTable('ob_document_model')) {
        (require database_path('migrations/6.0.0/2026_11_18_000200_create_ob_document_model.php'))->up();
    }
})->in('Feature');
uses(TestCase::class)->in('Unit');
// Lint rules: each reads source files of one kind and lists the lines that break a project rule.
uses(TestCase::class)->in('Lint');
