<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Domain\Account\AccountId;
use App\Domain\Project\InvalidProjectData;
use App\Domain\Project\PlanSize;
use App\Domain\Project\Project;
use App\Domain\Project\ProjectField;
use App\Domain\Project\ProjectId;
use App\Domain\Project\ProjectNotFound;
use App\Domain\Project\ProjectRepository;

/**
 * Creates, renames and deletes the owner's projects.
 *
 * @api The project pages of E6 (#9) call it.
 */
final readonly class ManageProjects
{
    public function __construct(
        private ProjectRepository $projects,
    ) {}

    /**
     * Stores a new project of the owner, with an empty plan of the given size.
     *
     * @throws InvalidProjectData When the name or a dimension is not valid.
     */
    public function create(AccountId $owner, ProjectInput $input): ProjectId
    {
        $plan = PlanSize::of(
            Centimetres::read($input->width, ProjectField::PlanWidth),
            Centimetres::read($input->depth, ProjectField::PlanDepth),
        );

        return $this->projects->add(Project::start($input->name, $owner, $plan));
    }

    /**
     * Gives one of the owner's projects another name.
     *
     * @throws ProjectNotFound When it is not the owner's.
     * @throws InvalidProjectData When the name is empty or longer than 100 characters.
     */
    public function rename(AccountId $owner, int $id, string $name): void
    {
        $projectId = new ProjectId($id);
        $this->projects->update($projectId, $this->projects->get($owner, $projectId)->renamed($name));
    }

    /**
     * Deletes one of the owner's projects with its rooms, frames and points.
     *
     * @throws ProjectNotFound When it is not the owner's.
     */
    public function delete(AccountId $owner, int $id): void
    {
        $this->projects->delete($owner, new ProjectId($id));
    }
}
