<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Dashboard;

use Override;

/**
 * The tool uses of each day of the period, on the admin dashboard (E8, #60).
 */
final class CalculationsChart extends DailyChart
{
    /**
     * Names the figure: calculations.
     */
    #[Override]
    protected function figure(): string
    {
        return __('admin.dashboard.calculations');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function counts(UsageFigures $figures): array
    {
        return $figures->calculationsPerDay();
    }
}
