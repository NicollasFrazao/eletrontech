<?php

declare(strict_types=1);

namespace App\Application\Project;

/**
 * A new project as the form sends it: its name and the plan's width and depth, in centimetres.
 *
 * @api The new-project form of E6 (#9) sends it.
 */
final readonly class ProjectInput
{
    public function __construct(
        public string $name,
        public string $width,
        public string $depth,
    ) {}
}
