<?php

declare(strict_types=1);

namespace Tests\Support\Project;

use App\Domain\Account\AccountId;
use App\Domain\Project\Project;
use App\Domain\Project\ProjectId;
use App\Domain\Project\ProjectNotFound;
use App\Domain\Project\ProjectRepository;
use App\Domain\Project\ProjectSummary;

/**
 * Projects kept in memory, keyed by id; the aggregate is immutable, so keeping it is keeping a copy.
 */
final class InMemoryProjectRepository implements ProjectRepository
{
    /**
     * The stored projects.
     *
     * @var array<int, Project>
     */
    private array $projects = [];

    private int $lastId = 0;

    public function add(Project $project): ProjectId
    {
        $id = new ProjectId(++$this->lastId);
        $this->projects[$id->value] = $project;

        return $id;
    }

    public function get(AccountId $owner, ProjectId $id): Project
    {
        $project = $this->projects[$id->value] ?? null;

        return $project !== null && $project->owner->value === $owner->value
            ? $project
            : throw ProjectNotFound::withId($id->value);
    }

    public function update(ProjectId $id, Project $project): void
    {
        $this->get($project->owner, $id);
        $this->projects[$id->value] = $project;
    }

    public function delete(AccountId $owner, ProjectId $id): void
    {
        $this->get($owner, $id);
        unset($this->projects[$id->value]);
    }

    public function summaries(AccountId $owner): array
    {
        $summaries = [];

        foreach ($this->projects as $id => $project) {
            if ($project->owner->value === $owner->value) {
                $summaries[] = new ProjectSummary(new ProjectId($id), $project->name, $project->rooms);
            }
        }

        usort($summaries, static fn (ProjectSummary $a, ProjectSummary $b): int => [$a->name, $a->id->value] <=> [$b->name, $b->id->value]);

        return $summaries;
    }
}
