<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * The room has no electrical point at the position given.
 */
final class PointNotFound extends ProjectError
{
    /**
     * Creates the error for the room and the position nothing is at.
     */
    public static function at(string $room, int $position): self
    {
        return new self("The room \"{$room}\" has no electrical point at position {$position}.");
    }
}
