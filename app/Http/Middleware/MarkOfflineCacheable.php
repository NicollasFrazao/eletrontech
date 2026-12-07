<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the service worker which pages it may keep for offline use (ADR 0011). The worker stores a page only when
 * this header says so, since a browser hides `Set-Cookie` from it and it cannot tell a guest's page from a person's.
 *
 * A page is marked when it is one of the public pages, read with GET by a guest, answered 200, and sets no cookie
 * but the session and XSRF ones every page sets. A page rendered for a signed-in person, a form post, a redirect
 * and a response that sets any other cookie are never marked, so one account's data never lands in the cache.
 * It runs first in the `web` group, so it sees every cookie the response will carry.
 */
final class MarkOfflineCacheable
{
    /**
     * The header the service worker reads.
     */
    public const string HEADER = 'X-Offline-Cache';

    /**
     * Its value on a page the service worker may keep.
     */
    public const string STORE = 'store';

    /**
     * The public pages people open most, by route name.
     */
    private const array PAGES = [
        'home',
        'about',
        'offline',
        'tools.unit-converter',
        'tools.calculators',
        'tools.calculators.show',
    ];

    /**
     * Marks the response when the service worker may keep it.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->isCacheable($request, $response)) {
            $response->headers->set(self::HEADER, self::STORE);
        }

        return $response;
    }

    private function isCacheable(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $request->routeIs(...self::PAGES)
            && Auth::guest()
            && $response->getStatusCode() === Response::HTTP_OK
            && $this->setsOnlySessionCookies($response);
    }

    private function setsOnlySessionCookies(Response $response): bool
    {
        $sessionCookies = [config('session.cookie'), 'XSRF-TOKEN'];

        return array_all(
            $response->headers->getCookies(),
            static fn (Cookie $cookie): bool => in_array($cookie->getName(), $sessionCookies, true),
        );
    }
}
