<?php

declare(strict_types=1);

namespace App\Application\Project;

/**
 * A room of a project: the project's id and the room's name.
 *
 * @api The floor-plan editor of E6 (#9) sends it.
 */
final readonly class RoomReference
{
    public function __construct(
        public int $project,
        public string $room,
    ) {}
}
