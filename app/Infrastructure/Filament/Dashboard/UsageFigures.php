<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Dashboard;

use App\Domain\Account\ActivityType;
use App\Infrastructure\Persistence\Eloquent\ActivityRecord;
use App\Infrastructure\Persistence\Eloquent\ToolUseRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * The figures of the admin dashboard (E8, #60), counted from what the application already records: the
 * activity log (`activities`), the tool uses (`tool_uses`) and the database sessions (`sessions`).
 *
 * An access is a sign-in, a calculation is a use of a tool, and a download is a file or a folder taken
 * from the file manager. The daily figures cover the last {@see self::DAYS} days, today included.
 */
final readonly class UsageFigures
{
    /**
     * How many days the daily figures and the activity cover, today included.
     */
    public const int DAYS = 30;

    /**
     * How recent a session's last request is for its account to count as online.
     */
    public const int ONLINE_MINUTES = 5;

    /**
     * Counts the accounts with a session that made a request in the last {@see self::ONLINE_MINUTES} minutes.
     */
    public function usersOnline(): int
    {
        return DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $this->now()->subMinutes(self::ONLINE_MINUTES)->getTimestamp())
            ->distinct()
            ->count('user_id');
    }

    /**
     * Counts the sign-ins of each day, oldest first.
     *
     * @return array<string, int> The count by date (`Y-m-d`), every day of the period present.
     */
    public function accessesPerDay(): array
    {
        return $this->perDay($this->activities([ActivityType::SignedIn]), 'occurred_at');
    }

    /**
     * Counts the tool uses of each day, oldest first.
     *
     * @return array<string, int> The count by date (`Y-m-d`), every day of the period present.
     */
    public function calculationsPerDay(): array
    {
        return $this->perDay(ToolUseRecord::query(), 'used_at');
    }

    /**
     * Counts the file and folder downloads of each day, oldest first.
     *
     * @return array<string, int> The count by date (`Y-m-d`), every day of the period present.
     */
    public function downloadsPerDay(): array
    {
        return $this->perDay(
            $this->activities([ActivityType::FileDownloaded, ActivityType::FolderDownloaded]),
            'occurred_at',
        );
    }

    /**
     * Counts the recorded actions of the period by type, the most frequent first.
     *
     * @return array<string, int> The count by activity type value; types never recorded are left out.
     */
    public function activityByType(): array
    {
        $counts = [];

        $totals = ActivityRecord::query()
            ->where('occurred_at', '>=', $this->firstDay())
            ->select('type', DB::raw('COUNT(*) AS total'))
            ->groupBy('type')
            ->orderByDesc('total')
            ->orderBy('type')
            ->toBase()
            ->pluck('total', 'type')
            ->map($this->total(...));

        foreach ($totals as $type => $total) {
            $counts[(string) $type] = $total;
        }

        return $counts;
    }

    /**
     * The activity rows of those types.
     *
     * @param  list<ActivityType>  $types
     *
     * @return Builder<ActivityRecord>
     */
    private function activities(array $types): Builder
    {
        return ActivityRecord::query()->whereIn('type', array_map(
            static fn (ActivityType $type): string => $type->value,
            $types,
        ));
    }

    /**
     * The rows of the query counted by the day of the column, with a zero for each day without any.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  'occurred_at'|'used_at'  $column  The column of the moment, a literal so it is safe in the SQL.
     *
     * @return array<string, int>
     */
    private function perDay(Builder $query, string $column): array
    {
        $first = $this->firstDay();
        $counts = [];

        for ($day = 0; $day < self::DAYS; $day++) {
            $counts[$first->addDays($day)->format('Y-m-d')] = 0;
        }

        $totals = $query
            ->where($column, '>=', $first)
            ->select(DB::raw("DATE({$column}) AS day"), DB::raw('COUNT(*) AS total'))
            ->groupBy('day')
            ->toBase()
            ->pluck('total', 'day')
            ->map($this->total(...));

        foreach ($totals as $day => $total) {
            if (array_key_exists($day, $counts)) {
                $counts[$day] = $total;
            }
        }

        return $counts;
    }

    /**
     * A count as the database gives it, a number or a numeric string, as an integer.
     */
    private function total(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * The start of the period's first day.
     */
    private function firstDay(): CarbonImmutable
    {
        return $this->now()->startOfDay()->subDays(self::DAYS - 1);
    }

    /**
     * Now, as the framework's clock says, so a test can travel in time.
     */
    private function now(): CarbonImmutable
    {
        return CarbonImmutable::instance(Date::now());
    }
}
