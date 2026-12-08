<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * The project has no room with the name given.
 */
final class RoomNotFound extends ProjectError
{
    /**
     * Creates the error for the name nothing answers to.
     */
    public static function named(string $room): self
    {
        return new self("The project has no room named \"{$room}\".");
    }
}
