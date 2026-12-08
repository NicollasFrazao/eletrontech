<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * Another room of the project already has the name; a room is found by its name.
 */
final class RoomNameTaken extends ProjectError
{
    /**
     * Creates the error for the name already in use.
     */
    public static function named(string $room): self
    {
        return new self("The project already has a room named \"{$room}\".");
    }
}
