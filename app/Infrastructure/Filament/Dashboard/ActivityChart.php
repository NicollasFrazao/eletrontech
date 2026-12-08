<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Dashboard;

use Filament\Widgets\ChartWidget;
use Override;

/**
 * The recorded account actions of the period by type, on the admin dashboard (E8, #60): what the
 * people do with their accounts, from the activity log.
 */
final class ActivityChart extends ChartWidget
{
    /**
     * Returns "Activity in the last 30 days".
     */
    #[Override]
    public function getHeading(): string
    {
        return __('admin.dashboard.activity', ['days' => UsageFigures::DAYS]);
    }

    /**
     * Describes each type with its count in words, for those who cannot see the chart.
     */
    #[Override]
    public function getChartAssistiveContent(): string
    {
        $lines = [];

        foreach ($this->byType() as $label => $count) {
            $lines[] = "{$label}: {$count}";
        }

        return implode('; ', $lines);
    }

    /**
     * Bars.
     */
    #[Override]
    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * One dataset, labelled by activity type.
     *
     * @return array{datasets: list<array{label: string, data: list<int>}>, labels: list<string>}
     */
    #[Override]
    protected function getData(): array
    {
        $counts = $this->byType();

        return [
            'datasets' => [
                ['label' => __('admin.dashboard.actions'), 'data' => array_values($counts)],
            ],
            'labels' => array_map(strval(...), array_keys($counts)),
        ];
    }

    /**
     * The count of each type, keyed by the type's label.
     *
     * @return array<string, int>
     */
    private function byType(): array
    {
        $counts = [];

        foreach (resolve(UsageFigures::class)->activityByType() as $type => $count) {
            $counts[__("accounts.activity.{$type}")] = $count;
        }

        return $counts;
    }
}
