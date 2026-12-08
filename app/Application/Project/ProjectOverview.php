<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Domain\Project\ProjectSummary;

/**
 * One line of the list of projects: the project and the totals of its rooms' results.
 */
final readonly class ProjectOverview
{
    /**
     * Holds one project of the list with its totals.
     *
     * @param  RoomResults|null  $totals  The sums over the project's rooms; null when it has no rooms.
     */
    public function __construct(
        public ProjectSummary $summary,
        public ?RoomResults $totals,
    ) {}
}
