<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Infrastructure\Filament\Accounts\AccountResource;
use App\Infrastructure\Filament\Activity\ActivityResource;
use App\Infrastructure\Filament\Dashboard\AccessesChart;
use App\Infrastructure\Filament\Dashboard\ActivityChart;
use App\Infrastructure\Filament\Dashboard\CalculationsChart;
use App\Infrastructure\Filament\Dashboard\DownloadsChart;
use App\Infrastructure\Filament\Dashboard\UsageOverview;
use App\Infrastructure\Filament\Feedback\FeedbackResource;
use App\Infrastructure\Filament\Packages\PackageResource;
use App\Infrastructure\Filament\Tools\ToolResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The admin panel at `/admin` (E8, ADR 0008): Filament's pages behind the application's own sign-in.
 *
 * It has no sign-in page of its own: a guest is sent to the application's, and a signed-in account
 * that is not an administrator gets 403 from `User::canAccessPanel()`.
 */
final class AdminPanelProvider extends PanelProvider
{
    /**
     * Configures the panel's identity, path, pages, dashboard widgets, resources and the middleware every one of its
     * requests goes through.
     */
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('web')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                UsageOverview::class,
                AccessesChart::class,
                ActivityChart::class,
                CalculationsChart::class,
                DownloadsChart::class,
            ])
            ->resources([
                AccountResource::class,
                PackageResource::class,
                ToolResource::class,
                FeedbackResource::class,
                ActivityResource::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
