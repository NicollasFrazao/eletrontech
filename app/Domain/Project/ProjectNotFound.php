<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * The project does not exist or is someone else's; the two are not told apart, so no one learns which ids exist.
 */
final class ProjectNotFound extends ProjectError
{
    /**
     * Creates the error for the id.
     */
    public static function withId(int $id): self
    {
        return new self("No project of this person has the id {$id}.");
    }
}
