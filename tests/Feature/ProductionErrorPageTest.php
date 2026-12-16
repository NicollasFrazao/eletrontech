<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;

/*
 * The public demo runs with APP_DEBUG=false (docker-compose.prod.yml, ADR 0016): an unexpected error answers a bare
 * 500 that shows neither the trace, nor the SQL, nor a path of the server.
 */

beforeEach(function (): void {
    config(['app.debug' => false]);

    Route::middleware('web')->get('/production-error-page-test', function (): never {
        throw new QueryException(
            'mysql',
            'select * from `secret_accounts` where `password` = ?',
            ['hunter2'],
            new PDOException('SQLSTATE[42S02]: Base table or view not found in '.base_path('app/Secret.php')),
        );
    });
});

it('shows a page without trace, SQL or path', function (): void {
    $this->get('/production-error-page-test')
        ->assertStatus(500)
        ->assertSee('Server Error')
        ->assertDontSee('secret_accounts')
        ->assertDontSee('hunter2')
        ->assertDontSee('SQLSTATE')
        ->assertDontSee(base_path())
        ->assertDontSee('vendor/laravel')
        ->assertDontSee('Stack trace')
        ->assertDontSee('#0 ', false);
});

it('answers JSON without trace, SQL or path', function (): void {
    $this->getJson('/production-error-page-test')
        ->assertStatus(500)
        ->assertExactJson(['message' => 'Server Error']);
});
