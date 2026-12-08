<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * An electrical point would lie outside the room it belongs to.
 */
final class PointOutsideRoom extends ProjectError
{
    /**
     * Creates the error for the room the point was placed in.
     */
    public static function in(string $room): self
    {
        return new self("The electrical point does not lie inside the room \"{$room}\".");
    }
}
