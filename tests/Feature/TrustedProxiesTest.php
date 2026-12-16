<?php

declare(strict_types=1);

/*
 * Behind Caddy (docker-compose.prod.yml, ADR 0016) the application sees plain HTTP from the proxy; the forwarded
 * headers make the URLs it builds HTTPS on the public host.
 */

/**
 * Returns the headers Caddy adds to a request it forwards.
 *
 * @return array<string, string>
 */
function forwardedByCaddy(): array
{
    return [
        'X-Forwarded-For' => '203.0.113.7',
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'demo.eletrontech.example',
    ];
}

it('redirects to an HTTPS URL on the forwarded host', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
        ->withHeaders(forwardedByCaddy())
        ->get('/profile')
        ->assertRedirect('https://demo.eletrontech.example/login');
});

it('builds the links of a page as HTTPS on the forwarded host', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
        ->withHeaders(forwardedByCaddy())
        ->get('/login')
        ->assertOk()
        ->assertSee('action="https://demo.eletrontech.example/login"', false);
});

it('ignores the forwarded port and prefix, which Caddy passes through from the client', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
        ->withHeaders([...forwardedByCaddy(), 'X-Forwarded-Port' => '8443', 'X-Forwarded-Prefix' => '/x'])
        ->get('/profile')
        ->assertRedirect('https://demo.eletrontech.example/login');
});

it('keeps the request as it came without a proxy', function (): void {
    // The test request is built on APP_URL, which differs between phpunit.xml and the .env CI copies.
    $appUrl = rtrim((string) config('app.url'), '/');

    expect($appUrl)->toStartWith('http://');

    $this->get('/profile')->assertRedirect($appUrl.'/login');
});
