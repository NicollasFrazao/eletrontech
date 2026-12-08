<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One row of `projects`: a person's project, its plan's lengths in exact metres.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $plan_width
 * @property string $plan_depth
 * @property-read Collection<int, RoomRecord> $rooms
 */
#[Unguarded]
#[Table(name: 'projects')]
final class ProjectRecord extends Model
{
    /**
     * Relates the project's rooms, in their order.
     *
     * @return HasMany<RoomRecord, $this>
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(RoomRecord::class, 'project_id')->orderBy('position');
    }
}
