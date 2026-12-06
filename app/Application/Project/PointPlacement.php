<?php

declare(strict_types=1);

namespace App\Application\Project;

/**
 * Where an electrical point lies, measured from its room's top-left corner, in centimetres.
 *
 * @api The floor-plan editor of E6 (#9) sends it.
 */
final readonly class PointPlacement
{
    public function __construct(
        public string $fromLeft,
        public string $fromTop,
    ) {}
}
