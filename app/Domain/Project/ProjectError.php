<?php

declare(strict_types=1);

namespace App\Domain\Project;

use DomainException;

/**
 * A rule of the electrical project or its floor plan was broken; the project was left as it was.
 */
abstract class ProjectError extends DomainException {}
