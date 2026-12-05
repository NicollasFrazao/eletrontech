<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * One row of `project_frames`: a door or window of a room, its offset and width in exact metres.
 *
 * @property int $id
 * @property int $room_id
 * @property int $position
 * @property string $kind
 * @property string $wall
 * @property string $offset
 * @property string $width
 */
#[Unguarded]
#[Table(name: 'project_frames', timestamps: false)]
final class FrameRecord extends Model {}
