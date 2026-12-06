<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * One row of `project_points`: an electrical point of a room, measured from its corner in exact metres.
 *
 * @property int $id
 * @property int $room_id
 * @property int $position
 * @property string $kind
 * @property string $from_left
 * @property string $from_top
 */
#[Unguarded]
#[Table(name: 'project_points', timestamps: false)]
final class PointRecord extends Model {}
