<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * Two rooms would cover a common part of the plan; sharing a wall is allowed, overlapping is not.
 */
final class RoomsOverlap extends ProjectError
{
    /**
     * Creates the error for the room being placed and the room it would overlap.
     */
    public static function between(string $room, string $other): self
    {
        return new self("The room \"{$room}\" overlaps the room \"{$other}\".");
    }
}
