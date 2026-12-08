<?php

declare(strict_types=1);

namespace App\Application\Project;

/**
 * A new room as the editor sends it: its name, its NBR 5410 room type (a value of the room-type list, such as
 * "kitchen") and where it lies in the plan.
 *
 * @api The floor-plan editor of E6 (#9) sends it.
 */
final readonly class RoomInput
{
    public function __construct(
        public string $name,
        public string $type,
        public FootprintInput $footprint,
    ) {}
}
