<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One row of `project_rooms`: a room of a project, its NBR 5410 room type and its footprint in exact metres.
 *
 * @property int $id
 * @property int $project_id
 * @property int $position
 * @property string $name
 * @property string $room_type
 * @property string $from_left
 * @property string $from_top
 * @property string $width
 * @property string $depth
 * @property-read Collection<int, FrameRecord> $frames
 * @property-read Collection<int, PointRecord> $points
 */
#[Unguarded]
#[Table(name: 'project_rooms', timestamps: false)]
final class RoomRecord extends Model
{
    /**
     * Relates the room's doors and windows, in their order.
     *
     * @return HasMany<FrameRecord, $this>
     */
    public function frames(): HasMany
    {
        return $this->hasMany(FrameRecord::class, 'room_id')->orderBy('position');
    }

    /**
     * Relates the room's electrical points, in their order.
     *
     * @return HasMany<PointRecord, $this>
     */
    public function points(): HasMany
    {
        return $this->hasMany(PointRecord::class, 'room_id')->orderBy('position');
    }
}
