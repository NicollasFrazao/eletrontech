<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Dashboard;

use Override;

/**
 * The file and folder downloads of each day of the period, on the admin dashboard (E8, #60).
 */
final class DownloadsChart extends DailyChart
{
    /**
     * Names the figure: downloads.
     */
    #[Override]
    protected function figure(): string
    {
        return __('admin.dashboard.downloads');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function counts(UsageFigures $figures): array
    {
        return $figures->downloadsPerDay();
    }
}
