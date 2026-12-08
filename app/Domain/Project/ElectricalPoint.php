<?php

declare(strict_types=1);

namespace App\Domain\Project;

use App\Domain\Quantity\Length;

/**
 * A place in a room where something electrical is installed, measured from the room's top-left corner so it
 * moves with its room.
 *
 * @api The floor-plan editor of E6 (#9) places each point; the NBR 5410 checks read its kind.
 */
final readonly class ElectricalPoint
{
    public function __construct(
        public ElectricalPointKind $kind,
        public Length $fromLeft,
        public Length $fromTop,
    ) {}

    /**
     * Returns the same kind of point at another place, measured from its room's top-left corner.
     */
    public function movedTo(Length $fromLeft, Length $fromTop): self
    {
        return new self($this->kind, $fromLeft, $fromTop);
    }

    /**
     * Tells whether the point lies inside a room of this footprint; on a wall is inside, as outlets and switches are.
     */
    public function liesIn(Footprint $footprint): bool
    {
        return $footprint->contains($this->fromLeft, $this->fromTop);
    }
}
