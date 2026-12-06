<?php

declare(strict_types=1);

use App\Providers\AccountServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FeedbackServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\FilesServiceProvider;
use App\Providers\LicensingServiceProvider;
use App\Providers\ProjectServiceProvider;

return [
    AppServiceProvider::class,
    AccountServiceProvider::class,
    LicensingServiceProvider::class,
    FilesServiceProvider::class,
    FeedbackServiceProvider::class,
    ProjectServiceProvider::class,
    AdminPanelProvider::class,
];
