<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Domain\Account\AccountId;
use App\Domain\Project\Project;
use App\Domain\Project\ProjectId;
use App\Domain\Project\ProjectNotFound;
use App\Domain\Project\ProjectRepository;
use App\Domain\Project\ProjectSummary;

/**
 * The owner's projects: the list of them with the totals of their rooms, or one opened whole.
 *
 * @api The project pages of E6 (#9) call it.
 */
final readonly class ShowProjects
{
    public function __construct(
        private ProjectRepository $projects,
        private MeasureRooms $measure,
    ) {}

    /**
     * Lists the owner's projects, by name, each with the totals of its rooms' results.
     *
     * @return list<ProjectOverview>
     */
    public function list(AccountId $owner): array
    {
        return array_map(
            fn (ProjectSummary $summary): ProjectOverview => new ProjectOverview(
                $summary,
                $this->measure->total($summary->rooms),
            ),
            $this->projects->summaries($owner),
        );
    }

    /**
     * Returns one of the owner's projects with its rooms, frames and points.
     *
     * @throws ProjectNotFound When it is not the owner's.
     */
    public function open(AccountId $owner, int $id): Project
    {
        return $this->projects->get($owner, new ProjectId($id));
    }
}
