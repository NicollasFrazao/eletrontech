<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Activity;

use App\Infrastructure\Persistence\Eloquent\ActivityRecord;
use Illuminate\Database\Eloquent\Builder;

/**
 * The date filter of the activity log: from one day, until one day, or both, each day included whole.
 */
final class ActivityPeriod
{
    /**
     * Keeps the entries between the days chosen; a day left empty leaves that side open.
     *
     * @param  Builder<ActivityRecord>  $query
     * @param  array<string, mixed>  $data  The filter's form: `from` and `until`, as `Y-m-d`.
     *
     * @return Builder<ActivityRecord>
     */
    public static function narrow(Builder $query, array $data): Builder
    {
        $from = self::day($data, 'from');
        $until = self::day($data, 'until');

        if ($from !== null) {
            $query->whereDate('occurred_at', '>=', $from);
        }

        if ($until !== null) {
            $query->whereDate('occurred_at', '<=', $until);
        }

        return $query;
    }

    /**
     * The day chosen in one field of the form, or null when it was left empty.
     *
     * @param  array<string, mixed>  $data
     */
    private static function day(array $data, string $field): ?string
    {
        $day = $data[$field] ?? null;

        return is_string($day) && $day !== '' ? $day : null;
    }
}
