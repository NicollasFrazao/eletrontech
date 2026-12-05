<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Dashboard;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Override;

/**
 * The first row of the admin dashboard (E8, #60): the accounts online now, and today's accesses,
 * calculations and downloads, each with its total and its curve over the period.
 */
final class UsageOverview extends StatsOverviewWidget
{
    /**
     * The four figures.
     *
     * @return list<Stat>
     */
    #[Override]
    protected function getStats(): array
    {
        $figures = resolve(UsageFigures::class);

        return [
            Stat::make(__('admin.dashboard.online'), $figures->usersOnline())
                ->description(trans_choice('admin.dashboard.online_window', UsageFigures::ONLINE_MINUTES)),
            $this->daily(__('admin.dashboard.accesses'), $figures->accessesPerDay()),
            $this->daily(__('admin.dashboard.calculations'), $figures->calculationsPerDay()),
            $this->daily(__('admin.dashboard.downloads'), $figures->downloadsPerDay()),
        ];
    }

    /**
     * Today's count, the period's total and the curve of a daily figure.
     *
     * @param  array<string, int>  $perDay
     */
    private function daily(string $label, array $perDay): Stat
    {
        $counts = array_values($perDay);

        return Stat::make(__('admin.dashboard.today', ['figure' => $label]), $counts[array_key_last($counts)] ?? 0)
            ->description(__('admin.dashboard.period_total', ['count' => array_sum($counts), 'days' => UsageFigures::DAYS]))
            ->chart(array_map(static fn (int $count): float => $count, $counts));
    }
}
