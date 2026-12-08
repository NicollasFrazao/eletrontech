<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * One line of a person's list of projects: enough to name a project, open it and add up what its rooms need,
 * without the rest of its plan.
 *
 * @api The project list of E6 (#9) shows it.
 */
final readonly class ProjectSummary
{
    /**
     * Holds one line of the list.
     *
     * @param  list<Room>  $rooms  The project's rooms, whole and in their order, so the list can show their totals.
     */
    public function __construct(
        public ProjectId $id,
        public string $name,
        public array $rooms,
    ) {}
}
