<?php

declare(strict_types=1);

namespace App\Application\Project;

/**
 * A door, a window or an electrical point of a room: the project's id, the room's name and the element's position
 * among the room's frames or points, from 0, in the order they were added.
 *
 * @api The floor-plan editor of E6 (#9) sends it.
 */
final readonly class ElementReference
{
    public function __construct(
        public int $project,
        public string $room,
        public int $position,
    ) {}
}
