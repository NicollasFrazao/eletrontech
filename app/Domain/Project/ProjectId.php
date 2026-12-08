<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * The identity of a stored project: a positive integer the storage assigns.
 */
final readonly class ProjectId
{
    /**
     * Wraps the identifier of a stored project.
     *
     * @throws ProjectNotFound When the value is not positive, so no project can have it.
     */
    public function __construct(public int $value)
    {
        if ($value < 1) {
            throw ProjectNotFound::withId($value);
        }
    }
}
