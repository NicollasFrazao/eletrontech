<?php

declare(strict_types=1);

use App\Domain\Account\AccountNotFound;
use App\Http\Middleware\MarkOfflineCacheable;
use App\Http\Middleware\SeeOtherAfterForm;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // In production Caddy is the only thing that reaches the application's port (docker-compose.prod.yml
        // publishes none), and it replaces the X-Forwarded-For, -Proto and -Host a client sends. Only those
        // three are trusted: Caddy passes X-Forwarded-Port and -Prefix through from the client, and either
        // would change every URL the application builds. URLs come out as HTTPS on the public host (ADR 0016).
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PROTO,
        );
        // A guest is sent to the sign-in page, a signed-in person away from the guest pages.
        $middleware->redirectGuestsTo(fn (): string => route('login'));
        $middleware->redirectUsersTo(fn (): string => route('profile'));
        // MarkOfflineCacheable first in the group, so it sees every cookie a page sets before it lets the service worker
        // keep it; SeeOtherAfterForm last, so it sees a form's redirect however it was made (ADR 0015).
        $middleware->web(append: [SeeOtherAfterForm::class], prepend: [MarkOfflineCacheable::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
        // A session whose account was closed meanwhile (its deadline passed and someone signed up
        // with its email or CPF) is ended, and the person sent to the sign-in page.
        $exceptions->dontReport(AccountNotFound::class);
        $exceptions->render(function (AccountNotFound $exception, Request $request): RedirectResponse {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        });
    })->create();
