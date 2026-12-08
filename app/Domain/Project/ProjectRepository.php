<?php

declare(strict_types=1);

namespace App\Domain\Project;

use App\Domain\Account\AccountId;

/**
 * Each person's projects, stored whole: reading a project back gives the same rooms, frames and points, in the
 * same order and with the same exact lengths. Only the owner's projects are found; another person's project is
 * not found.
 */
interface ProjectRepository
{
    /**
     * Stores a new project of its owner.
     */
    public function add(Project $project): ProjectId;

    /**
     * Returns one of the owner's projects.
     *
     * @throws ProjectNotFound When it is not the owner's.
     */
    public function get(AccountId $owner, ProjectId $id): Project;

    /**
     * Replaces a stored project with a changed one of the same owner.
     *
     * @throws ProjectNotFound When the stored project is not the changed project's owner's.
     */
    public function update(ProjectId $id, Project $project): void;

    /**
     * Deletes one of the owner's projects with everything in it.
     *
     * @throws ProjectNotFound When it is not the owner's.
     */
    public function delete(AccountId $owner, ProjectId $id): void;

    /**
     * Returns the owner's projects, by name, each with its rooms.
     *
     * @return list<ProjectSummary>
     */
    public function summaries(AccountId $owner): array;
}
