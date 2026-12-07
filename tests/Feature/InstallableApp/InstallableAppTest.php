<?php

declare(strict_types=1);

use App\Http\Middleware\MarkOfflineCacheable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Support\Account\SignedUp;

/*
 * E9 (#101): the installable app. The manifest a phone reads to install it, the offline page the service worker
 * shows without a network, and the header that lets the worker keep a page: only the public pages, read by a
 * guest, so one account's data never lands in the cache (ADR 0011).
 */
uses(RefreshDatabase::class);

it('serves the web app manifest a phone needs to install the app', function (): void {
    $response = $this->get('/manifest.webmanifest')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJson([
            'name' => 'EletronTech',
            'short_name' => 'EletronTech',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'theme_color' => '#0f172a',
            'background_color' => '#0f172a',
        ]);

    $icons = collect($response->json('icons'));

    expect($icons->pluck('sizes')->all())->toContain('192x192', '512x512')
        ->and($icons->pluck('purpose')->all())->toContain('any', 'maskable');

    foreach ($icons as $icon) {
        $path = public_path(ltrim($icon['src'], '/'));
        [$width, $height] = getimagesize($path);

        expect($icon['type'])->toBe('image/png')
            ->and("{$width}x{$height}")->toBe($icon['sizes']);
    }
});

it('links the manifest, the icons and the script that registers the service worker from every layout', function (string $page): void {
    $this->get($page)
        ->assertOk()
        ->assertSee('<link rel="manifest" href="'.route('manifest').'">', false)
        ->assertSee('<meta name="theme-color" content="#0f172a">', false)
        ->assertSee('<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">', false)
        ->assertSee('<script src="/register-sw.js" defer></script>', false);
})->with([
    'the home page' => '/',
    'the unit converter' => '/tools/unit-converter',
    'the account layout' => '/tools/calculators',
]);

it('ships the service worker at the root of the site, registered by a static script', function (): void {
    expect(file_get_contents(public_path('sw.js')))
        ->toContain("'/build/manifest.json'", "'/offline'", "'X-Offline-Cache'")
        ->and(file_get_contents(public_path('register-sw.js')))
        ->toContain("navigator.serviceWorker.register('/sw.js'");
});

it('shows an offline page that says so in plain words and holds nothing of an account', function (): void {
    $this->get('/offline')
        ->assertOk()
        ->assertSee('You are offline')
        ->assertSee('This page needs an internet connection, and this device has none right now.')
        ->assertSee('a calculation or a conversion needs the connection')
        ->assertSee('href="'.route('home').'"', false)
        ->assertHeader(MarkOfflineCacheable::HEADER, MarkOfflineCacheable::STORE);
});

it('lets the service worker keep the public pages a guest opens', function (string $page): void {
    $this->get($page)
        ->assertOk()
        ->assertHeader(MarkOfflineCacheable::HEADER, MarkOfflineCacheable::STORE);
})->with([
    'the home page' => '/',
    'the About page' => '/about',
    'the unit converter' => '/tools/unit-converter',
    'the calculator list' => '/tools/calculators',
    'a calculator page' => '/tools/calculators/ohms-law',
]);

it('never lets the service worker keep a page rendered for a signed-in person', function (string $page): void {
    $this->actingAs(SignedUp::verified())
        ->get($page)
        ->assertOk()
        ->assertHeaderMissing(MarkOfflineCacheable::HEADER);
})->with([
    'the home page' => '/',
    'a calculator page' => '/tools/calculators/ohms-law',
    'the profile' => '/profile',
    'the file manager' => '/files',
]);

it('never lets the service worker keep a form post, a redirect or a page missing', function (): void {
    $this->post('/tools/calculators/ohms-law/results', ['voltage' => '10'])
        ->assertRedirect()
        ->assertHeaderMissing(MarkOfflineCacheable::HEADER);
    $this->get('/profile')->assertRedirect()->assertHeaderMissing(MarkOfflineCacheable::HEADER);
    $this->get('/tools/calculators/time-machine')->assertNotFound()->assertHeaderMissing(MarkOfflineCacheable::HEADER);
    $this->get('/login')->assertOk()->assertHeaderMissing(MarkOfflineCacheable::HEADER);
});

it('never lets the service worker keep a page that sets a cookie of its own', function (): void {
    Route::middleware('web')
        ->get('/offline-with-cookie', fn () => response('offline')->cookie('preference', 'night'))
        ->name('offline');

    $this->get('/offline-with-cookie')
        ->assertOk()
        ->assertCookie('preference')
        ->assertHeaderMissing(MarkOfflineCacheable::HEADER);
});
