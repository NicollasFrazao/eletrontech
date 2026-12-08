<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Dashboard;

use Filament\Widgets\ChartWidget;
use Override;

/**
 * A line chart of one daily figure over the period, the base of the accesses, calculations and
 * downloads charts; a subclass names the figure and says where its counts come from.
 */
abstract class DailyChart extends ChartWidget
{
    /**
     * The figure's name, as the heading and the legend show it.
     */
    abstract protected function figure(): string;

    /**
     * The figure's count by date.
     *
     * @return array<string, int>
     */
    abstract protected function counts(UsageFigures $figures): array;

    /**
     * Returns the figure, with the period it covers.
     */
    #[Override]
    public function getHeading(): string
    {
        return __('admin.dashboard.per_day', ['figure' => $this->figure(), 'days' => UsageFigures::DAYS]);
    }

    /**
     * Describes the period's total in words, for those who cannot see the chart.
     */
    #[Override]
    public function getChartAssistiveContent(): string
    {
        $counts = $this->counts(resolve(UsageFigures::class));

        return __('admin.dashboard.period_figure', [
            'figure' => $this->figure(),
            'count' => array_sum($counts),
            'days' => UsageFigures::DAYS,
        ]);
    }

    /**
     * A line.
     */
    #[Override]
    protected function getType(): string
    {
        return 'line';
    }

    /**
     * One dataset, labelled by date.
     *
     * @return array{datasets: list<array{label: string, data: list<int>}>, labels: list<string>}
     */
    #[Override]
    protected function getData(): array
    {
        $counts = $this->counts(resolve(UsageFigures::class));

        return [
            'datasets' => [
                ['label' => $this->figure(), 'data' => array_values($counts)],
            ],
            'labels' => array_keys($counts),
        ];
    }
}
