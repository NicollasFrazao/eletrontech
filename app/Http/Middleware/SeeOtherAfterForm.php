<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the redirect that follows a form (`POST`, `PUT`, `PATCH` or `DELETE`) as `303 See Other`, the
 * post/redirect/get of the api-conventions (ADR 0015). Laravel redirects with `302`, which tells a client
 * nothing about the method of the next request; `303` says it is a `GET`, so a reload never sends the form
 * again. A permanent redirect, or a redirect after a `GET`, is left as it is.
 */
final class SeeOtherAfterForm
{
    /**
     * Turns the `302` of a form's redirect into a `303`.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            $response instanceof RedirectResponse
            && $response->getStatusCode() === Response::HTTP_FOUND
            && ! $request->isMethodSafe()
        ) {
            $response->setStatusCode(Response::HTTP_SEE_OTHER);
        }

        return $response;
    }
}
