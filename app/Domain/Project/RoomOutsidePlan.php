<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * A room would reach beyond the edges of the floor plan.
 */
final class RoomOutsidePlan extends ProjectError
{
    /**
     * Creates the error for the room that does not fit.
     */
    public static function named(string $room): self
    {
        return new self("The room \"{$room}\" does not lie inside the plan.");
    }
}
