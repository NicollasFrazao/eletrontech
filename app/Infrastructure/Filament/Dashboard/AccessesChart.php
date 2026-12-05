<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Dashboard;

use Override;

/**
 * The sign-ins of each day of the period, on the admin dashboard (E8, #60).
 */
final class AccessesChart extends DailyChart
{
    /**
     * Names the figure: accesses.
     */
    #[Override]
    protected function figure(): string
    {
        return __('admin.dashboard.accesses');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function counts(UsageFigures $figures): array
    {
        return $figures->accessesPerDay();
    }
}
