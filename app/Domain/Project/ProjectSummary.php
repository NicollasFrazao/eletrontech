<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * One line of a person's list of projects: enough to name a project and open it, without its rooms.
 *
 * @api The project list of E6 (#9) shows it.
 */
final readonly class ProjectSummary
{
    public function __construct(
        public ProjectId $id,
        public string $name,
    ) {}
}
