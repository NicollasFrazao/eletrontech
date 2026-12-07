<?php

declare(strict_types=1);

use App\Http\Middleware\MarkOfflineCacheable;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\Account\SignedUp;

/*
 * E9 (#113): the About page of the 2015 mobile site (`Sobre.html`): what EletronTech is, the version from the
 * configuration and its authorship, public, linked from the footer of every page shell and kept offline for a guest.
 */
uses(RefreshDatabase::class);

it('tells a guest what EletronTech is, its version and who made it', function (): void {
    Carbon::setTestNow('2026-12-06 10:00:00');
    config(['app.version' => '2.0.0']);

    $this->get('/about')
        ->assertOk()
        ->assertSee('<h1>About</h1>', false)
        ->assertSee('calculation tools for students and professionals of the exact sciences')
        ->assertSee('electrical, physics, mathematics, computing and more')
        ->assertSee('Version 2.0.0')
        ->assertSee('Developed by ANYTECH, 2015–2026.')
        ->assertSee('All rights reserved.')
        ->assertSee('href="'.route('home').'"', false)
        ->assertHeader(MarkOfflineCacheable::HEADER, MarkOfflineCacheable::STORE);
});

it('shows the version the configuration holds, not one written in the page', function (): void {
    config(['app.version' => '9.8.7-beta']);

    $this->get(route('about'))->assertOk()->assertSee('Version 9.8.7-beta')->assertDontSee('Version 2.0.0');
});

it('opens for a signed-in person too, and is then not kept offline', function (): void {
    $this->actingAs(SignedUp::verified())
        ->get('/about')
        ->assertOk()
        ->assertSee('All rights reserved.')
        ->assertHeaderMissing(MarkOfflineCacheable::HEADER);
});

it('links the About page from the footer of every page shell', function (string $page): void {
    $this->get($page)
        ->assertOk()
        ->assertSee('<footer>', false)
        ->assertSee('<a href="'.route('about').'">About EletronTech</a>', false);
})->with([
    'the home page' => '/',
    'the unit converter' => '/tools/unit-converter',
    'the account layout' => '/tools/calculators',
    'the About page itself' => '/about',
]);

it('gives the footer link a 44 px touch target on a phone', function (string $page, string $rule): void {
    $this->get($page)->assertOk()->assertSee($rule, false);
})->with([
    'the home page' => ['/', '.actions a, footer a { display: inline-block; min-height: 44px;'],
    'the unit converter' => ['/tools/unit-converter', 'footer a { display: inline-block; min-height: 44px;'],
    'the account layout' => ['/about', 'main a, footer a { display: inline-flex; align-items: center; min-height: 44px; }'],
]);

it('keeps its headings in order: one h1 and no level skipped', function (): void {
    $page = HTMLDocument::createFromString($this->get('/about')->assertOk()->getContent(), LIBXML_NOERROR);
    $levels = array_map(
        fn (Element $heading): int => (int) substr($heading->tagName, 1),
        iterator_to_array($page->querySelectorAll('h1, h2, h3, h4, h5, h6')),
    );

    expect($levels[0])->toBe(1)
        ->and(array_count_values($levels)[1])->toBe(1);

    foreach (array_slice($levels, 1) as $index => $level) {
        expect($level)->toBeLessThanOrEqual($levels[$index] + 1);
    }
});
